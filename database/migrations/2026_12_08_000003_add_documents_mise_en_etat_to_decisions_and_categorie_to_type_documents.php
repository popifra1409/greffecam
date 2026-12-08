<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decisions', function (Blueprint $table) {
            $table->json('documents_mise_en_etat')->nullable()->after('grosse_fichier');
        });

        Schema::table('type_documents', function (Blueprint $table) {
            $table->string('categorie', 20)->default('recours')->after('libelle');
        });
    }

    public function down(): void
    {
        Schema::table('decisions', function (Blueprint $table) {
            $table->dropColumn('documents_mise_en_etat');
        });

        Schema::table('type_documents', function (Blueprint $table) {
            $table->dropColumn('categorie');
        });
    }
};
