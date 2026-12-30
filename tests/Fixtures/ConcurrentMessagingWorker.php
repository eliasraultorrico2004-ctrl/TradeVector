<?php

/** Dos procesos de prueba; exige SQLite y disco dentro de su directorio temporal, nunca la base principal. */
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\Message;
use App\Models\MessageAlert;
use App\Models\Role;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\Listings\ListingWorkflow;
use App\Services\Messaging\MessagingWorkflow;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$root = realpath($argv[1]);
$allowed = realpath(__DIR__.'/../../storage/framework/testing');
if (! $root || ! $allowed || ! str_starts_with($root, $allowed.DIRECTORY_SEPARATOR)) {
    throw new RuntimeException('Directorio de prueba aislado requerido.');
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || realpath(config('database.connections.sqlite.database')) !== realpath($root.'/database.sqlite')) {
    throw new RuntimeException('Base de prueba aislada requerida.');
}
config(['filesystems.disks.listing_media.root' => $root.'/media', 'tradevector.messaging.email_notices' => false, 'tradevector.messaging.new_conversations_24h' => 1]);
[$scenario, $mode] = [$argv[2], $argv[3]];
if ($mode === 'setup') {
    Artisan::call('migrate', ['--force' => true]);
    Artisan::call('db:seed', ['--force' => true]);
    foreach (['seller', 'buyer', 'reviewer'] as $role) {
        $user = User::create(['name' => 'Cuenta ficticia '.$role, 'email' => $role.'@example.invalid', 'password' => 'clave-ficticia-para-pruebas']);
        $user->forceFill(['email_verified_at' => now()])->save();
        if ($role === 'seller') {
            $user->sellerProfile()->create(['public_name' => 'Vendedor ficticio concurrente', 'seller_type' => 'individual']);
        }
        if ($role === 'reviewer') {
            $user->roles()->attach(Role::where('code', 'moderator')->sole()->id);
        }
    }
    $image = imagecreatetruecolor(10, 10);
    imagepng($image, $root.'/foto.png');
    imagedestroy($image);
    $seller = User::where('email', 'seller@example.invalid')->sole();
    $reviewer = User::where('email', 'reviewer@example.invalid')->sole();
    $sub = Subcategory::where('code', 'TEC-01')->sole();
    $place = Locality::firstOrFail();
    foreach (range(1, $scenario === 'quota' ? 2 : 1) as $number) {
        $offer = ['creation_key' => (string) Str::uuid(), 'intent' => 'submit', 'accepted_rules' => '1', 'title' => 'Producto ficticio concurrente '.$number, 'description' => 'Producto ficticio utilizado únicamente para comprobar reglas de concurrencia y contacto en un entorno aislado.', 'category_id' => $sub->category_id, 'subcategory_id' => $sub->id, 'department_id' => $place->department_id, 'locality_id' => $place->id, 'condition' => 'used', 'price' => '25.50'];
        $listing = app(ListingWorkflow::class)->save($seller, null, $offer, [new UploadedFile($root.'/foto.png', 'foto.png', 'image/png', null, true)]);
        app(ListingWorkflow::class)->decide($reviewer, $listing->reviewRequests()->sole(), ['version' => $listing->version, 'decision' => 'approve', 'checks' => array_keys(config('tradevector.listings.review_checks')), 'reason_text' => 'Oferta ficticia aprobada exclusivamente para probar concurrencia.']);
    }
    file_put_contents($root.'/key', (string) Str::uuid());
    if ($scenario === 'block') {
        app(MessagingWorkflow::class)->start(User::where('email', 'buyer@example.invalid')->sole(), Listing::firstOrFail(), ['body' => 'Mensaje inicial ficticio.', 'client_message_id' => (string) Str::uuid()]);
    }
    exit(0);
}
if ($mode === 'inspect') {
    echo json_encode(['conversations' => Conversation::count(), 'messages' => Message::count(), 'alerts' => MessageAlert::count(), 'blocks' => UserBlock::count()]);
    exit(0);
}
$buyer = User::where('email', 'buyer@example.invalid')->sole();
$seller = User::where('email', 'seller@example.invalid')->sole();
$listing = Listing::orderBy('id', $mode === 'b' && $scenario === 'quota' ? 'desc' : 'asc')->firstOrFail();
file_put_contents($root.'/ready-'.$mode, 'listo');
$wait = function (string $name) use ($root): void {
    $deadline = microtime(true) + 15;
    while (! is_file($root.'/'.$name)) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('No se liberó una barrera de prueba.');
        } usleep(10000);
    }
};
$wait('go');
try {
    if ($scenario === 'block') {
        $conversation = Conversation::sole();
        if ($mode === 'a') {
            DB::transaction(function () use ($seller, $conversation, $root, $wait): void {
                app(MessagingWorkflow::class)->block($seller, $conversation, true);
                file_put_contents($root.'/block-locked', 'bloqueado');
                $wait('sender-entered');
            });
        } else {
            $wait('block-locked');
            file_put_contents($root.'/sender-entered', 'intentando');
            app(MessagingWorkflow::class)->send($buyer, $conversation, ['body' => 'Este mensaje no debe atravesar el bloqueo.', 'client_message_id' => (string) Str::uuid()]);
        }
    } else {
        app(MessagingWorkflow::class)->start($buyer, $listing, ['body' => 'Consulta ficticia simultánea.', 'client_message_id' => trim(file_get_contents($root.'/key'))]);
    }
    exit(0);
} catch (ValidationException) {
    exit(2);
}
