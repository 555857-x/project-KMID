<?php

namespace Tests\Feature\Api;

use App\Mail\OtpCodeMail;
use App\Models\Divisi;
use App\Models\InfoKompetisi;
use App\Models\JadwalWawancara;
use App\Models\Pendaftar;
use App\Models\PengaturanPendaftaran;
use App\Models\Persyaratan;
use App\Models\PrestasiLidm;
use App\Models\User;
use Database\Seeders\BeritaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'budi@mail.ugm.ac.id'): User
    {
        return User::create(['name' => 'Budi', 'email' => $email, 'password' => 'rahasia123', 'role' => 'pendaftar']);
    }

    private function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'Accept' => 'application/json'];
    }

    private function captureOtp(): string
    {
        $code = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    public function test_login_berhasil_dan_salah(): void
    {
        $this->user();

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@mail.ugm.ac.id', 'password' => 'salah'])
            ->assertStatus(422)->assertJsonPath('errors.email.0', 'Email atau kata sandi yang dimasukkan tidak sesuai.');

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@gmail.com', 'password' => 'rahasia123'])
            ->assertStatus(422)->assertJsonValidationErrors('email');

        $token = $this->postJson('/api/v1/auth/login', ['email' => 'budi@mail.ugm.ac.id', 'password' => 'rahasia123'])
            ->assertOk()->assertJsonPath('user.role', 'pendaftar')->json('token');

        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer $token"])->assertOk()->assertJsonPath('user.email', 'budi@mail.ugm.ac.id');
        $this->postJson('/api/v1/auth/logout', [], ['Authorization' => "Bearer $token"])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_register_dengan_otp(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Sari', 'email' => 'sari@mail.ugm.ac.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertOk()->assertJsonPath('masked_email', 's***@mail.ugm.ac.id');

        $this->assertDatabaseMissing('users', ['email' => 'sari@mail.ugm.ac.id']);
        $code = $this->captureOtp();

        $this->postJson('/api/v1/auth/register/verify', ['email' => 'sari@mail.ugm.ac.id', 'code' => $code === '000000' ? '111111' : '000000'])
            ->assertStatus(422)->assertJsonValidationErrors('code');

        $this->postJson('/api/v1/auth/register/verify', ['email' => 'sari@mail.ugm.ac.id', 'code' => $code])
            ->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $this->assertDatabaseHas('users', ['email' => 'sari@mail.ugm.ac.id', 'role' => 'pendaftar']);
    }

    public function test_lupa_sandi_dengan_otp_dan_reset_token(): void
    {
        Mail::fake();
        $user = $this->user();
        $user->createToken('lama');

        $this->postJson('/api/v1/auth/forgot', ['email' => 'tidakada@mail.ugm.ac.id'])->assertOk();
        Mail::assertNothingSent();

        $this->postJson('/api/v1/auth/forgot', ['email' => 'budi@mail.ugm.ac.id'])->assertOk();
        $code = $this->captureOtp();

        $token = $this->postJson('/api/v1/auth/forgot/verify', ['email' => 'budi@mail.ugm.ac.id', 'code' => $code])
            ->assertOk()->json('reset_token');

        $this->postJson('/api/v1/auth/reset', ['reset_token' => $token, 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1'])
            ->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Token reset hanya sekali pakai.
        $this->postJson('/api/v1/auth/reset', ['reset_token' => $token, 'password' => 'sandibaru2', 'password_confirmation' => 'sandibaru2'])
            ->assertStatus(410);

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@mail.ugm.ac.id', 'password' => 'sandibaru1'])->assertOk();
    }

    public function test_konten_berita_publik(): void
    {
        (new BeritaSeeder)->run();

        $list = $this->getJson('/api/v1/berita?kategori=prestasi')->assertOk()
            ->assertJsonStructure(['data' => [['slug', 'judul', 'cover_url', 'tags', 'tanggal']], 'meta' => ['current_page', 'last_page'], 'popular_tags', 'kategori']);
        $this->assertTrue(collect($list->json('data'))->every(fn ($b) => $b['kategori'] === 'prestasi'));
        $this->assertStringStartsWith('http', $list->json('data.0.cover_url'));

        $slug = $list->json('data.0.slug');
        $this->getJson("/api/v1/berita/$slug")->assertOk()->assertJsonStructure(['data' => ['isi', 'paragraf'], 'related']);
        $this->getJson('/api/v1/berita/tidak-ada')->assertNotFound();

        $this->getJson('/api/v1/information')->assertOk()->assertJsonCount(5, 'carousel');
        $this->getJson('/api/v1/activities')->assertOk()->assertJsonStructure(['galeri', 'galeri_meta']);
        $this->getJson('/api/v1/impact')->assertOk()->assertJsonStructure(['prestasi', 'prestasi_meta']);
        $this->getJson('/api/v1/kepengurusan')->assertOk()->assertJsonStructure(['periods', 'selected_period', 'pembina', 'bph', 'kadiv']);
        $this->getJson('/api/v1/pendaftaran/pengaturan')->assertOk()->assertJsonPath('berlangsung', true);
    }

    public function test_oprec_butuh_login(): void
    {
        $this->getJson('/api/v1/oprec')->assertUnauthorized();
    }

    public function test_oprec_daftar_ubah_batal(): void
    {
        $user = $this->user();
        $h = $this->bearer($user);

        $this->getJson('/api/v1/oprec', $h)->assertOk()->assertJsonPath('pendaftar', null)->assertJsonPath('bisa_diubah', true);

        $this->post('/api/v1/oprec', [
            'nama_lengkap' => 'Budi', 'nim' => '25/1/SV/1', 'asal_prodi' => 'TRPL', 'divisi_pertama' => 'Media Creative',
            'file_cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ], $h)->assertOk()->assertJsonPath('pendaftar.status', 'Mendaftar');

        $cv = Pendaftar::first()->cv_url;
        $this->assertFileExists(public_path($cv));

        $this->post('/api/v1/oprec', [
            'nama_lengkap' => 'Budi Baru', 'nim' => '25/1/SV/1', 'asal_prodi' => 'TRPL', 'divisi_pertama' => 'Web Development',
        ], $h)->assertOk()->assertJsonPath('pendaftar.divisi', 'Web Development');
        $this->assertSame(1, Pendaftar::count());

        $this->deleteJson('/api/v1/oprec', [], $h)->assertOk()->assertJsonPath('pendaftar', null);
        $this->assertFileDoesNotExist(public_path($cv));
    }

    public function test_oprec_ditolak_saat_periode_tutup_atau_sudah_diproses(): void
    {
        $user = $this->user();
        $h = $this->bearer($user);
        PengaturanPendaftaran::current()->update(['is_open' => false]);

        $this->post('/api/v1/oprec', [
            'nama_lengkap' => 'Budi', 'nim' => '1', 'asal_prodi' => 'TRPL', 'divisi_pertama' => 'Media Creative',
        ], $h)->assertStatus(422)->assertJsonPath('message', 'Periode pendaftaran sudah ditutup.');

        PengaturanPendaftaran::current()->update(['is_open' => true]);
        Pendaftar::create(['name' => 'Budi', 'nim' => '1', 'major' => 'TRPL', 'email' => $user->email, 'division' => 'MC', 'status' => 'Lolos Berkas']);
        $this->deleteJson('/api/v1/oprec', [], $h)->assertStatus(422);
    }

    public function test_pilih_jadwal_wawancara(): void
    {
        $user = $this->user();
        $h = $this->bearer($user);
        $slot = JadwalWawancara::create([
            'tanggal' => '2026-12-10', 'jam_mulai' => '09:00', 'jam_selesai' => '09:15', 'pewawancara' => 'Kak A', 'lokasi' => 'SV UGM',
        ]);

        $pendaftar = Pendaftar::create(['name' => 'Budi', 'nim' => '1', 'major' => 'TRPL', 'email' => $user->email, 'division' => 'MC', 'status' => 'Mendaftar']);
        $this->postJson('/api/v1/oprec/jadwal', ['jadwal_id' => $slot->id], $h)->assertForbidden();

        $pendaftar->update(['status' => 'Lolos Berkas']);
        $this->postJson('/api/v1/oprec/jadwal', ['jadwal_id' => $slot->id], $h)->assertOk()
            ->assertJsonPath('pendaftar.interview_time', '09.00-09.15 WIB')
            ->assertJsonPath('slots.0.dipilih', true);

        $this->app['auth']->forgetGuards(); // guard Sanctum menyimpan user dari request sebelumnya
        $lain = $this->user('lain@mail.ugm.ac.id');
        Pendaftar::create(['name' => 'Lain', 'nim' => '2', 'major' => 'TRPL', 'email' => $lain->email, 'division' => 'MC', 'status' => 'Lolos Berkas']);
        $this->postJson('/api/v1/oprec/jadwal', ['jadwal_id' => $slot->id], $this->bearer($lain))->assertStatus(409);
    }

    public function test_admin_dan_staff_tidak_bisa_login_di_mobile(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@mail.ugm.ac.id', 'password' => 'rahasia123', 'role' => 'admin']);
        User::create(['name' => 'Staff', 'email' => 'staff@mail.ugm.ac.id', 'password' => 'rahasia123', 'role' => 'staff']);

        $this->postJson('/api/v1/auth/login', ['email' => 'admin@mail.ugm.ac.id', 'password' => 'rahasia123'])->assertForbidden();
        $this->postJson('/api/v1/auth/login', ['email' => 'staff@mail.ugm.ac.id', 'password' => 'rahasia123'])->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_oprec_dua_divisi_dan_riwayat(): void
    {
        $h = $this->bearer($this->user());

        $this->getJson('/api/v1/oprec', $h)->assertOk()->assertJsonPath('divisi_options.0', Divisi::activeNames()->first());

        $this->post('/api/v1/oprec', [
            'nama_lengkap' => 'Budi', 'nim' => '1', 'asal_prodi' => 'TRPL',
            'divisi_pertama' => 'Media Creative', 'divisi_kedua' => 'Media Creative',
        ], $h)->assertStatus(422);

        $this->post('/api/v1/oprec', [
            'nama_lengkap' => 'Budi', 'nim' => '1', 'asal_prodi' => 'TRPL',
            'divisi_pertama' => 'Media Creative', 'alasan_divisi_pertama' => 'Suka desain',
            'divisi_kedua' => 'IPDP', 'alasan_divisi_2' => 'Suka riset',
        ], $h)->assertOk()
            ->assertJsonPath('pendaftar.divisi_2', 'IPDP')
            ->assertJsonPath('pendaftar.alasan_2', 'Suka riset')
            ->assertJsonPath('pendaftar.status_divisi_1', 'Menunggu')
            ->assertJsonPath('riwayat.0.judul', 'Pendaftaran & Berkas Dikirim')
            ->assertJsonPath('lolos', null);
    }

    public function test_surat_komitmen_hanya_untuk_yang_lolos(): void
    {
        Storage::fake('local');
        $user = $this->user();
        $h = $this->bearer($user);
        $p = Pendaftar::create(['name' => 'Budi', 'nim' => '1', 'major' => 'TRPL', 'email' => $user->email, 'division' => 'IPDP', 'status' => 'Lolos Berkas']);
        $file = fn () => UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf');

        $this->post('/api/v1/oprec/surat-komitmen', ['surat_komitmen' => $file()], $h)->assertForbidden();

        $p->update(['status' => 'Lolos Wawancara', 'accepted_division' => 'IPDP']);
        $res = $this->post('/api/v1/oprec/surat-komitmen', ['surat_komitmen' => $file()], $h)->assertOk()
            ->assertJsonPath('lolos.divisi_diterima', 'IPDP')
            ->assertJsonPath('lolos.surat_komitmen_terunggah', true);
        $this->assertStringContainsString('wa.me/6281382960691', $res->json('lolos.whatsapp_url'));
        Storage::disk('local')->assertExists($p->fresh()->commitment_letter_path);
    }

    public function test_konten_lidm_info_kompetisi_dan_divisi(): void
    {
        PrestasiLidm::create(['title' => 'Juara 1 LIDM', 'description' => 'Media ajar', 'medal' => 'Emas', 'year' => 2026, 'division' => 'IPDP', 'status' => 'Dipublikasikan']);
        PrestasiLidm::create(['title' => 'Draf', 'description' => '-', 'year' => 2026, 'status' => 'Draf']);
        InfoKompetisi::create(['title' => 'LIDM 2027', 'description' => 'Lomba', 'organizer' => 'Puspresnas', 'deadline' => '1 Mei 2027', 'year' => 2027, 'status' => 'Dipublikasikan']);
        Persyaratan::create(['division' => 'IPDP', 'summary' => 'Paham riset', 'details' => 'Detail', 'status' => 'Dipublikasikan']);

        $this->getJson('/api/v1/impact')->assertOk()->assertJsonCount(1, 'prestasi_lidm')->assertJsonPath('prestasi_lidm.0.medal', 'Emas');
        $this->getJson('/api/v1/information')->assertOk()->assertJsonPath('info_kompetisi.0.title', 'LIDM 2027');

        $divisi = collect($this->getJson('/api/v1/divisi')->assertOk()->json('divisi'));
        $this->assertSame('Paham riset', $divisi->firstWhere('nama', 'IPDP')['ringkasan']);
    }
}
