<dl class="row mb-0">
    <dt class="col-sm-3">{{ __('Name') }}</dt>
    <dd class="col-sm-9">{{ $user->name }}</dd>

    <dt class="col-sm-3">{{ __('Email') }}</dt>
    <dd class="col-sm-9">
        {{ $user->email }}
        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <span class="badge badge-warning ml-1">{{ __('Unverified') }}</span>
        @endif
    </dd>

    <dt class="col-sm-3">{{ __('Account Created') }}</dt>
    <dd class="col-sm-9">{{ $user->created_at->format('F j, Y') }}</dd>
</dl>