<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le panel propose l'état « Client contacté » (`client_contacte`) et la liste
 * en fait un onglet, mais la colonne avait été créée en enum figé sur cinq
 * valeurs : choisir cet état faisait échouer l'enregistrement.
 *
 * La colonne passe en chaîne libre : la liste des états vit dans le code du
 * panel, et ajouter un état ne demande plus de migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('status', 32)->default('A_contacte')->change();
        });
    }

    public function down(): void
    {
        // Les réservations passées par le nouvel état ne rentreraient plus dans
        // l'ancienne contrainte : on les ramène à l'état antérieur du suivi.
        DB::table('reservations')
            ->where('status', 'client_contacte')
            ->update(['status' => 'A_contacte']);

        Schema::table('reservations', function (Blueprint $table) {
            $table->enum('status', ['A_contacte', 'Accompte_valide', 'Disponible', 'annulee', 'livree'])
                ->default('A_contacte')
                ->change();
        });
    }
};
