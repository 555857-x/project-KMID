<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\BeritaAdminController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\DivisiController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\InfoKompetisiController;
use App\Http\Controllers\JadwalWawancaraController;
use App\Http\Controllers\KepengurusanController;
use App\Http\Controllers\OtpAuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PendaftarController;
use App\Http\Controllers\PengaturanPendaftaranController;
use App\Http\Controllers\PersyaratanController;
use App\Http\Controllers\PewawancaraController;
use App\Http\Controllers\PrestasiLidmController;
use App\Http\Controllers\SuratKomitmenController;
use App\Models\JadwalWawancara;
use App\Models\Pendaftar;
use App\Models\PengaturanPendaftaran;
use App\Rules\UgmEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/about', [AboutController::class, 'index'])->name('about');

Route::get('/activities', [PageController::class, 'activities'])->name('activities');

Route::get('/impact', [PageController::class, 'impact'])->name('impact');

Route::get('/information', [PageController::class, 'information'])->name('information');

Route::get('/berita', [BeritaController::class, 'index'])->name('berita.index');
Route::get('/berita/{berita}', [BeritaController::class, 'show'])->name('berita.show');

Route::get('/login', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->role === 'admin') {
            return redirect()->route('admin.pendaftar.index');
        }
        if ($user->role === 'staff') {
            return redirect()->route('staff.pendaftar.index');
        }

        return redirect()->route('open-recruitment');
    }

    return view('login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'string', 'email', new UgmEmail],
        'password' => ['required', 'string'],
    ], [
        'email.required' => 'Email wajib diisi.',
        'password.required' => 'Kata sandi wajib diisi.',
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();

        $user = Auth::user();

        // Redirect langsung ke dashboard admin jika akun admin
        if ($user->role === 'admin') {
            return redirect()->route('admin.pendaftar.index');
        }

        // Redirect ke dashboard staff jika akun staff
        if ($user->role === 'staff') {
            return redirect()->route('staff.pendaftar.index');
        }

        // Redirect ke dashboard oprec jika akun user biasa / pendaftar
        return redirect()->route('open-recruitment');
    }

    return back()->withErrors([
        'email' => 'Email atau kata sandi yang dimasukkan tidak sesuai.',
    ])->onlyInput('email');
});

// Otentikasi Google OAuth khusus email UGM (@mail.ugm.ac.id / @ugm.ac.id)
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

Route::get('/register', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->role === 'admin') {
            return redirect()->route('admin.pendaftar.index');
        }
        if ($user->role === 'staff') {
            return redirect()->route('staff.pendaftar.index');
        }

        return redirect()->route('open-recruitment');
    }

    return view('register');
})->name('register');

Route::post('/register', [OtpAuthController::class, 'register'])->middleware('throttle:6,1');

// Verifikasi OTP email (register) dan lupa kata sandi
Route::get('/register/verifikasi', [OtpAuthController::class, 'showRegisterOtp'])->name('register.otp');
Route::post('/register/verifikasi', [OtpAuthController::class, 'verifyRegister'])->middleware('throttle:10,1')->name('register.otp.verify');

Route::get('/lupa-kata-sandi', [OtpAuthController::class, 'showForgot'])->name('password.request');
Route::post('/lupa-kata-sandi', [OtpAuthController::class, 'sendForgot'])->middleware('throttle:6,1')->name('password.email');
Route::get('/lupa-kata-sandi/verifikasi', [OtpAuthController::class, 'showResetOtp'])->name('password.otp');
Route::post('/lupa-kata-sandi/verifikasi', [OtpAuthController::class, 'verifyReset'])->middleware('throttle:10,1')->name('password.otp.verify');
Route::get('/lupa-kata-sandi/sandi-baru', [OtpAuthController::class, 'showReset'])->name('password.reset');
Route::post('/lupa-kata-sandi/sandi-baru', [OtpAuthController::class, 'updatePassword'])->name('password.update');

Route::post('/otp/{purpose}/kirim-ulang', [OtpAuthController::class, 'resend'])
    ->whereIn('purpose', ['register', 'reset'])
    ->middleware('throttle:6,1')
    ->name('otp.resend');

Route::match(['get', 'post'], '/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
})->name('logout');

