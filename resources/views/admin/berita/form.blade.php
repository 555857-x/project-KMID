@extends('layouts.admin')
@section('show_content_management', true)

@section('title', 'Admin KMID - '.($berita->exists ? 'Edit' : 'Tambah').' Berita')
@section('topbar_breadcrumb', 'Admin KMID / Berita / '.($berita->exists ? 'Edit' : 'Tambah'))

@section('footer_left', 'KMID UGM · Pengelolaan konten')
@section('footer_right', 'Data berita')


@section('content')
@php
    $isEdit = $berita->exists;
    $input = 'w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]';
    $labelCls = 'block text-xs font-semibold text-[#1F1F1F] mb-1.5';
    $hint = 'text-[11px] text-[#8E8E93] mt-1';
@endphp
<div class="space-y-6 max-w-5xl">
    <div>
        <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
            <span>Admin</span><span>/</span><span>Pengelolaan konten</span><span>/</span>
            <a href="{{ route('admin.berita.index') }}" class="hover:underline">Berita</a><span>/</span>
            <span class="text-[#1F1F1F] font-medium">{{ $isEdit ? 'Edit' : 'Tambah' }} Berita</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">{{ $isEdit ? 'Edit' : 'Tambah' }} Berita</h1>
    </div>

    <a href="{{ route('admin.berita.index') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#004ADA] hover:underline">&larr; Kembali ke daftar berita</a>

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-xs sm:text-sm">
            <p class="font-semibold">Mohon periksa formulir berikut:</p>
            <ul class="list-disc list-inside mt-1 space-y-0.5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $isEdit ? route('admin.berita.update', $berita) : route('admin.berita.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <!-- Kolom utama -->
        <div class="lg:col-span-2 bg-white rounded-[24px] p-6 sm:p-8 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90 space-y-5">
            <div>
                <label for="judul" class="{{ $labelCls }}">Judul <span class="text-red-500">*</span></label>
                <input id="judul" name="judul" value="{{ old('judul', $berita->judul) }}" required maxlength="200" class="{{ $input }}" placeholder="Contoh: EduQuest Interactive Raih Medali Emas LIDM 2024">
            </div>
            <div>
                <label for="ringkasan" class="{{ $labelCls }}">Ringkasan <span class="text-red-500">*</span></label>
                <textarea id="ringkasan" name="ringkasan" rows="2" required maxlength="300" class="{{ $input }}" placeholder="1–2 kalimat. Tampil di kartu, carousel, dan galeri.">{{ old('ringkasan', $berita->ringkasan) }}</textarea>
            </div>
            <div>
                <label for="isi" class="{{ $labelCls }}">Isi berita <span class="text-red-500">*</span></label>
                <textarea id="isi" name="isi" rows="14" required class="{{ $input }} leading-relaxed" placeholder="Pisahkan paragraf dengan satu baris kosong.">{{ old('isi', $berita->isi) }}</textarea>
                <p class="{{ $hint }}">Pisahkan paragraf dengan satu baris kosong.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="label" class="{{ $labelCls }}">Label badge</label>
                    <input id="label" name="label" value="{{ old('label', $berita->label) }}" maxlength="60" class="{{ $input }}" placeholder="Emas • LIDM 2024 / Design Sprint">
                    <p class="{{ $hint }}">Teks badge di kartu. Kosong = nama kategori.</p>
                </div>
                <div>
                    <label for="lokasi" class="{{ $labelCls }}">Lokasi / penyelenggara</label>
                    <input id="lokasi" name="lokasi" value="{{ old('lokasi', $berita->lokasi) }}" maxlength="120" class="{{ $input }}" placeholder="Gelanggang UGM / Puspresnas">
                </div>
            </div>
            <div>
                <label for="tags" class="{{ $labelCls }}">Keyword (tag)</label>
                <input id="tags" name="tags" value="{{ old('tags', implode(', ', $berita->tags ?? [])) }}" class="{{ $input }}" placeholder="LIDM 2024, Emas, EduQuest">
                <p class="{{ $hint }}">Pisahkan dengan koma, maksimal {{ \App\Models\Berita::MAX_TAGS }}. Pengunjung bisa klik keyword untuk melihat berita lain dengan keyword sama.</p>
            </div>
        </div>

        <!-- Kolom samping -->
        <div class="space-y-6">
            <div class="bg-white rounded-[24px] p-6 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90 space-y-5">
                <div>
                    <label class="{{ $labelCls }}">Kategori <span class="text-red-500">*</span></label>
                    <div class="space-y-2">
                        @foreach (\App\Models\Berita::KATEGORI as $key => $label)
                            <label class="flex items-start gap-3 p-3 rounded-xl border border-gray-200 cursor-pointer has-[:checked]:border-[#004ADA] has-[:checked]:bg-[#F4F7FF]">
                                <input type="radio" name="kategori" value="{{ $key }}" class="mt-0.5 accent-[#004ADA]" @checked(old('kategori', $berita->kategori) === $key) required>
                                <span>
                                    <span class="block text-xs sm:text-sm font-semibold text-[#1F1F1F]">{{ $label }}</span>
                                    <span class="block text-[11px] text-[#8E8E93] leading-relaxed">Tampil di: {{ \App\Models\Berita::TAMPIL_DI[$key] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="status" class="{{ $labelCls }}">Status <span class="text-red-500">*</span></label>
                    <select id="status" name="status" class="{{ $input }}">
                        <option value="Draf" @selected(old('status', $berita->status) === 'Draf')>Draf</option>
                        <option value="Dipublikasikan" @selected(old('status', $berita->status) === 'Dipublikasikan')>Dipublikasikan</option>
                    </select>
                </div>
                <div>
                    <label for="published_at" class="{{ $labelCls }}">Tanggal tayang</label>
                    <input type="datetime-local" id="published_at" name="published_at" value="{{ old('published_at', $berita->published_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
                    <p class="{{ $hint }}">Tanggal di masa depan = tayang otomatis pada waktunya.</p>
                </div>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1" class="w-4 h-4 accent-[#FEA515]" @checked(old('is_featured', $berita->is_featured))>
                    <span class="text-xs sm:text-sm text-[#1F1F1F]"><span class="font-semibold">Sematkan di carousel</span> halaman Information</span>
                </label>
            </div>

            <div class="bg-white rounded-[24px] p-6 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90 space-y-3">
                <label for="cover" class="{{ $labelCls }}">Foto cover</label>
                @if ($isEdit && $berita->cover)
                    <img src="{{ $berita->cover_url }}" alt="" class="w-full aspect-[16/10] object-cover rounded-xl">
                    <label class="flex items-center gap-2 text-[11px] text-[#707070]"><input type="checkbox" name="hapus_cover" value="1"> Hapus foto ini</label>
                @endif
                <input type="file" id="cover" name="cover" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-[#707070] file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-[#EBF2FE] file:text-[#004ADA] file:font-semibold">
                <p class="{{ $hint }}">JPG, PNG, atau WEBP, maks 5 MB. Rasio 16:10 paling pas.</p>
            </div>

            <button type="submit" class="w-full bg-[#004ADA] hover:bg-[#003bb0] text-white font-semibold text-sm px-5 py-3 rounded-xl shadow-[0_4px_14px_rgba(0,74,218,0.25)]">
                {{ $isEdit ? 'Simpan perubahan' : 'Simpan berita' }}
            </button>
        </div>
    </form>
</div>
@endsection
