<?php

namespace Tests\Feature;

use App\Models\JadwalWawancara;
use App\Models\Pewawancara;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PewawancaraManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_dan_staff_dapat_mengakses_dan_menambah_pewawancara(): void
    {
        $admin = User::create([
            'name' => 'Admin KMID',
            'email' => 'admin-pw@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $staff = User::create([
            'name' => 'Staff KMID',
            'email' => 'staff-pw@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'staff',
        ]);

        // Admin membuka halaman kelola pewawancara dan menambah pewawancara
        $this->actingAs($admin)->get(route('admin.pendaftar.pewawancara'))
            ->assertOk()
            ->assertSee('Kelola Pewawancara');

        $this->actingAs($admin)->post(route('admin.pendaftar.pewawancara.store'), [
            'name' => 'Dwi Putri Lestari',
            'division' => 'KPSDM',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pendaftar.pewawancara'));

        $this->assertDatabaseHas('pewawancaras', [
            'name' => 'Dwi Putri Lestari',
            'division' => 'KPSDM',
            'is_active' => true,
        ]);

        // Staff menambah pewawancara melalui endpoint AJAX JSON dari Tambah Jadwal
        $this->actingAs($staff)->postJson(route('staff.pendaftar.pewawancara.store'), [
            'name' => 'Rizky Aditya',
            'division' => 'Media Creative',
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('pewawancara.name', 'Rizky Aditya');

        // Pewawancara aktif tampil di halaman Tambah Jadwal dan filter Jadwal Wawancara
        $this->actingAs($admin)->get(route('admin.pendaftar.tambah-jadwal'))
            ->assertOk()
            ->assertSee('Dwi Putri Lestari')
            ->assertSee('Rizky Aditya');

        $this->actingAs($admin)->get(route('admin.pendaftar.wawancara'))
            ->assertOk()
            ->assertSee('Dwi Putri Lestari')
            ->assertSee('Rizky Aditya');
    }

    public function test_admin_dapat_mengubah_toggle_dan_menghapus_pewawancara(): void
    {
        $admin = User::create([
            'name' => 'Admin KMID',
            'email' => 'admin-edit-pw@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $pewawancara = Pewawancara::create([
            'name' => 'Bima Pratama',
            'division' => 'IT',
            'is_active' => true,
        ]);

        $jadwal = JadwalWawancara::create([
            'tanggal' => '2026-12-10',
            'jam_mulai' => '09:00',
            'jam_selesai' => '09:15',
            'pewawancara' => 'Bima Pratama',
            'durasi_menit' => 15,
            'kuota' => 1,
            'mode' => 'Offline',
            'lokasi' => 'Sekretariat KMID',
            'status' => 'Tersedia',
        ]);

        // Update nama pewawancara otomatis menyinkronkan jadwal terkait
        $this->actingAs($admin)->put(route('admin.pendaftar.pewawancara.update', $pewawancara), [
            'name' => 'Bima Pratama Putra',
            'division' => 'Research & Technology',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pendaftar.pewawancara'));

        $this->assertDatabaseHas('pewawancaras', [
            'id' => $pewawancara->id,
            'name' => 'Bima Pratama Putra',
            'division' => 'Research & Technology',
        ]);
        $this->assertDatabaseHas('jadwal_wawancaras', [
            'id' => $jadwal->id,
            'pewawancara' => 'Bima Pratama Putra',
        ]);

        // Toggle nonaktif
        $this->actingAs($admin)->patch(route('admin.pendaftar.pewawancara.toggle', $pewawancara))
            ->assertRedirect(route('admin.pendaftar.pewawancara'));

        $this->assertDatabaseHas('pewawancaras', [
            'id' => $pewawancara->id,
            'is_active' => false,
        ]);

        // Hapus pewawancara
        $this->actingAs($admin)->delete(route('admin.pendaftar.pewawancara.destroy', $pewawancara))
            ->assertRedirect(route('admin.pendaftar.pewawancara'));

        $this->assertDatabaseMissing('pewawancaras', ['id' => $pewawancara->id]);
    }

    public function test_pendaftar_tidak_dapat_mengakses_fitur_pewawancara(): void
    {
        $pendaftar = User::create([
            'name' => 'Pendaftar Biasa',
            'email' => 'pendaftar-pw@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        $this->actingAs($pendaftar)->get(route('admin.pendaftar.pewawancara'))->assertForbidden();
        $this->actingAs($pendaftar)->post(route('admin.pendaftar.pewawancara.store'), ['name' => 'Hack'])->assertForbidden();
    }
}
