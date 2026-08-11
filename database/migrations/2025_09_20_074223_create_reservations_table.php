<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();

            // Client
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 191)->index();
            $table->string('phone', 50)->nullable();

            // Référence commande (bon de commande)
            $table->string('purchase_order', 191)->nullable()->index();

            // Produit demandé
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            // Utilisateur ayant effectué l’enregistrement
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();

            // Boutique (lieu)
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete()->index();

            // État de la réservation
            $table->enum('status', ['A_contacte', 'Accompte_valide', 'Disponible', 'annulee', 'livree'])->default('A_contacte')->index();

            $table->timestamps();
            $table->softDeletes();

            // Index utiles
            $table->index(['last_name', 'first_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
