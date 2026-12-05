{{-- Tombol CTA Tambah yang konsisten di seluruh dashboard admin --}}
@php
    $variant = $variant ?? 'primary';
    $size = $size ?? 'md';
    $tag = isset($href) ? 'a' : 'button';

    $variantClasses = $variant === 'amber'
        ? 'bg-amber-500 hover:bg-amber-600 shadow-[0_4px_14px_rgba(245,158,11,0.25)] hover:shadow-[0_6px_18px_rgba(245,158,11,0.32)]'
        : 'bg-[#004ADA] hover:bg-[#003bb0] shadow-[0_4px_14px_rgba(0,74,218,0.25)] hover:shadow-[0_6px_18px_rgba(0,74,218,0.32)]';

    $sizeClasses = $size === 'sm'
        ? 'text-xs px-4 py-2 gap-1.5'
        : 'text-xs sm:text-sm px-4 sm:px-5 py-2.5 gap-2';

    $iconClasses = $size === 'sm' ? 'w-3.5 h-3.5' : 'w-4 h-4';
@endphp

<{{ $tag }}
    @if(isset($href)) href="{{ $href }}" @else type="{{ $type ?? 'button' }}" @endif
    @if(isset($id)) id="{{ $id }}" @endif
    @if(isset($onclick)) onclick="{{ $onclick }}" @endif
    class="inline-flex items-center justify-center text-white font-semibold rounded-xl active:scale-[0.98] transition-all duration-200 cursor-pointer {{ $variantClasses }} {{ $sizeClasses }}"
>
    <svg class="{{ $iconClasses }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 5v14m7-7H5"/>
    </svg>
    <span>{{ $label }}</span>
</{{ $tag }}>
