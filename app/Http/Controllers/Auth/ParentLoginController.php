<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Parent sign-in: a parent authenticates with their child's
 * birth-certificate ID plus a password. The first login with an ID
 * provisions a guardian account linked to that child and sets the
 * password; later logins reuse the same account and password.
 *
 * All guardians of one child therefore share the same parent account.
 */
class ParentLoginController extends Controller
{
    /** Initial password for every parent account; parents change it after signing in. */
    public const DEFAULT_PASSWORD = '12345678';

    public function create(): View
    {
        return view('auth.parent-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'birth_certificate_number' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $student = Student::where(
            'birth_certificate_number',
            trim($validated['birth_certificate_number']),
        )->first();

        if (! $student) {
            throw ValidationException::withMessages([
                'birth_certificate_number' => __(
                    'No child matches that birth-certificate ID. Enter it exactly as the school recorded it.',
                ),
            ]);
        }

        $existing = Guardian::whereHas('students', fn ($q) => $q->whereKey($student->id))
            ->whereHas('user')
            ->first();

        if ($existing) {
            if (! Hash::check($validated['password'], $existing->user->password)) {
                throw ValidationException::withMessages([
                    'password' => __(
                        "That password does not match this child's parent account.",
                    ),
                ]);
            }

            $guardian = $existing;
            $event = 'guardian.parent_login';
            $message = "Parent signed in for {$student->name} via birth-certificate ID {$student->birth_certificate_number}";
        } else {
            if ($validated['password'] !== self::DEFAULT_PASSWORD) {
                $request->validate([
                    'password' => ['required', 'string', 'min:8', 'confirmed'],
                ]);
            }

            $guardian = $this->provisionGuardianFor($student, $validated['password']);
            $event = 'guardian.parent_login_provisioned';
            $message = "Parent account created for {$student->name} via birth-certificate ID {$student->birth_certificate_number}";
        }

        Auth::login($guardian->user, $request->boolean('remember'));

        $request->session()->regenerate();

        AuditLog::record($event, $message, $student);

        return redirect()->intended(route('portal.index'));
    }

    /**
     * Create a user + guardian record linked to the child. The parent
     * picks the password on the first sign-in; later sign-ins use it.
     */
    private function provisionGuardianFor(Student $student, string $password): Guardian
    {
        $user = User::create([
            'name' => "Parent of {$student->name}",
            'email' => 'parent-'.Str::ulid()->toBase32().'@parents.local',
            'email_verified_at' => now(),
            'password' => Hash::make($password),
        ]);
        $user->assignRole(Roles::GUARDIAN);

        $guardian = Guardian::create([
            'user_id' => $user->id,
            'name' => $user->name,
        ]);
        $guardian->students()->attach($student->id);

        return $guardian;
    }
}
