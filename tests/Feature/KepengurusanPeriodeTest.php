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
        $r->assertSee('Salin ke periode baru');
        $this->actingAs($admin)->get('/admin/kepengurusan/tambah')->assertOk()->assertSee('Periode 2027/2028');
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
}
