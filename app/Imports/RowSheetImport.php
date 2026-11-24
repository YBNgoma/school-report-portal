<?php

namespace App\Imports;

use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Base for sheet imports: rows are read from the first sheet using the
 * heading row, validated one by one, and kept only when valid. Validated
 * rows wait for an explicit commit from the preview page; problems are
 * reported per row instead of silently skipping the row.
 */
abstract class RowSheetImport implements ToArray, WithHeadingRow, SkipsEmptyRows
{
    /** @var array<string, array<string, mixed>> validated rows keyed by sheet line number */
    protected array $validated = [];

    /** @var array<string, array<int, string>> error messages keyed by sheet line number */
    protected array $problems = [];

    public function array(array $rows): void
    {
        // Excel::import passes flat rows; the keyed-by-sheet shape is
        // kept in case a caller passes what Excel::toArray would return.
        $first = reset($rows);
        if (is_array($first) && is_array(reset($first))) {
            $rows = $first;
        }

        if ($rows !== []) {
            $firstRow = (array) reset($rows);
            $missing = array_diff($this->requiredHeadings(), array_keys($firstRow));

            if ($missing !== []) {
                $this->problems['heading'] = [__(
                    'The first row must contain the columns: :columns.',
                    ['columns' => implode(', ', $missing)],
                )];

                return;
            }
        }

        // Row 1 is the heading, so numbering starts at 2. Blank rows are
        // skipped by the reader, but this stays close to the file's real
        // row count for files without blanks.
        foreach ($rows as $offset => $row) {
            $line = is_int($offset) || is_numeric($offset) ? (int) $offset + 2 : (string) $offset;

            $data = $this->data($this->normalize($row));
            $check = Validator::make($data, $this->rules($data));

            if ($check->fails()) {
                $this->problems[(string) $line] = $check->errors()->all();
                continue;
            }

            $this->validated[(string) $line] = $check->validated();
        }
    }

    /**
     * Values pulled from the raw row; keys the sheet does not contain
     * are simply absent.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    abstract protected function data(array $row): array;

    /**
     * Laravel validation rules for one row; receives the row being checked.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    abstract protected function rules(array $data): array;

    /** Upsert one previously validated row. Called inside a transaction. */
    abstract public function persist(array $data): void;

    /**
     * Headings the sheet must contain for the file to be usable.
     *
     * @return list<string>
     */
    protected function requiredHeadings(): array
    {
        return [];
    }

    /** Message why the heading row is unusable, or null when it is fine. */
    public function headingProblem(): ?string
    {
        return $this->problems['heading'][0] ?? null;
    }

    /** @return array<string, array<string, mixed>> */
    public function rows(): array
    {
        return $this->validated;
    }

    /** @return array<string, array<int, string>> */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * Spreadsheet cells arrive as floats (numbers), DateTime objects
     * (dates) or strings (text). Normalise them all to plain strings
     * before validation.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function normalize(array $row): array
    {
        $clean = [];

        foreach ($row as $key => $value) {
            if ($value instanceof \DateTimeInterface) {
                $value = $value->format('Y-m-d');
            } elseif (is_float($value) && (int) $value == $value) {
                $value = (string) (int) $value;
            } elseif (is_scalar($value)) {
                $value = trim((string) $value);
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
