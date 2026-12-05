@php
    $isStaff = request()->is('staff*');
    $routePrefix = $isStaff ? 'staff.pendaftar.' : 'admin.pendaftar.';
    $portalLabel = $isStaff ? 'Staff KMID' : 'Admin KMID';
    $roleName = $isStaff ? 'Staff Managerial' : 'Administrator';
    $activeCount = $divisis->where('is_active', true)->count();
    $inactiveCount = $divisis->count() - $activeCount;
@endphp

@extends('layouts.admin')

@section('title', $portalLabel . ' - Kelola Divisi')
@section('topbar_breadcrumb', $portalLabel . ' / Kelola Divisi')
@section('profile_role', $roleName)

@section('footer_left', 'KMID UGM · Pengelolaan pendaftaran')
@section('footer_right', 'Daftar divisi pendaftaran')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Page Heading -->
    <div>
        <nav class="flex items-center gap-1.5 text-xs text-[#8E8E93] mb-1.5">
            <span>{{ $isStaff ? 'Staff' : 'Admin' }}</span>
            <span>/</span>
            <span>Pengelolaan pendaftaran</span>
            <span>/</span>
            <span class="text-[#1F1F1F] font-medium">Kelola Divisi</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-[#1F1F1F] tracking-tight">Kelola Divisi Pendaftaran</h1>
        <div class="w-14 h-1 bg-[#FEA515] rounded-full mt-2"></div>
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
                <h2 class="text-lg sm:text-xl font-bold text-[#1F1F1F]">Daftar divisi pilihan</h2>
                <p class="text-xs text-[#707070] mt-0.5">
                    {{ $divisis->count() }} divisi · {{ $activeCount }} aktif · {{ $inactiveCount }} nonaktif
                </p>
            </div>
            <div>
                @include('partials.admin-add-button', [
                    'label' => 'Tambah Divisi',
                    'onclick' => 'openAddDivisiModal()',
                ])
            </div>
        </div>

        <p class="text-xs text-[#707070] mb-5 leading-relaxed">
            Perubahan divisi di halaman ini otomatis memperbarui pilihan di formulir Open Recruitment, formulir Tambah Pendaftar, filter Kelola Akun, serta data pendaftar yang sudah memilih divisi terkait saat namanya diubah.
        </p>

        <!-- Table -->
        <div class="overflow-x-auto border border-gray-200/90 rounded-2xl">
            <table class="w-full text-left border-collapse min-w-[640px] text-xs sm:text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/80 text-[11px] font-semibold text-[#8E8E93] uppercase tracking-wider">
                        <th class="py-3 px-4 w-20 text-center">Urutan</th>
                        <th class="py-3 px-4">Nama divisi</th>
                        <th class="py-3 px-4 w-36">Pendaftar</th>
                        <th class="py-3 px-4 w-32">Status</th>
                        <th class="py-3 px-4 w-56 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($divisis as $divisi)
                        @php
                            $count = (int) ($pendaftarCounts[$divisi->name] ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 text-center font-semibold text-[#707070]">{{ $divisi->order }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#1F1F1F]">{{ $divisi->name }}</td>
                            <td class="py-3.5 px-4 text-[#707070]">{{ $count }} pendaftar</td>
                            <td class="py-3.5 px-4">
                                @if($divisi->is_active)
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
                                    <form action="{{ route($routePrefix . 'divisi.toggle', $divisi) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        @if($divisi->is_active)
                                            <button type="submit"
                                                    class="px-3 py-1 border border-amber-200 bg-amber-50/70 rounded-lg text-xs font-semibold text-amber-700 hover:bg-amber-100 transition-colors cursor-pointer">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit"
                                                    class="px-3 py-1 border border-emerald-200 bg-emerald-50/70 rounded-lg text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors cursor-pointer">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>
                                    <button type="button"
                                            onclick="openEditDivisiModal({{ $divisi->id }}, @js($divisi->name), {{ $divisi->order }}, {{ $divisi->is_active ? 'true' : 'false' }})"
                                            class="px-3 py-1 border border-gray-200 rounded-lg text-xs font-semibold text-[#004ADA] hover:bg-blue-50 transition-colors cursor-pointer">
                                        Edit
                                    </button>
                                    <form action="{{ route($routePrefix . 'divisi.destroy', $divisi) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus divisi ini dari daftar pilihan pendaftaran?')">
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
                            <td colspan="5" class="py-10 text-center text-xs text-[#8E8E93]">
                                Belum ada divisi terdaftar. Klik "Tambah Divisi" untuk menambahkan divisi pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: TAMBAH DIVISI -->
<div id="modal-add-divisi" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-100">
        <h3 class="text-lg font-bold text-[#1F1F1F] mb-1">Tambah Divisi</h3>
        <p class="text-xs text-[#707070] mb-5">Divisi aktif langsung muncul di formulir pendaftaran dan dashboard admin.</p>

        <form method="POST" action="{{ route($routePrefix . 'divisi.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="add_divisi_name" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Nama divisi <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="add_divisi_name"
                       name="name"
                       required
                       placeholder="Contoh: Media Creative"
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            </div>

            <div>
                <label for="add_divisi_order" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Urutan tampil
                </label>
                <input type="number"
                       id="add_divisi_order"
                       name="order"
                       value="{{ $nextOrder }}"
                       min="1"
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            </div>

            <label class="flex items-center gap-2.5 text-xs font-medium text-[#1F1F1F] cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-[#004ADA] rounded border-gray-300 focus:ring-[#004ADA]">
                <span>Tampilkan pada pilihan pendaftaran (Aktif)</span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeAddDivisiModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-[#004ADA] hover:bg-[#003bb0] text-white rounded-xl text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                    Simpan Divisi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT DIVISI -->
<div id="modal-edit-divisi" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 hidden">
    <div class="bg-white rounded-[24px] max-w-md w-full p-6 sm:p-7 shadow-2xl border border-gray-100">
        <h3 class="text-lg font-bold text-[#1F1F1F] mb-1">Edit Divisi</h3>
        <p class="text-xs text-[#707070] mb-5">Mengubah nama divisi otomatis memperbarui data pendaftar yang memilih divisi ini.</p>

        <form id="form-edit-divisi" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_divisi_name" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Nama divisi <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="edit_divisi_name"
                       name="name"
                       required
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            </div>

            <div>
                <label for="edit_divisi_order" class="block text-xs font-semibold text-[#1F1F1F] mb-1.5">
                    Urutan tampil
                </label>
                <input type="number"
                       id="edit_divisi_order"
                       name="order"
                       min="1"
                       class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-[#1F1F1F] focus:outline-none focus:border-[#004ADA] focus:ring-1 focus:ring-[#004ADA]">
            </div>

            <label class="flex items-center gap-2.5 text-xs font-medium text-[#1F1F1F] cursor-pointer">
                <input type="checkbox" id="edit_divisi_active" name="is_active" value="1" class="w-4 h-4 text-[#004ADA] rounded border-gray-300 focus:ring-[#004ADA]">
                <span>Tampilkan pada pilihan pendaftaran (Aktif)</span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeEditDivisiModal()" class="px-4 py-2 border border-gray-200 rounded-xl text-xs font-medium text-[#707070] hover:text-[#1F1F1F] hover:bg-gray-50 transition-colors cursor-pointer">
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
    function openAddDivisiModal() {
        document.getElementById('modal-add-divisi').classList.remove('hidden');
        document.getElementById('add_divisi_name').focus();
    }

    function closeAddDivisiModal() {
        document.getElementById('modal-add-divisi').classList.add('hidden');
    }

    function openEditDivisiModal(id, name, order, isActive) {
        const form = document.getElementById('form-edit-divisi');
        form.action = `{{ url($isStaff ? 'staff/divisi' : 'admin/divisi') }}/${id}`;
        document.getElementById('edit_divisi_name').value = name;
        document.getElementById('edit_divisi_order').value = order;
        document.getElementById('edit_divisi_active').checked = Boolean(isActive);
        document.getElementById('modal-edit-divisi').classList.remove('hidden');
    }

    function closeEditDivisiModal() {
        document.getElementById('modal-edit-divisi').classList.add('hidden');
    }
</script>
@endsection
