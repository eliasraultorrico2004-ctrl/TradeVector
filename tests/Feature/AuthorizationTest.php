<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\StaffRole;
use App\Livewire\EditSellerProfile;
use App\Models\Role;
use App\Models\SellerProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

/** Comprueba aislamiento con usuarios distintos y ausencia de privilegios por payload o rol global. */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** Una cuenta verificada puede ser compradora y crear su perfil sin convertirse en personal interno. */
    public function test_crear_perfil_asocia_siempre_la_cuenta_autenticada(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post(route('seller-profile.store'), ['public_name' => 'Mi tienda ficticia', 'seller_type' => 'business', 'user_id' => $other->id, 'role' => 'administrator'])->assertRedirect();
        $this->assertDatabaseHas('seller_profiles', ['user_id' => $owner->id, 'public_name' => 'Mi tienda ficticia']);
        $this->assertDatabaseMissing('seller_profiles', ['user_id' => $other->id]);
        $this->assertSame(0, $owner->roles()->count());
    }

    /** Repetir un alta no crea un segundo perfil ni reemplaza los datos del primero. */
    public function test_el_alta_de_perfil_es_idempotente_por_cuenta(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('seller-profile.store'), ['public_name' => 'Primero', 'seller_type' => 'individual'])->assertRedirect();
        $this->post(route('seller-profile.store'), ['public_name' => 'Segundo', 'seller_type' => 'business'])->assertRedirect();
        $this->assertDatabaseCount('seller_profiles', 1);
        $this->assertDatabaseHas('seller_profiles', ['public_name' => 'Primero']);
    }

    /** Conocer el identificador de otro perfil no habilita la página privada. */
    public function test_no_se_puede_abrir_el_editor_de_otro_vendedor(): void
    {
        $profile = SellerProfile::factory()->create();
        $this->actingAs(User::factory()->create())->get(route('seller-profile.edit', $profile))->assertNotFound();
    }

    /** El propietario puede editar, y los datos inesperados no forman parte de la actualización. */
    public function test_livewire_actualiza_unicamente_el_perfil_propio(): void
    {
        $profile = SellerProfile::factory()->create();
        Livewire::actingAs($profile->user)->test(EditSellerProfile::class, ['sellerProfile' => $profile])
            ->set('publicName', 'Nombre actualizado')->set('sellerType', 'business')->set('bio', 'Presentación de prueba actualizada.')
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('seller_profiles', ['id' => $profile->id, 'user_id' => $profile->user_id, 'public_name' => 'Nombre actualizado', 'seller_type' => 'business']);
    }

    /** La protección también existe al invocar el componente directamente sin navegar por su enlace. */
    public function test_livewire_rechaza_el_montaje_de_un_perfil_ajeno(): void
    {
        $profile = SellerProfile::factory()->create();
        Livewire::actingAs(User::factory()->create())->test(EditSellerProfile::class, ['sellerProfile' => $profile])->assertNotFound();
    }

    /** El rol de administrador no actúa como bypass de la policy de propietario. */
    public function test_un_administrador_tampoco_edita_perfiles_ajenos(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', StaffRole::Administrator->value)->sole());
        $this->actingAs($admin)->get(route('seller-profile.edit', SellerProfile::factory()->create()))->assertNotFound();
    }

    /** El área interna exige un rol asignado aunque el correo ya esté verificado. */
    public function test_una_cuenta_ordinaria_no_accede_al_area_interna(): void
    {
        $this->actingAs(User::factory()->create())->get(route('staff.dashboard'))->assertForbidden();
    }

    /** Los permisos de revisión no incluyen suspensión ni gestión de roles. */
    public function test_los_permisos_de_moderacion_se_mantienen_separados(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', StaffRole::Moderator->value)->sole());
        $this->assertTrue(Gate::forUser($user)->allows(Permission::ReviewListings->value));
        $this->assertFalse(Gate::forUser($user)->allows(Permission::SuspendAccounts->value));
        $this->assertFalse(Gate::forUser($user)->allows(Permission::ManageRoles->value));
        $user->roles()->detach();
        $this->assertFalse(Gate::forUser($user)->allows(Permission::ReviewListings->value));
    }

    /** El comando explícito es repetible y conserva una sola actuación por cambio efectivo. */
    public function test_la_asignacion_y_revocacion_de_roles_dejan_auditoria(): void
    {
        $user = User::factory()->create();
        $arguments = ['email' => $user->email, 'role' => 'moderator', '--force' => true];
        $this->artisan('app:assign-role', $arguments)->assertSuccessful();
        $this->artisan('app:assign-role', $arguments)->assertSuccessful();
        $this->assertDatabaseCount('user_roles', 1);
        $this->assertDatabaseCount('audit_events', 1);
        $this->artisan('app:assign-role', [...$arguments, '--revoke' => true])->assertSuccessful();
        $this->assertDatabaseCount('user_roles', 0);
        $this->assertDatabaseHas('audit_events', ['action' => 'role.revoked', 'resource_id' => $user->id]);
    }
}
