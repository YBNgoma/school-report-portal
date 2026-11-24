<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Spreadsheet import (preview + commit) and CSV/.xlsx export for
 * students, guardians and teachers.
 */
class PeopleTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create()->assignRole('admin');
    }

    // --- Students ---------------------------------------------------------

    public function test_students_export_downloads_a_csv_with_the_current_columns(): void
    {
        Student::factory()->create([
            'admission_number' => 'ADM-3001',
            'name' => 'Amara Okafor',
            'date_of_birth' => '2015-03-04',
        ]);

        $response = $this->actingAs($this->admin)->get('people/students/export');

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('"admission_number","name","date_of_birth","birth_certificate_number"', $content);
        $this->assertStringContainsString('"ADM-3001","Amara Okafor","2015-03-04"', $content);
    }

    public function test_students_export_downloads_an_xlsx(): void
    {
        Student::factory()->create(['admission_number' => 'ADM-3101', 'name' => 'Ada Ray']);

        $response = $this->actingAs($this->admin)->get('people/students/export/xlsx');

        $response->assertOk();
        $this->assertSame('PK', substr($response->streamedContent(), 0, 2)); // xlsx files start with a zip signature
        $this->assertStringContainsString('students.xlsx', $response->headers->get('content-disposition') ?? '');
    }

    public function test_import_preview_lists_valid_rows_and_rejects_the_rest(): void
    {
        Student::factory()->create(['admission_number' => 'ADM-4001']);

        $response = $this->upload('students', [
            'admission_number,name,date_of_birth',
            'ADM-4002,Ben Tan,2014-05-06',
            'ADM-4001,Duplicate Admission,',
            ',No Admission Number,',
            'ADM-4003,Future Child,2999-01-01',
        ]);

        $response->assertRedirect();
        $token = $this->tokenFrom($response);

        $content = $this->get("people/import/{$token}")->assertOk()->getContent();

        $this->assertStringContainsString('The admission number field is required.', $content);
        $this->assertStringContainsString('will be rejected', $content);
    }

    public function test_commit_only_saves_the_valid_rows(): void
    {
        Student::factory()->create(['admission_number' => 'ADM-4001', 'name' => 'Existing Student']);

        $baseCount = Student::count();

        $token = $this->previewTokenFor('students', [
            'admission_number,name,date_of_birth',
            'ADM-4002,Ben Tan,2014-05-06',
            ',No Admission Number,',
            'ADM-4003,Future Child,2999-01-01',
        ]);

        $this->actingAs($this->admin)
            ->post("people/import/{$token}/commit")
            ->assertRedirect();

        $this->assertDatabaseHas('students', ['admission_number' => 'ADM-4002', 'name' => 'Ben Tan']);
        $this->assertDatabaseMissing('students', ['name' => 'No Admission Number']);
        $this->assertDatabaseMissing('students', ['admission_number' => 'ADM-4003']);
        $this->assertDatabaseCount('students', $baseCount + 1);
    }

    public function test_reimporting_an_existing_admission_number_updates_the_student(): void
    {
        Student::factory()->create(['admission_number' => 'ADM-4501', 'name' => 'Old Name']);

        $baseCount = Student::count();

        $this->commitUpload('students', [
            'admission_number,name',
            'ADM-4501,Corrected Name',
        ]);

        $this->assertDatabaseHas('students', ['admission_number' => 'ADM-4501', 'name' => 'Corrected Name']);
        $this->assertDatabaseCount('students', $baseCount);
    }

    public function test_students_import_still_accepts_files_without_the_birth_certificate_column(): void
    {
        $baseCount = Student::count();

        $this->commitUpload('students', [
            'admission_number,name,date_of_birth',
            'ADM-6101,Ola Cole,2014-06-07',
        ]);

        $this->assertDatabaseHas('students', ['admission_number' => 'ADM-6101', 'birth_certificate_number' => null]);
        $this->assertDatabaseCount('students', $baseCount + 1);
    }

    public function test_students_import_validates_the_birth_certificate_format(): void
    {
        Student::factory()->create([
            'admission_number' => 'ADM-6004',
            'birth_certificate_number' => '01-2222222B99',
        ]);

        $token = $this->previewTokenFor('students', [
            'admission_number,name,birth_certificate_number',
            'ADM-6001,Ok Format,01-1111111A22',
            'ADM-6002,Bad Format,NOPE',
            'ADM-6003,Duplicate BC,01-2222222B99',
        ]);

        $payload = $this->importPayload($token);

        $this->assertCount(1, $payload['rows']);
        $this->assertCount(2, $payload['problems']);
        $this->assertStringContainsString('format is invalid', json_encode($payload['problems']) ?: '');
        $this->assertStringContainsString('already used by ADM-6004', json_encode($payload['problems']) ?: '');
    }

    public function test_import_rejects_a_file_with_the_wrong_heading_row(): void
    {
        $this->upload('students', [
            'names,school',
            'Ben Tan,Form 2 Blue',
        ])->assertSessionHasErrors('file');
    }

    // --- Guardians --------------------------------------------------------

    public function test_guardian_import_links_the_child_from_the_admission_number(): void
    {
        Student::factory()->create(['admission_number' => 'ADM-7001']);

        $baseCount = Guardian::count();

        $this->commitUpload('guardians', [
            'name,phone,admission_number,relationship',
            'Rudo Marufu,263771234567,ADM-7001,Mother',
        ]);

        $guardian = Guardian::where('phone', '263771234567')->with('students')->first();
        $this->assertNotNull($guardian);
        $this->assertSame('Mother', $guardian->students->first()?->pivot->relationship);
        $this->assertSame('ADM-7001', $guardian->students->first()?->admission_number);
        $this->assertDatabaseCount('guardians', $baseCount + 1);
    }

    public function test_guardian_import_rejects_an_unknown_child(): void
    {
        $token = $this->previewTokenFor('guardians', [
            'name,admission_number',
            'Rudo Marufu,ADM-DOES-NOT-EXIST',
        ]);

        $payload = $this->importPayload($token);

        $this->assertCount(0, $payload['rows']);
        $this->assertCount(1, $payload['problems']);
        $this->assertStringContainsString('ADM-DOES-NOT-EXIST', json_encode($payload['problems']) ?: '');
    }

    public function test_guardian_import_with_the_same_phone_updates_instead_of_duplicating(): void
    {
        Student::factory()->create(['admission_number' => 'ADM-7401']);
        Guardian::factory()->create(['phone' => '263770000001']);

        $baseCount = Guardian::count();

        $this->commitUpload('guardians', [
            'name,phone,admission_number',
            'Updated Guardian,263770000001,ADM-7401',
        ]);

        $this->assertDatabaseCount('guardians', $baseCount);
        $this->assertDatabaseHas('guardians', ['phone' => '263770000001', 'name' => 'Updated Guardian']);
    }

    // --- Teachers ---------------------------------------------------------

    public function test_teacher_import_creates_a_teacher_with_subjects(): void
    {
        Subject::firstOrCreate(['name' => 'Mathematics', 'code' => 'MATH']);
        Subject::firstOrCreate(['name' => 'French', 'code' => 'FR']);

        $baseCount = User::count();

        $this->commitUpload('teachers', [
            'name,email,subjects',
            'Nomvula Dube,ndube@example.com,"mathematics, FR"',
        ]);

        $teacher = User::where('email', 'ndube@example.com')->with('subjects')->first();
        $this->assertNotNull($teacher);
        $this->assertTrue($teacher->hasRole('teacher'));
        $this->assertSame(['FR', 'MATH'], $teacher->subjects->pluck('code')->sort()->values()->all());
        $this->assertDatabaseCount('users', $baseCount + 1);
    }

    public function test_teacher_import_flags_unknown_subjects(): void
    {
        Subject::firstOrCreate(['name' => 'Mathematics', 'code' => 'MATH']);

        $token = $this->previewTokenFor('teachers', [
            'name,email,subjects',
            'Nomvula Dube,ndube2@example.com,Underwater Basket Weaving',
        ]);

        $payload = $this->importPayload($token);

        $this->assertCount(0, $payload['rows']);
        $this->assertCount(1, $payload['problems']);
        $this->assertStringContainsString('underwater basket weav', mb_strtolower(json_encode($payload['problems']) ?: ''));
    }

    // --- Permissions ------------------------------------------------------

    public function test_users_without_the_permission_cannot_import_or_export(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        $this->actingAs($teacher)->get('people/students/export')->assertForbidden();
        $this->actingAs($teacher)->post('people/students/import', [
            'file' => UploadedFile::fake()->createWithContent('students.csv', "admission_number,name\n"),
        ])->assertForbidden();
    }

    // --- Helpers ----------------------------------------------------------

    /** Upload a sheet and return the preview token from the redirect. */
    private function previewTokenFor(string $kind, array $lines): string
    {
        $response = $this->upload($kind, $lines);
        $response->assertRedirect();

        return $this->tokenFrom($response);
    }

    private function tokenFrom(\Illuminate\Testing\TestResponse $response): string
    {
        return (string) basename(parse_url($response->headers->get('Location') ?? '', PHP_URL_PATH) ?? '');
    }

    private function upload(string $kind, array $lines): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->post("people/{$kind}/import", [
            'file' => UploadedFile::fake()->createWithContent("$kind.csv", implode("\n", $lines)),
        ]);
    }

    /** Upload a sheet and immediately commit it. */
    private function commitUpload(string $kind, array $lines): void
    {
        $token = $this->previewTokenFor($kind, $lines);

        $this->actingAs($this->admin)->post("people/import/{$token}/commit")->assertRedirect();
    }

    /** @return array{kind: string, list: string, headers: list<string>, rows: array, problems: array} */
    private function importPayload(string $token): array
    {
        return cache()->get("sheet-import:$token");
    }
}
