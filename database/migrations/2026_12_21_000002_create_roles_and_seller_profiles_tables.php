<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Separa funciones internas del perfil de vendedor para permitir comprar y vender con una cuenta. */
return new class extends Migration
{
    /** Las claves únicas impiden duplicar roles asignados o perfiles; no se propaga borrado de cuentas. */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });

        Schema::create('seller_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('public_name', 100);
            $table->string('seller_type', 20);
            $table->text('bio')->nullable();
            $table->timestamps();
        });
    }

    /** Elimina primero las referencias dependientes; la reversión destruye perfiles y asignaciones. */
    public function down(): void
    {
        Schema::dropIfExists('seller_profiles');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
    }
};
