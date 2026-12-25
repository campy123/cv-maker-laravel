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
        Schema::create('payments', function (Blueprint $table) {

            // Identifiant du paiement
            $table->id();

            // Utilisateur qui effectue le paiement
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // CV concerné par le paiement
            $table->foreignId('resume_id')
                ->constrained()
                ->cascadeOnDelete();

            // Montant du téléchargement
            $table->decimal('amount', 10, 2);

            // Devise
            $table->string('currency', 3)
                ->default('XOF');

            // Moyen de paiement :
            // wave ou orange_money
            $table->string('provider');

            // Référence de la transaction du fournisseur
            $table->string('transaction_id')
                ->nullable()
                ->unique();

            // pending / paid / failed
            $table->string('status')
                ->default('pending');

            // Date de confirmation du paiement
            $table->timestamp('paid_at')
                ->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};