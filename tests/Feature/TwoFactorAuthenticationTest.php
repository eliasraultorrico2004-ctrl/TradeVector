<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\StaffRole;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Comprueba interoperabilidad con los flujos reales de Fortify usando secretos ficticios de cada prueba. */
class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /** Prepara un segundo factor propio de la prueba; no imprime secretos ni crea una cuenta persistente. */
    private function userWithTwoFactor(bool $staff = false): User
    {
        $user = User::factory()->create();
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        if ($staff) {
            $this->seed(RoleSeeder::class);
            $user->roles()->attach(Role::where('code', StaffRole::Administrator->value)->sole());
        }

        return $user->refresh();
    }

    /** Obtiene un código de la credencial ficticia mediante la biblioteca establecida, sin reimplementar TOTP. */
    private function currentCode(User $user): string
    {
        return (new Google2FA)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
    }

    /** Configurar el factor requiere confirmación reciente de contraseña. */
    public function test_la_activacion_exige_confirmar_la_contrasena(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('two-factor.enable'))->assertRedirect(route('password.confirm'));
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    /** Preparar un QR no basta: solo confirmar un código activa realmente el factor. */
    public function test_la_activacion_necesita_un_codigo_valido_antes_de_quedar_confirmada(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])->post(route('two-factor.enable'))->assertRedirect();
        $this->assertNotNull($user->fresh()->two_factor_secret);
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        $this->post(route('two-factor.confirm'), ['code' => $this->currentCode($user->fresh())])->assertRedirect();
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
    }

    /** El desafío mantiene al cliente sin autenticar hasta verificar el segundo factor. */
    public function test_el_acceso_del_personal_requiere_password_y_segundo_factor(): void
    {
        $user = $this->userWithTwoFactor(true);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'clave-ficticia-para-pruebas'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->post(route('two-factor.login.store'), ['code' => $this->currentCode($user)])->assertRedirect('/cuenta');
        $this->assertAuthenticatedAs($user);
        $this->get(route('staff.dashboard'))->assertOk()->assertSee('Área interna');
    }

    /** Tener rol y secreto confirmados no acredita un desafío en una sesión previa o creada por otro flujo. */
    public function test_una_sesion_sin_prueba_de_segundo_factor_no_entra_al_area_interna(): void
    {
        $this->actingAs($this->userWithTwoFactor(true))->get(route('staff.dashboard'))->assertForbidden()->assertSee('Verifica este acceso.');
    }

    /** Una cuenta interna sin factor debe configurarlo antes de acceder. */
    public function test_un_rol_interno_sin_segundo_factor_redirige_a_seguridad(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', StaffRole::Moderator->value)->sole());
        $this->actingAs($user)->get(route('staff.dashboard'))->assertRedirect(route('security'));
    }

    /** Un valor inválido no establece autenticación ni una prueba de segundo factor. */
    public function test_un_codigo_invalido_no_crea_sesion_autenticada(): void
    {
        $user = $this->userWithTwoFactor();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'clave-ficticia-para-pruebas']);
        $this->postJson(route('two-factor.login.store'), ['code' => 'no-valido'])->assertUnprocessable();
        $this->assertGuest();
        $this->assertEmpty(session('auth.staff_two_factor'));
    }

    /** La recuperación usa el mecanismo de Fortify y consume el código concreto utilizado. */
    public function test_un_codigo_de_recuperacion_permita_acceso_y_se_sustituya(): void
    {
        $user = $this->userWithTwoFactor();
        $recoveryCode = $user->recoveryCodes()[0];
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'clave-ficticia-para-pruebas']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode])->assertRedirect('/cuenta');
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($recoveryCode, $user->fresh()->recoveryCodes());
    }

    /** Una suspensión aplicada entre contraseña y código sigue impidiendo el acceso. */
    public function test_una_cuenta_suspendida_durante_el_desafio_no_queda_autenticada(): void
    {
        $user = $this->userWithTwoFactor();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'clave-ficticia-para-pruebas']);
        $user->forceFill(['status' => AccountStatus::Suspended])->save();
        $this->post(route('two-factor.login.store'), ['code' => $this->currentCode($user)])->assertForbidden();
        $this->assertGuest();
    }

    /** Rotar la credencial invalida una acreditación de sesión vinculada al secreto anterior. */
    public function test_rotar_el_factor_no_reutiliza_la_acreditacion_administrativa_anterior(): void
    {
        $user = $this->userWithTwoFactor(true);
        $assurance = ['user_id' => $user->id, 'secret_fingerprint' => hash('sha256', $user->two_factor_secret)];
        app(EnableTwoFactorAuthentication::class)($user, true);
        $this->actingAs($user->fresh())->withSession(['auth.staff_two_factor' => $assurance])->get(route('staff.dashboard'))->assertForbidden();
    }

    /** La serialización ordinaria nunca debe revelar credenciales auxiliares. */
    public function test_los_secretos_de_segundo_factor_no_se_serializan(): void
    {
        $data = $this->userWithTwoFactor()->toArray();
        foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'] as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
    }
}
