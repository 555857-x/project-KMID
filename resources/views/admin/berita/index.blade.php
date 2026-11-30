@extends('layouts.admin')
@section('show_content_management', true)

@section('title', 'Admin KMID - Berita')
@section('topbar_breadcrumb', 'Admin KMID / Berita')

@section('footer_left', 'KMID UGM · Pengelolaan konten')
@section('footer_right', 'Data berita')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
                <span>Admin</span><span>/</span><span>Pengelolaan konten</span><span>/</span>
                <span class="text-[#1F1F1F] font-medium">Berita</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Berita</h1>
            <p class="text-xs sm:text-sm text-[#707070] mt-1">Satu berita bisa tampil di beberapa halaman sesuai kategorinya.</p>
        </div>
        <div>
            <a href="{{ route('admin.berita.create') }}" class="inline-flex items-center justify-center bg-[#004ADA] hover:bg-[#003bb0] text-white font-medium text-xs sm:text-sm px-5 py-2.5 rounded-xl shadow-[0_4px_14px_rgba(0,74,218,0.25)] transition-all duration-200">
                + Tambah Berita
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-xs sm:text-sm flex items-center justify-between">
            <span class="font-medium">{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 text-sm font-bold ml-4">&times;</button>
        </div>
    @endif

    <!-- Panduan kategori -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        @foreach (\App\Models\Berita::KATEGORI as $key => $label)
            <div class="bg-white rounded-2xl border border-gray-100 px-4 py-3.5">
                <p class="text-xs font-bold text-[#004ADA] uppercase tracking-wider">{{ $label }}</p>
                <p class="text-[11px] text-[#707070] mt-1 leading-relaxed">Tampil di: {{ \App\Models\Berita::TAMPIL_DI[$key] }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-8 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90">
        <div class="mb-6">
            <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Daftar berita</h2>
            <p class="text-xs text-[#707070] mt-0.5">{{ $stats['total'] }} berita · {{ $stats['published'] }} dipublikasikan · {{ $stats['draft'] }} draf</p>
        </div>

        <form method="GET" action="{{ route('admin.berita.index') }}" class="flex flex-col md:flex-row gap-3 mb-6">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari judul berita..." class="flex-1 max-w-lg px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            <select name="kategori" onchange="this.form.submit()" class="bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-[#707070] focus:outline-none focus:border-[#004ADA]">
                <option value="">Semua kategori</option>
                @foreach (\App\Models\Berita::KATEGORI as $key => $label)
                    <option value="{{ $key }}" @selected($kategori === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" class="bg-white border border-gray-200 rounded-xl px-4 py-2.5 text-xs sm:text-sm text-[#707070] focus:outline-none focus:border-[#004ADA]">
                <option value="">Semua status</option>
                <option value="Dipublikasikan" @selected($status === 'Dipublikasikan')>Dipublikasikan</option>
                <option value="Draf" @selected($status === 'Draf')>Draf</option>
            </select>
        </form>

        <div class="overflow-x-auto -mx-6 sm:mx-0">
            <table class="w-full text-left text-xs sm:text-sm min-w-[760px]">
                <thead>
                    <tr class="text-[11px] uppercase tracking-wider text-[#8E8E93] border-b border-gray-100">
                        <th class="py-3 px-3 font-semibold">Berita</th>
                        <th class="py-3 px-3 font-semibold">Kategori</th>
                        <th class="py-3 px-3 font-semibold">Keyword</th>
                        <th class="py-3 px-3 font-semibold">Tanggal</th>
                        <th class="py-3 px-3 font-semibold">Status</th>
                        <th class="py-3 px-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($beritas as $b)
                        <tr class="align-middle">
                            <td class="py-3.5 px-3">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $b->cover_url }}" alt="" class="w-16 h-11 rounded-lg object-cover bg-gray-100 shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-[#1F1F1F] line-clamp-1">
                                            @if ($b->is_featured)<span title="Tampil di carousel" class="text-[#FEA515]">★</span>@endif
                                            {{ $b->judul }}
                                        </p>
                                        <p class="text-[11px] text-[#8E8E93] line-clamp-1">{{ $b->label ?: '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3"><span class="bg-[#EBF2FE] text-[#004ADA] text-[11px] font-semibold px-2 py-1 rounded-md">{{ $b->kategori_label }}</span></td>
                            <td class="py-3.5 px-3 text-[11px] text-[#707070]">{{ implode(', ', $b->tags ?? []) ?: '—' }}</td>
                            <td class="py-3.5 px-3 text-[#707070] whitespace-nowrap">{{ $b->published_at ? $b->tanggal : '—' }}</td>
                            <td class="py-3.5 px-3">
                                @if ($b->status === 'Dipublikasikan')
                                    <span class="bg-emerald-50 text-emerald-700 text-[11px] font-semibold px-2 py-1 rounded-md">Dipublikasikan</span>
                                @else
                                    <span class="bg-gray-100 text-gray-600 text-[11px] font-semibold px-2 py-1 rounded-md">Draf</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($b->status === 'Dipublikasikan')
                                        <a href="{{ route('berita.show', $b) }}" target="_blank" class="text-[#707070] hover:text-[#004ADA] font-medium px-2 py-1">Lihat</a>
                                    @endif
                                    <a href="{{ route('admin.berita.edit', $b) }}" class="text-[#004ADA] font-semibold px-2 py-1 hover:underline">Edit</a>
                                    <form action="{{ route('admin.berita.destroy', $b) }}" method="POST" onsubmit="return confirm('Hapus berita ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 font-semibold px-2 py-1 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-[#8E8E93]">Belum ada berita.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $beritas->links() }}</div>
    </div>
</div>
@endsection