Route::get('/open-recruitment', function () {
    if (! Auth::check()) {
        return redirect()->route('login')->withErrors([
            'email' => 'Silakan masuk terlebih dahulu untuk mengakses Dashboard Pendaftaran (Oprec).',
        ]);
    }

    $user = Auth::user();
    $pendaftar = Pendaftar::where('email', $user->email)
        ->orWhere('name', $user->name)
        ->first();

    if ($user->role === 'pendaftar' && $pendaftar && in_array($pendaftar->status, ['Lolos Wawancara', 'Diterima'], true)) {
        if (request('tab') === 'riwayat') {
            return redirect()->route('pendaftar.lolos', ['tab' => 'riwayat']);
        }

        return redirect()->route('pendaftar.lolos');
    }

    if (! $pendaftar && ($user->isAdmin() || $user->role === 'admin')) {
        $pendaftar = Pendaftar::firstOrCreate(
            ['email' => $user->email],
            [
                'name' => $user->name,
                'nim' => 'ADMIN-UGM',
                'major' => 'Administrator KMID',
                'division' => 'Media Creative',
                'status' => 'Lolos Berkas',
            ]
        );
    }

    $availableSlots = JadwalWawancara::where(function ($q) use ($pendaftar) {
        $q->where('status', 'Tersedia');
        if ($pendaftar) {
            $q->orWhere('pendaftar_id', $pendaftar->id);
        }
    })
        ->orderBy('tanggal', 'asc')
        ->orderBy('jam_mulai', 'asc')
        ->get();

    $slotsByDate = $availableSlots->groupBy(function ($slot) {
        return $slot->tanggal ? $slot->tanggal->format('Y-m-d') : 'unknown';
    });

    $pengaturan = PengaturanPendaftaran::current();
    $periodeBerlangsung = $pengaturan->isBerlangsung();
    $pendaftar?->loadMissing(['riwayats', 'jadwalWawancara']);

    return view('open-recruitment', compact('pendaftar', 'availableSlots', 'slotsByDate', 'pengaturan', 'periodeBerlangsung'));
})->name('open-recruitment');

Route::get('/open-recruitment/check-status', function () {
    if (! Auth::check()) {
        return response()->json(['error' => 'Unauthenticated'], 401);
    }
    $user = Auth::user();
    $pendaftar = Pendaftar::where('email', $user->email)
        ->orWhere('name', $user->name)
        ->first();

    if (! $pendaftar && ($user->isAdmin() || $user->role === 'admin')) {
        $pendaftar = Pendaftar::firstOrCreate(
            ['email' => $user->email],
            [
                'name' => $user->name,
                'nim' => 'ADMIN-UGM',
                'major' => 'Administrator KMID',
                'division' => 'Media Creative',
                'status' => 'Lolos Berkas',
            ]
        );
    }
    $status = $pendaftar->status ?? null;
    $isAdmin = $user && (method_exists($user, 'isAdmin') ? $user->isAdmin() : $user->role === 'admin');
    $isBerkasDiterima = ($pendaftar && (in_array($status, ['Lolos Berkas', 'Lolos Wawancara', 'Diterima'], true) || ! empty($pendaftar->interview_time))) || $isAdmin;

    return response()->json([
        'hasRegistered' => ! empty($pendaftar),
        'status' => $status,
        'isBerkasDiterima' => $isBerkasDiterima,
        'showPassedPage' => $user->role === 'pendaftar'
            && in_array($status, ['Lolos Wawancara', 'Diterima'], true),
        'interview_date' => $pendaftar->interview_date ?? null,
        'interview_time' => $pendaftar->interview_time ?? null,
    ]);
})->name('open-recruitment.check-status');

Route::middleware('auth')->group(function () {
    Route::get('/lolos', [SuratKomitmenController::class, 'show'])->name('pendaftar.lolos');
    Route::post('/lolos/surat-komitmen', [SuratKomitmenController::class, 'upload'])
        ->name('pendaftar.komitmen.upload');
});

