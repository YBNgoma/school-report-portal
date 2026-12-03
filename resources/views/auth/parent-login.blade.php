@extends('layouts.auth')

@section('title', 'Parent Sign In')
@section('heading', 'Parent Sign In')
@section('subheading', "Enter the birth-certificate ID of your child, exactly as the school recorded it, plus your password. The password for a first sign-in is 12345678; you can change it afterwards from the menu." )

@section('content')
<form method="POST" action="{{ route('parent.login.store') }}" class="space-y-4">
    @csrf

    @error('birth_certificate_number')
        <p class="err">{{ $message }}</p>
    @enderror

    <div>
        <label for="birth_certificate_number" class="lbl">Child's birth-certificate ID</label>
        <input id="birth_certificate_number" type="text" name="birth_certificate_number" value="{{ old('birth_certificate_number') }}" required autocomplete="off" class="field" />
    </div>

    <div>
        <label for="password" class="lbl">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password" class="field" />
        @error('password')
            <p class="err">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="lbl">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="field" />
        <p class="text-xs text-slate-500">Only needed if you choose your own password on the first sign-in instead of 12345678.</p>
    </div>

    <label for="remember" class="flex items-center gap-2 text-sm">
        <input id="remember" type="checkbox" name="remember" class="h-4 w-4 accent-[#1e3a8a]" />
        Remember me
    </label>

    <div class="flex items-center justify-between gap-4">
        <a href="{{ route('login') }}" class="link text-sm">Staff / student login</a>
        <button type="submit" class="btn">Sign in</button>
    </div>
</form>
@endsection
