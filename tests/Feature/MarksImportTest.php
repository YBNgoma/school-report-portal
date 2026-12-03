<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MarksImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private SchoolClass $class;

    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create()->assignRole('admin');
        $this->class = SchoolClass::factory()->create();
        $this->term = Term::factory()->create();
    }

    private function upload(array $lines, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->admin)->post('marks/import', [
            'term_id' => $this->term->id,
            'school_class_id' => $this->class->id,
            'file' => UploadedFile::fake()->createWithContent('marks.csv', implode("\n", $lines)),
        ]);
    }

    private function token($response): string
    {
        return basename($response->assertRedirect()->headers->get('Location'));
    }

    public function test_commit_creates_students_subjects_assignments_and_marks(): void
    {
        $existing = Student::factory()->create(['name' => 'Luyanda Banda', 'school_class_id' => $this->class->id]);
        $maths = Subject::factory()->create(['name' => 'Maths']);

        $token = $this->token($this->upload([
            'SURNAME,NAME,MATHS,COMB SCIE',
            'BANDA,LUYANDA,33,50',
            'BHEBHE,THOBEKA,35,',
        ]));

        $this->get("marks/import/{$token}")->assertOk()->assertSee('Thobeka Bhebhe');
        $this->post("marks/import/{$token}/commit")->assertRedirect('marks');

        $this->assertSame(2, Student::where('school_class_id', $this->class->id)->count());
        $this->assertSame(1, Student::where('name', 'Luyanda Banda')->count());
        $assignment = Assignment::where('subject_id', $maths->id)->where('school_class_id', $this->class->id)->firstOrFail();
        $this->assertEquals(33, Mark::where('student_id', $existing->id)->where('assignment_id', $assignment->id)->value('score'));
        $this->assertSame(3, Mark::count());
        $this->assertTrue(Subject::where('name', 'Comb Scie')->exists());
    }

    public function test_bad_marks_and_duplicate_rows_are_rejected_without_writing(): void
    {
        $token = $this->token($this->upload([
            'SURNAME,NAME,MATHS',
            'BANDA,LUYANDA,ABS',
            'DUBE,MAYENZIWE,101',
            'KHUMALO,THOLAKELE,60',
            'KHUMALO,THOLAKELE,61',
        ]));

        $content = $this->get("marks/import/{$token}")->assertOk()->getContent();
        $this->assertStringContainsString('is not a mark between 0 and 100', $content);
        $this->assertStringContainsString('appears more than once', $content);

        $this->assertSame(0, Mark::count());
        $this->post("marks/import/{$token}/commit");
        $this->assertSame(1, Mark::count());
    }

    public function test_file_without_surname_and_name_headings_is_rejected(): void
    {
        $this->upload(['STUDENT,MATHS', 'Banda Luyanda,50'])->assertSessionHasErrors('file');
    }

    public function test_teachers_cannot_use_the_bulk_upload(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        $this->upload(['SURNAME,NAME,MATHS', 'A,B,50'], $teacher)->assertForbidden();
    }

    public function test_birth_entry_column_is_saved_and_lets_the_parent_sign_in_with_the_default_password(): void
    {
        $token = $this->token($this->upload([
            'BIRTH ENTRY NO,SURNAME,NAME,MATHS',
            '07-123456X07,BANDA,LUYANDA,33',
            '07-123456X07,BHEBHE,THOBEKA,35',
        ]));

        $this->post("marks/import/{$token}/commit")->assertRedirect();

        $student = Student::where('birth_certificate_number', '07-123456X07')->sole();
        $this->assertSame('Luyanda Banda', $student->name);
        $this->assertSame(0, Student::where('name', 'Thobeka Bhebhe')->count());

        auth()->logout();
        $this->post('/parent-login', [
            'birth_certificate_number' => '07-123456X07',
            'password' => '12345678',
        ])->assertRedirect(route('portal.index'));
        $this->assertAuthenticated();
    }

    public function test_birth_entry_matches_an_existing_student_and_rejects_another_class(): void
    {
        $other = Student::factory()->create(['birth_certificate_number' => '99-1X99', 'school_class_id' => SchoolClass::factory()->create()->id]);
        $mine = Student::factory()->create(['birth_certificate_number' => '11-1X11', 'name' => 'Old Name', 'school_class_id' => $this->class->id]);

        $token = $this->token($this->upload([
            'BIRTH ENTRY NO,SURNAME,NAME,MATHS',
            '11-1X11,NEW,PERSON,40',
            '99-1X99,ANY,BODY,50',
        ]));

        $plan = $this->get("marks/import/{$token}")->assertOk();
        $plan->assertSee('belongs to a student in another class');

        $this->post("marks/import/{$token}/commit");
        $this->assertSame(1, Mark::where('student_id', $mine->id)->count());
        $this->assertSame(0, Mark::where('student_id', $other->id)->count());
    }

    public function test_a_signed_in_parent_can_change_the_default_password(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        Student::create(['admission_number' => 'A1', 'birth_certificate_number' => '22-2X22', 'name' => 'Kid']);
        $this->post('/parent-login', ['birth_certificate_number' => '22-2X22', 'password' => '12345678']);
        $user = auth()->user();

        $this->put('account/password', ['current_password' => '12345678', 'password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertSessionHasErrors('password');

        $this->put('account/password', ['current_password' => '12345678', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('brand-new-pass', $user->fresh()->password));
    }
}
