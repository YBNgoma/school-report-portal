@extends('layouts.app')

@section('title', 'Change password')

@section('content')
<form method="POST" action="{{ route('account.password.update') }}" class="paper-card mx-auto max-w-md space-y-4 p-6">
    @csrf
    @method('PUT')

    @foreach (['current_password' => 'Current password', 'password' => 'New password (at least 8 characters)', 'password_confirmation' => 'Confirm new password'] as $field => $label)
        <div>
            <label for="{{ $field }}" class="lbl">{{ $label }}</label>
            <input id="{{ $field }}" type="password" name="{{ $field }}" required autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" class="field w-full" />
            @error($field)<p class="err">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <button type="submit" class="btn">Change password</button>
</form>
@endsection
