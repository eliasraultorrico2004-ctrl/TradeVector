<?php

namespace Tests\Feature;

use App\Actions\Fortify\ResetUserPassword;
use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Pruebas de rutas reales de Fortify, sin enviar correos a terceros. */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /** La entrada privilegiada deliberada no se convierte en campos aceptados de registro. */
    public function test_el_registro_normaliza_correo_y_no_concede_roles_o_verificacion(): void
    {
        Notification::fake();
        $response = $this->post(route('register.store'), [
            'name' => 'Persona ficticia', 'email' => '  NUEVA@EXAMPLE.INVALID ',
            'password' => 'una-clave-larga-ficticia', 'password_confirmation' => 'una-clave-larga-ficticia',
            'status' => 'active', 'role' => 'administrator', 'email_verified_at' => now()->toDateTimeString(),
        ]);

        $response->assertRedirect('/cuenta');
        $user = User::sole();
        $this->assertSame('nueva@example.invalid', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(AccountStatus::Active, $user->status);
        $this->assertSame(0, $user->roles()->count());
        $this->assertNull($user->sellerProfile);
        $this->assertTrue(Hash::check('una-clave-larga-ficticia', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /** Una cuenta nueva no atraviesa el middleware de verificación por haberse registrado. */
    public function test_una_cuenta_sin_verificar_no_accede_al_area_privada(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }

    /** La firma y la identidad autenticada autorizan la verificación; no se acepta otra cuenta. */
    public function test_el_enlace_firmado_verifica_unicamente_el_correo_de_la_cuenta(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertRedirect('/cuenta?verified=1');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    /** Alterar el identificador no permite verificar una cuenta distinta de la sesión. */
    public function test_no_se_puede_verificar_otra_cuenta_con_un_enlace_valido(): void
    {
        $owner = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $owner->id, 'hash' => sha1($owner->email)]);
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->assertNull($owner->fresh()->email_verified_at);
    }

    /** El cliente no puede omitir el control de firma aunque conozca id y email. */
    public function test_la_verificacion_rechaza_una_firma_invalida(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/email/verify/'.$user->id.'/'.sha1($user->email).'?signature=invalida')->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    /** El correo se puede reenviar mediante el flujo de notificaciones del framework. */
    public function test_se_puede_reenviar_la_verificacion_sin_enviar_correo_real(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /** La normalización del correo también se aplica al acceso, no solo a las altas. */
    public function test_el_acceso_con_credenciales_validas_crea_una_sesion(): void
    {
        $user = User::factory()->create(['email' => 'persona@example.invalid']);
        $this->post(route('login.store'), ['email' => 'PERSONA@EXAMPLE.INVALID', 'password' => 'clave-ficticia-para-pruebas'])->assertRedirect('/cuenta');
        $this->assertAuthenticatedAs($user);
    }

    /** El rechazo utiliza el mismo error genérico que unas credenciales incorrectas. */
    public function test_las_cuentas_suspendidas_no_pueden_iniciar_sesion(): void
    {
        $user = User::factory()->create(['status' => AccountStatus::Suspended]);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'clave-ficticia-para-pruebas'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** Una sesión existente no mantiene acceso operativo después de suspender la cuenta. */
    public function test_una_sesion_suspendida_se_invalida_en_la_siguiente_peticion(): void
    {
        $user = User::factory()->create(['status' => AccountStatus::Suspended]);
        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->assertGuest();
    }

    /** Verifica una limitación observable en la ruta, sin realizar intentos contra cuentas reales. */
    public function test_el_acceso_limita_intentos_repetidos(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), ['email' => 'limite@example.invalid', 'password' => 'incorrecta'])->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => 'limite@example.invalid', 'password' => 'incorrecta'])->assertTooManyRequests();
    }

    /** Se recupera la contraseña mediante un token emitido por el broker real y capturado por Notification::fake. */
    public function test_el_enlace_de_recuperacion_actualiza_la_contrasena_y_rota_recordarme(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $oldRememberToken = $user->remember_token;
        $this->post(route('password.email'), ['email' => strtoupper($user->email)])->assertRedirect();
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });
        $this->post(route('password.update'), [
            'email' => $user->email, 'token' => $token, 'password' => 'otra-clave-larga-ficticia', 'password_confirmation' => 'otra-clave-larga-ficticia',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('otra-clave-larga-ficticia', $user->fresh()->password));
        $this->assertNotSame($oldRememberToken, $user->fresh()->remember_token);
    }

    /** Un token inválido no cambia la contraseña del destino. */
    public function test_la_recuperacion_rechaza_un_token_invalido(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;
        $this->post(route('password.update'), ['email' => $user->email, 'token' => 'token-ficticio-no-valido', 'password' => 'otra-clave-larga-ficticia', 'password_confirmation' => 'otra-clave-larga-ficticia'])->assertSessionHasErrors('email');
        $this->assertSame($hash, $user->fresh()->password);
    }

    /** La recuperación elimina sesiones de la cuenta cuando se usa el controlador de base de datos. */
    public function test_el_cambio_por_recuperacion_revoca_sesiones_persistidas(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'sesion-ficticia', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        app(ResetUserPassword::class)->reset($user, ['password' => 'nueva-clave-ficticia-segura', 'password_confirmation' => 'nueva-clave-ficticia-segura']);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-ficticia']);
    }

    /** El cierre de sesión revoca el contexto de autenticación actual. */
    public function test_el_usuario_puede_cerrar_sesion(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
    }
}
