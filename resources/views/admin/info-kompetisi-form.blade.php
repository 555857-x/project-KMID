@extends('layouts.admin')
@section('show_content_management', true)

@php
    $isEdit = $infoKompetisi->exists;
@endphp

@section('title', 'Admin KMID - ' . ($isEdit ? 'Edit' : 'Tambah') . ' Info Kompetisi')
@section('topbar_breadcrumb', 'Admin KMID / Info Kompetisi Nasional')

@section('content')
<div class="space-y-6 max-w-4xl">
    <!-- Breadcrumb & Page Heading -->
    <div>
        <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
            <span>Admin</span>
            <span>/</span>
            <span>Pengelolaan konten</span>
            <span>/</span>
            <a href="{{ route('admin.info-kompetisi') }}" class="hover:underline">Info Kompetisi Nasional</a>
            <span>/</span>
            <span class="text-[#1F1F1F] font-medium">{{ $isEdit ? 'Edit' : 'Tambah' }} Info</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">{{ $isEdit ? 'Edit' : 'Tambah' }} Info Kompetisi Nasional</h1>
        <p class="text-xs sm:text-sm text-[#707070] mt-1">Lengkapi detail lomba, tenggat, dan tautan resmi, lalu simpan sebagai draf atau publikasikan.</p>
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
            <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Detail kompetisi &amp; pendaftaran</h2>
            <p class="text-xs text-[#707070] mt-0.5">Kolom bertanda * wajib diisi</p>
        </div>

        <form action="{{ $isEdit ? route('admin.info-kompetisi.update', $infoKompetisi) : route('admin.info-kompetisi.store') }}" method="POST" class="space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Nama Kompetisi -->
            <div>
                <label for="title" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Nama kompetisi <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title', $infoKompetisi->title) }}"
                       required
                       maxlength="255"
                       placeholder="Contoh: LIDM Puspresnas 2025"
                       class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
            </div>

            <!-- 2. Deskripsi Kompetisi -->
            <div>
                <label for="description" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Deskripsi kompetisi <span class="text-red-500">*</span>
                </label>
                <textarea id="description"
                          name="description"
                          rows="4"
                          required
                          placeholder="Jelaskan kategori lomba, persyaratan peserta, atau alur pendaftaran internal..."
                          class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors leading-relaxed">{{ old('description', $infoKompetisi->description) }}</textarea>
            </div>

            <!-- 3. Two-Column: Penyelenggara & Tahun -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div>
                    <label for="organizer" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Penyelenggara <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="organizer"
                           name="organizer"
                           value="{{ old('organizer', $infoKompetisi->organizer) }}"
                           required
                           maxlength="150"
                           placeholder="Contoh: Puspresnas"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>

                <div>
                    <label for="year" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Tahun <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           id="year"
                           name="year"
                           value="{{ old('year', $infoKompetisi->year ?? now()->year) }}"
                           required
                           min="2000"
                           max="2100"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>
            </div>

            <!-- 4. Two-Column: Tenggat & Catatan Tenggat -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div>
                    <label for="deadline" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Tenggat pendaftaran <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="deadline"
                           name="deadline"
                           value="{{ old('deadline', $infoKompetisi->deadline) }}"
                           required
                           maxlength="100"
                           placeholder="Contoh: 15 Maret 2025"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>

                <div>
                    <label for="notes" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Catatan tenggat
                    </label>
                    <input type="text"
                           id="notes"
                           name="notes"
                           value="{{ old('notes', $infoKompetisi->notes) }}"
                           maxlength="150"
                           placeholder="Contoh: Pengumpulan internal UGM"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>
            </div>

            <!-- 5. Two-Column: Tautan Resmi & Label Tautan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div>
                    <label for="link" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Tautan resmi
                    </label>
                    <input type="url"
                           id="link"
                           name="link"
                           value="{{ old('link', $infoKompetisi->link) }}"
                           maxlength="255"
                           placeholder="https://..."
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>

                <div>
                    <label for="link_label" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Label tautan
                    </label>
                    <input type="text"
                           id="link_label"
                           name="link_label"
                           value="{{ old('link_label', $infoKompetisi->link_label) }}"
                           maxlength="150"
                           placeholder="Contoh: Website Resmi Puspresnas"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>
            </div>

            <p class="text-[11px] text-[#8E8E93]">
                Info kompetisi yang dipublikasikan akan tampil pada halaman Information.
            </p>

            <!-- Action Buttons Footer -->
            <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <a href="{{ route('admin.info-kompetisi') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors text-center">
                    Batal
                </a>

                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <button type="submit" name="status" value="Draf" class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm font-medium text-[#1F1F1F] bg-white hover:bg-gray-50 transition-colors cursor-pointer">
                        Simpan Draf
                    </button>
                    <button type="submit" name="status" value="Dipublikasikan" class="flex-1 sm:flex-none px-6 py-2.5 rounded-xl bg-[#004ADA] hover:bg-[#003bb0] text-xs sm:text-sm font-medium text-white shadow-[0_4px_14px_rgba(0,74,218,0.25)] transition-all cursor-pointer">
                        {{ $isEdit ? 'Publikasikan Perubahan' : 'Publikasikan Info' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
