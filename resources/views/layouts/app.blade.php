@extends('adminlte::page')

@section('title', config('app.name', 'FarmBook'))

@section('content_header')
    @isset($header)
        {{ $header }}
    @endisset
@stop

@section('content')
    {{ $slot }}
@stop

@section('navbar_end')
    <li class="nav-item">
        <span class="nav-link" style="color:white; font-weight:500;">
            <i class="fas fa-user-circle"></i> {{ auth()->user()->name }}
        </span>
    </li>
    <li class="nav-item">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link btn btn-link" style="color:white; cursor:pointer; border:none; background:none;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </form>
    </li>
@stop

@push('js')
    <script>
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
@endpush