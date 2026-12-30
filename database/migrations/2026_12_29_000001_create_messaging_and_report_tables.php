<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Mensajería de dos participantes, bloqueos, avisos recuperables y casos con evidencia mínima referenciada. */
return new class extends Migration
{
    /** Las referencias restringen borrados y los índices resuelven duplicados también ante peticiones simultáneas. */
    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        Schema::table('listings', fn (Blueprint $table) => $table->unique(['id', 'seller_id'], 'listing_seller_pair'));
        Schema::create('conversations', function (Blueprint $table) use ($sqlite): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('listing_id');
            $table->unsignedBigInteger('seller_id');
            $table->rawColumn('buyer_id', 'bigint NOT NULL CHECK (buyer_id <> seller_id)');
            $table->foreign('buyer_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign(['listing_id', 'seller_id'])->references(['id', 'seller_id'])->on('listings')->restrictOnDelete();
            $table->string('listing_title_snapshot', 100);
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->timestampTz('started_at');
            $table->timestampTz('last_message_at');
            $table->timestampTz('first_seller_reply_at')->nullable();
            $table->timestampTz('restricted_at')->nullable();
            $table->unsignedBigInteger('restricted_report_id')->nullable();
            $table->foreignId('restricted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('restriction_reason')->nullable();
            // SQLite admite referencias a tablas aún no creadas. Declararlas aquí evita reconstrucciones que perderían CHECK.
            if ($sqlite) {
                $table->foreign(['id', 'last_message_id'], 'conversation_last_message_owner')->references(['conversation_id', 'id'])->on('messages')->restrictOnDelete();
                $table->foreign('restricted_report_id')->references('id')->on('reports')->restrictOnDelete();
            }
            $table->unique(['listing_id', 'buyer_id']);
            $table->index(['buyer_id', 'started_at']);
            $table->index(['seller_id', 'last_message_at']);
        });
        Schema::create('conversation_participants', function (Blueprint $table) use ($sqlite): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->rawColumn('participant_role', "varchar(10) NOT NULL CHECK (participant_role IN ('buyer', 'seller'))");
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            if ($sqlite) {
                $table->foreign(['conversation_id', 'last_read_message_id'], 'participant_read_in_conversation')->references(['conversation_id', 'id'])->on('messages')->restrictOnDelete();
            }
            $table->unique(['conversation_id', 'user_id']);
            $table->unique(['conversation_id', 'participant_role']);
            $table->index(['user_id', 'conversation_id']);
        });
        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('sender_id');
            $table->foreign(['conversation_id', 'sender_id'])->references(['conversation_id', 'user_id'])->on('conversation_participants')->restrictOnDelete();
            $table->uuid('client_message_id');
            $table->text('body');
            $table->timestampTz('sent_at');
            $table->unique(['conversation_id', 'sender_id', 'client_message_id'], 'message_client_retry');
            $table->unique(['conversation_id', 'id']);
            $table->index(['sender_id', 'sent_at']);
            $table->index(['conversation_id', 'sender_id', 'sent_at'], 'message_account_minute');
        });
        if (! $sqlite) {
            Schema::table('conversation_participants', function (Blueprint $table): void {
                $table->foreign(['conversation_id', 'last_read_message_id'], 'participant_read_in_conversation')->references(['conversation_id', 'id'])->on('messages')->restrictOnDelete();
            });
            Schema::table('conversations', function (Blueprint $table): void {
                $table->foreign(['id', 'last_message_id'], 'conversation_last_message_owner')->references(['conversation_id', 'id'])->on('messages')->restrictOnDelete();
            });
        }
        Schema::create('user_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blocker_id')->constrained('users')->restrictOnDelete();
            $table->rawColumn('blocked_id', 'bigint NOT NULL CHECK (blocked_id <> blocker_id)');
            $table->foreign('blocked_id')->references('id')->on('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->unique(['blocker_id', 'blocked_id']);
            $table->index(['blocked_id', 'blocker_id']);
        });
        Schema::create('message_alerts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('recipient_id');
            $table->foreign(['conversation_id', 'message_id'])->references(['conversation_id', 'id'])->on('messages')->restrictOnDelete();
            $table->foreign(['conversation_id', 'recipient_id'])->references(['conversation_id', 'user_id'])->on('conversation_participants')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->timestampTz('queued_at')->nullable();
            $table->timestampTz('lease_until')->nullable();
            $table->uuid('lease_token')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('suppressed_at')->nullable();
            $table->unique(['message_id', 'recipient_id']);
            $table->index(['sent_at', 'suppressed_at', 'queued_at'], 'message_alert_pending');
        });
        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('subject_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('message_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('listing_revision_id')->nullable();
            $table->foreign(['listing_id', 'listing_revision_id'])->references(['listing_id', 'id'])->on('listing_revisions')->restrictOnDelete();
            // CHECK funciona en SQLite y PostgreSQL y obliga a exactamente un objetivo con su referencia íntegra.
            $table->rawColumn('target_type', "varchar(10) NOT NULL CHECK ((target_type = 'message' AND message_id IS NOT NULL AND listing_id IS NULL AND listing_revision_id IS NULL) OR (target_type = 'listing' AND message_id IS NULL AND listing_id IS NOT NULL AND listing_revision_id IS NOT NULL))");
            $table->string('reason_code', 30);
            $table->text('details');
            $table->string('status', 20)->default('new');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
            $table->timestampTz('assigned_at')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->index(['reporter_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
        DB::statement("CREATE UNIQUE INDEX report_open_message ON reports (reporter_id, message_id) WHERE message_id IS NOT NULL AND status IN ('new', 'assigned')");
        DB::statement("CREATE UNIQUE INDEX report_open_listing ON reports (reporter_id, listing_id) WHERE listing_id IS NOT NULL AND status IN ('new', 'assigned')");
        if (! $sqlite) {
            Schema::table('conversations', fn (Blueprint $table) => $table->foreign('restricted_report_id')->references('id')->on('reports')->restrictOnDelete());
        }
        Schema::create('report_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->text('note');
            $table->timestampTz('occurred_at');
            $table->index(['report_id', 'id']);
        });
    }

    /** Revierte las referencias circulares antes de eliminar datos; no ejecutar sobre historial real sin respaldo. */
    public function down(): void
    {
        Schema::table('conversations', fn (Blueprint $table) => $table->dropForeign(['restricted_report_id']));
        Schema::dropIfExists('report_actions');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('message_alerts');
        Schema::dropIfExists('user_blocks');
        Schema::table('conversation_participants', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['conversation_id', 'last_read_message_id'] : 'participant_read_in_conversation'));
        Schema::table('conversations', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['id', 'last_message_id'] : 'conversation_last_message_owner'));
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversations');
        Schema::table('listings', fn (Blueprint $table) => $table->dropUnique('listing_seller_pair'));
    }
};
