@extends('layouts.app')

@section('body')
    <x-navbar :user="$user ?? ['name' => 'Pelix', 'role' => 'Civitas UPN']" :notifications="$notifications ?? 0" />
    <main class="main">
        @yield('content')
    </main>
    <x-footer />
@endsection
