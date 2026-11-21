<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compte_ecritures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registre_id')->constrained('compte_registres')->cascadeOnDelete();

            $table->unsignedInteger('numero_ordre')->nullable();
            $table->string('numero_compte', 50)->nullable();
            $table->date('date_operation')->nullable();
            $table->text('parties')->nullable();
            $table->string('nature', 100)->nullable();
            $table->text('observation')->nullable();

            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('amendes', 15, 2)->default(0);
            $table->decimal('depens', 15, 2)->default(0);
            $table->decimal('montant_initial', 15, 2)->default(0);
            $table->decimal('montant_remboursement', 15, 2)->default(0);

            $table->unsignedSmallInteger('annee_enregistrement')->nullable();

            // Coordonnées d'origine : rendent l'import rejouable sans doublon.
            $table->string('source_fichier');
            $table->string('source_feuille');
            $table->unsignedInteger('source_ligne');

            $table->timestamps();

            $table->unique(
                ['source_fichier', 'source_feuille', 'source_ligne'],
                'compte_ecritures_source_unique'
            );
            $table->index(['registre_id', 'date_operation']);
            $table->index(['registre_id', 'numero_compte']);
            $table->index('annee_enregistrement');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compte_ecritures');
    }
};