Route::post('/open-recruitment', function (Request $request) {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    $validated = $request->validate([
        'nama_lengkap' => ['required', 'string', 'max:150'],
        'nim' => ['required', 'string', 'max:50'],
        'asal_prodi' => ['required', 'string', 'max:100'],
        'divisi_pertama' => ['required', 'string', 'max:100'],
        'alasan_divisi_pertama' => ['nullable', 'string'],
        'divisi_kedua' => ['nullable', 'string', 'max:100'],
        'alasan_divisi_2' => ['nullable', 'string'],
        'no_whatsapp' => ['nullable', 'string', 'max:30'],
        'file_cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        'file_porto' => ['nullable', 'file', 'mimes:pdf,zip,rar,png,jpg,jpeg', 'max:20480'],
    ], [
        'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
        'nim.required' => 'NIM wajib diisi.',
        'asal_prodi.required' => 'Asal program studi wajib diisi.',
        'divisi_pertama.required' => 'Pilihan divisi pertama wajib dipilih.',
        'file_cv.file' => 'Berkas CV harus berupa file yang valid.',
        'file_cv.mimes' => 'Format berkas CV harus berupa PDF, DOC, atau DOCX.',
        'file_cv.max' => 'Ukuran berkas CV maksimal 10 MB.',
        'file_porto.file' => 'Berkas Portofolio harus berupa file yang valid.',
        'file_porto.mimes' => 'Format berkas Portofolio harus berupa PDF, ZIP, RAR, PNG, JPG, atau JPEG.',
        'file_porto.max' => 'Ukuran berkas Portofolio maksimal 20 MB.',
        'no_whatsapp.max' => 'Nomor WhatsApp maksimal 30 karakter.',
    ]);

    $user = Auth::user();
    $pengaturan = PengaturanPendaftaran::current();
    $existing = Pendaftar::where('email', $user->email)->first();

    // Daftar baru atau ubah data hanya selama periode pendaftaran berlangsung.
    if ($existing ? ! $existing->bisaDiubah($pengaturan) : ! $pengaturan->isBerlangsung()) {
        $pesan = $existing && $pengaturan->isBerlangsung()
            ? 'Berkasmu sudah diproses admin, data pendaftaran tidak bisa diubah lagi.'
            : ($pengaturan->alasanTutup() ?? 'Pendaftaran tidak bisa diubah.');

        return redirect()->route('open-recruitment')->withErrors(['pendaftaran' => $pesan]);
    }

    $cvPath = null;
    if ($request->hasFile('file_cv') && $request->file('file_cv')->isValid()) {
        $file = $request->file('file_cv');
        $filename = 'cv_'.time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $destination = public_path('uploads/cv');
        if (! file_exists($destination)) {
            mkdir($destination, 0755, true);
        }
        $file->move($destination, $filename);
        $cvPath = 'uploads/cv/'.$filename;
    }

    $portoPath = null;
    if ($request->hasFile('file_porto') && $request->file('file_porto')->isValid()) {
        $file = $request->file('file_porto');
        $filename = 'porto_'.time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $destination = public_path('uploads/portfolio');
        if (! file_exists($destination)) {
            mkdir($destination, 0755, true);
        }
        $file->move($destination, $filename);
        $portoPath = 'uploads/portfolio/'.$filename;
    }

    $data = [
        'name' => $validated['nama_lengkap'],
        'nim' => $validated['nim'],
        'major' => $validated['asal_prodi'],
        'division' => $validated['divisi_pertama'],
        'division_2' => $validated['divisi_kedua'] ?? null,
        'motivation' => $validated['alasan_divisi_pertama'] ?? null,
        'motivation_2' => $validated['alasan_divisi_2'] ?? null,
        'phone_number' => $validated['no_whatsapp'] ?? null,
    ];
    if ($cvPath) {
        $data['cv_url'] = $cvPath;
    }
    if ($portoPath) {
        $data['portfolio_url'] = $portoPath;
    }

    if ($existing) {
        $existing->update($data);
        $uploadedFiles = array_filter([
            $cvPath ? 'CV' : null,
            $portoPath ? 'Portofolio' : null,
        ]);
        $fileNote = count($uploadedFiles) > 0
            ? ' Berkas diperbarui: '.implode(' & ', $uploadedFiles).'.'
            : '';
        $pilihan2Note = $existing->division_2 ? ' · Pilihan 2: '.$existing->division_2 : '';
        $existing->catatRiwayat(
            'Data & Berkas Diperbarui',
            'Pilihan 1: '.$existing->division.$pilihan2Note.'.'.$fileNote
        );
    } else {
        $data['email'] = $user->email;
        $data['status'] = 'Mendaftar';
        $created = Pendaftar::create($data);
        $uploadedFiles = array_filter([
            $cvPath ? 'CV' : null,
            $portoPath ? 'Portofolio' : null,
        ]);
        $fileNote = count($uploadedFiles) > 0
            ? ' Berkas terunggah: '.implode(' & ', $uploadedFiles).'.'
            : '';
        $pilihan2Note = $created->division_2 ? ' · Pilihan 2: '.$created->division_2 : '';
        $created->catatRiwayat(
            'Pendaftaran & Berkas Dikirim',
            'Pilihan 1: '.$created->division.$pilihan2Note.'.'.$fileNote
        );
    }

    return redirect()->route('open-recruitment')->with('success', 'Pendaftaran Oprec KMID berhasil dikirim! Berkas Anda sedang menunggu peninjauan dan persetujuan dari Admin.');
})->name('open-recruitment.store');

