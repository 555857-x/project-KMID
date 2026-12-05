<?php

namespace Tests\Feature;

use App\Models\Pendaftar;
use App\Models\PengaturanPendaftaran;
use App\Models\RiwayatPendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        PengaturanPendaftaran::current()->update([
            'is_open' => true,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ]);
    }

    public function test_dashboard_riwayat_tampil_otomatis_setelah_pendaftar_mengisi_berkas(): void
    {
        $admin = User::create([
            'name' => 'Admin KMID',
            'email' => 'admin-riwayat@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $user = User::create([
            'name' => 'Sinta Dewi',
            'email' => 'sinta@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        // Belum isi berkas: menu riwayat belum muncul, menu pengisian berkas oprec tampil
        $this->actingAs($user)->get(route('open-recruitment'))
            ->assertOk()
            ->assertSee('Pengisian Berkas')
            ->assertDontSee('id="nav-btn-riwayat"', false)
            ->assertDontSee('id="section-riwayat"', false);

        // Mengirim berkas pendaftaran pertama kali beserta pilihan 1, pilihan 2, dan alasan masing-masing
        $this->actingAs($user)->post(route('open-recruitment.store'), [
            'nama_lengkap' => 'Sinta Dewi',
            'nim' => '25/555111/SV/22111',
            'asal_prodi' => 'TRPL',
            'divisi_pertama' => 'Media Creative',
            'alasan_divisi_pertama' => 'Tertarik desain UI/UX',
            'divisi_kedua' => 'Humas & Publikasi',
            'alasan_divisi_2' => 'Suka komunikasi publik',
            'no_whatsapp' => '08123456789',
        ])->assertRedirect(route('open-recruitment'));

        $pendaftar = Pendaftar::where('email', 'sinta@mail.ugm.ac.id')->firstOrFail();

        $this->assertSame('Media Creative', $pendaftar->division);
        $this->assertSame('Tertarik desain UI/UX', $pendaftar->motivation);
        $this->assertSame('Humas & Publikasi', $pendaftar->division_2);
        $this->assertSame('Suka komunikasi publik', $pendaftar->motivation_2);

        $this->assertDatabaseHas('riwayat_pendaftarans', [
            'pendaftar_id' => $pendaftar->id,
            'judul' => 'Pendaftaran & Berkas Dikirim',
            'divisi_saat_itu' => 'Media Creative',
        ]);

        // Setelah mengisi berkas, dashboard riwayat langsung tampil dan berisi pilihan 1 & 2 beserta alasannya
        $this->actingAs($user)->get(route('open-recruitment'))
            ->assertOk()
            ->assertSee('id="nav-btn-riwayat"', false)
            ->assertSee('id="section-riwayat"', false)
            ->assertSee('Ringkasan Data &amp; Berkas Terkirim', false)
            ->assertSee('Pendaftaran &amp; Berkas Dikirim', false)
            ->assertSee('25/555111/SV/22111')
            ->assertSee('Media Creative')
            ->assertSee('Tertarik desain UI/UX')
            ->assertSee('Humas &amp; Publikasi', false)
            ->assertSee('Suka komunikasi publik');

        // Peserta memperbarui data pendaftaran -> tercatat di riwayat
        $this->actingAs($user)->post(route('open-recruitment.store'), [
            'nama_lengkap' => 'Sinta Dewi',
            'nim' => '25/555111/SV/22111',
            'asal_prodi' => 'TRPL',
            'divisi_pertama' => 'Perlombaan',
            'alasan_divisi_pertama' => 'Ingin ikut lomba',
            'divisi_kedua' => 'ITDP',
            'alasan_divisi_2' => 'Ingin belajar pengembangan IT',
            'no_whatsapp' => '08123456789',
        ])->assertRedirect(route('open-recruitment'));

        $this->assertSame(2, RiwayatPendaftaran::where('pendaftar_id', $pendaftar->id)->count());

        // Admin mengubah status menjadi Lolos Berkas -> tercatat di riwayat dan bisa dilihat di tab riwayat
        $this->actingAs($admin)->post(route('admin.pendaftar.status', $pendaftar), [
            'status' => 'Lolos Berkas',
        ])->assertRedirect();

        $this->actingAs($user)->get(route('open-recruitment', ['tab' => 'riwayat']))
            ->assertOk()
            ->assertDontSee('id="nav-btn-pendaftaran"', false)
            ->assertDontSee('id="section-pendaftaran"', false)
            ->assertSee('Data &amp; Berkas Diperbarui', false)
            ->assertSee('Status Diperbarui Admin', false)
            ->assertSee('Status pendaftaran berubah menjadi Lolos Berkas.');

        // Admin meloloskan wawancara di Divisi 2 (ITDP) -> riwayat tetap tampil di portal lolos
        $this->actingAs($admin)->post(route('admin.pendaftar.status', $pendaftar), [
            'decision_slot' => 2,
            'decision_action' => 'accept',
            'target_stage' => 'Lolos Wawancara',
        ])->assertRedirect();

        $this->actingAs($user)->get(route('open-recruitment', ['tab' => 'riwayat']))
            ->assertRedirect(route('pendaftar.lolos', ['tab' => 'riwayat']));

        $lolosResponse = $this->actingAs($user)->get(route('pendaftar.lolos', ['tab' => 'riwayat']))
            ->assertOk()
            ->assertSee('id="nav-btn-riwayat"', false)
            ->assertSee('id="section-riwayat"', false)
            ->assertSee('Riwayat Pendaftaran')
            ->assertSee('Perlombaan')
            ->assertSee('Ingin ikut lomba')
            ->assertSee('ITDP')
            ->assertSee('Ingin belajar pengembangan IT')
            ->assertSee('Lolos Wawancara · ITDP');

        $html = $lolosResponse->getContent();
        $this->assertDoesNotMatchRegularExpression('/<section id="section-riwayat"[^>]*hidden/', $html);
    }
}
