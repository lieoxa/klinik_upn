@extends('layouts.app')

@section('body')
    <div>
        <x-sidebar />
        <div class="sidebar-scrim" data-dismiss aria-hidden="true"></div>

        <div class="workspace">
            <x-topbar :date="$today ?? null" />
            <main class="workspace__main">
                @yield('content')
            </main>
        </div>
    </div>
@endsection
