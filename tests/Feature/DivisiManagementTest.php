<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisiManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_kelola_divisi_otomatis_tersinkron_ke_form_dan_pendaftar(): void
    {
        $admin = User::create([
            'name' => 'Admin Divisi',
            'email' => 'admin-divisi@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $pendaftarUser = User::create([
            'name' => 'Calon Anggota',
            'email' => 'calon@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        $pendaftar = Pendaftar::create([
            'name' => 'Calon Anggota',
            'nim' => '25/100001/SV/10001',
            'major' => 'TRPL',
            'email' => 'calon@mail.ugm.ac.id',
            'division' => 'Media Creative',
            'status' => 'Mendaftar',
        ]);

        // Dashboard kelola divisi menampilkan divisi bawaan
        $this->actingAs($admin)->get(route('admin.pendaftar.divisi'))
            ->assertOk()
            ->assertSee('Media Creative')
            ->assertSee('Perlombaan');

        // Admin menambah divisi baru -> langsung muncul di Oprec, Tambah Pendaftar, dan filter Kelola Akun
        $this->actingAs($admin)->post(route('admin.pendaftar.divisi.store'), [
            'name' => 'Data Science',
            'order' => 9,
            'is_active' => '1',
        ])->assertRedirect(route('admin.pendaftar.divisi'));

        $this->actingAs($pendaftarUser)->get(route('open-recruitment'))
            ->assertOk()
            ->assertSee('Data Science');

        $this->actingAs($admin)->get(route('admin.pendaftar.create'))
            ->assertOk()
            ->assertSee('Data Science');

        $this->actingAs($admin)->get(route('admin.pendaftar.index'))
            ->assertOk()
            ->assertSee('Data Science');

        // Admin mengubah nama "Media Creative" menjadi "Media Digital"
        // -> otomatis memperbarui data pendaftar yang lama serta form Oprec & Tambah Pendaftar
        $mediaCreative = Divisi::where('name', 'Media Creative')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.pendaftar.divisi.update', $mediaCreative), [
            'name' => 'Media Digital',
            'order' => $mediaCreative->order,
            'is_active' => '1',
        ])->assertRedirect(route('admin.pendaftar.divisi'));

        $this->assertSame('Media Digital', $pendaftar->fresh()->division);

        $this->actingAs($pendaftarUser)->get(route('open-recruitment'))
            ->assertOk()
            ->assertSee('Media Digital')
            ->assertDontSee('value="Media Creative"', false);

        $this->actingAs($admin)->get(route('admin.pendaftar.create'))
            ->assertOk()
            ->assertSee('Media Digital')
            ->assertDontSee('<option value="Media Creative"', false);

        $this->actingAs($admin)->get(route('admin.pendaftar.index', ['division' => 'Media Digital']))
            ->assertOk()
            ->assertSee('Calon Anggota');

        // Admin menonaktifkan divisi "Data Science" -> tidak tampil di pilihan Oprec
        $dataScience = Divisi::where('name', 'Data Science')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.pendaftar.divisi.update', $dataScience), [
            'name' => 'Data Science',
            'order' => $dataScience->order,
        ])->assertRedirect(route('admin.pendaftar.divisi'));

        $this->actingAs($pendaftarUser)->get(route('open-recruitment'))
            ->assertOk()
            ->assertDontSee('value="Data Science"', false);

        // Admin mengubah divisi pendaftar tertentu dari halaman Detail Pendaftar
        $this->actingAs($admin)->post(route('admin.pendaftar.divisi-pendaftar', $pendaftar), [
            'division' => 'Perlombaan',
        ])->assertRedirect();

        $this->assertSame('Perlombaan', $pendaftar->fresh()->division);
    }

    public function test_admin_dan_staff_dapat_mengaktifkan_dan_menonaktifkan_divisi_dengan_tombol_toggle(): void
    {
        $admin = User::create([
            'name' => 'Admin Divisi',
            'email' => 'admin-toggle@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $staff = User::create([
            'name' => 'Staff Divisi',
            'email' => 'staff-toggle@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'staff',
        ]);

        $pendaftarUser = User::create([
            'name' => 'Peserta Toggle',
            'email' => 'peserta-toggle@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        $divisi = Divisi::create([
            'name' => 'UI/UX Research',
            'order' => 20,
            'is_active' => true,
        ]);

        // Saat aktif: tombol Nonaktifkan tampil di halaman Kelola Divisi dan nama divisi muncul di Oprec + filter Kelola Akun
        $this->actingAs($admin)->get(route('admin.pendaftar.divisi'))
            ->assertOk()
            ->assertSee('Nonaktifkan');

        $this->actingAs($pendaftarUser)->get(route('open-recruitment'))
            ->assertOk()
            ->assertSee('UI/UX Research');

        $this->actingAs($admin)->get(route('admin.pendaftar.index'))
            ->assertOk()
            ->assertSee('<option value="UI/UX Research"', false);

        // Nonaktifkan lewat tombol toggle admin
        $this->actingAs($admin)->patch(route('admin.pendaftar.divisi.toggle', $divisi))
            ->assertRedirect(route('admin.pendaftar.divisi'));

        $this->assertFalse($divisi->fresh()->is_active);

        // Saat nonaktif: tombol Aktifkan tampil di Kelola Divisi, tetapi tidak tampil di Oprec & filter Kelola Akun
        $this->actingAs($admin)->get(route('admin.pendaftar.divisi'))
            ->assertOk()
            ->assertSee('Aktifkan');

        $this->actingAs($pendaftarUser)->get(route('open-recruitment'))
            ->assertOk()
            ->assertDontSee('UI/UX Research');

        $this->actingAs($admin)->get(route('admin.pendaftar.index'))
            ->assertOk()
            ->assertDontSee('<option value="UI/UX Research"', false);

        // Staff dapat mengaktifkan kembali lewat tombol toggle staff -> tampil lagi di Oprec
        $this->actingAs($staff)->patch(route('staff.pendaftar.divisi.toggle', $divisi))
            ->assertRedirect(route('staff.pendaftar.divisi'));

        $this->assertTrue($divisi->fresh()->is_active);

        $this->actingAs($pendaftarUser)->get(route('open-recruitment'))
            ->assertOk()
            ->assertSee('UI/UX Research');
    }
}
