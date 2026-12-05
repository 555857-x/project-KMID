<?php

namespace App\Http\Controllers;

use App\Models\Kepengurusan;
use App\Models\User;
use App\Rules\UgmEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KepengurusanController extends Controller
{
    public function index(Request $request)
    {
        $periods = Kepengurusan::availablePeriods();
        $filterTerms = Kepengurusan::availableFilterTerms();

        $matchingPeriods = null;
        $periodFrom = 'Semua';
        $periodTo = 'Semua';

        if ($request->hasAny(['period_from', 'period_to'])) {
            $periodFrom = (string) $request->input('period_from', 'Semua');
            $periodTo = (string) $request->input('period_to', 'Semua');

            $fromYear = $periodFrom !== 'Semua' ? Kepengurusan::startYearOf($periodFrom) : null;
            $toYear = $periodTo !== 'Semua' ? Kepengurusan::startYearOf($periodTo) : null;

            if ($fromYear !== null || $toYear !== null) {
                $matchingPeriods = Kepengurusan::periodsInRange($periods, $fromYear, $toYear);
            }
        } elseif ($request->filled('period')) {
            $legacyPeriod = (string) $request->input('period');

            if ($legacyPeriod !== 'Semua periode') {
                $periodFrom = $legacyPeriod;
                $periodTo = $legacyPeriod;
                $matchingPeriods = collect([$legacyPeriod]);
            }
        } elseif ($latestPeriod = $periods->first()) {
            $periodFrom = $latestPeriod;
            $periodTo = $latestPeriod;
            $matchingPeriods = collect([$latestPeriod]);
        }

        $query = Kepengurusan::query();

        if ($matchingPeriods !== null) {
            $query->whereIn('period', $matchingPeriods->all());
        }

        // Pencarian berdasarkan nama atau jabatan
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan kelompok
        if (($group = $request->input('group')) && $group !== 'Semua kelompok') {
            $query->where('group', $group);
        }

        $pengurusList = $query->ordered()->get();

        // Statistik mengikuti rentang periode yang dipilih
        $statsQuery = fn () => Kepengurusan::query()
            ->when($matchingPeriods !== null, fn ($q) => $q->whereIn('period', $matchingPeriods->all()));

        $stats = [
            'total' => $statsQuery()->count(),
            'published' => $statsQuery()->published()->count(),
            'draft' => $statsQuery()->where('status', Kepengurusan::STATUS_DRAFT)->count(),
        ];

        $suggestedNextPeriod = Kepengurusan::suggestedNextPeriod();
        $periodOptions = Kepengurusan::sortPeriods(
            Kepengurusan::periodOptions()->push($suggestedNextPeriod)
        );

        return view('admin.kepengurusan', compact(
            'pengurusList',
            'stats',
            'periods',
            'filterTerms',
            'periodFrom',
            'periodTo',
            'periodOptions',
            'suggestedNextPeriod'
        ));
    }

    public function create()
    {
        $nextOrder = (Kepengurusan::max('order') ?? 0) + 1;

        $periodOptions = Kepengurusan::periodOptions();
        $defaultPeriod = Kepengurusan::availablePeriods()->first()
            ?? Kepengurusan::periodLabel((int) now()->year);

        return view('admin.tambah-kepengurusan', compact('nextOrder', 'periodOptions', 'defaultPeriod'));
    }

    /**
     * Simpan pengurus baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $this->validatePengurus($request);

        if (empty($validated['order'])) {
            $validated['order'] = (Kepengurusan::max('order') ?? 0) + 1;
        }

        // Upload foto jika ada
        if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
            $file = $request->file('photo');
            $filename = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $destinationPath = public_path('uploads/kepengurusan');

            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $filename);
            $validated['photo_url'] = 'uploads/kepengurusan/'.$filename;
        }

        $pengurusData = collect($validated)->except(['password'])->toArray();
        $pengurus = Kepengurusan::create($pengurusData);

        // Buat akun login Staff jika give_staff_access aktif (atau email diisi)
        $accountNote = '';
        $giveStaffAccess = $request->boolean('give_staff_access', true);
        if ($giveStaffAccess && ! empty($validated['email'])) {
            $plainPassword = $request->filled('password') ? $request->password : 'password123';

            $user = User::where('email', $validated['email'])->first();
            if ($user) {
                $user->update([
                    'name' => $validated['name'],
                    'password' => $plainPassword,
                    'role' => 'staff',
                    'is_active' => true,
                ]);
            } else {
                User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $plainPassword,
                    'role' => 'staff',
                    'is_active' => true,
                ]);
            }

            $accountNote = " Akun Staff berhasil dibuat untuk email '{$validated['email']}' dengan kata sandi: '{$plainPassword}'. Saat login, akun langsung diarahkan ke Dashboard Staff.";
        }

        return redirect()->route('admin.kepengurusan')->with('success', 'Pengurus '.$pengurus->name.' berhasil ditambahkan.'.$accountNote);
    }

    public function edit(Kepengurusan $pengurus)
    {
        $userAccount = ! empty($pengurus->email) ? User::where('email', $pengurus->email)->first() : null;

        // Pastikan periode lama pengurus selalu ada di pilihan
        $periodOptions = Kepengurusan::periodOptions($pengurus->period);

        return view('admin.edit-kepengurusan', compact('pengurus', 'userAccount', 'periodOptions'));
    }

    /**
     * Perbarui data pengurus di database.
     */
    public function update(Request $request, Kepengurusan $pengurus)
    {
        $validated = $this->validatePengurus($request);

        if (empty($validated['order'])) {
            $validated['order'] = $pengurus->order;
        }

        // Upload foto baru jika ada
        if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
            // Hapus foto lama jika tidak dipakai periode lain
            $this->deletePhotoIfUnused($pengurus);

            $file = $request->file('photo');
            $filename = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $destinationPath = public_path('uploads/kepengurusan');

            if (! file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $filename);
            $validated['photo_url'] = 'uploads/kepengurusan/'.$filename;
        }

        $pengurusData = collect($validated)->except(['password'])->toArray();
        $pengurus->update($pengurusData);

        // Sinkronkan akun login Staff
        $accountNote = '';
        $giveStaffAccess = $request->boolean('give_staff_access');
        if (! empty($validated['email'])) {
            $user = User::where('email', $validated['email'])->first();

            if ($giveStaffAccess) {
                $userData = [
                    'name' => $validated['name'],
                    'role' => 'staff',
                    'is_active' => true,
                ];

                if ($request->filled('password')) {
                    $userData['password'] = $request->password;
                    $accountNote = ' Kata sandi akun staff berhasil diperbarui.';
                } elseif (! $user) {
                    $userData['password'] = 'password123';
                    $accountNote = " Akun Staff berhasil dibuat dengan password default 'password123'.";
                } else {
                    $accountNote = ' Hak akses Staff telah disinkronkan (Role: staff).';
                }

                if ($user) {
                    $user->update($userData);
                } else {
                    $userData['email'] = $validated['email'];
                    User::create($userData);
                }
            }
        }

        return redirect()->route('admin.kepengurusan')->with('success', 'Data pengurus '.$pengurus->name.' berhasil diperbarui.'.$accountNote);
    }

    /**
     * Hapus data pengurus.
     */
    public function destroy(Kepengurusan $pengurus)
    {
        $this->deletePhotoIfUnused($pengurus);

        $nama = $pengurus->name;
        $pengurus->delete();

        return redirect()->route('admin.kepengurusan')->with('success', 'Pengurus '.$nama.' berhasil dihapus.');
    }

    /**
     * Salin seluruh struktur dari satu periode ke periode baru.
     * Hasil salinan berstatus Draf supaya tidak langsung tampil di publik.
     */
    public function duplicatePeriod(Request $request)
    {
        $request->merge([
            'to_period' => Kepengurusan::normalizePeriod($request->input('to_period')),
        ]);

        $data = $request->validate([
            'from_period' => ['required', 'string', 'exists:kepengurusans,period'],
            'to_period' => ['required', 'string', 'max:50', 'regex:'.Kepengurusan::PERIOD_REGEX, 'different:from_period'],
        ], [
            'from_period.required' => 'Pilih periode asal.',
            'from_period.exists' => 'Periode asal tidak punya data.',
            'to_period.required' => 'Pilih periode tujuan.',
            'to_period.regex' => 'Format periode harus "Periode 2025/2026".',
            'to_period.different' => 'Periode tujuan harus berbeda dari periode asal.',
        ]);

        if (Kepengurusan::forPeriod($data['to_period'])->exists()) {
            return back()->withErrors([
                'to_period' => $data['to_period'].' sudah punya data. Pilih periode lain atau hapus datanya dulu.',
            ])->withInput();
        }

        $members = Kepengurusan::forPeriod($data['from_period'])->ordered()->get();

        DB::transaction(function () use ($members, $data) {
            foreach ($members as $member) {
                $copy = $member->replicate();
                $copy->period = $data['to_period'];
                $copy->status = Kepengurusan::STATUS_DRAFT;
                $copy->save();
            }
        });

        return redirect()
            ->route('admin.kepengurusan', ['period' => $data['to_period']])
            ->with('success', $members->count().' pengurus disalin dari '.$data['from_period'].' ke '.$data['to_period'].' sebagai Draf. Ganti data yang berubah, lalu ubah status ke Dipublikasikan.');
    }

    /**
     * Hapus file foto hanya kalau tidak dipakai pengurus lain
     * (setelah salin periode, beberapa baris bisa berbagi file yang sama).
     */
    private function deletePhotoIfUnused(Kepengurusan $pengurus): void
    {
        if (! $pengurus->photo_url) {
            return;
        }

        $dipakaiLain = Kepengurusan::where('photo_url', $pengurus->photo_url)
            ->where('id', '!=', $pengurus->id)
            ->exists();

        if (! $dipakaiLain && file_exists(public_path($pengurus->photo_url))) {
            @unlink(public_path($pengurus->photo_url));
        }
    }

    /**
     * Normalisasi dan validasi input formulir tambah/edit pengurus.
     *
     * @return array<string, mixed>
     */
    private function validatePengurus(Request $request): array
    {
        $usesYearInputs = $request->hasAny(['period_start', 'period_end']);

        if (! $usesYearInputs) {
            $request->merge([
                'period' => Kepengurusan::normalizePeriod($request->input('period')),
            ]);
        }

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'string', 'email', 'max:191', new UgmEmail],
            'department' => ['nullable', 'string', 'max:150'],
            'group' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'order' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'string', 'in:Dipublikasikan,Draf'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8'],
        ];

        if ($usesYearInputs) {
            $rules['period_start'] = ['required', 'integer', 'digits:4', 'min:2000', 'max:2100'];
            $rules['period_end'] = ['required', 'integer', 'digits:4', 'min:2000', 'max:2100', 'gte:period_start'];
        } else {
            $rules['period'] = ['required', 'string', 'max:50', 'regex:'.Kepengurusan::PERIOD_REGEX];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama lengkap & gelar wajib diisi.',
            'group.required' => 'Kelompok struktur wajib dipilih.',
            'position.required' => 'Jabatan pengurus wajib diisi.',
            'period.required' => 'Periode kepengurusan wajib diisi.',
            'period.regex' => 'Format periode harus "Periode 2025/2026".',
            'period_start.required' => 'Tahun mulai periode wajib diisi.',
            'period_start.integer' => 'Tahun mulai periode harus berupa angka.',
            'period_start.digits' => 'Tahun mulai periode harus 4 digit (contoh: 2025).',
            'period_end.required' => 'Tahun selesai periode wajib diisi.',
            'period_end.integer' => 'Tahun selesai periode harus berupa angka.',
            'period_end.digits' => 'Tahun selesai periode harus 4 digit (contoh: 2026).',
            'period_end.gte' => 'Tahun selesai periode tidak boleh lebih kecil dari tahun mulai.',
            'status.required' => 'Status publikasi wajib dipilih.',
            'photo.image' => 'File foto harus berupa gambar (JPEG, PNG, JPG, WEBP, SVG).',
            'photo.max' => 'Ukuran file foto maksimal 2 MB.',
            'password.min' => 'Kata sandi akun staff minimal 8 karakter.',
        ]);

        if ($usesYearInputs) {
            $validated['period'] = Kepengurusan::formatPeriodRange(
                (int) $validated['period_start'],
                (int) $validated['period_end']
            );
            unset($validated['period_start'], $validated['period_end']);
        }

        return $validated;
    }
}
