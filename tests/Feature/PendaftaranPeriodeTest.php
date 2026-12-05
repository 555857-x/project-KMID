<?php

namespace Tests\Feature;

use App\Models\JadwalWawancara;
use App\Models\Pendaftar;
use App\Models\PengaturanPendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PendaftaranPeriodeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pendaftarUser(): User
    {
        return User::create(['name' => 'Budi', 'email' => 'budi@mail.ugm.ac.id', 'password' => 'x', 'role' => 'pendaftar']);
    }

    private function periode(bool $open, ?string $mulai, ?string $selesai): PengaturanPendaftaran
    {
        $p = PengaturanPendaftaran::current();
        $p->update(['is_open' => $open, 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai]);

        return $p->fresh();
    }

    private function daftar(User $user, string $status = 'Mendaftar'): Pendaftar
    {
        return Pendaftar::create([
            'name' => $user->name, 'nim' => '25/1/SV/1', 'major' => 'TRPL', 'email' => $user->email,
            'division' => 'Media Creative', 'status' => $status,
        ]);
    }

    private function dataForm(array $override = []): array
    {
        return array_merge([
            'nama_lengkap' => 'Budi Baru', 'nim' => '25/1/SV/1', 'asal_prodi' => 'TRPL',
            'divisi_pertama' => 'Web Development', 'no_whatsapp' => '0812',
        ], $override);
    }

    public function test_status_periode_mengikuti_toggle_dan_tanggal(): void
    {
        Carbon::setTestNow('2026-11-10');

        $this->assertTrue($this->periode(true, '2026-11-01', '2026-11-12')->isBerlangsung());
        $this->assertTrue($this->periode(true, null, null)->isBerlangsung());
        $this->assertTrue($this->periode(true, '2026-11-01', '2026-11-10')->isBerlangsung(), 'hari terakhir masih boleh');
        $this->assertFalse($this->periode(true, '2026-11-01', '2026-11-09')->isBerlangsung());
        $this->assertFalse($this->periode(true, '2026-11-11', '2026-11-20')->isBerlangsung());
        $this->assertFalse($this->periode(false, '2026-11-01', '2026-11-12')->isBerlangsung());
    }

    public function test_pendaftar_bisa_ubah_data_selama_periode_berlangsung(): void
    {
        Carbon::setTestNow('2026-11-10');
        $this->periode(true, '2026-11-01', '2026-11-12');
        $user = $this->pendaftarUser();
        $this->daftar($user);

        $this->actingAs($user)->post(route('open-recruitment.store'), $this->dataForm())
            ->assertRedirect(route('open-recruitment'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Web Development', Pendaftar::first()->division);
        $this->actingAs($user)->get(route('open-recruitment'))
            ->assertOk()->assertSee('Batalkan pendaftaran')->assertSee('Simpan Perubahan');
    }

    public function test_ubah_data_ditolak_setelah_periode_ditutup(): void
    {
        Carbon::setTestNow('2026-11-20');
        $this->periode(true, '2026-11-01', '2026-11-12');
        $user = $this->pendaftarUser();
        $this->daftar($user);

        $this->actingAs($user)->post(route('open-recruitment.store'), $this->dataForm())
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame('Media Creative', Pendaftar::first()->division);
        $this->actingAs($user)->get(route('open-recruitment'))
            ->assertOk()->assertDontSee('Batalkan pendaftaran')->assertSee('Tidak bisa diubah');
    }

    public function test_ubah_data_ditolak_kalau_berkas_sudah_diproses(): void
    {
        Carbon::setTestNow('2026-11-10');
        $this->periode(true, '2026-11-01', '2026-11-12');
        $user = $this->pendaftarUser();
        $this->daftar($user, 'Lolos Berkas');

        $this->actingAs($user)->post(route('open-recruitment.store'), $this->dataForm())
            ->assertSessionHasErrors('pendaftaran');
        $this->actingAs($user)->delete(route('open-recruitment.cancel'))
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame(1, Pendaftar::count());

        $this->actingAs($user)->get(route('open-recruitment'))
            ->assertOk()
            ->assertDontSee('id="nav-btn-pendaftaran"', false)
            ->assertDontSee('id="section-pendaftaran"', false)
            ->assertDontSee('Klik untuk upload')
            ->assertDontSee('Simpan Perubahan')
            ->assertDontSee('Batalkan pendaftaran')
            ->assertSee('Riwayat Pendaftaran')
            ->assertSee('Jadwal Wawancara');
    }

    public function test_pendaftar_bisa_batalkan_dan_slot_wawancara_dilepas(): void
    {
        Carbon::setTestNow('2026-11-10');
        $this->periode(true, '2026-11-01', '2026-11-12');
        $user = $this->pendaftarUser();
        $pendaftar = $this->daftar($user);
        $slot = JadwalWawancara::create([
            'tanggal' => '2026-11-15', 'jam_mulai' => '09:00', 'jam_selesai' => '09:15',
            'pewawancara' => 'Kak Rina', 'lokasi' => 'Zoom', 'mode' => 'Online', 'durasi_menit' => 15, 'kuota' => 1, 'status' => 'Terisi', 'pendaftar_id' => $pendaftar->id,
        ]);

        $this->actingAs($user)->delete(route('open-recruitment.cancel'))
            ->assertRedirect(route('open-recruitment'))
            ->assertSessionHas('success');

        $this->assertSame(0, Pendaftar::count());
        $this->assertSame('Tersedia', $slot->fresh()->status);
        $this->assertNull($slot->fresh()->pendaftar_id);
    }

    public function test_batal_ditolak_setelah_periode_ditutup(): void
    {
        Carbon::setTestNow('2026-11-20');
        $this->periode(true, '2026-11-01', '2026-11-12');
        $user = $this->pendaftarUser();
        $this->daftar($user);

        $this->actingAs($user)->delete(route('open-recruitment.cancel'))
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame(1, Pendaftar::count());

        $this->actingAs($user)->get(route('open-recruitment'))
            ->assertOk()
            ->assertDontSee('Klik untuk upload')
            ->assertDontSee('Simpan Perubahan')
            ->assertDontSee('Batalkan pendaftaran')
            ->assertSee('Tidak bisa diubah')
            ->assertSee('Formulir hanya bisa dilihat.');
    }

    public function test_daftar_baru_ditolak_saat_pendaftaran_ditutup(): void
    {
        $this->periode(false, null, null);
        $user = $this->pendaftarUser();

        $this->actingAs($user)->post(route('open-recruitment.store'), $this->dataForm())
            ->assertSessionHasErrors('pendaftaran');

        $this->assertSame(0, Pendaftar::count());
        $this->actingAs($user)->get(route('open-recruitment'))->assertSee('Pendaftaran ditutup.');
    }

    public function test_admin_bisa_simpan_pengaturan_periode(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'adm@mail.ugm.ac.id', 'password' => 'x', 'role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.pendaftar.pengaturan'))->assertOk();

        $this->actingAs($admin)->put(route('admin.pendaftar.pengaturan.update'), [
            'is_open' => '0', 'tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '2026-12-14', 'persyaratan' => 'Syarat baru',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $p = PengaturanPendaftaran::current();
        $this->assertFalse($p->is_open);
        $this->assertSame('2026-12-14', $p->tanggal_selesai->format('Y-m-d'));
        $this->assertSame('Syarat baru', $p->persyaratan);

        $this->actingAs($admin)->put(route('admin.pendaftar.pengaturan.update'), [
            'is_open' => '1', 'tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2026-12-01',
        ])->assertSessionHasErrors('tanggal_selesai');
    }
}
