@php
    $isStaff = request()->is('staff*');
    $routePrefix = $isStaff ? 'staff.pendaftar.' : 'admin.pendaftar.';
    $portalLabel = $isStaff ? 'Staff KMID' : 'Admin KMID';
    $roleName = $isStaff ? 'Staff Managerial' : 'Administrator';
    $currentStatus = request('status', 'Semua');
@endphp

@extends('layouts.admin')

@section('title', $portalLabel . ' - Kelola Akun Pendaftar')
@section('topbar_breadcrumb', $portalLabel . ' / Kelola Akun Pendaftar')
@section('profile_role', $roleName)

@section('footer_left', 'KMID UGM · Pengelolaan pendaftaran')
@section('footer_right', 'Data pendaftar')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Page Heading Row -->
    <div>
        <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
            <span>{{ $isStaff ? 'Staff' : 'Admin' }}</span>
            <span>/</span>
            <span>Pengelolaan pendaftaran</span>
            <span>/</span>
            <span class="text-[#1F1F1F] font-medium">Kelola Akun</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Kelola Akun Pendaftar</h1>
        <!-- Orange Accent Bar under Heading (as in design) -->
        <div class="w-14 h-1 bg-[#FEA515] rounded-full mt-2"></div>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-xs sm:text-sm flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 text-sm font-bold ml-4">
                &times;
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-xs sm:text-sm">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Summary Metric Cards (5 Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        <!-- Card 1: Mendaftar -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_4px_20px_rgba(0,0,0,0.02)] border border-gray-100 flex flex-col justify-between relative overflow-hidden">
            <div>
                <p class="text-xs text-[#707070] font-medium">Mendaftar</p>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-2xl sm:text-3xl font-bold text-[#1F1F1F]">{{ $metrics['mendaftar'] ?? 0 }}</span>
                    <span class="text-xs text-[#707070]">pendaftar</span>
                </div>
            </div>
            <div class="w-full h-1 bg-[#1F1F1F] rounded-full mt-4"></div>
        </div>

        <!-- Card 2: Lolos Berkas -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_4px_20px_rgba(0,0,0,0.02)] border border-gray-100 flex flex-col justify-between relative overflow-hidden">
            <div>
                <p class="text-xs text-[#707070] font-medium">Lolos Berkas</p>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-2xl sm:text-3xl font-bold text-[#1F1F1F]">{{ $metrics['lolos_berkas'] ?? 0 }}</span>
                    <span class="text-xs text-[#707070]">pendaftar</span>
                </div>
            </div>
            <div class="w-full h-1 bg-[#FEA515] rounded-full mt-4"></div>
        </div>

        <!-- Card 3: Lolos Wawancara -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_4px_20px_rgba(0,0,0,0.02)] border border-gray-100 flex flex-col justify-between relative overflow-hidden">
            <div>
                <p class="text-xs text-[#707070] font-medium">Lolos Wawancara</p>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-2xl sm:text-3xl font-bold text-[#1F1F1F]">{{ $metrics['lolos_wawancara'] ?? 0 }}</span>
                    <span class="text-xs text-[#707070]">pendaftar</span>
                </div>
            </div>
            <div class="w-full h-1 bg-[#004ADA] rounded-full mt-4"></div>
        </div>

        <!-- Card 4: Tidak Lolos -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_4px_20px_rgba(0,0,0,0.02)] border border-gray-100 flex flex-col justify-between relative overflow-hidden">
            <div>
                <p class="text-xs text-[#707070] font-medium">Tidak Lolos</p>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-2xl sm:text-3xl font-bold text-[#1F1F1F]">{{ $metrics['tidak_lolos'] ?? 0 }}</span>
                    <span class="text-xs text-[#707070]">pendaftar</span>
                </div>
            </div>
            <div class="w-full h-1 bg-[#D92D20] rounded-full mt-4"></div>
        </div>

        <!-- Card 5: Diterima -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_4px_20px_rgba(0,0,0,0.02)] border border-gray-100 flex flex-col justify-between relative overflow-hidden col-span-2 sm:col-span-1">
            <div>
                <p class="text-xs text-[#707070] font-medium">Diterima</p>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-2xl sm:text-3xl font-bold text-[#1F1F1F]">{{ $metrics['diterima'] ?? 0 }}</span>
                    <span class="text-xs text-[#707070]">pendaftar</span>
                </div>
            </div>
            <div class="w-full h-1 bg-[#12B76A] rounded-full mt-4"></div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-8 lg:p-10 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90">
        <!-- Card Header: Title & Action Button -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Daftar pendaftar</h2>
            </div>
            <div class="flex items-center gap-2 sm:gap-3">
                <span class="text-xs sm:text-sm text-[#707070] hidden sm:inline">{{ count($pendaftars) }} pendaftar</span>
                @include('partials.admin-add-button', [
                    'href' => route($routePrefix . 'create'),
                    'label' => 'Tambah Pendaftar',
                ])
            </div>
        </div>

        <!-- Search Bar, Division Filter & Export Button Row -->
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 mb-4">
            <!-- Search & Division Filter Form -->
            <form method="GET" action="{{ route($routePrefix . 'index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
                @if(request('status') && request('status') !== 'Semua')
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <div class="relative flex-1 max-w-md">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama atau NIM pendaftar..."
                           class="w-full pl-10 pr-4 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] placeholder:text-[#9CA3AF] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA] transition-colors">
                </div>

                <!-- Filter Divisi Pilihan -->
                <div class="relative min-w-[200px]">
                    <select name="division"
                            aria-label="Filter divisi pilihan"
                            onchange="this.form.submit()"
                            class="w-full appearance-none bg-white border border-gray-200 rounded-xl px-4 py-2 pr-8 text-xs sm:text-sm text-[#707070] focus:outline-none focus:border-[#004ADA] cursor-pointer">
                        <option value="Semua divisi" {{ !request('division') || request('division') === 'Semua divisi' ? 'selected' : '' }}>Semua divisi</option>
                        @foreach($availableDivisions as $divisionOption)
                            <option value="{{ $divisionOption }}" {{ request('division') === $divisionOption ? 'selected' : '' }}>
                                {{ $divisionOption }}
                            </option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>

                @if(request('search') || (request('division') && request('division') !== 'Semua divisi'))
                    <a href="{{ route($routePrefix . 'index', array_filter(['status' => $currentStatus !== 'Semua' ? $currentStatus : null])) }}" class="text-xs font-medium text-[#004ADA] hover:underline whitespace-nowrap px-1">
                        Reset filter
                    </a>
                @endif
            </form>

            <!-- Ekspor Button -->
            <div>
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Cetak / Ekspor
                </button>
            </div>
        </div>

        <!-- Status Filter Tabs (Pill Buttons) -->
        @php
            $statusTabs = ['Semua', 'Mendaftar', 'Lolos Berkas', 'Lolos Wawancara', 'Tidak Lolos', 'Diterima'];
            $sharedFilters = array_filter([
                'search' => request('search'),
                'division' => request('division') && request('division') !== 'Semua divisi' ? request('division') : null,
            ]);
        @endphp
        <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-5">
            @foreach($statusTabs as $tab)
                <a href="{{ route($routePrefix . 'index', array_merge($sharedFilters, $tab !== 'Semua' ? ['status' => $tab] : [])) }}"
                   class="px-4 py-1.5 rounded-xl text-xs font-medium transition-colors shrink-0 {{ $currentStatus === $tab ? 'bg-[#004ADA] text-white font-semibold shadow-xs' : 'bg-white border border-gray-200 text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50' }}">
                    {{ $tab }}
                </a>
            @endforeach
        </div>

        <!-- Table Responsive Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[950px]">
                <thead>
                    <tr class="bg-gray-50/70 border-b border-gray-200/80 text-[11px] font-semibold text-[#707070]">
                        <th class="py-3 px-3">Nama lengkap</th>
                        <th class="py-3 px-3">NIM</th>
                        <th class="py-3 px-3">Program studi</th>
                        <th class="py-3 px-3">Divisi pilihan</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3">Tanggal wawancara</th>
                        <th class="py-3 px-3">Jam wawancara</th>
                        <th class="py-3 px-3 text-center">Aksi</th>
                        <th class="py-3 pr-3 w-6"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs">
                    @forelse($pendaftars as $pendaftar)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-3 font-semibold text-[#1F1F1F]">{{ $pendaftar->name }}</td>
                            <td class="py-3.5 px-3 text-[#707070]">{{ $pendaftar->nim }}</td>
                            <td class="py-3.5 px-3 text-[#707070]">{{ $pendaftar->major }}</td>
                            <td class="py-3.5 px-3 text-[#1F1F1F]">
                                @php
                                    $div1Label = $pendaftar->divisionStatusLabel(1);
                                    $div2Label = $pendaftar->divisionStatusLabel(2);
                                @endphp
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-[11px] font-semibold text-[#707070]">1.</span>
                                        <span>{{ $pendaftar->division }}</span>
                                        @if($div1Label !== 'Menunggu')
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $div1Label === 'Tidak Diloloskan' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                                {{ $div1Label }}
                                            </span>
                                        @endif
                                    </div>
                                    @if(!empty($pendaftar->division_2))
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-[11px] font-semibold text-[#707070]">2.</span>
                                            <span>{{ $pendaftar->division_2 }}</span>
                                            @if($div2Label !== 'Menunggu')
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $div2Label === 'Tidak Diloloskan' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                                    {{ $div2Label }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-3">
                                @if($pendaftar->status === 'Diterima')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EAF8F0] text-[#1E8E3E]">
                                        Diterima
                                    </span>
                                @elseif($pendaftar->status === 'Lolos Wawancara')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EBF2FE] text-[#004ADA]">
                                        Lolos Wawancara
                                    </span>
                                @elseif($pendaftar->status === 'Lolos Berkas')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF6EE] text-[#B54708]">
                                        Lolos Berkas
                                    </span>
                                @elseif($pendaftar->status === 'Tidak Lolos')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEE4E2] text-[#D92D20]">
                                        Tidak Lolos
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-700">
                                        {{ $pendaftar->status ?? 'Mendaftar' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-[#1F1F1F]">{{ $pendaftar->interview_date ?? '—' }}</td>
                            <td class="py-3.5 px-3 text-[#707070]">{{ $pendaftar->interview_time ?? '—' }}</td>
                            <td class="py-3.5 px-3 text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <a href="{{ route($routePrefix . 'detail', ['id' => $pendaftar->id]) }}" class="text-xs font-semibold text-[#004ADA] hover:underline">
                                        Detail
                                    </a>
                                    <div class="flex items-center gap-1.5">
                                        @if($pendaftar->status === 'Mendaftar')
                                            <button type="button"
                                                    onclick="openDivisiDecisionModal({
                                                        id: {{ $pendaftar->id }},
                                                        name: @js($pendaftar->name),
                                                        div1: @js($pendaftar->division),
                                                        div2: @js($pendaftar->division_2),
                                                        div1Status: @js($div1Label),
                                                        div2Status: @js($div2Label),
                                                        acceptStage: 'Lolos Berkas',
                                                        title: 'Seleksi Berkas per Divisi'
                                                    })"
                                                    class="bg-[#004ADA] hover:bg-[#003bb0] text-white px-2.5 py-0.5 rounded-md text-[11px] font-medium transition-colors cursor-pointer">
                                                Seleksi Berkas
                                            </button>
                                            <button type="button" onclick="openTolakModal('{{ addslashes($pendaftar->name) }}', 'Mendaftar', '{{ $pendaftar->id }}')" class="border border-red-300 text-red-600 hover:bg-red-50 px-2.5 py-0.5 rounded-md text-[11px] font-medium transition-colors cursor-pointer">
                                                Tolak
                                            </button>
                                        @elseif($pendaftar->status === 'Lolos Berkas')
                                            <button type="button" onclick="openTerimaModal('{{ addslashes($pendaftar->name) }}', 'Lolos Berkas', 'Lolos Wawancara', '{{ $pendaftar->id }}')" class="bg-[#004ADA] hover:bg-[#003bb0] text-white px-2.5 py-0.5 rounded-md text-[11px] font-medium transition-colors cursor-pointer">
                                                Loloskan Wawancara
                                            </button>
                                            <a href="{{ route($routePrefix . 'wawancara') }}" class="text-[11px] font-semibold text-[#004ADA] hover:underline">
                                                Jadwal
                                            </a>
                                        @elseif($pendaftar->status === 'Lolos Wawancara')
                                            <button type="button" onclick="openTerimaModal('{{ addslashes($pendaftar->name) }}', 'Lolos Wawancara', 'Diterima', '{{ $pendaftar->id }}')" class="bg-[#12B76A] hover:bg-[#0f9f5c] text-white px-2.5 py-0.5 rounded-md text-[11px] font-medium transition-colors cursor-pointer">
                                                Terima
                                            </button>
                                            <button type="button" onclick="openTolakModal('{{ addslashes($pendaftar->name) }}', 'Lolos Wawancara', '{{ $pendaftar->id }}')" class="border border-red-300 text-red-600 hover:bg-red-50 px-2.5 py-0.5 rounded-md text-[11px] font-medium transition-colors cursor-pointer">
                                                Tolak
                                            </button>
                                        @elseif($pendaftar->status === 'Diterima')
                                            <span class="text-xs font-semibold text-[#1E8E3E]">Diterima · {{ $pendaftar->resolvedAcceptedDivision() }}</span>
                                        @else
                                            <span class="text-xs font-semibold text-[#D92D20]">Tidak lolos</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 pr-3 text-right">
                                <button type="button"
                                        title="Hapus pendaftar"
                                        aria-label="Hapus pendaftar {{ $pendaftar->name }}"
                                        onclick="openHapusModal(@js($pendaftar->name), '{{ $pendaftar->id }}')"
                                        class="text-gray-400 hover:text-red-600 p-1.5 rounded-lg hover:bg-red-50 transition-colors cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-xs text-[#8E8E93]">
                                Belum ada data pendaftar yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Counter Footer -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-6 mt-4 border-t border-gray-100 text-xs text-[#707070]">
            <div>Menampilkan 1-{{ count($pendaftars) }} dari {{ count($pendaftars) }} pendaftar</div>
            <div class="flex items-center gap-3">
                <span>{{ count($pendaftars) }} total</span>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: TERIMA PENDAFTAR                                        -->
<!-- ============================================================== -->
<div id="modal-terima" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 shadow-2xl border border-gray-100">
        <h3 id="modal-terima-title" class="text-lg font-bold text-[#1F1F1F] mb-2">Terima pendaftar?</h3>
        <p id="modal-terima-desc" class="text-xs text-[#707070] leading-relaxed mb-6">
            Pendaftar akan dipindahkan dari Lolos Wawancara ke Diterima sebagai anggota KMID.
        </p>
        <form id="form-terima" method="POST" action="">
            @csrf
            <input type="hidden" id="input-terima-status" name="status" value="Diterima">
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeTerimaModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <button type="submit" id="btn-terima-submit" class="px-5 py-2 bg-[#004ADA] hover:bg-[#003bb0] text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                    Terima
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: TOLAK PENDAFTAR                                         -->
<!-- ============================================================== -->
<div id="modal-tolak" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 shadow-2xl border border-gray-100">
        <h3 class="text-lg font-bold text-[#1F1F1F] mb-2">Tolak pendaftar?</h3>
        <p id="modal-tolak-desc" class="text-xs text-[#707070] leading-relaxed mb-6">
            Pendaftar akan dipindahkan ke Tidak Lolos. Pastikan hasil pemeriksaan berkas sudah sesuai.
        </p>
        <form id="form-tolak" method="POST" action="">
            @csrf
            <input type="hidden" name="status" value="Tidak Lolos">
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeTolakModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#D92D20] hover:bg-red-700 text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                    Tolak
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: LOLOSKAN BERKAS                                         -->
<!-- ============================================================== -->
<div id="modal-loloskan" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 shadow-2xl border border-gray-100">
        <h3 class="text-lg font-bold text-[#1F1F1F] mb-2">Loloskan berkas pendaftar?</h3>
        <p id="modal-loloskan-desc" class="text-xs text-[#707070] leading-relaxed mb-6">
            Pendaftar akan dipindahkan dari Mendaftar ke Lolos Berkas. Pendaftar kemudian dapat dijadwalkan untuk wawancara.
        </p>
        <form id="form-loloskan" method="POST" action="">
            @csrf
            <input type="hidden" name="status" value="Lolos Berkas">
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeLoloskanModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#004ADA] hover:bg-[#003bb0] text-white rounded-xl text-xs font-semibold shadow-xs transition-colors">
                    Loloskan Berkas
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: KEPUTUSAN PER DIVISI (WAWANCARA / PENERIMAAN)          -->
<!-- ============================================================== -->
<div id="modal-keputusan-divisi" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-lg w-full p-6 shadow-2xl border border-gray-100">
        <h3 id="modal-divisi-title" class="text-lg font-bold text-[#1F1F1F] mb-1">Keputusan Wawancara per Divisi</h3>
        <p id="modal-divisi-desc" class="text-xs text-[#707070] leading-relaxed mb-5">
            Tentukan status kelulusan untuk masing-masing pilihan divisi pendaftar.
        </p>

        <form id="form-keputusan-divisi" method="POST" action="" class="space-y-4">
            @csrf

            <div class="p-4 rounded-2xl border border-gray-200 bg-gray-50/70">
                <label for="select-div1-decision" class="block text-[11px] font-bold uppercase tracking-wider text-[#004ADA]">Pilihan 1</label>
                <p id="label-div1-name" class="text-sm font-bold text-[#1F1F1F] mt-0.5 mb-2.5"></p>
                <select id="select-div1-decision" name="division_1_decision" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-semibold text-[#1F1F1F] focus:outline-none focus:border-[#004ADA]">
                    <option value="Menunggu">Menunggu Keputusan</option>
                    <option value="Lolos Wawancara" id="opt-div1-accept">Loloskan / Terima Divisi 1</option>
                    <option value="Ditolak">Tolak Divisi 1</option>
                </select>
            </div>

            <div id="box-div2-decision" class="p-4 rounded-2xl border border-gray-200 bg-gray-50/70 hidden">
                <label for="select-div2-decision" class="block text-[11px] font-bold uppercase tracking-wider text-[#B54708]">Pilihan 2</label>
                <p id="label-div2-name" class="text-sm font-bold text-[#1F1F1F] mt-0.5 mb-2.5"></p>
                <select id="select-div2-decision" name="division_2_decision" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-semibold text-[#1F1F1F] focus:outline-none focus:border-[#004ADA]">
                    <option value="Menunggu">Menunggu Keputusan</option>
                    <option value="Lolos Wawancara" id="opt-div2-accept">Loloskan / Terima Divisi 2</option>
                    <option value="Ditolak">Tolak Divisi 2</option>
                </select>
            </div>

            <p class="text-[11px] text-[#707070]">
                Catatan: Pendaftar hanya dapat diloloskan/diterima pada satu divisi. Jika semua divisi ditolak, status menjadi <strong>Tidak Lolos</strong>.
            </p>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeDivisiDecisionModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#004ADA] hover:bg-[#003bb0] text-white rounded-xl text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                    Simpan Keputusan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const statusUrlBase = "{{ url(($isStaff ? 'staff' : 'admin') . '/kelola-akun') }}";

    function openDivisiDecisionModal(config) {
        const acceptStage = config.acceptStage || 'Lolos Berkas';
        document.getElementById('modal-divisi-title').textContent = config.title || 'Seleksi Berkas per Divisi';
        document.getElementById('modal-divisi-desc').textContent = `Tentukan divisi mana yang lolos berkas atau ditolak untuk ${config.name}.`;
        document.getElementById('form-keputusan-divisi').action = `${statusUrlBase}/${config.id}/status`;

        document.getElementById('label-div1-name').textContent = config.div1 || '-';
        const opt1 = document.getElementById('opt-div1-accept');
        opt1.value = acceptStage;
        opt1.textContent = 'Lolos Berkas Divisi 1';

        const normalizeDecision = (status) => {
            if (['Lolos', 'Lolos Berkas', 'Lolos Wawancara', 'Diterima'].includes(status)) {
                return acceptStage;
            }
            if (['Tidak Diloloskan', 'Ditolak'].includes(status)) {
                return 'Ditolak';
            }
            return status || 'Menunggu';
        };

        const sel1 = document.getElementById('select-div1-decision');
        sel1.value = normalizeDecision(config.div1Status);

        const box2 = document.getElementById('box-div2-decision');
        const sel2 = document.getElementById('select-div2-decision');
        if (config.div2) {
            box2.classList.remove('hidden');
            sel2.disabled = false;
            document.getElementById('label-div2-name').textContent = config.div2;
            const opt2 = document.getElementById('opt-div2-accept');
            opt2.value = acceptStage;
            opt2.textContent = 'Lolos Berkas Divisi 2';
            sel2.value = normalizeDecision(config.div2Status);
        } else {
            box2.classList.add('hidden');
            sel2.disabled = true;
            sel2.value = 'Menunggu';
        }

        document.getElementById('modal-keputusan-divisi').classList.remove('hidden');
    }
    function closeDivisiDecisionModal() {
        document.getElementById('modal-keputusan-divisi').classList.add('hidden');
    }

    function openTerimaModal(nama, dari, ke, id) {
        document.getElementById('modal-terima-title').textContent = ke === 'Lolos Wawancara' ? 'Loloskan wawancara?' : 'Terima pendaftar?';
        document.getElementById('modal-terima-desc').textContent = `${nama} akan dipindahkan dari ${dari} ke ${ke}.`;
        document.getElementById('input-terima-status').value = ke;
        document.getElementById('btn-terima-submit').textContent = ke === 'Lolos Wawancara' ? 'Loloskan Wawancara' : 'Terima';
        document.getElementById('form-terima').action = `${statusUrlBase}/${id}/status`;
        document.getElementById('modal-terima').classList.remove('hidden');
    }
    function closeTerimaModal() {
        document.getElementById('modal-terima').classList.add('hidden');
    }

    function openTolakModal(nama, dari, id) {
        document.getElementById('modal-tolak-desc').textContent = `${nama} akan dipindahkan dari ${dari} ke Tidak Lolos. Pastikan hasil pemeriksaan sudah sesuai.`;
        document.getElementById('form-tolak').action = `${statusUrlBase}/${id}/status`;
        document.getElementById('modal-tolak').classList.remove('hidden');
    }
    function closeTolakModal() {
        document.getElementById('modal-tolak').classList.add('hidden');
    }

    function openLoloskanModal(nama, id) {
        document.getElementById('modal-loloskan-desc').textContent = `${nama} akan dipindahkan dari Mendaftar ke Lolos Berkas. Pendaftar kemudian dapat dijadwalkan untuk wawancara.`;
        document.getElementById('form-loloskan').action = `${statusUrlBase}/${id}/status`;
        document.getElementById('modal-loloskan').classList.remove('hidden');
    }
    function closeLoloskanModal() {
        document.getElementById('modal-loloskan').classList.add('hidden');
    }

    function openHapusModal(nama, id) {
        document.getElementById('modal-hapus-desc').textContent = `Data pendaftaran ${nama} beserta berkas dan jadwal wawancaranya akan dihapus permanen.`;
        document.getElementById('form-hapus').action = `${statusUrlBase}/${id}`;
        document.getElementById('modal-hapus').classList.remove('hidden');
    }
    function closeHapusModal() {
        document.getElementById('modal-hapus').classList.add('hidden');
    }
</script>

<!-- ============================================================== -->
<!-- MODAL: HAPUS PENDAFTAR                                         -->
<!-- ============================================================== -->
<div id="modal-hapus" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 shadow-2xl border border-gray-100">
        <h3 class="text-lg font-bold text-[#1F1F1F] mb-2">Hapus pendaftar?</h3>
        <p id="modal-hapus-desc" class="text-xs text-[#707070] leading-relaxed mb-6">
            Data pendaftaran beserta berkas dan jadwal wawancaranya akan dihapus permanen.
        </p>
        <form id="form-hapus" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeHapusModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#D92D20] hover:bg-red-700 text-white rounded-xl text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                    Hapus Pendaftar
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
