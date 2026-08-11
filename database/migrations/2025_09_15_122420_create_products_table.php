<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // $table->string('SKU');
            // $table->string('name');          // par exemple le nom du produit
            $table->string('ref')->unique(); // Index unique important
            $table->string('name')->nullable();
            $table->string('name2')->nullable();

            // Prix (Decimal est mieux que Float pour l'argent)
            $table->decimal('prix_revient', 10, 2)->default(0);
            $table->decimal('prix_vente', 10, 2)->default(0);

            $table->string('family')->nullable();
            $table->string('sous_family')->nullable();

            // Stocks (Integer)
            $table->integer('central')->default(0);
            $table->integer('mag_sd')->default(0);
            $table->integer('mag_sg')->default(0);
            $table->integer('mag_sp')->default(0);
            $table->integer('mag_sz')->default(0);
            $table->integer('mag_sc')->default(0);
            $table->integer('mt_sd')->default(0);
            $table->integer('mt_sg')->default(0);
            $table->integer('mt_sp')->default(0);
            $table->integer('mt_sz')->default(0);
            $table->integer('sav_ff')->default(0);
            $table->integer('stock_pro')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
