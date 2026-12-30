@extends('layouts.master')

@section('title', 'Login Admin - Cranial Lens')

@section('content')
    <nav class="cl-topbar" aria-label="Navigasi login admin">
        <a href="{{ route('home') }}"><i class="bi bi-house-fill me-1"></i>Beranda</a>
    </nav>

    <section class="cl-section mt-5" style="max-width: 480px;">
        <div class="cl-panel-navy">
            <div class="cl-panel-tab">Login Admin</div>
            <div class="cl-panel-cream">
                <p class="text-center mb-4 fw-medium">
                    Masuk menggunakan akun administrator yang telah didaftarkan.
                </p>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control rounded-3 @error('email') is-invalid @enderror"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Kata sandi</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control rounded-3 @error('password') is-invalid @enderror"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button type="submit" class="cl-btn-green w-100">
                        <i class="bi bi-box-arrow-in-right"></i> Masuk
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
