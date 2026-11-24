<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create()->assignRole('admin');
    }

    public function test_export_downloads_students_as_csv(): void
    {
        Student::factory()->create([
            'admission_number' => 'ADM-3001',
            'name' => 'Amara Okafor',
            'date_of_birth' => '2015-03-04',
        ]);

        $response = $this->actingAs($this->admin)->get('/students/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString("admission_number,name,date_of_birth,birth_certificate_number\n", $response->streamedContent());
        $this->assertStringContainsString('ADM-3001,"Amara Okafor",2015-03-04,', $response->streamedContent());
    }

    public function test_import_creates_valid_rows_and_skips_invalid_ones(): void
    {
        Student::factory()->create(['admission_number' => 'ADM-4001']);

        // Demo seeding may add its own students.
        $baseCount = Student::count();

        $csv = implode("\n", [
            'admission_number,name,date_of_birth',
            'ADM-4002,Ben Tan,2014-05-06',
            'ADM-4001,Duplicate Number,',
            ',No Admission Number,',
            'ADM-4003,Future Child,2999-01-01',
        ]);

        $this->actingAs($this->admin)->post('/students/import', [
            'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        ])->assertRedirect('/students');

        $this->assertDatabaseHas('students', ['admission_number' => 'ADM-4002', 'name' => 'Ben Tan']);
        $this->assertDatabaseMissing('students', ['name' => 'Duplicate Number']);
        $this->assertDatabaseMissing('students', ['name' => 'No Admission Number']);
        $this->assertDatabaseMissing('students', ['admission_number' => 'ADM-4003']);
        $this->assertDatabaseCount('students', $baseCount + 1);
    }

    public function test_import_creates_students_with_birth_certificate_numbers(): void
    {
        $baseCount = Student::count();

        $csv = implode("\n", [
            'admission_number,name,date_of_birth,birth_certificate_number',
            'ADM-6001,Zane Cole,2014-06-07,01-1111111A22',
            'ADM-6002,Mia Cole,2015-06-07,02-2222222B99',
            'ADM-6003,Nate Cole,2013-06-07,AB-0000000X00',
            'ADM-6004,Eve Cole,2012-06-07,01-1111111A22',
        ]);

        $this->actingAs($this->admin)->post('/students/import', [
            'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        ])->assertRedirect('/students');

        $this->assertDatabaseHas('students', ['admission_number' => 'ADM-6001', 'birth_certificate_number' => '01-1111111A22']);
        $this->assertDatabaseHas('students', ['admission_number' => 'ADM-6002', 'birth_certificate_number' => '02-2222222B99']);
        $this->assertDatabaseMissing('students', ['admission_number' => 'ADM-6003']);
        $this->assertDatabaseMissing('students', ['admission_number' => 'ADM-6004']);
        $this->assertDatabaseCount('students', $baseCount + 2);
    }

    public function test_import_still_accepts_files_without_the_birth_certificate_column(): void
    {
        $baseCount = Student::count();

        $csv = implode("\n", [
            'admission_number,name,date_of_birth',
            'ADM-6101,Ola Cole,2014-06-07',
        ]);

        $this->actingAs($this->admin)->post('/students/import', [
            'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        ])->assertRedirect('/students');

        $this->assertDatabaseHas('students', ['admission_number' => 'ADM-6101', 'birth_certificate_number' => null]);
        $this->assertDatabaseCount('students', $baseCount + 1);
    }

    public function test_import_rejects_a_file_with_the_wrong_header(): void
    {
        $csv = "name,admission_number\nBen Tan,ADM-5001\n";

        $baseCount = Student::count();

        $this->actingAs($this->admin)->post('/students/import', [
            'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('students', $baseCount);
    }

    public function test_users_without_the_permission_cannot_export_or_import(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        $this->actingAs($teacher)->get('/students/export')->assertForbidden();
        $this->actingAs($teacher)->post('/students/import', [
            'file' => UploadedFile::fake()->createWithContent('students.csv', "admission_number,name,date_of_birth\n"),
        ])->assertForbidden();
    }
}
