{{-- Dua input tahun periode kepengurusan: Periode [2025] / [2026] -> "Periode 2025/2026" --}}
@php
    $startValue = old('period_start', $defaultStart ?? '');
    $endValue = old('period_end', $defaultEnd ?? '');
    $hasError = $errors->hasAny(['period_start', 'period_end', 'period']);
@endphp

<div>
    <label for="period_start" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
        Periode kepengurusan <span class="text-red-500">*</span>
    </label>
    <div class="flex items-center gap-2">
        <span class="px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm font-medium text-[#707070] shrink-0 select-none">
            Periode
        </span>
        <div class="flex-1">
            <input type="number"
                   id="period_start"
                   name="period_start"
                   value="{{ $startValue }}"
                   min="2000"
                   max="2100"
                   placeholder="2025"
                   required
                   class="w-full px-4 py-2.5 bg-white border {{ $errors->has('period_start') || $hasError ? 'border-red-400' : 'border-gray-200' }} rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
        </div>
        <span class="text-sm font-semibold text-[#707070] shrink-0">/</span>
        <div class="flex-1">
            <input type="number"
                   id="period_end"
                   name="period_end"
                   value="{{ $endValue }}"
                   min="2000"
                   max="2100"
                   placeholder="2026"
                   required
                   class="w-full px-4 py-2.5 bg-white border {{ $errors->has('period_end') || $hasError ? 'border-red-400' : 'border-gray-200' }} rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
        </div>
    </div>
    <p class="text-[11px] text-[#8E8E93] mt-1.5">
        Contoh hasil tersimpan: <span class="font-medium text-[#707070]">Periode 2025/2026</span>.
    </p>
    @error('period_start')
        <p class="text-[11px] text-red-500 mt-1">{{ $message }}</p>
    @enderror
    @error('period_end')
        <p class="text-[11px] text-red-500 mt-1">{{ $message }}</p>
    @enderror
    @error('period')
        <p class="text-[11px] text-red-500 mt-1">{{ $message }}</p>
    @enderror
</div>
