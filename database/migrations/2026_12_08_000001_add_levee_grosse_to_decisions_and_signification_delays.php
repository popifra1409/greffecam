<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decisions', function (Blueprint $table) {
            $table->string('certificat_non_opposition_reference')->nullable()->after('certificat_non_appel_fichier');
            $table->date('certificat_non_opposition_date')->nullable()->after('certificat_non_opposition_reference');
            $table->string('certificat_non_opposition_fichier')->nullable()->after('certificat_non_opposition_date');
            $table->date('date_remise_tribunal')->nullable()->after('certificat_non_opposition_fichier');
        });

        Schema::table('matieres', function (Blueprint $table) {
            $table->unsignedSmallInteger('delai_signification_jours')->nullable()->after('designation');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->unsignedSmallInteger('delai_signification_jours')->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('decisions', function (Blueprint $table) {
            $table->dropColumn([
                'certificat_non_opposition_reference',
                'certificat_non_opposition_date',
                'certificat_non_opposition_fichier',
                'date_remise_tribunal',
            ]);
        });

        Schema::table('matieres', function (Blueprint $table) {
            $table->dropColumn('delai_signification_jours');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn('delai_signification_jours');
        });
    }
};
