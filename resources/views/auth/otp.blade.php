@extends('layouts.auth')

@php($isReset = $purpose === 'reset')

@section('title', 'Verifikasi OTP')
@section('eyebrow', $isReset ? 'Lupa Kata Sandi' : 'Daftar KMID')
@section('heading')
    Satu langkah lagi<br>ke <span class="text-[#FEA515]">KMID.</span>
@endsection
@section('description', $isReset
    ? 'Verifikasi emailmu lalu buat kata sandi baru untuk akun KMID.'
    : 'Verifikasi akunmu dan lanjutkan perjalanan inovasi digital bersama KMID.')

@section('card')
    <h2 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Verifikasi OTP</h2>
    <p class="text-xs sm:text-sm text-[#707070] mt-1.5 mb-6 font-normal leading-relaxed">
        Masukkan kode 6 angka yang dikirim ke email<br>
        <span class="text-[#1F1F1F] font-medium">{{ $maskedEmail }}</span>
    </p>

    <form action="{{ $verifyRoute }}" method="POST" id="otp-form">
        @csrf
        <input type="hidden" name="code" id="otp-code">

        <label class="block text-sm font-medium text-[#1F1F1F] mb-2.5" for="otp-0">Kode OTP</label>
        <div class="grid grid-cols-6 gap-2 sm:gap-3" id="otp-boxes">
            @for ($i = 0; $i < 6; $i++)
                <input
                    type="text"
                    id="otp-{{ $i }}"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="1"
                    autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                    aria-label="Angka OTP ke-{{ $i + 1 }}"
                    placeholder="–"
                    @if ($i === 0) autofocus @endif
                    class="otp-box w-full aspect-[84/80] text-center text-xl sm:text-2xl font-semibold text-[#1F1F1F] placeholder-[#C4C4C4] bg-white border rounded-xl focus:outline-none focus:border-[#004ADA] focus:ring-2 focus:ring-blue-500/20 transition-all @error('code') border-red-400 @else border-[#E2E8F0] @enderror">
            @endfor
        </div>
        <p class="text-xs text-[#707070] mt-3">Kode berlaku selama {{ $minutes }} menit. Jangan bagikan kode ini.</p>

        <button type="submit" id="otp-submit" class="w-full py-3.5 px-4 bg-[#EE9401] hover:bg-[#D98600] active:scale-[0.99] text-white font-semibold text-sm sm:text-base rounded-xl transition-all duration-200 shadow-md shadow-orange-500/25 mt-6 disabled:opacity-60 disabled:cursor-not-allowed">
            Verifikasi
        </button>
    </form>

    <div class="h-px bg-[#E2E8F0] my-6"></div>

    <div class="text-center space-y-3">
        <form action="{{ $resendRoute }}" method="POST" class="text-xs sm:text-sm text-[#5A5A5A]">
            @csrf
            Belum menerima kode?
            <button type="submit" id="resend-btn" data-wait="{{ $resendWait }}" class="font-semibold text-[#004ADA] hover:text-[#003FBA] hover:underline disabled:text-[#9CA3AF] disabled:no-underline disabled:cursor-not-allowed">
                Kirim ulang kode
            </button>
        </form>
        <a href="{{ route('login') }}" class="inline-block text-xs sm:text-sm text-[#004ADA] hover:text-[#003FBA] hover:underline">Kembali ke login</a>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const boxes = Array.from(document.querySelectorAll('.otp-box'));
        const hidden = document.getElementById('otp-code');
        const form = document.getElementById('otp-form');

        const sync = () => { hidden.value = boxes.map(b => b.value).join(''); };

        const fillFrom = (start, text) => {
            const digits = text.replace(/\D/g, '').slice(0, boxes.length - start).split('');
            digits.forEach((d, i) => { boxes[start + i].value = d; });
            sync();
            const next = Math.min(start + digits.length, boxes.length - 1);
            boxes[next].focus();
            if (hidden.value.length === boxes.length) form.requestSubmit();
        };

        boxes.forEach((box, i) => {
            box.addEventListener('input', () => {
                const v = box.value.replace(/\D/g, '');
                if (v.length > 1) { fillFrom(i, v); return; }
                box.value = v;
                sync();
                if (v && i < boxes.length - 1) boxes[i + 1].focus();
                if (hidden.value.length === boxes.length) form.requestSubmit();
            });
            box.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !box.value && i > 0) { boxes[i - 1].focus(); boxes[i - 1].value = ''; sync(); }
                if (e.key === 'ArrowLeft' && i > 0) boxes[i - 1].focus();
                if (e.key === 'ArrowRight' && i < boxes.length - 1) boxes[i + 1].focus();
            });
            box.addEventListener('paste', (e) => {
                e.preventDefault();
                fillFrom(i, (e.clipboardData || window.clipboardData).getData('text'));
            });
        });

        form.addEventListener('submit', (e) => {
            sync();
            if (hidden.value.length !== boxes.length) { e.preventDefault(); boxes.find(b => !b.value)?.focus(); }
        });

        // Hitung mundur kirim ulang
        const resend = document.getElementById('resend-btn');
        let wait = parseInt(resend.dataset.wait || '0', 10);
        const label = 'Kirim ulang kode';
        const tick = () => {
            if (wait > 0) {
                resend.disabled = true;
                resend.textContent = `${label} (${wait}s)`;
                wait--;
                setTimeout(tick, 1000);
            } else {
                resend.disabled = false;
                resend.textContent = label;
            }
        };
        tick();
    });
</script>
@endpush
