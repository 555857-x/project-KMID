@php
    $isStaff = request()->is('staff*');
    $routePrefix = $isStaff ? 'staff.pendaftar.' : 'admin.pendaftar.';
    $portalLabel = $isStaff ? 'Staff KMID' : 'Admin KMID';
    $roleName = $isStaff ? 'Staff Managerial' : 'Administrator';
    $activeCount = $pewawancaras->where('is_active', true)->count();
    $inactiveCount = $pewawancaras->count() - $activeCount;
@endphp

@extends('layouts.admin')

@section('title', $portalLabel . ' - Kelola Pewawancara')
@section('topbar_breadcrumb', $portalLabel . ' / Kelola Pewawancara')
@section('profile_role', $roleName)

@section('footer_left', 'KMID UGM · Pengelolaan pendaftaran')
@section('footer_right', 'Daftar pewawancara wawancara')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Page Heading -->
    <div>
        <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
            <span>{{ $isStaff ? 'Staff' : 'Admin' }}</span>
            <span>/</span>
            <span>Pengelolaan pendaftaran</span>
            <span>/</span>
            <a href="{{ route($routePrefix . 'wawancara') }}" class="hover:underline">Jadwal Wawancara</a>
            <span>/</span>
            <span class="text-[#1F1F1F] font-medium">Pewawancara</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Kelola Pewawancara</h1>
        <div class="w-14 h-1 bg-[#FEA515] rounded-full mt-2"></div>
    </div>

    <!-- Back Button Link -->
    <div>
        <a href="{{ route($routePrefix . 'wawancara') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#004ADA] hover:underline">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke jadwal wawancara
        </a>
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

    <!-- Main Card -->
    <div class="bg-white rounded-[24px] sm:rounded-[28px] p-6 sm:p-8 lg:p-10 shadow-[0_10px_35px_rgba(0,0,0,0.03)] border border-gray-100/90">
        <!-- Card Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Daftar pewawancara</h2>
                <p class="text-xs text-[#707070] mt-0.5">
                    {{ $pewawancaras->count() }} pewawancara · {{ $activeCount }} aktif · {{ $inactiveCount }} nonaktif
                </p>
            </div>
            <div>
                @include('partials.admin-add-button', [
                    'label' => 'Tambah Pewawancara',
                    'onclick' => 'openAddPewawancaraModal()',
                ])
            </div>
        </div>

        <p class="text-xs text-[#707070] mb-5 leading-relaxed">
            Pewawancara aktif akan otomatis muncul sebagai pilihan cepat saat membuat slot di halaman Tambah Jadwal Wawancara serta pada filter Jadwal Wawancara.
        </p>

        <!-- Table -->
        <div class="overflow-x-auto border border-gray-200/90 rounded-2xl">
            <table class="w-full text-left border-collapse min-w-[640px] text-xs sm:text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/80 text-[11px] font-semibold text-[#8E8E93] uppercase tracking-wider">
                        <th class="py-3 px-4 w-16 text-center">No</th>
                        <th class="py-3 px-4">Nama pewawancara</th>
                        <th class="py-3 px-4">Divisi / Bidang</th>
                        <th class="py-3 px-4 w-32">Jumlah slot</th>
                        <th class="py-3 px-4 w-28">Status</th>
                        <th class="py-3 px-4 w-56 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($pewawancaras as $index => $pewawancara)
                        @php
                            $slotTotal = (int) ($slotCounts[$pewawancara->id] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 text-center font-semibold text-[#707070]">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#1F1F1F]">{{ $pewawancara->name }}</td>
                            <td class="py-3.5 px-4 text-[#707070]">{{ $pewawancara->division ?? '—' }}</td>
                            <td class="py-3.5 px-4 text-[#707070]">{{ $slotTotal }} slot</td>
                            <td class="py-3.5 px-4">
                                @if($pewawancara->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EAF8F0] text-[#1E8E3E]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#1E8E3E]"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <form action="{{ route($routePrefix . 'pewawancara.toggle', $pewawancara) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        @if($pewawancara->is_active)
                                            <button type="submit" class="px-3 py-1 border border-amber-200 bg-amber-50/70 rounded-lg text-xs font-semibold text-amber-700 hover:bg-amber-100 transition-colors cursor-pointer">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit" class="px-3 py-1 border border-emerald-200 bg-emerald-50/70 rounded-lg text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors cursor-pointer">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>
                                    <button type="button"
                                            onclick="openEditPewawancaraModal({{ $pewawancara->id }}, @js($pewawancara->name), @js($pewawancara->division ?? ''), {{ $pewawancara->is_active ? 'true' : 'false' }})"
                                            class="px-3 py-1 border border-gray-200 rounded-lg text-xs font-semibold text-[#004ADA] hover:bg-blue-50 transition-colors cursor-pointer">
                                        Edit
                                    </button>
                                    <form action="{{ route($routePrefix . 'pewawancara.destroy', $pewawancara) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus pewawancara ini dari daftar?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 text-xs font-medium text-rose-500 hover:text-rose-700 transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-xs text-[#8E8E93]">
                                Belum ada pewawancara terdaftar. Klik "Tambah Pewawancara" untuk menambahkan pewawancara baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: TAMBAH PEWAWANCARA -->
<div id="modal-add-pewawancara" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-100">
        <h3 class="text-lg font-bold text-[#1F1F1F] mb-1">Tambah Pewawancara</h3>
        <p class="text-xs text-[#707070] mb-5">Pewawancara aktif langsung muncul sebagai pilihan saat menambahkan jadwal wawancara.</p>

        <form method="POST" action="{{ route($routePrefix . 'pewawancara.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="add_pewawancara_name" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Nama pewawancara <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="add_pewawancara_name"
                       name="name"
                       required
                       placeholder="Contoh: Dwi Putri Lestari"
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            </div>

            <div>
                <label for="add_pewawancara_division" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Divisi / Bidang <span class="text-[#8E8E93] font-normal">(opsional)</span>
                </label>
                <input type="text"
                       id="add_pewawancara_division"
                       name="division"
                       list="list_divisi_pewawancara"
                       placeholder="Contoh: Media Creative / KPSDM"
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
                <datalist id="list_divisi_pewawancara">
                    @foreach($divisis as $divisi)
                        <option value="{{ $divisi->name }}"></option>
                    @endforeach
                </datalist>
            </div>

            <label class="flex items-center gap-2.5 text-xs font-medium text-[#1F1F1F] cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-[#004ADA] rounded border-gray-300 focus:ring-[#004ADA]">
                <span>Tampilkan pada pilihan Tambah Jadwal (Aktif)</span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeAddPewawancaraModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#004ADA] hover:bg-[#003bb0] text-white rounded-xl text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                    Simpan Pewawancara
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT PEWAWANCARA -->
<div id="modal-edit-pewawancara" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-100">
        <h3 class="text-lg font-bold text-[#1F1F1F] mb-1">Edit Pewawancara</h3>
        <p class="text-xs text-[#707070] mb-5">Perubahan nama otomatis memperbarui jadwal wawancara yang mencantumkan pewawancara ini.</p>

        <form id="form-edit-pewawancara" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_pewawancara_name" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Nama pewawancara <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="edit_pewawancara_name"
                       name="name"
                       required
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            </div>

            <div>
                <label for="edit_pewawancara_division" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Divisi / Bidang <span class="text-[#8E8E93] font-normal">(opsional)</span>
                </label>
                <input type="text"
                       id="edit_pewawancara_division"
                       name="division"
                       list="list_divisi_pewawancara"
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            </div>

            <label class="flex items-center gap-2.5 text-xs font-medium text-[#1F1F1F] cursor-pointer">
                <input type="checkbox" id="edit_pewawancara_active" name="is_active" value="1" class="w-4 h-4 text-[#004ADA] rounded border-gray-300 focus:ring-[#004ADA]">
                <span>Tampilkan pada pilihan Tambah Jadwal (Aktif)</span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeEditPewawancaraModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#004ADA] hover:bg-[#003bb0] text-white rounded-xl text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddPewawancaraModal() {
        document.getElementById('modal-add-pewawancara').classList.remove('hidden');
        document.getElementById('add_pewawancara_name').focus();
    }

    function closeAddPewawancaraModal() {
        document.getElementById('modal-add-pewawancara').classList.add('hidden');
    }

    function openEditPewawancaraModal(id, name, division, isActive) {
        const form = document.getElementById('form-edit-pewawancara');
        form.action = `{{ url($isStaff ? 'staff/pewawancara' : 'admin/pewawancara') }}/${id}`;
        document.getElementById('edit_pewawancara_name').value = name;
        document.getElementById('edit_pewawancara_division').value = division || '';
        document.getElementById('edit_pewawancara_active').checked = Boolean(isActive);
        document.getElementById('modal-edit-pewawancara').classList.remove('hidden');
    }

    function closeEditPewawancaraModal() {
        document.getElementById('modal-edit-pewawancara').classList.add('hidden');
    }
</script>
@endsection
