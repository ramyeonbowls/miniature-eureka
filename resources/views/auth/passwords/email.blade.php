@extends('layouts.auth')

@section('auth-theme', 'light')

@section('content')
    <main class="member-auth-page member-password-page">
        <div class="member-auth-column">
            <div class="member-auth-card">
                <a href="{{ url('/') }}" class="member-auth-home-link"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke beranda</span></a>
                <h1 class="auth-title">Lupa Kata Sandi</h1>
                <p class="auth-subtitle mb-4">Masukkan email Anda untuk menerima tautan pengaturan ulang kata sandi.</p>
                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="form-group position-relative has-icon-left mb-4">
                        <input type="email" class="form-control form-control-md @error('email') is-invalid @enderror" placeholder="Email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus />
                        <div class="form-control-icon"><i class="bi bi-envelope"></i></div>
                        @error('email') <span class="invalid-feedback" role="alert">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-md shadow-md mt-3 member-auth-submit">Kirim Tautan</button>
                </form>
                <div class="text-center text-md fs-10 member-auth-links"><a href="{{ route('login') }}">Masuk admin</a> | <a href="{{ url('/mlogin') }}">Masuk member</a></div>
            </div>
        </div>
    </main>
@endsection
