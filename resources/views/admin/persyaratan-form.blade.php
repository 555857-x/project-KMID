@extends('layouts.admin')
@section('show_content_management', true)

@php
    $isEdit = $persyaratan->exists;
@endphp

@section('title', 'Admin KMID - ' . ($isEdit ? 'Edit' : 'Tambah') . ' Persyaratan')
@section('topbar_breadcrumb', 'Admin KMID / Persyaratan & Guidebook')

@section('content')
<div class="space-y-6 max-w-4xl">
    <!-- Breadcrumb & Page Heading -->
    <div>
        <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
            <span>Admin</span>
            <span>/</span>
            <span>Pengelolaan konten</span>
            <span>/</span>
            <a href="{{ route('admin.persyaratan-guidebook') }}" class="hover:underline">Persyaratan &amp; Guidebook</a>
            <span>/</span>
            <span class="text-[#1F1F1F] font-medium">{{ $isEdit ? 'Edit' : 'Tambah' }} Persyaratan</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">{{ $isEdit ? 'Edit' : 'Tambah' }} Persyaratan Divisi</h1>
        <p class="text-xs sm:text-sm text-[#707070] mt-1">Atur ringkasan syarat dan detail kualifikasi tiap divisi, lalu simpan sebagai draf atau publikasikan.</p>
    </div>

    @if($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl text-xs sm:text-sm" role="alert">
            <p class="font-bold mb-1">Periksa isian formulir:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Card -->
    <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-8 lg:p-10 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90">
        <div class="mb-8 pb-5 border-b border-gray-100">
            <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Persyaratan &amp; kualifikasi divisi</h2>
            <p class="text-xs text-[#707070] mt-0.5">Kolom bertanda * wajib diisi</p>
        </div>

        <form action="{{ $isEdit ? route('admin.persyaratan-guidebook.update', $persyaratan) : route('admin.persyaratan-guidebook.store') }}" method="POST" class="space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Divisi -->
            <div>
                <label for="division" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Nama divisi <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="division"
                       name="division"
                       list="persyaratan-division-list"
                       value="{{ old('division', $persyaratan->division) }}"
                       required
                       maxlength="100"
                       placeholder="Contoh: Media Creative"
                       class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                <datalist id="persyaratan-division-list">
                    @foreach($divisions as $divOption)
                        <option value="{{ $divOption }}">
                    @endforeach
                </datalist>
            </div>

            <!-- 2. Ringkasan Persyaratan -->
            <div>
                <label for="summary" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Ringkasan persyaratan <span class="text-red-500">*</span>
                </label>
                <textarea id="summary"
                          name="summary"
                          rows="3"
                          required
                          placeholder="Contoh: Figma, Design Thinking, kolaborasi & portofolio"
                          class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors leading-relaxed">{{ old('summary', $persyaratan->summary) }}</textarea>
            </div>

            <!-- 3. Rincian Tambahan -->
            <div>
                <label for="details" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Rincian tambahan
                </label>
                <textarea id="details"
                          name="details"
                          rows="4"
                          placeholder="Tambahkan ketentuan portofolio, dokumen, atau kualifikasi khusus divisi (opsional)..."
                          class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors leading-relaxed">{{ old('details', $persyaratan->details) }}</textarea>
            </div>

            <!-- Action Buttons Footer -->
            <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <a href="{{ route('admin.persyaratan-guidebook') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors text-center">
                    Batal
                </a>

                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <button type="submit" name="status" value="Draf" class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm font-medium text-[#1F1F1F] bg-white hover:bg-gray-50 transition-colors cursor-pointer">
                        Simpan Draf
                    </button>
                    <button type="submit" name="status" value="Dipublikasikan" class="flex-1 sm:flex-none px-6 py-2.5 rounded-xl bg-[#004ADA] hover:bg-[#003bb0] text-xs sm:text-sm font-medium text-white shadow-[0_4px_14px_rgba(0,74,218,0.25)] transition-all cursor-pointer">
                        {{ $isEdit ? 'Publikasikan Perubahan' : 'Publikasikan Persyaratan' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