Route::delete('/open-recruitment', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    $pendaftar = Pendaftar::where('email', Auth::user()->email)->first();
    if (! $pendaftar) {
        return redirect()->route('open-recruitment');
    }

    if (! $pendaftar->bisaDiubah()) {
        return redirect()->route('open-recruitment')->withErrors([
            'pendaftaran' => 'Pendaftaran tidak bisa dibatalkan karena periode sudah ditutup atau berkas sudah diproses admin.',
        ]);
    }

    // Lepas slot wawancara dan hapus berkas yang diunggah.
    JadwalWawancara::where('pendaftar_id', $pendaftar->id)->update(['status' => 'Tersedia', 'pendaftar_id' => null]);
    foreach ([$pendaftar->cv_url, $pendaftar->portfolio_url] as $path) {
        if ($path && str_starts_with($path, 'uploads/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
    $pendaftar->delete();

    return redirect()->route('open-recruitment')->with('success', 'Pendaftaran kamu sudah dibatalkan. Kamu bisa mendaftar lagi selama periode pendaftaran masih dibuka.');
})->name('open-recruitment.cancel');

Route::post('/open-recruitment/jadwal-wawancara', function (Request $request) {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    $request->validate([
        'jam_wawancara' => ['required', 'string'],
    ], [
        'jam_wawancara.required' => 'Silakan pilih salah satu sesi jam wawancara.',
    ]);

    $user = Auth::user();
    $pendaftar = Pendaftar::where('email', $user->email)
        ->orWhere('name', $user->name)
        ->first();

    if (! $pendaftar && ($user->isAdmin() || $user->role === 'admin')) {
        $pendaftar = Pendaftar::firstOrCreate(
            ['email' => $user->email],
            [
                'name' => $user->name,
                'nim' => 'ADMIN-UGM',
                'major' => 'Administrator KMID',
                'division' => 'Media Creative',
                'status' => 'Lolos Berkas',
            ]
        );
    }
    if ($pendaftar) {
        $updateData = [];
        if ($request->filled('nama_lengkap')) {
            $updateData['name'] = $request->nama_lengkap;
            $user->update(['name' => $request->nama_lengkap]);
        }
        if ($request->filled('divisi')) {
            $updateData['division'] = $request->divisi;
        }

        $jadwalId = $request->input('jadwal_id');
        $slot = null;
        if ($jadwalId) {
            $slot = JadwalWawancara::find($jadwalId);
        }
        if (! $slot) {
            $slot = JadwalWawancara::where('status', 'Tersedia')
                ->where('jam_mulai', 'like', substr($request->jam_wawancara, 0, 5).'%')
                ->first();
        }

        if ($slot) {
            // Lepas slot lama jika pendaftar sudah memiliki slot
            JadwalWawancara::where('pendaftar_id', $pendaftar->id)->update([
                'status' => 'Tersedia',
                'pendaftar_id' => null,
            ]);

            $slot->update([
                'status' => 'Terisi',
                'pendaftar_id' => $pendaftar->id,
            ]);

            $updateData['interview_date'] = $slot->tanggal_pendek;
            $updateData['interview_time'] = $slot->jam_range;
        } else {
            $updateData['interview_date'] = $request->tanggal_wawancara ?? $pendaftar->interview_date ?? '8 - 10 Oktober 2026';
            $updateData['interview_time'] = $request->jam_wawancara;
        }

        $pendaftar->update($updateData);
        $pendaftar->catatRiwayat(
            'Jadwal Wawancara Dipilih',
            'Sesi '.$pendaftar->interview_time.' WIB ('.($pendaftar->interview_date ?? '-').').'
        );
    }

    return redirect()->route('open-recruitment', ['tab' => 'wawancara'])->with('success', 'Jadwal wawancara berhasil dikonfirmasi untuk sesi '.$request->jam_wawancara.'!');
})->name('open-recruitment.jadwal');

Route::get('/oprec', function () {
    return redirect()->route('open-recruitment');
})->name('oprec');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.pendaftar.index');
    })->name('index');

    Route::get('/dashboard', function () {
        return redirect()->route('admin.pendaftar.index');
    })->name('dashboard');

    Route::get('/kelola-akun', [PendaftarController::class, 'index'])->name('pendaftar.index');
    Route::get('/kelola-akun/detail', [PendaftarController::class, 'detail'])->name('pendaftar.detail');
    Route::get('/kelola-akun/tambah', [PendaftarController::class, 'create'])->name('pendaftar.create');
    Route::post('/kelola-akun/tambah', [PendaftarController::class, 'store'])->name('pendaftar.store');
    Route::post('/kelola-akun/{pendaftar}/status', [PendaftarController::class, 'updateStatus'])->name('pendaftar.status');
    Route::post('/kelola-akun/{pendaftar}/divisi', [PendaftarController::class, 'updateDivision'])->name('pendaftar.divisi-pendaftar');
    Route::delete('/kelola-akun/{pendaftar}', [PendaftarController::class, 'destroy'])->name('pendaftar.destroy');
    Route::get('/kelola-akun/{pendaftar}/surat-komitmen', [SuratKomitmenController::class, 'showUploadedLetter'])->name('pendaftar.komitmen');

    Route::get('/jadwal-wawancara', [JadwalWawancaraController::class, 'index'])->name('pendaftar.wawancara');
    Route::get('/jadwal-wawancara/tambah', [JadwalWawancaraController::class, 'create'])->name('pendaftar.tambah-jadwal');
    Route::post('/jadwal-wawancara/tambah', [JadwalWawancaraController::class, 'store'])->name('pendaftar.store-jadwal');
    Route::delete('/jadwal-wawancara/{jadwal}', [JadwalWawancaraController::class, 'destroy'])->name('pendaftar.destroy-jadwal');
    Route::post('/jadwal-wawancara/{jadwal}/assign', [JadwalWawancaraController::class, 'assignPendaftar'])->name('pendaftar.assign-jadwal');

    Route::get('/pewawancara', [PewawancaraController::class, 'index'])->name('pendaftar.pewawancara');
    Route::post('/pewawancara', [PewawancaraController::class, 'store'])->name('pendaftar.pewawancara.store');
    Route::put('/pewawancara/{pewawancara}', [PewawancaraController::class, 'update'])->name('pendaftar.pewawancara.update');
    Route::patch('/pewawancara/{pewawancara}/toggle', [PewawancaraController::class, 'toggleStatus'])->name('pendaftar.pewawancara.toggle');
    Route::delete('/pewawancara/{pewawancara}', [PewawancaraController::class, 'destroy'])->name('pendaftar.pewawancara.destroy');

    Route::get('/pengaturan-pendaftaran', [PengaturanPendaftaranController::class, 'edit'])->name('pendaftar.pengaturan');
    Route::put('/pengaturan-pendaftaran', [PengaturanPendaftaranController::class, 'update'])->name('pendaftar.pengaturan.update');

    Route::get('/divisi', [DivisiController::class, 'index'])->name('pendaftar.divisi');
    Route::post('/divisi', [DivisiController::class, 'store'])->name('pendaftar.divisi.store');
    Route::put('/divisi/{divisi}', [DivisiController::class, 'update'])->name('pendaftar.divisi.update');
    Route::patch('/divisi/{divisi}/toggle', [DivisiController::class, 'toggleStatus'])->name('pendaftar.divisi.toggle');
    Route::delete('/divisi/{divisi}', [DivisiController::class, 'destroy'])->name('pendaftar.divisi.destroy');

    Route::get('/kepengurusan', [KepengurusanController::class, 'index'])->name('kepengurusan');
    Route::post('/kepengurusan/salin-periode', [KepengurusanController::class, 'duplicatePeriod'])->name('kepengurusan.duplicate');
    Route::get('/kepengurusan/tambah', [KepengurusanController::class, 'create'])->name('kepengurusan.create');
    Route::post('/kepengurusan/tambah', [KepengurusanController::class, 'store'])->name('kepengurusan.store');
    Route::get('/kepengurusan/{pengurus}/edit', [KepengurusanController::class, 'edit'])->name('kepengurusan.edit');
    Route::put('/kepengurusan/{pengurus}', [KepengurusanController::class, 'update'])->name('kepengurusan.update');
    Route::delete('/kepengurusan/{pengurus}', [KepengurusanController::class, 'destroy'])->name('kepengurusan.destroy');

    Route::get('/berita', [BeritaAdminController::class, 'index'])->name('berita.index');
    Route::get('/berita/tambah', [BeritaAdminController::class, 'create'])->name('berita.create');
    Route::post('/berita', [BeritaAdminController::class, 'store'])->name('berita.store');
    Route::get('/berita/{berita}/edit', [BeritaAdminController::class, 'edit'])->name('berita.edit');
    Route::put('/berita/{berita}', [BeritaAdminController::class, 'update'])->name('berita.update');
    Route::delete('/berita/{berita}', [BeritaAdminController::class, 'destroy'])->name('berita.destroy');

    Route::get('/galeri-aktivitas', function () {
        return view('admin.galeri-aktivitas');
    })->name('galeri-aktivitas');

    Route::get('/galeri-aktivitas/edit', function () {
        return view('admin.edit-galeri-aktivitas');
    })->name('galeri-aktivitas.edit');

    Route::get('/prestasi-lidm', [PrestasiLidmController::class, 'index'])->name('prestasi-lidm');
    Route::get('/prestasi-lidm/tambah', [PrestasiLidmController::class, 'create'])->name('prestasi-lidm.create');
    Route::post('/prestasi-lidm', [PrestasiLidmController::class, 'store'])->name('prestasi-lidm.store');
    Route::get('/prestasi-lidm/{prestasi}/edit', [PrestasiLidmController::class, 'edit'])->name('prestasi-lidm.edit');
    Route::put('/prestasi-lidm/{prestasi}', [PrestasiLidmController::class, 'update'])->name('prestasi-lidm.update');
    Route::delete('/prestasi-lidm/{prestasi}', [PrestasiLidmController::class, 'destroy'])->name('prestasi-lidm.destroy');

    Route::get('/info-kompetisi', [InfoKompetisiController::class, 'index'])->name('info-kompetisi');
    Route::get('/info-kompetisi/tambah', [InfoKompetisiController::class, 'create'])->name('info-kompetisi.create');
    Route::post('/info-kompetisi', [InfoKompetisiController::class, 'store'])->name('info-kompetisi.store');
    Route::get('/info-kompetisi/{infoKompetisi}/edit', [InfoKompetisiController::class, 'edit'])->name('info-kompetisi.edit');
    Route::put('/info-kompetisi/{infoKompetisi}', [InfoKompetisiController::class, 'update'])->name('info-kompetisi.update');
    Route::delete('/info-kompetisi/{infoKompetisi}', [InfoKompetisiController::class, 'destroy'])->name('info-kompetisi.destroy');

    Route::get('/persyaratan-guidebook', [PersyaratanController::class, 'index'])->name('persyaratan-guidebook');
    Route::get('/persyaratan-guidebook/tambah', [PersyaratanController::class, 'create'])->name('persyaratan-guidebook.create');
    Route::post('/persyaratan-guidebook', [PersyaratanController::class, 'store'])->name('persyaratan-guidebook.store');
    Route::get('/persyaratan-guidebook/{persyaratan}/edit', [PersyaratanController::class, 'edit'])->name('persyaratan-guidebook.edit');
    Route::put('/persyaratan-guidebook/{persyaratan}', [PersyaratanController::class, 'update'])->name('persyaratan-guidebook.update');
    Route::delete('/persyaratan-guidebook/{persyaratan}', [PersyaratanController::class, 'destroy'])->name('persyaratan-guidebook.destroy');
    Route::post('/persyaratan-guidebook/guidebook', [PersyaratanController::class, 'uploadGuidebook'])->name('persyaratan-guidebook.upload');
});

