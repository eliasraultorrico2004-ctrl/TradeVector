<?php

/**
 * Proceso auxiliar de la prueba de concurrencia: trabaja solo dentro de storage/framework/testing.
 * No toma credenciales ni rutas de una petición HTTP y nunca usa la base de desarrollo.
 */

use App\Models\Listing;
use App\Models\Locality;
use App\Models\ReviewRequest;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\Listings\ListingWorkflow;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$root = realpath($argv[1]);
$allowed = realpath(__DIR__.'/../../storage/framework/testing');
if (! $root || ! $allowed || ! str_starts_with($root, $allowed.DIRECTORY_SEPARATOR)) {
    throw new RuntimeException('La prueba exige un directorio temporal aislado.');
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || realpath(config('database.connections.sqlite.database')) !== realpath($root.'/database.sqlite')) {
    throw new RuntimeException('La base debe coincidir con el archivo SQLite temporal de esta prueba.');
}
config(['filesystems.disks.listing_media.root' => $root.'/media', 'tradevector.listings.max_active' => 1]);
$mode = $argv[2];
if ($mode === 'setup') {
    Artisan::call('migrate', ['--force' => true]);
    Artisan::call('db:seed', ['--force' => true]);
    $owner = User::create(['name' => 'Vendedor ficticio concurrente', 'email' => 'concurrencia@example.invalid', 'password' => 'clave-ficticia-para-pruebas']);
    $owner->forceFill(['email_verified_at' => now()])->save();
    $owner->sellerProfile()->create(['public_name' => 'Perfil ficticio concurrente', 'seller_type' => 'individual']);
    $image = imagecreatetruecolor(20, 20);
    imagepng($image, $root.'/foto.png');
    imagedestroy($image);
    exit(0);
}
if ($mode === 'inspect') {
    echo json_encode(['listings' => Listing::count(), 'requests' => ReviewRequest::count()]);
    exit(0);
}
$owner = User::where('email', 'concurrencia@example.invalid')->sole();
$sub = Subcategory::where('code', 'TEC-01')->sole();
$place = Locality::firstOrFail();
$input = ['creation_key' => (string) Str::uuid(), 'intent' => 'submit', 'accepted_rules' => '1', 'title' => 'Producto concurrente ficticio', 'description' => 'Producto generado únicamente para comprobar que dos procesos no exceden el cupo simultáneo de publicación.', 'category_id' => $sub->category_id, 'subcategory_id' => $sub->id, 'department_id' => $place->department_id, 'locality_id' => $place->id, 'condition' => 'used', 'price' => '10.50'];
file_put_contents($root.'/ready-'.$mode, 'listo');
$deadline = microtime(true) + 15;
while (! file_exists($root.'/go')) {
    if (microtime(true) > $deadline) {
        throw new RuntimeException('No se liberó la barrera de la prueba.');
    }
    usleep(10000);
}
try {
    app(ListingWorkflow::class)->save($owner, null, $input, [new UploadedFile($root.'/foto.png', 'foto.png', 'image/png', null, true)]);
    exit(0);
} catch (ValidationException $exception) {
    if (! isset($exception->errors()['quota'])) {
        throw $exception;
    }
    exit(2);
}
