@extends('layouts.admin')
@section('show_content_management', true)

@section('title', 'Admin KMID - Prestasi LIDM')
@section('topbar_breadcrumb', 'Admin KMID / Prestasi LIDM')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Page Heading Row -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
                <span>Admin</span>
                <span>/</span>
                <span>Pengelolaan konten</span>
                <span>/</span>
                <span class="text-[#1F1F1F] font-medium">Prestasi LIDM</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Prestasi LIDM</h1>
            <p class="text-xs sm:text-sm text-[#707070] mt-1">Kelola karya, medali, divisi, dan tim untuk dokumentasi pencapaian LIDM.</p>
        </div>

        <div>
            @include('partials.admin-add-button', [
                'href' => route('admin.prestasi-lidm.create'),
                'label' => 'Tambah Prestasi',
            ])
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between text-xs sm:text-sm" role="status">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="font-semibold">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 text-sm font-bold ml-4 cursor-pointer">&times;</button>
        </div>
    @endif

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

    <!-- Main Table Card -->
    <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-8 lg:p-10 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90">
        <div class="mb-6">
            <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Daftar prestasi</h2>
            <p class="text-xs text-[#707070] mt-0.5">{{ $totalCount }} karya · {{ $publishedCount }} dipublikasikan</p>
        </div>

        <!-- Filter & Search Controls -->
        <form method="GET" action="{{ route('admin.prestasi-lidm') }}" class="flex flex-col md:flex-row items-stretch md:items-center gap-3 sm:gap-4 mb-6">
            <div class="relative flex-1 max-w-lg">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari judul karya, divisi, atau nama tim..."
                       class="w-full pl-10 pr-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] placeholder:text-[#9CA3AF] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
            </div>

            <div class="relative min-w-[150px]">
                <select name="status" onchange="this.form.submit()" class="w-full appearance-none bg-white border border-gray-200 rounded-xl px-4 py-2.5 pr-8 text-xs sm:text-sm text-[#707070] focus:outline-none focus:border-[#004ADA] cursor-pointer">
                    <option value="Semua status" @selected($status === 'Semua status')>Semua status</option>
                    <option value="Dipublikasikan" @selected($status === 'Dipublikasikan')>Dipublikasikan</option>
                    <option value="Draf" @selected($status === 'Draf')>Draf</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            <div class="relative min-w-[140px]">
                <select name="year" onchange="this.form.submit()" class="w-full appearance-none bg-white border border-gray-200 rounded-xl px-4 py-2.5 pr-8 text-xs sm:text-sm text-[#707070] focus:outline-none focus:border-[#004ADA] cursor-pointer">
                    <option value="Semua tahun" @selected($year === 'Semua tahun')>Semua tahun</option>
                    @foreach($availableYears as $yearOption)
                        <option value="{{ $yearOption }}" @selected((string) $year === (string) $yearOption)>Tahun {{ $yearOption }}</option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            @if($search !== '' || $status !== 'Semua status' || $year !== 'Semua tahun')
                <a href="{{ route('admin.prestasi-lidm') }}" class="text-xs font-semibold text-[#004ADA] hover:underline whitespace-nowrap px-1">
                    Reset
                </a>
            @endif
        </form>

        <!-- Table Responsive Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[700px]">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-semibold text-[#8E8E93] uppercase tracking-wider">
                        <th class="pb-3.5 pr-4">Karya &amp; deskripsi</th>
                        <th class="pb-3.5 px-4 w-64">Medali / divisi / tim</th>
                        <th class="pb-3.5 px-4 w-44">Publikasi</th>
                        <th class="pb-3.5 pl-4 w-28 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100/90 text-xs sm:text-sm">
                    @forelse($prestasis as $item)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-5 pr-4 align-top">
                                <div>
                                    <h3 class="font-bold text-[#1F1F1F] text-xs sm:text-sm leading-snug">{{ $item->title }}</h3>
                                    <p class="text-xs text-[#707070] mt-1 leading-relaxed max-w-md">{{ $item->description }}</p>
                                </div>
                            </td>
                            <td class="py-5 px-4 align-top">
                                <span class="inline-block text-[#B54708] font-bold text-[11px] uppercase tracking-wide bg-[#FEF6EE] border border-[#FEE4E2] px-2.5 py-0.5 rounded-md mb-1">
                                    {{ strtoupper($item->medal) }} · LIDM {{ $item->year }}
                                </span>
                                <p class="text-xs text-[#707070]">Divisi: {{ $item->division ?: 'belum dilengkapi' }}</p>
                                <p class="text-xs text-[#707070] mt-0.5">
                                    Tim: {{ $item->team_name ?: ($item->team_members ?: 'belum dilengkapi') }}
                                </p>
                                @if(!empty($item->supervisor))
                                    <p class="text-[11px] text-[#8E8E93] mt-0.5">Pembimbing: {{ $item->supervisor }}</p>
                                @endif
                            </td>
                            <td class="py-5 px-4 align-top">
                                @if($item->status === \App\Models\PrestasiLidm::STATUS_PUBLISHED)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EAF8F0] text-[#1E8E3E]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#1E8E3E]"></span>
                                        Dipublikasikan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF6EE] text-[#B54708]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#F79009]"></span>
                                        Draf
                                    </span>
                                @endif
                                <p class="text-[11px] text-[#707070] mt-1">{{ $item->publication_target ?: 'Impact · Prestasi LIDM' }}</p>
                            </td>
                            <td class="py-5 pl-4 align-top text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <a href="{{ route('admin.prestasi-lidm.edit', $item) }}"
                                       class="w-16 py-1 text-center border border-gray-200 rounded-lg text-xs font-semibold text-[#004ADA] hover:bg-blue-50 transition-colors">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.prestasi-lidm.destroy', $item) }}" onsubmit="return confirm('Hapus prestasi {{ addslashes($item->title) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-500 hover:text-rose-700 transition-colors cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-xs text-[#8E8E93]">
                                Belum ada data prestasi yang sesuai. Klik <strong>Tambah Prestasi</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Counter Footer -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-6 mt-2 border-t border-gray-100 text-xs text-[#707070]">
            <div>Menampilkan {{ $prestasis->count() }} dari {{ $totalCount }} data</div>
        </div>
    </div>
</div>
@endsection