// Route Group: Role Staff / Manager (Hanya Pengelolaan Pendaftaran, Tidak Bisa Mengelola Konten)
Route::prefix('staff')->name('staff.')->middleware(['auth', 'role:staff'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('staff.pendaftar.index');
    })->name('index');

    Route::get('/dashboard', function () {
        return redirect()->route('staff.pendaftar.index');
    })->name('dashboard');

    Route::get('/kelola-akun', [PendaftarController::class, 'index'])->name('pendaftar.index');
    Route::get('/kelola-akun/detail', [PendaftarController::class, 'detail'])->name('pendaftar.detail');
    Route::get('/kelola-akun/tambah', [PendaftarController::class, 'create'])->name('pendaftar.create');
    Route::post('/kelola-akun/tambah', [PendaftarController::class, 'store'])->name('pendaftar.store');
    Route::post('/kelola-akun/{pendaftar}/status', [PendaftarController::class, 'updateStatus'])->name('pendaftar.status');
    Route::post('/kelola-akun/{pendaftar}/divisi', [PendaftarController::class, 'updateDivision'])->name('pendaftar.divisi-pendaftar');
    Route::delete('/kelola-akun/{pendaftar}', [PendaftarController::class, 'destroy'])->name('pendaftar.destroy');
    Route::get('/kelola-akun/{pendaftar}/surat-komitmen', [SuratKomitmenController::class, 'showUploadedLetter'])->name('pendaftar.komitmen');

    Route::get('/jadwal-wawancara', [JadwalWawancaraController::class, 'index'])->name('pendaftar.wawancara');
    Route::get('/jadwal-wawancara/tambah', [JadwalWawancaraController::class, 'create'])->name('pendaftar.tambah-jadwal');
    Route::post('/jadwal-wawancara/tambah', [JadwalWawancaraController::class, 'store'])->name('pendaftar.store-jadwal');
    Route::delete('/jadwal-wawancara/{jadwal}', [JadwalWawancaraController::class, 'destroy'])->name('pendaftar.destroy-jadwal');
    Route::post('/jadwal-wawancara/{jadwal}/assign', [JadwalWawancaraController::class, 'assignPendaftar'])->name('pendaftar.assign-jadwal');

    Route::get('/pewawancara', [PewawancaraController::class, 'index'])->name('pendaftar.pewawancara');
    Route::post('/pewawancara', [PewawancaraController::class, 'store'])->name('pendaftar.pewawancara.store');
    Route::put('/pewawancara/{pewawancara}', [PewawancaraController::class, 'update'])->name('pendaftar.pewawancara.update');
    Route::patch('/pewawancara/{pewawancara}/toggle', [PewawancaraController::class, 'toggleStatus'])->name('pendaftar.pewawancara.toggle');
    Route::delete('/pewawancara/{pewawancara}', [PewawancaraController::class, 'destroy'])->name('pendaftar.pewawancara.destroy');

    Route::get('/pengaturan-pendaftaran', [PengaturanPendaftaranController::class, 'edit'])->name('pendaftar.pengaturan');
    Route::put('/pengaturan-pendaftaran', [PengaturanPendaftaranController::class, 'update'])->name('pendaftar.pengaturan.update');

    Route::get('/divisi', [DivisiController::class, 'index'])->name('pendaftar.divisi');
    Route::post('/divisi', [DivisiController::class, 'store'])->name('pendaftar.divisi.store');
    Route::put('/divisi/{divisi}', [DivisiController::class, 'update'])->name('pendaftar.divisi.update');
    Route::patch('/divisi/{divisi}/toggle', [DivisiController::class, 'toggleStatus'])->name('pendaftar.divisi.toggle');
    Route::delete('/divisi/{divisi}', [DivisiController::class, 'destroy'])->name('pendaftar.divisi.destroy');
});
