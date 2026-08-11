<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le formulaire n'exige plus le prénom ni l'email — « Pour une société,
 * remplir uniquement le nom » — mais les colonnes étaient restées NOT NULL,
 * ce qui faisait échouer l'enregistrement d'un client professionnel.
 *
 * Le nom reste obligatoire : c'est lui qui identifie le client.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('first_name', 100)->nullable()->change();
            $table->string('email', 191)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('first_name', 100)->nullable(false)->change();
            $table->string('email', 191)->nullable(false)->change();
        });
    }
};
