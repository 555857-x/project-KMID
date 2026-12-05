<?php

namespace Tests\Feature;

use App\Models\JadwalWawancara;
use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusPendaftarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_dan_staff_bisa_hapus_pendaftar_serta_melepas_jadwal(): void
    {
        $admin = User::create([
            'name' => 'Admin Hapus',
            'email' => 'admin-hapus@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $staff = User::create([
            'name' => 'Staff Hapus',
            'email' => 'staff-hapus@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'staff',
        ]);

        $pendaftarUser = User::create([
            'name' => 'Peserta Biasa',
            'email' => 'peserta-biasa@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        @mkdir(public_path('uploads/cv'), 0777, true);
        file_put_contents(public_path('uploads/cv/test-hapus.pdf'), 'pdf');

        $pendaftar1 = Pendaftar::create([
            'name' => 'Pendaftar Satu',
            'nim' => '25/111111/SV/11111',
            'major' => 'TRPL',
            'email' => 'satu@mail.ugm.ac.id',
            'division' => 'Media Creative',
            'cv_url' => 'uploads/cv/test-hapus.pdf',
            'status' => 'Lolos Berkas',
        ]);

        $pendaftar1->catatRiwayat('Pendaftaran & Berkas Dikirim', 'Mendaftar.');

        $slot = JadwalWawancara::create([
            'tanggal' => '2026-12-10',
            'jam_mulai' => '09:00',
            'jam_selesai' => '09:15',
            'pewawancara' => 'Kak Budi',
            'lokasi' => 'Zoom',
            'mode' => 'Online',
            'durasi_menit' => 15,
            'kuota' => 1,
            'status' => 'Terisi',
            'pendaftar_id' => $pendaftar1->id,
        ]);

        // Pendaftar biasa tidak diizinkan menghapus
        $this->actingAs($pendaftarUser)
            ->delete(route('admin.pendaftar.destroy', $pendaftar1))
            ->assertForbidden();

        // Tombol hapus tampil di Kelola Akun & Detail Pendaftar
        $this->actingAs($admin)->get(route('admin.pendaftar.index'))
            ->assertOk()
            ->assertSee('openHapusModal', false);

        $this->actingAs($admin)->get(route('admin.pendaftar.detail', ['id' => $pendaftar1->id]))
            ->assertOk()
            ->assertSee('Hapus Pendaftar');

        // Admin menghapus pendaftar 1 -> slot wawancara dilepas, berkas dihapus, riwayat ikut terhapus
        $this->actingAs($admin)
            ->delete(route('admin.pendaftar.destroy', $pendaftar1))
            ->assertRedirect(route('admin.pendaftar.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pendaftars', ['id' => $pendaftar1->id]);
        $this->assertDatabaseMissing('riwayat_pendaftarans', ['pendaftar_id' => $pendaftar1->id]);
        $this->assertSame('Tersedia', $slot->fresh()->status);
        $this->assertNull($slot->fresh()->pendaftar_id);
        $this->assertFileDoesNotExist(public_path('uploads/cv/test-hapus.pdf'));

        // Staff juga dapat menghapus pendaftar lewat portal staff
        $pendaftar2 = Pendaftar::create([
            'name' => 'Pendaftar Dua',
            'nim' => '25/222222/SV/22222',
            'major' => 'TRPL',
            'email' => 'dua@mail.ugm.ac.id',
            'division' => 'Perlombaan',
            'status' => 'Mendaftar',
        ]);

        $this->actingAs($staff)
            ->delete(route('staff.pendaftar.destroy', $pendaftar2))
            ->assertRedirect(route('staff.pendaftar.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pendaftars', ['id' => $pendaftar2->id]);
    }
}
