@extends('layouts.app')

@section('title', 'Profil Akun')
@section('page-title', 'Pengaturan Profil Admin')
@section('page-subtitle', 'Kelola informasi akun dan keamanan kata sandi administrator')

@section('content')
    <div class="max-w-3xl space-y-6">
        <div class="p-6 bg-white border border-slate-200 rounded-xl shadow-2xs">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-6 bg-white border border-slate-200 rounded-xl shadow-2xs">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>
    </div>
@endsection
