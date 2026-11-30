<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
    }

    private function sentCode(string $email): string
    {
        $code = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use ($email, &$code) {
            if ($mail->hasTo($email)) {
                $code = $mail->code;

                return true;
            }

            return false;
        });

        return $code;
    }

    private function register(string $email = 'budi@mail.ugm.ac.id')
    {
        return $this->post('/register', [
            'name' => 'Budi',
            'email' => $email,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);
    }

    public function test_register_tidak_membuat_akun_sebelum_otp_benar(): void
    {
        $this->register()->assertRedirect(route('register.otp'));

        $this->assertDatabaseMissing('users', ['email' => 'budi@mail.ugm.ac.id']);
        $this->assertDatabaseHas('email_otps', ['email' => 'budi@mail.ugm.ac.id', 'purpose' => 'register']);
        $this->get(route('register.otp'))->assertOk()->assertSee('b***@mail.ugm.ac.id')->assertSee('Verifikasi OTP');
    }

    public function test_otp_benar_membuat_akun_terverifikasi_dan_login(): void
    {
        $this->register();
        $code = $this->sentCode('budi@mail.ugm.ac.id');

        $this->post(route('register.otp.verify'), ['code' => $code])->assertRedirect(route('open-recruitment'));

        $user = User::where('email', 'budi@mail.ugm.ac.id')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('pendaftar', $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('email_otps', 0);

        // Bisa login ulang pakai sandi yang didaftarkan
        Auth::logout();
        $this->post('/login', ['email' => 'budi@mail.ugm.ac.id', 'password' => 'rahasia123'])->assertRedirect(route('open-recruitment'));
    }

    public function test_otp_salah_dibatasi_lima_kali(): void
    {
        $this->register();
        $code = $this->sentCode('budi@mail.ugm.ac.id');
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register.otp.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
        }

        // Kode benar pun ditolak setelah 5 kali salah
        $this->post(route('register.otp.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => 'budi@mail.ugm.ac.id']);
    }

    public function test_otp_kedaluwarsa_ditolak(): void
    {
        $this->register();
        $code = $this->sentCode('budi@mail.ugm.ac.id');

        $this->travel(6)->minutes();

        $this->post(route('register.otp.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => 'budi@mail.ugm.ac.id']);
    }

    public function test_kirim_ulang_ada_jeda_dan_kode_lama_hangus(): void
    {
        $this->register();
        $old = $this->sentCode('budi@mail.ugm.ac.id');

        $this->post(route('otp.resend', 'register'))->assertSessionHasErrors('code');
        Mail::assertSentCount(1);

        $this->travel(61)->seconds();
        $this->post(route('otp.resend', 'register'))->assertSessionHasNoErrors();
        Mail::assertSentCount(2);

        $new = null;
        Mail::assertSent(OtpCodeMail::class, function ($m) use (&$new) {
            $new = $m->code;

            return true;
        });

        if ($old !== $new) {
            $this->post(route('register.otp.verify'), ['code' => $old])->assertSessionHasErrors('code');
        }
        $this->post(route('register.otp.verify'), ['code' => $new])->assertRedirect(route('open-recruitment'));
    }

    public function test_register_tetap_wajib_email_ugm_dan_unik(): void
    {
        $this->register('budi@gmail.com')->assertSessionHasErrors('email');
        User::create(['name' => 'X', 'email' => 'ada@mail.ugm.ac.id', 'password' => 'x', 'role' => 'pendaftar']);
        $this->register('ada@mail.ugm.ac.id')->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_halaman_otp_tanpa_sesi_kembali_ke_register(): void
    {
        $this->get(route('register.otp'))->assertRedirect(route('register'));
        $this->get(route('password.otp'))->assertRedirect(route('password.request'));
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    }

    public function test_lupa_kata_sandi_lewat_otp(): void
    {
        $user = User::create(['name' => 'Sari', 'email' => 'sari@mail.ugm.ac.id', 'password' => 'lama12345', 'role' => 'pendaftar']);

        $this->get('/login')->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee('Lupa Kata Sandi');

        $this->post(route('password.email'), ['email' => 'sari@mail.ugm.ac.id'])->assertRedirect(route('password.otp'));
        $code = $this->sentCode('sari@mail.ugm.ac.id');

        // Belum verifikasi OTP: halaman sandi baru ditolak
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));

        $this->post(route('password.otp.verify'), ['code' => $code])->assertRedirect(route('password.reset'));
        $this->get(route('password.reset'))->assertOk();

        $this->post(route('password.update'), [
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
        $this->post('/login', ['email' => 'sari@mail.ugm.ac.id', 'password' => 'baru12345'])->assertRedirect(route('open-recruitment'));

        // Sesi reset sudah habis setelah dipakai
        $this->get(route('password.reset'))->assertRedirect();
    }

    public function test_lupa_kata_sandi_email_tidak_terdaftar_tidak_bocor(): void
    {
        $this->post(route('password.email'), ['email' => 'hantu@mail.ugm.ac.id'])->assertRedirect(route('password.otp'));
        Mail::assertNothingSent();
        $this->assertDatabaseCount('email_otps', 0);

        $this->post(route('password.otp.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
    }

    public function test_reset_window_kedaluwarsa(): void
    {
        User::create(['name' => 'Sari', 'email' => 'sari@mail.ugm.ac.id', 'password' => 'lama12345', 'role' => 'pendaftar']);
        $this->post(route('password.email'), ['email' => 'sari@mail.ugm.ac.id']);
        $this->post(route('password.otp.verify'), ['code' => $this->sentCode('sari@mail.ugm.ac.id')]);

        $this->travel(11)->minutes();

        $this->post(route('password.update'), ['password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertRedirect(route('password.request'));
    }

    public function test_kode_otp_disimpan_dalam_bentuk_hash(): void
    {
        $this->register();
        $code = $this->sentCode('budi@mail.ugm.ac.id');
        $otp = EmailOtp::first();

        $this->assertNotSame($code, $otp->code_hash);
        $this->assertTrue(Hash::check($code, $otp->code_hash));
        $this->assertStringNotContainsString('rahasia123', (string) $otp->getRawOriginal('payload'));
    }
}
