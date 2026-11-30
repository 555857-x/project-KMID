@extends('layouts.auth')

@section('title', 'Kata Sandi Baru')
@section('eyebrow', 'Lupa Kata Sandi')
@section('heading')
    Buat kata sandi<br>baru <span class="text-[#FEA515]">KMID.</span>
@endsection
@section('description', 'Email sudah terverifikasi. Buat kata sandi baru minimal 8 karakter.')

@section('card')
    <h2 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Kata Sandi Baru</h2>
    <p class="text-xs sm:text-sm text-[#707070] mt-1.5 mb-6 font-normal">Setelah disimpan, kamu bisa masuk dengan kata sandi ini.</p>

    <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="password" class="block text-sm font-medium text-[#1F1F1F] mb-1.5">Kata Sandi Baru</label>
            <input type="password" id="password" name="password" required minlength="8" autofocus placeholder="Minimal 8 karakter" class="w-full px-4 py-3 bg-white border @error('password') border-red-500 @else border-[#E2E8F0] @enderror rounded-xl text-sm text-[#1F1F1F] placeholder-[#9CA3AF] focus:outline-none focus:border-[#004ADA] focus:ring-2 focus:ring-blue-500/20 transition-all">
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-[#1F1F1F] mb-1.5">Konfirmasi Kata Sandi</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Masukkan ulang kata sandi" class="w-full px-4 py-3 bg-white border border-[#E2E8F0] rounded-xl text-sm text-[#1F1F1F] placeholder-[#9CA3AF] focus:outline-none focus:border-[#004ADA] focus:ring-2 focus:ring-blue-500/20 transition-all">
        </div>

        <button type="submit" class="w-full py-3.5 px-4 bg-[#FEA515] hover:bg-[#EE9401] active:scale-[0.99] text-white font-semibold text-sm sm:text-base rounded-xl transition-all duration-200 shadow-md shadow-orange-500/25 mt-2">
            Simpan Kata Sandi
        </button>
    </form>
@endsection
