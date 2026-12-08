<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les types de la mise en état créés avant le partage grosse / recours
     * avaient reçu 'recours' par défaut, ce qui laissait le répéteur de la
     * grosse sans aucune option. Ils deviennent communs aux deux familles et
     * la colonne n'impose plus de valeur par défaut : la famille est choisie
     * explicitement à la création.
     */
    public function up(): void
    {
        DB::table('type_documents')
            ->where('categorie', 'recours')
            ->update(['categorie' => 'commun', 'updated_at' => now()]);

        DB::statement('ALTER TABLE type_documents ALTER COLUMN categorie DROP DEFAULT');
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE type_documents ALTER COLUMN categorie SET DEFAULT 'recours'");

        DB::table('type_documents')
            ->where('categorie', 'commun')
            ->update(['categorie' => 'recours', 'updated_at' => now()]);
    }
};
