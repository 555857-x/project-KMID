<?php

namespace Tests\Feature;

use App\Models\Guidebook;
use App\Models\InfoKompetisi;
use App\Models\Persyaratan;
use App\Models\PrestasiLidm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KontenManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_crud_prestasi_lidm_dan_tampil_di_halaman_impact(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->get(route('admin.prestasi-lidm'))
            ->assertOk()
            ->assertSee('Tambah Prestasi')
            ->assertSee(route('admin.prestasi-lidm.create'), false);

        $this->actingAs($admin)->get(route('admin.prestasi-lidm.create'))
            ->assertOk()
            ->assertSee('Tambah Prestasi LIDM')
            ->assertSee('Publikasikan Prestasi');

        // Tambah prestasi (Dipublikasikan)
        $this->actingAs($admin)->post(route('admin.prestasi-lidm.store'), [
            'title' => 'EduQuest Interactive',
            'description' => 'Platform gamifikasi pembelajaran adaptif untuk daerah 3T.',
            'medal' => 'EMAS',
            'year' => 2024,
            'division' => 'Inovasi Pembelajaran Digital',
            'team_name' => 'Tim EduQuest',
            'status' => 'Dipublikasikan',
        ])->assertRedirect(route('admin.prestasi-lidm'));

        $prestasi = PrestasiLidm::where('title', 'EduQuest Interactive')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.prestasi-lidm.edit', $prestasi))
            ->assertOk()
            ->assertSee('Edit Prestasi LIDM')
            ->assertSee('EduQuest Interactive');

        // Tampil di admin dan di halaman publik /impact
        $this->actingAs($admin)->get(route('admin.prestasi-lidm', ['search' => 'EduQuest']))
            ->assertOk()
            ->assertSee('EduQuest Interactive')
            ->assertSee('EMAS · LIDM 2024');

        $this->get(route('impact'))
            ->assertOk()
            ->assertSee('EduQuest Interactive');

        // Edit ke Draf -> tidak lagi muncul di /impact
        $this->actingAs($admin)->put(route('admin.prestasi-lidm.update', $prestasi), [
            'title' => 'EduQuest v2',
            'description' => 'Versi terbaru platform.',
            'medal' => 'PERAK',
            'year' => 2025,
            'division' => 'ITDP',
            'status' => 'Draf',
        ])->assertRedirect(route('admin.prestasi-lidm'));

        $this->assertDatabaseHas('prestasi_lidms', [
            'id' => $prestasi->id,
            'title' => 'EduQuest v2',
            'status' => 'Draf',
        ]);

        $this->get(route('impact'))->assertDontSee('EduQuest v2');

        // Hapus prestasi
        $this->actingAs($admin)->delete(route('admin.prestasi-lidm.destroy', $prestasi))
            ->assertRedirect(route('admin.prestasi-lidm'));

        $this->assertDatabaseMissing('prestasi_lidms', ['id' => $prestasi->id]);
    }

    public function test_admin_crud_info_kompetisi_dan_tampil_di_halaman_information(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->get(route('admin.info-kompetisi'))
            ->assertOk()
            ->assertSee('Tambah Info')
            ->assertSee(route('admin.info-kompetisi.create'), false);

        $this->actingAs($admin)->get(route('admin.info-kompetisi.create'))
            ->assertOk()
            ->assertSee('Tambah Info Kompetisi Nasional')
            ->assertSee('Publikasikan Info');

        // Tambah info kompetisi
        $this->actingAs($admin)->post(route('admin.info-kompetisi.store'), [
            'title' => 'LIDM Puspresnas 2025',
            'description' => 'Kompetisi inovasi digital mahasiswa tingkat nasional.',
            'organizer' => 'Puspresnas',
            'year' => 2025,
            'deadline' => '15 Maret 2025',
            'notes' => 'Pengumpulan internal UGM',
            'link' => 'https://pusatprestasinasional.kemdikbud.go.id',
            'status' => 'Dipublikasikan',
        ])->assertRedirect(route('admin.info-kompetisi'));

        $info = InfoKompetisi::where('title', 'LIDM Puspresnas 2025')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.info-kompetisi.edit', $info))
            ->assertOk()
            ->assertSee('Edit Info Kompetisi Nasional')
            ->assertSee('LIDM Puspresnas 2025');

        $this->actingAs($admin)->get(route('admin.info-kompetisi', ['year' => 2025]))
            ->assertOk()
            ->assertSee('LIDM Puspresnas 2025');

        $this->get(route('information'))
            ->assertOk()
            ->assertSee('LIDM Puspresnas 2025')
            ->assertSee('Tenggat: 15 Maret 2025');

        // Edit ke Draf -> tersembunyi dari /information
        $this->actingAs($admin)->put(route('admin.info-kompetisi.update', $info), [
            'title' => 'GEMASTIK 2025',
            'description' => 'Kompetisi TIK nasional.',
            'organizer' => 'Belmawa',
            'year' => 2025,
            'deadline' => '20 April 2025',
            'status' => 'Draf',
        ])->assertRedirect(route('admin.info-kompetisi'));

        $this->get(route('information'))->assertDontSee('GEMASTIK 2025');

        // Hapus info
        $this->actingAs($admin)->delete(route('admin.info-kompetisi.destroy', $info))
            ->assertRedirect(route('admin.info-kompetisi'));

        $this->assertDatabaseMissing('info_kompetisis', ['id' => $info->id]);
    }

    public function test_admin_crud_persyaratan_dan_unggah_guidebook(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->get(route('admin.persyaratan-guidebook'))
            ->assertOk()
            ->assertSee('Tambah Persyaratan')
            ->assertSee(route('admin.persyaratan-guidebook.create'), false);

        $this->actingAs($admin)->get(route('admin.persyaratan-guidebook.create'))
            ->assertOk()
            ->assertSee('Tambah Persyaratan Divisi')
            ->assertSee('Publikasikan Persyaratan');

        // Tambah persyaratan
        $this->actingAs($admin)->post(route('admin.persyaratan-guidebook.store'), [
            'division' => 'Media Creative',
            'summary' => 'Figma, Design Thinking, kolaborasi & portofolio',
            'details' => 'Melampirkan minimal 2 karya desain.',
            'status' => 'Dipublikasikan',
        ])->assertRedirect(route('admin.persyaratan-guidebook'));

        $persyaratan = Persyaratan::where('division', 'Media Creative')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.persyaratan-guidebook.edit', $persyaratan))
            ->assertOk()
            ->assertSee('Edit Persyaratan Divisi')
            ->assertSee('Media Creative');

        // Filter search
        $this->actingAs($admin)->get(route('admin.persyaratan-guidebook', ['search' => 'Figma']))
            ->assertOk()
            ->assertSee('Media Creative');

        // Edit persyaratan
        $this->actingAs($admin)->put(route('admin.persyaratan-guidebook.update', $persyaratan), [
            'division' => 'Media Creative',
            'summary' => 'UI/UX, Figma, dan portofolio visual.',
            'status' => 'Draf',
        ])->assertRedirect(route('admin.persyaratan-guidebook'));

        $this->assertDatabaseHas('persyaratans', [
            'id' => $persyaratan->id,
            'summary' => 'UI/UX, Figma, dan portofolio visual.',
            'status' => 'Draf',
        ]);

        // Unggah Guidebook PDF
        $this->actingAs($admin)->post(route('admin.persyaratan-guidebook.upload'), [
            'title' => 'Guidebook Oprec KMID 2026',
            'version' => 'v2.0',
            'guidebook_file' => UploadedFile::fake()->create('guidebook-kmid.pdf', 512, 'application/pdf'),
        ])->assertRedirect(route('admin.persyaratan-guidebook'));

        $guidebook = Guidebook::where('is_active', true)->firstOrFail();
        $this->assertSame('Guidebook Oprec KMID 2026', $guidebook->title);
        Storage::disk('public')->assertExists($guidebook->file_path);

        // Hapus persyaratan
        $this->actingAs($admin)->delete(route('admin.persyaratan-guidebook.destroy', $persyaratan))
            ->assertRedirect(route('admin.persyaratan-guidebook'));

        $this->assertDatabaseMissing('persyaratans', ['id' => $persyaratan->id]);
    }

    public function test_staff_tidak_bisa_mengakses_pengelolaan_prestasi_info_atau_persyaratan(): void
    {
        $staff = $this->createUser('staff');

        $this->assertContains($this->actingAs($staff)->post(route('admin.prestasi-lidm.store'), [])->status(), [302, 403]);
        $this->assertContains($this->actingAs($staff)->post(route('admin.info-kompetisi.store'), [])->status(), [302, 403]);
        $this->assertContains($this->actingAs($staff)->post(route('admin.persyaratan-guidebook.store'), [])->status(), [302, 403]);
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.uniqid().'@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => $role,
        ]);
    }
}
