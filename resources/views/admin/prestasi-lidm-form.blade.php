@extends('layouts.admin')
@section('show_content_management', true)

@php
    $isEdit = $prestasi->exists;
@endphp

@section('title', 'Admin KMID - ' . ($isEdit ? 'Edit' : 'Tambah') . ' Prestasi LIDM')
@section('topbar_breadcrumb', 'Admin KMID / Prestasi LIDM')

@section('content')
<div class="space-y-6 max-w-4xl">
    <!-- Breadcrumb & Page Heading -->
    <div>
        <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
            <span>Admin</span>
            <span>/</span>
            <span>Pengelolaan konten</span>
            <span>/</span>
            <a href="{{ route('admin.prestasi-lidm') }}" class="hover:underline">Prestasi LIDM</a>
            <span>/</span>
            <span class="text-[#1F1F1F] font-medium">{{ $isEdit ? 'Edit' : 'Tambah' }} Prestasi</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">{{ $isEdit ? 'Edit' : 'Tambah' }} Prestasi LIDM</h1>
        <p class="text-xs sm:text-sm text-[#707070] mt-1">Lengkapi data karya, medali, divisi, dan tim, lalu simpan sebagai draf atau publikasikan.</p>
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
            <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Informasi prestasi &amp; karya</h2>
            <p class="text-xs text-[#707070] mt-0.5">Kolom bertanda * wajib diisi</p>
        </div>

        <form action="{{ $isEdit ? route('admin.prestasi-lidm.update', $prestasi) : route('admin.prestasi-lidm.store') }}" method="POST" class="space-y-6">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Judul Karya -->
            <div>
                <label for="title" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Judul karya <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title', $prestasi->title) }}"
                       required
                       maxlength="255"
                       placeholder="Contoh: EduQuest Interactive"
                       class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
            </div>

            <!-- 2. Deskripsi Karya -->
            <div>
                <label for="description" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Deskripsi singkat karya <span class="text-red-500">*</span>
                </label>
                <textarea id="description"
                          name="description"
                          rows="4"
                          required
                          placeholder="Jelaskan inovasi karya, manfaat, dan pencapaiannya..."
                          class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors leading-relaxed">{{ old('description', $prestasi->description) }}</textarea>
            </div>

            <!-- 3. Two-Column: Medali & Tahun -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div>
                    <label for="medal" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Medali / penghargaan <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="medal"
                           name="medal"
                           value="{{ old('medal', $prestasi->medal) }}"
                           required
                           maxlength="50"
                           placeholder="Contoh: EMAS / PERAK / FINALIS"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>

                <div>
                    <label for="year" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Tahun <span class="text-red-500">*</span>
                    </label>
                    <input type="number"
                           id="year"
                           name="year"
                           value="{{ old('year', $prestasi->year ?? now()->year) }}"
                           required
                           min="2000"
                           max="2100"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>
            </div>

            <!-- 4. Divisi -->
            <div>
                <label for="division" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Divisi LIDM / KMID <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="division"
                       name="division"
                       list="prestasi-division-list"
                       value="{{ old('division', $prestasi->division) }}"
                       required
                       maxlength="150"
                       placeholder="Contoh: Inovasi Pembelajaran Digital"
                       class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                <datalist id="prestasi-division-list">
                    <option value="Inovasi Teknologi Digital Pendidikan (ITDP)">
                    <option value="Inovasi Pembelajaran Digital (IPD)">
                    <option value="Desain Pengalaman Pengguna (UI/UX)">
                    <option value="Video Edukasi Kreatif">
                    <option value="Microteaching Digital">
                    <option value="Poster Digital">
                    @foreach($divisions as $divOption)
                        <option value="{{ $divOption }}">
                    @endforeach
                </datalist>
            </div>

            <!-- 5. Two-Column: Nama Tim & Dosen Pembimbing -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div>
                    <label for="team_name" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Nama tim
                    </label>
                    <input type="text"
                           id="team_name"
                           name="team_name"
                           value="{{ old('team_name', $prestasi->team_name) }}"
                           maxlength="150"
                           placeholder="Contoh: Tim EduQuest"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>

                <div>
                    <label for="supervisor" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                        Dosen pembimbing
                    </label>
                    <input type="text"
                           id="supervisor"
                           name="supervisor"
                           value="{{ old('supervisor', $prestasi->supervisor) }}"
                           maxlength="150"
                           placeholder="Nama pembimbing (opsional)"
                           class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>
            </div>

            <!-- 6. Anggota Tim -->
            <div>
                <label for="team_members" class="block text-xs sm:text-sm font-semibold text-[#1F1F1F] mb-2">
                    Anggota tim
                </label>
                <input type="text"
                       id="team_members"
                       name="team_members"
                       value="{{ old('team_members', $prestasi->team_members) }}"
                       placeholder="Contoh: Budi, Sinta, Raka"
                       class="w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                <p class="text-[11px] text-[#8E8E93] mt-2">
                    Data yang dipublikasikan akan langsung tampil pada bagian Prestasi LIDM di halaman Impact.
                </p>
            </div>

            <!-- Action Buttons Footer -->
            <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <a href="{{ route('admin.prestasi-lidm') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors text-center">
                    Batal
                </a>

                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <button type="submit" name="status" value="Draf" class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl border border-gray-200 text-xs sm:text-sm font-medium text-[#1F1F1F] bg-white hover:bg-gray-50 transition-colors cursor-pointer">
                        Simpan Draf
                    </button>
                    <button type="submit" name="status" value="Dipublikasikan" class="flex-1 sm:flex-none px-6 py-2.5 rounded-xl bg-[#004ADA] hover:bg-[#003bb0] text-xs sm:text-sm font-medium text-white shadow-[0_4px_14px_rgba(0,74,218,0.25)] transition-all cursor-pointer">
                        {{ $isEdit ? 'Publikasikan Perubahan' : 'Publikasikan Prestasi' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
