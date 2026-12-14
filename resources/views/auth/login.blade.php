@extends('adminlte::auth.login')

@section('title', 'Login')
@section('auth_header', 'Masuk ke Sistem Informasi Jurnal Mengajar')

@section('auth_footer')
    @if (Route::has('password.request'))
        <p class="mb-2">
            <a href="{{ route('password.request') }}">
                {{ __('adminlte::adminlte.i_forgot_my_password') }}
            </a>
        </p>
    @endif
    <div class="border-top pt-2 mt-2 d-flex justify-content-between align-items-center flex-wrap gap-2 small">
        <a href="{{ route('guide.public') }}" class="text-decoration-none fw-semibold">
            <i class="bi bi-book-half me-1"></i> Panduan Penggunaan Aplikasi
        </a>
        <a href="{{ route('guide.pdf') }}" target="_blank" class="text-decoration-none text-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i> PDF
        </a>
    </div>
@stop
