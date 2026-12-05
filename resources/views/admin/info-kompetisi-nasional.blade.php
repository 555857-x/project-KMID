@extends('layouts.admin')
@section('show_content_management', true)

@section('title', 'Admin KMID - Info Kompetisi Nasional')
@section('topbar_breadcrumb', 'Admin KMID / Info Kompetisi Nasional')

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
                <span class="text-[#1F1F1F] font-medium">Info Kompetisi Nasional</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Info Kompetisi Nasional</h1>
            <p class="text-xs sm:text-sm text-[#707070] mt-1">Kelola informasi lomba, tenggat, dan tautan resmi yang ditampilkan kepada mahasiswa.</p>
        </div>

        <div>
            @include('partials.admin-add-button', [
                'href' => route('admin.info-kompetisi.create'),
                'label' => 'Tambah Info',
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
            <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Daftar kompetisi nasional</h2>
            <p class="text-xs text-[#707070] mt-0.5">{{ $totalCount }} kompetisi · {{ $publishedCount }} dipublikasikan</p>
        </div>

        <!-- Filter & Search Controls -->
        <form method="GET" action="{{ route('admin.info-kompetisi') }}" class="flex flex-col md:flex-row items-stretch md:items-center gap-3 sm:gap-4 mb-6">
            <div class="relative flex-1 max-w-lg">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari kompetisi atau penyelenggara..."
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
                <a href="{{ route('admin.info-kompetisi') }}" class="text-xs font-semibold text-[#004ADA] hover:underline whitespace-nowrap px-1">
                    Reset
                </a>
            @endif
        </form>

        <!-- Table Responsive Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[750px]">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-semibold text-[#8E8E93] uppercase tracking-wider">
                        <th class="pb-3.5 pr-4">Kompetisi &amp; deskripsi</th>
                        <th class="pb-3.5 px-4 w-56">Penyelenggara &amp; tenggat</th>
                        <th class="pb-3.5 px-4 w-60">Status &amp; tautan</th>
                        <th class="pb-3.5 pl-4 w-28 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100/90 text-xs sm:text-sm">
                    @forelse($kompetisis as $item)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-5 pr-4 align-top">
                                <div>
                                    <h3 class="font-bold text-[#1F1F1F] text-xs sm:text-sm leading-snug">{{ $item->title }}</h3>
                                    <p class="text-xs text-[#707070] mt-1 leading-relaxed max-w-md">{{ $item->description }}</p>
                                </div>
                            </td>
                            <td class="py-5 px-4 align-top">
                                <p class="font-semibold text-[#1F1F1F] text-xs">{{ $item->organizer }} · {{ $item->year }}</p>
                                <p class="text-xs text-[#707070] mt-0.5">Tenggat: {{ $item->deadline }}</p>
                                @if(!empty($item->notes))
                                    <p class="text-xs text-[#707070] mt-0.5">{{ $item->notes }}</p>
                                @endif
                            </td>
                            <td class="py-5 px-4 align-top">
                                @if($item->status === \App\Models\InfoKompetisi::STATUS_PUBLISHED)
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

                                @if(!empty($item->link))
                                    <div class="mt-1.5">
                                        <a href="{{ $item->link }}" target="_blank" rel="noopener noreferrer" class="text-xs text-[#004ADA] hover:underline font-medium inline-flex items-center gap-1 break-all">
                                            {{ $item->link_label ?: $item->link }}
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                            </svg>
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="py-5 pl-4 align-top text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <a href="{{ route('admin.info-kompetisi.edit', $item) }}"
                                       class="w-16 py-1 text-center border border-gray-200 rounded-lg text-xs font-semibold text-[#004ADA] hover:bg-blue-50 transition-colors">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.info-kompetisi.destroy', $item) }}" onsubmit="return confirm('Hapus info kompetisi {{ addslashes($item->title) }}?')">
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
                                Belum ada info kompetisi yang sesuai. Klik <strong>Tambah Info</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Counter Footer -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-6 mt-2 border-t border-gray-100 text-xs text-[#707070]">
            <div>Menampilkan {{ $kompetisis->count() }} dari {{ $totalCount }} data</div>
        </div>
    </div>
</div>
@endsection
