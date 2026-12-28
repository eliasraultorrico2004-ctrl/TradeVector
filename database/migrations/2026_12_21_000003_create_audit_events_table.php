<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Conserva una trazabilidad mínima de cambios de permisos sin propagar borrado desde cuentas. */
return new class extends Migration
{
    /** Un actor nulo identifica una actuación por consola, no un usuario anónimo de la web. */
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 80);
            $table->string('resource_type', 80);
            $table->unsignedBigInteger('resource_id');
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->index(['resource_type', 'resource_id', 'occurred_at']);
        });
    }

    /** Elimina la auditoría; requiere un plan de respaldo antes de revertir fuera de desarrollo. */
    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
