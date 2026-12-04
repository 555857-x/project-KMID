<?php

namespace Tests\Feature;

use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuratKomitmenTest extends TestCase
{
    use RefreshDatabase;

    public function test_pendaftar_lolos_diarahkan_ke_halaman_komitmen(): void
    {
        $user = $this->createPendaftar(status: 'Lolos Wawancara');

        $this->actingAs($user)->get(route('open-recruitment'))
            ->assertRedirect(route('pendaftar.lolos'));

        $this->actingAs($user)->get(route('pendaftar.lolos'))
            ->assertOk()
            ->assertSee('Selamat, '.$user->name)
            ->assertDontSee('081382960691');
    }

    public function test_status_poll_menandai_pendaftar_yang_lolos_wawancara(): void
    {
        $user = $this->createPendaftar(status: 'Lolos Wawancara');

        $this->actingAs($user)->getJson(route('open-recruitment.check-status'))
            ->assertOk()
            ->assertJsonPath('showPassedPage', true);
    }

    public function test_halaman_komitmen_hanya_bisa_diakses_pendaftar_yang_lolos(): void
    {
        $user = $this->createPendaftar(status: 'Mendaftar');

        $this->get(route('pendaftar.lolos'))->assertRedirect(route('login'));

        $this->actingAs($user)->get(route('pendaftar.lolos'))->assertForbidden();
    }

    public function test_pendaftar_dapat_mengunggah_surat_dan_mendapat_instruksi_whatsapp(): void
    {
        Storage::fake('local');
        $user = $this->createPendaftar(status: 'Lolos Wawancara');
        $pendaftar = Pendaftar::where('email', $user->email)->firstOrFail();

        $this->actingAs($user)->post(route('pendaftar.komitmen.upload'), [
            'surat_komitmen' => UploadedFile::fake()->create('surat-komitmen.pdf', 300, 'application/pdf'),
        ])->assertRedirect(route('pendaftar.lolos'))
            ->assertSessionHasNoErrors();

        $pendaftar->refresh();
        $this->assertNotNull($pendaftar->commitment_letter_path);
        Storage::disk('local')->assertExists($pendaftar->commitment_letter_path);

        $this->actingAs($user)->get(route('pendaftar.lolos'))
            ->assertOk()
            ->assertSee('081382960691')
            ->assertSee('https://wa.me/6281382960691?text=', false)
            ->assertSee('Konfirmasi via WhatsApp');
    }

    public function test_upload_ditolak_jika_status_pendaftar_belum_lolos_wawancara(): void
    {
        $user = $this->createPendaftar(status: 'Lolos Berkas');

        $this->actingAs($user)->post(route('pendaftar.komitmen.upload'), [
            'surat_komitmen' => UploadedFile::fake()->create('surat-komitmen.pdf', 300, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_upload_menolak_format_file_yang_tidak_didukung(): void
    {
        $user = $this->createPendaftar(status: 'Lolos Wawancara');

        $this->actingAs($user)->from(route('pendaftar.lolos'))->post(route('pendaftar.komitmen.upload'), [
            'surat_komitmen' => UploadedFile::fake()->create('surat-komitmen.exe', 100, 'application/octet-stream'),
        ])->assertSessionHasErrors('surat_komitmen');
    }

    public function test_admin_dan_staff_dapat_melihat_surat_komitmen_di_detail_pendaftar(): void
    {
        Storage::fake('local');
        $user = $this->createPendaftar(status: 'Lolos Wawancara');
        $pendaftar = Pendaftar::where('email', $user->email)->firstOrFail();
        $path = UploadedFile::fake()->createWithContent('surat-komitmen.pdf', "%PDF-1.4\nsurat komitmen\n%%EOF")
            ->store('surat-komitmen/'.$pendaftar->id, 'local');
        $pendaftar->update(['commitment_letter_path' => $path]);

        foreach (['admin', 'staff'] as $role) {
            $manager = User::create([
                'name' => ucfirst($role),
                'email' => $role.'@mail.ugm.ac.id',
                'password' => 'password',
                'role' => $role,
            ]);
            $prefix = $role === 'admin' ? 'admin' : 'staff';

            $this->actingAs($manager)
                ->get(route($prefix.'.pendaftar.detail', ['id' => $pendaftar->id]))
                ->assertOk()
                ->assertSee('Surat komitmen')
                ->assertSee(route($prefix.'.pendaftar.komitmen', $pendaftar->id), false);

            $this->actingAs($manager)
                ->get(route($prefix.'.pendaftar.komitmen', $pendaftar->id))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        }
    }

    public function test_pendaftar_lain_tidak_dapat_mengakses_suratan_komitmen(): void
    {
        Storage::fake('local');
        $owner = $this->createPendaftar(status: 'Lolos Wawancara');
        $pendaftar = Pendaftar::where('email', $owner->email)->firstOrFail();
        $path = UploadedFile::fake()->createWithContent('surat-komitmen.pdf', "%PDF-1.4\nsurat komitmen\n%%EOF")
            ->store('surat-komitmen/'.$pendaftar->id, 'local');
        $pendaftar->update(['commitment_letter_path' => $path]);

        $otherUser = User::create([
            'name' => 'Pendaftar Lain',
            'email' => 'lain@mail.ugm.ac.id',
            'password' => 'password',
            'role' => 'pendaftar',
        ]);

        $this->actingAs($otherUser)
            ->get(route('admin.pendaftar.komitmen', $pendaftar->id))
            ->assertForbidden();
    }

    private function createPendaftar(string $status): User
    {
        $user = User::create([
            'name' => 'Ayu Pendaftar',
            'email' => 'ayu@mail.ugm.ac.id',
            'password' => 'password',
            'role' => 'pendaftar',
        ]);

        Pendaftar::create([
            'name' => $user->name,
            'nim' => '25/1/SV/100',
            'major' => 'Teknologi Rekayasa Perangkat Lunak',
            'email' => $user->email,
            'division' => 'Media Creative',
            'status' => $status,
        ]);

        return $user;
    }
}
