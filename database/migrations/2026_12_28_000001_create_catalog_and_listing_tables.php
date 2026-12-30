<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Catálogo nacional, revisiones inmutables y solicitudes separadas; no incorpora pagos ni inventario. */
return new class extends Migration
{
    /** Las referencias restringen borrados; la revisión actual queda vinculada también a su propio anuncio. */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
        });
        Schema::create('subcategories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
        });
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('localities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->boolean('is_active')->default(true);
            $table->index(['department_id', 'is_active']);
        });
        Schema::create('listings', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('seller_id');
            $table->foreign('seller_id')->references('user_id')->on('seller_profiles')->restrictOnDelete();
            $table->uuid('creation_key');
            $table->string('status', 24)->default('draft');
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['seller_id', 'creation_key']);
            $table->index(['seller_id', 'status']);
            $table->index(['status', 'published_at']);
        });
        Schema::create('listing_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision_number');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 100)->nullable();
            $table->text('description')->nullable();
            $table->text('search_text');
            $table->foreignId('subcategory_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('locality_id')->nullable()->constrained()->restrictOnDelete();
            $table->bigInteger('price_minor')->nullable();
            $table->char('currency', 3)->default('BOB');
            $table->string('condition', 20)->nullable();
            $table->text('refurbishment_details')->nullable();
            $table->boolean('is_negotiable')->default(false);
            $table->timestampTz('created_at');
            $table->unique(['listing_id', 'revision_number']);
            $table->unique(['listing_id', 'id']);
            $table->index(['subcategory_id', 'locality_id', 'price_minor'], 'revision_search_filters');
        });
        Schema::table('listings', function (Blueprint $table): void {
            $table->foreign(['id', 'current_revision_id'], 'listing_current_revision_owner')
                ->references(['listing_id', 'id'])->on('listing_revisions')->restrictOnDelete();
        });
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('original_path');
            $table->string('derived_path');
            $table->string('mime', 30);
            $table->unsignedInteger('bytes');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->timestampTz('created_at');
        });
        Schema::create('listing_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revision_id')->constrained('listing_revisions')->restrictOnDelete();
            $table->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unique(['revision_id', 'position']);
            $table->unique(['revision_id', 'media_asset_id']);
        });
        Schema::create('review_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('revision_id');
            $table->foreign(['listing_id', 'revision_id'])->references(['listing_id', 'id'])->on('listing_revisions')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->timestampTz('submitted_at');
            $table->timestampTz('first_decision_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason_code', 40)->nullable();
            $table->text('reason_text')->nullable();
            $table->index(['requested_by', 'submitted_at']);
            $table->index(['status', 'submitted_at']);
        });
        // SQLite y PostgreSQL admiten este índice parcial: nunca dos solicitudes pendientes para una oferta.
        DB::statement("CREATE UNIQUE INDEX review_one_pending_per_listing ON review_requests (listing_id) WHERE status = 'pending'");
        Schema::create('moderation_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('listing_id')->constrained()->restrictOnDelete();
            $table->foreignId('review_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 24);
            $table->string('to_status', 24);
            $table->string('reason_code', 40);
            $table->text('reason_text');
            $table->timestampTz('occurred_at');
            $table->index(['listing_id', 'occurred_at']);
        });
    }

    /** Revertir destruye catálogo, revisiones, imágenes relacionadas y decisiones; exige respaldo fuera de pruebas. */
    public function down(): void
    {
        Schema::dropIfExists('moderation_actions');
        Schema::dropIfExists('review_requests');
        Schema::dropIfExists('listing_images');
        Schema::dropIfExists('media_assets');
        // SQLite necesita columnas para reconstruir la tabla; PostgreSQL utiliza el nombre explícito de la restricción.
        Schema::table('listings', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['id', 'current_revision_id'] : 'listing_current_revision_owner'));
        Schema::dropIfExists('listing_revisions');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('localities');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('subcategories');
        Schema::dropIfExists('categories');
    }
};
