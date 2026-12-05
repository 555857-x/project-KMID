<?php

namespace Tests\Feature;

use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeputusanDivisiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_pemilihan_divisi_dilakukan_saat_seleksi_berkas_lalu_berlanjut_ke_wawancara_dan_diterima(): void
    {
        $admin = User::create([
            'name' => 'Admin KMID',
            'email' => 'admin-div@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $user = User::create([
            'name' => 'Dina Putri',
            'email' => 'dina@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        $pendaftar = Pendaftar::create([
            'name' => 'Dina Putri',
            'nim' => '25/111222/SV/11223',
            'major' => 'TRPL',
            'email' => 'dina@mail.ugm.ac.id',
            'division' => 'Media Creative',
            'division_2' => 'Humas & Publikasi',
            'status' => 'Mendaftar',
        ]);

        // Pada tahap seleksi berkas (Mendaftar), admin dapat memilih Lolos Berkas atau Tolak untuk Divisi 1 maupun Divisi 2
        $this->actingAs($admin)->get(route('admin.pendaftar.detail', ['id' => $pendaftar->id]))
            ->assertOk()
            ->assertSee('Tahap 1: Seleksi Berkas per Divisi')
            ->assertSee('Lolos Berkas Divisi 1')
            ->assertSee('Tolak Divisi 1')
            ->assertSee('Lolos Berkas Divisi 2')
            ->assertSee('Tolak Divisi 2');

        // 1. Tolak Divisi 1 saja -> status keseluruhan tetap Mendaftar karena Divisi 2 masih Menunggu
        $this->actingAs($admin)->post(route('admin.pendaftar.status', $pendaftar), [
            'decision_slot' => 1,
            'decision_action' => 'reject',
        ])->assertRedirect();

        $pendaftar->refresh();
        $this->assertSame('Ditolak', $pendaftar->division_1_status);
        $this->assertSame('Menunggu', $pendaftar->division_2_status);
        $this->assertSame('Mendaftar', $pendaftar->status);
        $this->assertNull($pendaftar->accepted_division);

        // 2. Loloskan berkas pada Divisi 2
        $this->actingAs($admin)->post(route('admin.pendaftar.status', $pendaftar), [
            'decision_slot' => 2,
            'decision_action' => 'accept',
            'target_stage' => 'Lolos Berkas',
        ])->assertRedirect();

        $pendaftar->refresh();
        $this->assertSame('Ditolak', $pendaftar->division_1_status);
        $this->assertSame('Lolos Berkas', $pendaftar->division_2_status);
        $this->assertSame('Lolos Berkas', $pendaftar->status);
        $this->assertSame('Humas & Publikasi', $pendaftar->accepted_division);

        // Pendaftar di halaman jadwal wawancara langsung melihat divisi yang lolos berkas
        $this->actingAs($user)->get(route('open-recruitment', ['tab' => 'wawancara']))
            ->assertOk()
            ->assertSee('Humas &amp; Publikasi', false);

        // Di halaman detail saat status Lolos Berkas: hanya ada Loloskan Wawancara & Tolak (bukan pilih divisi lagi)
        $this->actingAs($admin)->get(route('admin.pendaftar.detail', ['id' => $pendaftar->id]))
            ->assertOk()
            ->assertSee('Loloskan Wawancara')
            ->assertDontSee('Lolos Berkas Divisi 1')
            ->assertDontSee('Lolos Berkas Divisi 2');

        // 3. Loloskan wawancara (mempertahankan accepted_division = Humas & Publikasi)
        $this->actingAs($admin)->post(route('admin.pendaftar.status', $pendaftar), [
            'status' => 'Lolos Wawancara',
        ])->assertRedirect();

        $pendaftar->refresh();
        $this->assertSame('Lolos Wawancara', $pendaftar->status);
        $this->assertSame('Ditolak', $pendaftar->division_1_status);
        $this->assertSame('Lolos Wawancara', $pendaftar->division_2_status);
        $this->assertSame('Humas & Publikasi', $pendaftar->accepted_division);

        // Halaman kelulusan pendaftar menampilkan divisi yang lolos (Divisi 2) serta riwayatnya
        $this->actingAs($user)->get(route('pendaftar.lolos'))
            ->assertOk()
            ->assertSee('Humas &amp; Publikasi', false)
            ->assertDontSee('Divisi Lolos:')
            ->assertSeeInOrder(['Pilihan 1', 'Tidak Diloloskan', 'Media Creative'])
            ->assertSeeInOrder(['Pilihan 2', 'Lolos', 'Humas &amp; Publikasi'], false);

        // 4. Terima sebagai anggota (mempertahankan accepted_division = Humas & Publikasi)
        $this->actingAs($admin)->post(route('admin.pendaftar.status', $pendaftar), [
            'status' => 'Diterima',
        ])->assertRedirect();

        $pendaftar->refresh();
        $this->assertSame('Diterima', $pendaftar->status);
        $this->assertSame('Diterima', $pendaftar->division_2_status);
        $this->assertSame('Humas & Publikasi', $pendaftar->accepted_division);
    }

    public function test_staff_dapat_memutuskan_seleksi_berkas_per_divisi_dan_menolak_kedua_divisi(): void
    {
        $staff = User::create([
            'name' => 'Staff KMID',
            'email' => 'staff-div@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'staff',
        ]);

        $pendaftar = Pendaftar::create([
            'name' => 'Fajar Pratama',
            'nim' => '25/333444/SV/33445',
            'major' => 'Ilkom',
            'email' => 'fajar@mail.ugm.ac.id',
            'division' => 'Teknologi',
            'division_2' => 'Kewirausahaan',
            'status' => 'Mendaftar',
        ]);

        // Halaman kelola akun staff menampilkan tombol Seleksi Berkas pada status Mendaftar
        $this->actingAs($staff)->get(route('staff.pendaftar.index'))
            ->assertOk()
            ->assertSee('Seleksi Berkas');

        // Tidak boleh meloloskan kedua divisi sekaligus
        $this->actingAs($staff)->post(route('staff.pendaftar.status', $pendaftar), [
            'division_1_decision' => 'Lolos Berkas',
            'division_2_decision' => 'Lolos Berkas',
        ])->assertSessionHasErrors('status');

        // Lolos berkas Divisi 1 (biarpun Divisi 2 masih Menunggu, Divisi 2 otomatis ditandai tidak diloloskan)
        $this->actingAs($staff)->post(route('staff.pendaftar.status', $pendaftar), [
            'division_1_decision' => 'Lolos Berkas',
            'division_2_decision' => 'Menunggu',
        ])->assertRedirect();

        $pendaftar->refresh();
        $this->assertSame('Lolos Berkas', $pendaftar->status);
        $this->assertSame('Teknologi', $pendaftar->accepted_division);
        $this->assertSame('Lolos Berkas', $pendaftar->division_1_status);
        $this->assertSame('Ditolak', $pendaftar->division_2_status);
        $this->assertSame('Lolos', $pendaftar->divisionStatusLabel(1));
        $this->assertSame('Tidak Diloloskan', $pendaftar->divisionStatusLabel(2));

        // Tampilan detail & tabel menampilkan "Lolos" untuk pilihan diterima dan "Tidak Diloloskan" untuk pilihan satunya
        $this->actingAs($staff)->get(route('staff.pendaftar.detail', ['id' => $pendaftar->id]))
            ->assertOk()
            ->assertSee('Lolos')
            ->assertSee('Tidak Diloloskan');

        // Data lama dengan division_2_status = 'Menunggu' tetap menampilkan 'Tidak Diloloskan' bila accepted_division sudah dipilih
        $pendaftar->update(['division_2_status' => 'Menunggu']);
        $this->actingAs($staff)->get(route('staff.pendaftar.index'))
            ->assertOk()
            ->assertSeeInOrder(['1.', 'Teknologi', 'Lolos', '2.', 'Kewirausahaan', 'Tidak Diloloskan']);

        // Filter divisi di kelola akun juga menemukan pendaftar berdasarkan Pilihan 2
        $this->actingAs($staff)->get(route('staff.pendaftar.index', ['division' => 'Kewirausahaan']))
            ->assertOk()
            ->assertSee('Fajar Pratama');

        // Tolak kedua divisi -> status keseluruhan menjadi Tidak Lolos
        $this->actingAs($staff)->post(route('staff.pendaftar.status', $pendaftar), [
            'division_1_decision' => 'Ditolak',
            'division_2_decision' => 'Ditolak',
        ])->assertRedirect();

        $pendaftar->refresh();
        $this->assertSame('Tidak Lolos', $pendaftar->status);
        $this->assertNull($pendaftar->accepted_division);
    }
}
