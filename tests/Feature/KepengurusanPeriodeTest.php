<?php

namespace Tests\Feature;

use App\Models\Kepengurusan as K;
use App\Models\User;
use Database\Seeders\KepengurusanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KepengurusanPeriodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        (new KepengurusanSeeder)->run();
    }

    public function test_struktur_kepengurusan_per_periode(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'admin-test@mail.ugm.ac.id', 'password' => 'x', 'role' => 'admin']);
        $r = $this->get('/about');
        $r->assertOk();
        $r->assertSee('Periode 2025/2026');
        $r->assertSee('Dr. Ir. Tariq Hifzhillah, M.Eng.');
        $r->assertDontSee('Koordinator Media Creative');
        $r = $this->actingAs($admin)->get('/admin/kepengurusan');
        $r->assertOk();
        $r->assertSee('4 data pengurus · 3 dipublikasikan · 1 draf');
        $r->assertDontSee('Salin ke periode baru');
        $this->actingAs($admin)->get('/admin/kepengurusan/tambah')->assertOk()->assertSee('period_start')->assertSee('period_end');
        $this->actingAs($admin)->get('/admin/kepengurusan/'.K::first()->id.'/edit')->assertOk();
        $this->actingAs($admin)->post('/admin/kepengurusan/salin-periode', ['from_period' => 'Periode 2025/2026', 'to_period' => 'Periode 2026/2027'])->assertRedirect();
        $this->assertSame(4, K::forPeriod('Periode 2026/2027')->where('status', 'Draf')->count());
        $this->actingAs($admin)->post('/admin/kepengurusan/salin-periode', ['from_period' => 'Periode 2025/2026', 'to_period' => 'Periode 2026/2027'])->assertSessionHasErrors('to_period');
        $this->get('/about')->assertDontSee('Periode 2026/2027');
        K::forPeriod('Periode 2026/2027')->where('position', 'Ketua Umum')->update(['status' => 'Dipublikasikan', 'name' => 'Ketua Baru 2026']);
        $this->get('/about')->assertSee('Periode 2026/2027')->assertSee('Ketua Baru 2026')->assertDontSee('Dr. Ir. Tariq');
        $this->get('/about?periode=2025')->assertDontSee('Ketua Baru 2026')->assertSee('Dr. Ir. Tariq');
        $this->get('/about?periode=1999')->assertSee('Ketua Baru 2026');
        $this->actingAs($admin)->get('/admin/kepengurusan')->assertSee('4 data pengurus · 1 dipublikasikan · 3 draf');
        $this->actingAs($admin)->get('/admin/kepengurusan?period=Semua+periode')->assertSee('8 data pengurus');
        @mkdir(public_path('uploads/kepengurusan'), 0777, true);
        file_put_contents(public_path('uploads/kepengurusan/test-periode.png'), 'x');
        K::where('position', 'Ketua Umum')->update(['photo_url' => 'uploads/kepengurusan/test-periode.png']);
        $b = K::forPeriod('Periode 2026/2027')->where('position', 'Ketua Umum')->first();
        $this->actingAs($admin)->delete('/admin/kepengurusan/'.$b->id)->assertRedirect();
        $this->assertFileExists(public_path('uploads/kepengurusan/test-periode.png'));
        $this->get('/about')->assertSee('uploads/kepengurusan/test-periode.png');
        $this->actingAs($admin)->post('/admin/kepengurusan/tambah', ['name' => 'X', 'group' => 'Pembina Komunitas', 'position' => 'P', 'period' => '2027', 'status' => 'Draf'])->assertSessionHasErrors('period');
        @unlink(public_path('uploads/kepengurusan/test-periode.png'));
        K::query()->delete();
        $this->get('/about')->assertOk()->assertSee('belum dipublikasikan');
    }

    public function test_periode_custom_dan_normalisasi_bisa_diisi_bebas(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'admin-custom@mail.ugm.ac.id', 'password' => 'x', 'role' => 'admin']);

        // Tambah pengurus dengan 2 input tahun (Periode 2023 / 2024 -> "Periode 2023/2024")
        $this->actingAs($admin)->post('/admin/kepengurusan/tambah', [
            'name' => 'Pengurus 2023',
            'group' => 'Pembina Komunitas',
            'position' => 'Pembina',
            'period_start' => '2023',
            'period_end' => '2024',
            'status' => 'Dipublikasikan',
        ])->assertRedirect(route('admin.kepengurusan'));

        // Tambah pengurus dengan 2 input tahun lain (Periode 2024 / 2025 -> "Periode 2024/2025")
        $this->actingAs($admin)->post('/admin/kepengurusan/tambah', [
            'name' => 'Pengurus 2024',
            'group' => 'Badan Pengurus Harian (BPH)',
            'position' => 'Ketua Umum',
            'period_start' => '2024',
            'period_end' => '2025',
            'status' => 'Dipublikasikan',
        ])->assertRedirect(route('admin.kepengurusan'));

        $this->assertDatabaseHas('kepengurusans', ['name' => 'Pengurus 2023', 'period' => 'Periode 2023/2024']);
        $this->assertDatabaseHas('kepengurusans', ['name' => 'Pengurus 2024', 'period' => 'Periode 2024/2025']);

        // Edit periode: form harus terisi tahun mulai dan tahun selesai masing-masing
        $pengurus2024 = K::where('name', 'Pengurus 2024')->firstOrFail();
        $this->actingAs($admin)->get('/admin/kepengurusan/'.$pengurus2024->id.'/edit')
            ->assertOk()
            ->assertSee('value="2024"', false)
            ->assertSee('value="2025"', false);

        // Tahun selesai lebih kecil dari tahun mulai harus ditolak
        $this->actingAs($admin)->post('/admin/kepengurusan/tambah', [
            'name' => 'Pengurus Salah',
            'group' => 'Pembina Komunitas',
            'position' => 'Pembina',
            'period_start' => '2026',
            'period_end' => '2024',
            'status' => 'Draf',
        ])->assertSessionHasErrors('period_end');

        $this->actingAs($admin)->put('/admin/kepengurusan/'.$pengurus2024->id, [
            'name' => 'Pengurus 2024',
            'group' => 'Badan Pengurus Harian (BPH)',
            'position' => 'Ketua Umum',
            'period_start' => '2029',
            'period_end' => '2030',
            'status' => 'Dipublikasikan',
        ])->assertRedirect(route('admin.kepengurusan'));

        $this->assertSame('Periode 2029/2030', $pengurus2024->fresh()->period);

        // Filter tabel (Dari / Ke) mengikuti periode yang sudah dimasukkan di Tambah Pengurus
        $this->actingAs($admin)->get('/admin/kepengurusan')
            ->assertOk()
            ->assertSee('name="period_from"', false)
            ->assertSee('name="period_to"', false)
            ->assertSee('Periode 2029/2030')
            ->assertSee('Periode 2023/2024');

        // Filter rentang dari periode pertama (2023/2024) ke periode tertentu (2025/2026)
        $this->actingAs($admin)->get('/admin/kepengurusan?period_from='.urlencode('Periode 2023/2024').'&period_to='.urlencode('Periode 2025/2026'))
            ->assertOk()
            ->assertSee('Pengurus 2023')
            ->assertSee('Dr. Ir. Tariq Hifzhillah, M.Eng.')
            ->assertDontSee('Pengurus 2024');

        // Filter rentang periode 2029/2030 ke 2029/2030
        $this->actingAs($admin)->get('/admin/kepengurusan?period_from='.urlencode('Periode 2029/2030').'&period_to='.urlencode('Periode 2029/2030'))
            ->assertOk()
            ->assertSee('Pengurus 2024')
            ->assertDontSee('Pengurus 2023');

        // Filter semua periode lewat dropdown Dari/Ke
        $this->actingAs($admin)->get('/admin/kepengurusan?period_from=Semua&period_to=Semua')
            ->assertOk()
            ->assertSee('Pengurus 2023')
            ->assertSee('Pengurus 2024');

        // Salin ke periode baru menggunakan dropdown Dari / Ke
        $this->actingAs($admin)->post('/admin/kepengurusan/salin-periode', [
            'from_period' => 'Periode 2029/2030',
            'to_period' => 'Periode 2030/2031',
        ])->assertRedirect();

        $this->assertSame(1, K::forPeriod('Periode 2030/2031')->where('status', 'Draf')->count());

        // Halaman publik bisa menampilkan periode tersimpan
        $this->get('/about?periode=2029')
            ->assertOk()
            ->assertSee('Periode 2029/2030')
            ->assertSee('Pengurus 2024');
    }
}
