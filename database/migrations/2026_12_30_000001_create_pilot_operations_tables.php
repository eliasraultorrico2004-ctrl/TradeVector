<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Operación acumulativa: no borra historial existente y separa soporte público de cuentas privadas. */
return new class extends Migration
{
    /** Versiones y claves únicas protegen formularios antiguos y reintentos; los textos privados se cifran en modelos. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('operations_version')->default(1);
            $table->boolean('excluded_from_pilot')->default(false)->index();
        });
        // Tabla separada: evita reconstruir reports en SQLite y perder su CHECK de objetivo exclusivo.
        Schema::create('report_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('priority', 10);
            $table->timestampTz('evaluated_at');
        });
        Schema::create('account_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('client_key');
            $table->string('action', 20);
            $table->string('from_status', 25);
            $table->string('to_status', 25);
            $table->text('note');
            $table->timestampTz('occurred_at');
            $table->unique(['actor_id', 'client_key']);
            $table->index(['user_id', 'id']);
        });
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->uuid('client_key')->unique();
            $table->string('access_hash', 64);
            $table->string('category', 20);
            $table->text('subject');
            $table->text('body');
            $table->string('status', 20)->default('new');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->index(['status', 'created_at']);
        });
        Schema::create('support_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->uuid('client_key');
            $table->string('visibility', 10);
            $table->string('kind', 20);
            $table->text('body');
            $table->timestampTz('created_at');
            $table->unique(['support_ticket_id', 'client_key']);
        });
        Schema::create('operational_states', function (Blueprint $table): void {
            $table->id();
            $table->boolean('submissions_paused')->default(false);
            $table->boolean('contacts_paused')->default(false);
            $table->unsignedInteger('version')->default(1);
        });
        DB::table('operational_states')->insert(['id' => 1, 'submissions_paused' => false, 'contacts_paused' => false, 'version' => 1]);
        Schema::create('operational_incidents', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->text('title');
            $table->string('severity', 10);
            $table->string('status', 15)->default('open');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->uuid('client_key');
            $table->unique(['created_by', 'client_key']);
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');
            $table->index(['status', 'severity']);
        });
        Schema::create('operation_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operational_incident_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 25);
            $table->text('note');
            $table->json('context')->nullable();
            $table->timestampTz('occurred_at');
        });
        Schema::create('metric_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->json('data');
            $table->timestampTz('created_at');
        });
    }

    /** Eliminar estas tablas destruye actuaciones, códigos de soporte y capturas; requiere respaldo antes de una reversión real. */
    public function down(): void
    {
        foreach (['metric_snapshots', 'operation_actions', 'operational_incidents', 'operational_states', 'support_entries', 'support_tickets', 'account_actions', 'report_evaluations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['excluded_from_pilot']);
            $table->dropColumn(['operations_version', 'excluded_from_pilot']);
        });
    }
};
