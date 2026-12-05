<?php

namespace Tests\Feature;

use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaAkunFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_kelola_akun_memiliki_filter_dropdown_divisi_pilihan(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin-filter@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        Pendaftar::create([
            'name' => 'Budi Teknologi',
            'nim' => '22/111111/SV/11111',
            'major' => 'TRPL',
            'email' => 'budi@mail.ugm.ac.id',
            'division' => 'Teknologi',
            'status' => 'Mendaftar',
        ]);

        Pendaftar::create([
            'name' => 'Sari Kreatif',
            'nim' => '22/222222/SV/22222',
            'major' => 'DKV',
            'email' => 'sari@mail.ugm.ac.id',
            'division' => 'Media Creative',
            'status' => 'Lolos Berkas',
        ]);

        Pendaftar::create([
            'name' => 'Adi Riset',
            'nim' => '22/333333/SV/33333',
            'major' => 'Ilkom',
            'email' => 'adi@mail.ugm.ac.id',
            'division' => 'Teknologi',
            'status' => 'Lolos Berkas',
        ]);

        // Halaman awal menampilkan dropdown divisi beserta pilihan divisinya
        $this->actingAs($admin)->get('/admin/kelola-akun')
            ->assertOk()
            ->assertSee('name="division"', false)
            ->assertSee('Semua divisi')
            ->assertSee('Teknologi')
            ->assertSee('Media Creative')
            ->assertSee('Budi Teknologi')
            ->assertSee('Sari Kreatif');

        // Filter berdasarkan divisi "Teknologi"
        $this->actingAs($admin)->get('/admin/kelola-akun?division=Teknologi')
            ->assertOk()
            ->assertSee('Budi Teknologi')
            ->assertSee('Adi Riset')
            ->assertDontSee('Sari Kreatif');

        // Kombinasi filter divisi + status
        $this->actingAs($admin)->get('/admin/kelola-akun?division=Teknologi&status='.urlencode('Lolos Berkas'))
            ->assertOk()
            ->assertSee('Adi Riset')
            ->assertDontSee('Budi Teknologi')
            ->assertDontSee('Sari Kreatif');

        // Memilih "Semua divisi" menampilkan semua data
        $this->actingAs($admin)->get('/admin/kelola-akun?division='.urlencode('Semua divisi'))
            ->assertOk()
            ->assertSee('Budi Teknologi')
            ->assertSee('Sari Kreatif')
            ->assertSee('Adi Riset');
    }
}
