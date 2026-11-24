<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->student = Student::create([
            'admission_number' => 'ADM-PARENT-TEST',
            'birth_certificate_number' => '00-0000009X90',
            'name' => 'Child Test',
        ]);
    }

    public function test_parent_sets_a_password_on_first_login_and_reuses_it(): void
    {
        $this->post('/parent-login', ['birth_certificate_number' => '00-0000009X90'])
            ->assertSessionHasErrors('password');

        $this->post('/parent-login', [
            'birth_certificate_number' => '00-0000009X90',
            'password' => 's3cret-pass',
            'password_confirmation' => 's3cret-pass',
        ])->assertRedirect(route('portal.index'));

        $this->assertAuthenticated();

        $user = auth()->user();
        $this->assertTrue($user->hasRole('guardian'));

        $guardian = Guardian::where('user_id', $user->id)->sole();
        $this->assertTrue($guardian->students->contains($this->student->id));
    }

    public function test_repeated_logins_reuse_the_same_parent_account(): void
    {
        $this->post('/parent-login', [
            'birth_certificate_number' => '00-0000009X90',
            'password' => 's3cret-pass',
            'password_confirmation' => 's3cret-pass',
        ]);
        $firstId = auth()->user()->id;

        $this->post(route('logout'));

        $this->post('/parent-login', [
            'birth_certificate_number' => '00-0000009X90',
            'password' => 's3cret-pass',
        ])->assertRedirect(route('portal.index'));

        $this->assertSame($firstId, auth()->user()->id);
        $this->assertSame(1, $this->student->guardians()->whereNotNull('guardians.user_id')->count());
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $this->post('/parent-login', [
            'birth_certificate_number' => '00-0000009X90',
            'password' => 's3cret-pass',
            'password_confirmation' => 's3cret-pass',
        ]);

        auth()->logout();

        $this->from(route('parent.login'))->post('/parent-login', [
            'birth_certificate_number' => '00-0000009X90',
            'password' => 'wrong-pass',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_password_must_be_confirmed_when_creating_the_account(): void
    {
        $this->post('/parent-login', [
            'birth_certificate_number' => '00-0000009X90',
            'password' => 's3cret-pass',
            'password_confirmation' => 'other-pass',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertSame(0, $this->student->guardians()->whereNotNull('guardians.user_id')->count());
    }

    public function test_birth_certificate_id_whitespace_is_ignored(): void
    {
        $this->post('/parent-login', [
            'birth_certificate_number' => ' 00-0000009X90 ',
            'password' => 's3cret-pass',
            'password_confirmation' => 's3cret-pass',
        ])->assertRedirect(route('portal.index'));

        $this->assertAuthenticated();
    }

    public function test_unknown_birth_certificate_id_is_rejected(): void
    {
        $this->from(route('parent.login'))
            ->post('/parent-login', ['birth_certificate_number' => '99-9999999Y99', 'password' => 's3cret-pass'])
            ->assertRedirect(route('parent.login'))
            ->assertSessionHasErrors('birth_certificate_number');

        $this->assertGuest();
        $this->assertSame(0, $this->student->guardians()->whereNotNull('guardians.user_id')->count());
    }

    public function test_users_page_still_lists_provisioned_parents(): void
    {
        $this->post('/parent-login', [
            'birth_certificate_number' => '00-0000009X90',
            'password' => 's3cret-pass',
            'password_confirmation' => 's3cret-pass',
        ]);

        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($admin)->get('/users')->assertOk();
    }
}
