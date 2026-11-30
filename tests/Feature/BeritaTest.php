<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\User;
use Database\Seeders\BeritaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeritaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        (new BeritaSeeder)->run();
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin-b@mail.ugm.ac.id', 'password' => 'x', 'role' => 'admin']);
    }

    public function test_information_menampilkan_carousel_dan_info_kompetisi(): void
    {
        $this->get('/information')->assertOk()
            ->assertSee('Berita terbaru')
            ->assertSee('Open Recruitment Pengurus KMID 2026/2027 Resmi Dibuka')
            ->assertSee('Pendaftaran Seleksi Internal LIDM 2027 Dibuka')
            ->assertDontSee('Draf: Jadwal Wawancara');
    }

    public function test_galeri_dan_prestasi_mengambil_sesuai_kategori(): void
    {
        $this->get('/activities')->assertOk()
            ->assertSee('Hands-on UI/UX Prototyping')
            ->assertSee(route('berita.show', 'hands-on-uiux-prototyping-modern-frontend-clinic'))
            ->assertDontSee('Pendaftaran Seleksi Internal LIDM 2027');

        $this->get('/impact')->assertOk()
            ->assertSee('EduQuest Interactive Raih Medali Emas LIDM 2024')
            ->assertSee('Emas • LIDM 2024')
            ->assertDontSee('Affinity Mapping Ide Solusi');
    }

    public function test_filter_kategori_dan_keyword(): void
    {
        $this->get('/berita?kategori=prestasi')->assertOk()
            ->assertSee('SignEdu Raih Penghargaan Poster Terbaik')
            ->assertDontSee('Temu Akrab &amp; Welcoming Party', false);

        $this->get('/berita?tag=lidm-2024')->assertOk()
            ->assertSee('Mikrolearn.id')
            ->assertSee('#LIDM 2024')
            ->assertDontSee('Pitch Deck Live Presentation');

        $this->get('/berita?q=Gemastik')->assertOk()->assertSee('Gemastik XIX');
    }

    public function test_keyword_tetap_jalan_lewat_database_seeder(): void
    {
        // DatabaseSeeder memakai WithoutModelEvents, indeks tag harus tetap terisi
        Berita::query()->delete();
        $this->seed();

        $this->assertNotNull(Berita::where('judul', 'like', 'EduQuest%')->value('tag_index'));
        $this->get('/berita?tag=lidm-2024')->assertOk()->assertSee('Mikrolearn.id');
    }

    public function test_detail_berita_dan_berita_terkait(): void
    {
        $b = Berita::where('judul', 'like', 'EduQuest%')->first();

        $this->get(route('berita.show', $b))->assertOk()
            ->assertSee($b->judul)
            ->assertSee('Berita terkait')
            ->assertSee('#Gamifikasi');
    }

    public function test_draf_dan_jadwal_masa_depan_tidak_bisa_dibuka(): void
    {
        $this->get('/berita/draf-jadwal-wawancara-oprec-tahap-2')->assertNotFound();

        Berita::first()->update(['published_at' => now()->addDay()]);
        $this->get(route('berita.show', Berita::first()))->assertNotFound();
    }

    public function test_admin_crud_berita(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/berita')->assertOk()->assertSee('Daftar berita');
        $this->actingAs($admin)->get('/admin/berita/tambah')->assertOk();

        $this->actingAs($admin)->post('/admin/berita', [
            'judul' => 'Workshop Figma Dasar',
            'kategori' => 'kegiatan',
            'label' => 'Workshop',
            'ringkasan' => 'Belajar Figma dari nol.',
            'isi' => "Paragraf satu.\n\nParagraf dua.",
            'tags' => 'Figma, UI/UX, figma, A, B, C',
            'status' => 'Dipublikasikan',
            'cover' => UploadedFile::fake()->image('cover.jpg', 1600, 1000),
        ])->assertRedirect('/admin/berita');

        $b = Berita::where('judul', 'Workshop Figma Dasar')->first();
        $this->assertSame('workshop-figma-dasar', $b->slug);
        $this->assertSame(['Figma', 'UI/UX', 'A', 'B', 'C'], $b->tags);
        $this->assertNotNull($b->published_at);
        Storage::disk('public')->assertExists($b->cover);

        $this->get('/activities')->assertSee('Workshop Figma Dasar');
        $this->get('/berita?tag=figma')->assertSee('Workshop Figma Dasar');

        $this->actingAs($admin)->put(route('admin.berita.update', $b), [
            'judul' => 'Workshop Figma Lanjutan',
            'kategori' => 'kegiatan',
            'ringkasan' => 'x',
            'isi' => 'y',
            'status' => 'Draf',
        ])->assertRedirect('/admin/berita');
        $b->refresh();
        $this->assertSame('workshop-figma-lanjutan', $b->slug);
        $this->get(route('berita.show', $b))->assertNotFound();

        $cover = $b->cover;
        $this->actingAs($admin)->delete(route('admin.berita.destroy', $b))->assertRedirect('/admin/berita');
        $this->assertDatabaseMissing('beritas', ['id' => $b->id]);
        Storage::disk('public')->assertMissing($cover);
    }

    public function test_staff_tidak_bisa_kelola_berita(): void
    {
        $staff = User::create(['name' => 'S', 'email' => 'staff-b@mail.ugm.ac.id', 'password' => 'x', 'role' => 'staff']);
        $this->assertContains($this->actingAs($staff)->get('/admin/berita')->status(), [302, 403]);
        $this->assertContains($this->actingAs($staff)->post('/admin/berita', ['judul' => 'x'])->status(), [302, 403]);
        $this->assertSame(13, Berita::count());
    }

    public function test_halaman_tetap_jalan_tanpa_berita(): void
    {
        Berita::query()->delete();

        $this->get('/information')->assertOk()->assertDontSee('Berita terbaru')->assertSee('Belum ada info kompetisi');
        $this->get('/activities')->assertOk()->assertSee('Hands-on UI/UX Prototyping'); // galeri statis lama
        $this->get('/impact')->assertOk()->assertSee('Belum ada prestasi');
        $this->get('/berita')->assertOk()->assertSee('Belum ada berita yang cocok');
    }
}
