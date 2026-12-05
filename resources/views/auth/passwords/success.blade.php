@extends('layouts.auth')

@section('auth-theme', 'light')

@section('content')
    <main class="member-auth-page member-password-page">
        <div class="member-auth-column">
            <div class="member-auth-card">
                <a href="{{ url('/') }}" class="member-auth-home-link"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke beranda</span></a>
                <h1 class="auth-title">Berhasil</h1>
                <p class="auth-subtitle mb-4">Kata sandi Anda berhasil diperbarui. Silakan masuk kembali menggunakan kata sandi baru.</p>
                <a href="{{ url($loginPath) }}" class="btn btn-primary btn-block btn-md shadow-md mt-3 member-auth-submit">Masuk</a>
            </div>
        </div>
    </main>
@endsection
