<?php

namespace Tests\Concerns;

use App\Enums\StaffRole;
use App\Models\Department;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\Role;
use App\Models\SellerProfile;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\Listings\ListingWorkflow;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

/** Fixtures ficticias compartidas: cada prueba utiliza su base aislada y un disco temporal. */
trait InteractsWithListings
{
    /** Carga categorías confirmadas y dos ubicaciones pequeñas; la cobertura nacional tiene su propia prueba completa. */
    protected function prepareListings(): void
    {
        Storage::fake('listing_media');
        $this->seed(CatalogSeeder::class);
        $department = Department::create(['code' => 'BO-02', 'name' => 'La Paz']);
        Locality::create(['code' => 'BO-02-FICTICIO', 'name' => 'Municipio ficticio de prueba', 'department_id' => $department->id]);
        $other = Department::create(['code' => 'BO-03', 'name' => 'Cochabamba']);
        Locality::create(['code' => 'BO-03-FICTICIO', 'name' => 'Otra ubicación ficticia', 'department_id' => $other->id]);
    }

    /** Crea un vendedor verificado sin privilegios, nunca una cuenta de producción. */
    protected function seller(): User
    {
        return SellerProfile::factory()->create()->user;
    }

    /** Contenido permitido con precio fraccionario y asociaciones válidas. */
    protected function offer(array $overrides = []): array
    {
        $subcategory = Subcategory::where('code', 'TEC-01')->sole();
        $locality = Locality::where('code', 'BO-02-FICTICIO')->sole();

        return array_replace([
            'creation_key' => (string) Str::uuid(), 'intent' => 'submit', 'accepted_rules' => '1',
            'title' => 'Teléfono ficticio de prueba',
            'description' => 'Producto ficticio para pruebas de publicación. Funciona correctamente, incluye cargador y presenta señales de uso descritas.',
            'category_id' => $subcategory->category_id, 'subcategory_id' => $subcategory->id,
            'department_id' => $locality->department_id, 'locality_id' => $locality->id,
            'price' => '1234,56', 'condition' => 'used', 'is_negotiable' => '1', 'keep_images' => [],
        ], $overrides);
    }

    /** Guarda mediante la acción real con una imagen generada para la prueba. */
    protected function listing(User $owner, array $overrides = []): Listing
    {
        return app(ListingWorkflow::class)->save($owner, null, $this->offer($overrides), [UploadedFile::fake()->image('producto.png', 80, 60)]);
    }

    /** Prepara un moderador con factor ficticio confirmado y acredita la sesión aislada de la prueba. */
    protected function moderator(): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        app(EnableTwoFactorAuthentication::class)($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $user->roles()->attach(Role::where('code', StaffRole::Moderator->value)->sole());
        $this->actingAs($user)->withSession(['auth.staff_two_factor' => ['user_id' => $user->id, 'secret_fingerprint' => hash('sha256', $user->fresh()->two_factor_secret)]]);

        return $user->fresh();
    }

    /** Decisión válida con las comprobaciones humanas explícitas del contrato. */
    protected function approval(Listing $listing): array
    {
        return ['version' => $listing->version, 'decision' => 'approve', 'reason_text' => 'Oferta ficticia revisada y conforme a las reglas del piloto.', 'checks' => array_keys(config('tradevector.listings.review_checks'))];
    }

    /** Publica con un actor distinto y vuelve al contexto de visitante para comprobar exposición. */
    protected function published(User $owner, array $overrides = []): Listing
    {
        $listing = $this->listing($owner, $overrides);
        $moderator = $this->moderator();
        $result = app(ListingWorkflow::class)->decide($moderator, $listing->reviewRequests()->sole(), $this->approval($listing));
        auth()->logout();

        return $result;
    }
}
