@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')
@section('eyebrow', 'Lupa Kata Sandi')
@section('heading')
    Atur ulang<br>kata sandi <span class="text-[#FEA515]">KMID.</span>
@endsection
@section('description', 'Masukkan email akunmu. Kami kirim kode OTP untuk memastikan itu benar-benar kamu.')

@section('card')
    <h2 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Lupa Kata Sandi</h2>
    <p class="text-xs sm:text-sm text-[#707070] mt-1.5 mb-6 font-normal">Masukkan email yang terdaftar di akun KMID kamu.</p>

    <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-[#1F1F1F] mb-1.5">Email</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#9CA3AF]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@mail.ugm.ac.id" class="w-full pl-11 pr-4 py-3 bg-white border @error('email') border-red-500 @else border-[#E2E8F0] @enderror rounded-xl text-sm text-[#1F1F1F] placeholder-[#9CA3AF] focus:outline-none focus:border-[#004ADA] focus:ring-2 focus:ring-blue-500/20 transition-all">
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 px-4 bg-[#FEA515] hover:bg-[#EE9401] active:scale-[0.99] text-white font-semibold text-sm sm:text-base rounded-xl transition-all duration-200 shadow-md shadow-orange-500/25 mt-2">
            Kirim Kode OTP
        </button>
    </form>

    <div class="mt-8 text-center text-xs sm:text-sm text-[#1F1F1F]">
        Ingat kata sandimu? <a href="{{ route('login') }}" class="font-semibold text-[#004ADA] hover:text-[#003FBA] hover:underline">Masuk</a>
    </div>
@endsection
