<p class="text-muted">{{ __('Ensure your account is using a long, random password to stay secure.') }}</p>

<form method="post" action="{{ route('password.update') }}">
    @csrf
    @method('put')

    <div class="form-group">
        <label for="update_password_current_password">{{ __('Current Password') }}</label>
        <input id="update_password_current_password" name="current_password" type="password"
               class="form-control @error('current_password', 'updatePassword') is-invalid @enderror"
               autocomplete="current-password">
        @error('current_password', 'updatePassword')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
<div class="form-group">
    <label for="update_password_password">{{ __('New Password') }}</label>
    <input id="update_password_password" name="password" type="password"
           class="form-control @error('password', 'updatePassword') is-invalid @enderror"
           autocomplete="new-password">
    <small class="form-text text-muted">{{ __('Must be at least 8 characters.') }}</small>
    @error('password', 'updatePassword')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

    <div class="form-group">
        <label for="update_password_password_confirmation">{{ __('Confirm Password') }}</label>
        <input id="update_password_password_confirmation" name="password_confirmation" type="password"
               class="form-control @error('password_confirmation', 'updatePassword') is-invalid @enderror"
               autocomplete="new-password">
        @error('password_confirmation', 'updatePassword')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="d-flex align-items-center">
        <x-primary-button>{{ __('Save') }}</x-primary-button>

        @if (session('status') === 'password-updated')
            <span class="text-success ml-3">{{ __('Saved.') }}</span>
        @endif
    </div>
</form>