<?php

namespace Tests\Feature;

use App\Models\JadwalWawancara;
use App\Models\Pendaftar;
use App\Models\PengaturanPendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalWawancaraConfirmationTest extends TestCase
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

    public function test_pendaftar_melihat_halaman_konfirmasi_detail_setelah_konfirmasi_jadwal(): void
    {
        $user = User::create([
            'name' => 'Raka Aditya',
            'email' => 'raka@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        $pendaftar = Pendaftar::create([
            'name' => 'Raka Aditya',
            'email' => 'raka@mail.ugm.ac.id',
            'nim' => '25/123456/SV/11223',
            'major' => 'TRPL',
            'division' => 'Media Creative',
            'status' => 'Lolos Berkas',
        ]);

        $slot = JadwalWawancara::create([
            'tanggal' => '2026-11-13',
            'jam_mulai' => '09:00',
            'jam_selesai' => '09:15',
            'pewawancara' => 'Bima Pratama',
            'durasi_menit' => 15,
            'kuota' => 1,
            'mode' => 'Offline',
            'lokasi' => 'Sekretariat KMID',
            'status' => 'Tersedia',
        ]);

        // Sebelum konfirmasi: form pemilihan jadwal masih tampil
        $this->actingAs($user)->get(route('open-recruitment', ['tab' => 'wawancara']))
            ->assertOk()
            ->assertSee('id="btn-submit-wawancara"', false)
            ->assertDontSee('Kamu Sudah Mengisi Jadwal Wawancara');

        // Submit konfirmasi jadwal wawancara
        $this->actingAs($user)->post(route('open-recruitment.jadwal'), [
            'jadwal_id' => $slot->id,
            'jam_wawancara' => $slot->jam_range,
        ])->assertRedirect(route('open-recruitment', ['tab' => 'wawancara']));

        $pendaftar->refresh();
        $this->assertNotEmpty($pendaftar->interview_time);

        // Setelah konfirmasi: langsung tampil halaman "sudah mengisi" lengkap dengan hari, tanggal, jam, dan pewawancara
        $this->actingAs($user)->get(route('open-recruitment', ['tab' => 'wawancara']))
            ->assertOk()
            ->assertDontSee('id="btn-submit-wawancara"', false)
            ->assertSee('Kamu Sudah Mengisi Jadwal Wawancara')
            ->assertSee('Jumat')
            ->assertSee('13 November 2026')
            ->assertSee('09.00-09.15 WIB')
            ->assertSee('Bima Pratama')
            ->assertSee('Offline');
    }

    public function test_jadwal_yang_dipilihkan_admin_atau_staff_langsung_tampil_di_halaman_jadwal_pendaftar(): void
    {
        $staff = User::create([
            'name' => 'Staff KMID',
            'email' => 'staff-jadwal@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'staff',
        ]);

        $user = User::create([
            'name' => 'Nadia Kusuma',
            'email' => 'nadia@mail.ugm.ac.id',
            'password' => 'secret123',
            'role' => 'pendaftar',
        ]);

        $pendaftar = Pendaftar::create([
            'name' => 'Nadia Kusuma',
            'email' => 'nadia@mail.ugm.ac.id',
            'nim' => '25/777888/SV/77889',
            'major' => 'TRPL',
            'division' => 'Humas & Publikasi',
            'status' => 'Mendaftar',
        ]);

        $slot = JadwalWawancara::create([
            'tanggal' => '2026-11-14',
            'jam_mulai' => '13:30',
            'jam_selesai' => '13:45',
            'pewawancara' => 'Tariq Hifzhillah',
            'durasi_menit' => 15,
            'kuota' => 1,
            'mode' => 'Online',
            'lokasi' => 'Zoom Meeting KMID',
            'status' => 'Tersedia',
        ]);

        // Staff menjadwalkan pendaftar ke slot wawancara
        $this->actingAs($staff)->post(route('staff.pendaftar.assign-jadwal', $slot), [
            'pendaftar_id' => $pendaftar->id,
        ])->assertRedirect();

        $pendaftar->refresh();
        $this->assertSame('Lolos Berkas', $pendaftar->status);
        $this->assertSame('13.30-13.45 WIB', $pendaftar->interview_time);

        // Endpoint polling langsung melaporkan jadwal wawancara aktif
        $this->actingAs($user)->getJson(route('open-recruitment.check-status'))
            ->assertOk()
            ->assertJson([
                'isBerkasDiterima' => true,
                'interview_time' => '13.30-13.45 WIB',
            ]);

        // Saat membuka /open-recruitment, halaman informasi jadwal langsung tampil tanpa form pilih ulang
        $response = $this->actingAs($user)->get(route('open-recruitment'))
            ->assertOk()
            ->assertDontSee('id="btn-submit-wawancara"', false)
            ->assertSee('Jadwal Wawancara Kamu Sudah Ditetapkan')
            ->assertSee('Sabtu')
            ->assertSee('14 November 2026')
            ->assertSee('13.30-13.45 WIB')
            ->assertSee('Tariq Hifzhillah')
            ->assertSee('Online · Zoom Meeting KMID');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<section id="section-wawancara"[^>]*class="portal-section[^"]*"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<section id="section-wawancara"[^>]*hidden/', $html);
    }
}
