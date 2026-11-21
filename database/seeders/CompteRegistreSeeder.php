<?php

namespace Database\Seeders;

use App\Models\CompteRegistre;
use Illuminate\Database\Seeder;

class CompteRegistreSeeder extends Seeder
{
    public function run(): void
    {
        $registres = [
            [
                'code' => 'EX',
                'libelle' => 'Expertises cadastrales',
                'prefixe_compte' => 'EX',
                'agios_annuels' => 0,
                'source_fichier' => "COMPTE D'EXPERTISES CADASTRALES TPI YDE CA.xlsx",
            ],
            [
                'code' => 'FRDP',
                'libelle' => 'Frais de reproduction des dossiers d\'appel',
                'prefixe_compte' => 'FRDP',
                'agios_annuels' => 0,
                'source_fichier' => "COMPTE DE FRAIS DE REPRODUCTION DES DOSSIERS D'APPEL.xlsx",
            ],
            [
                'code' => 'REDJ',
                'libelle' => 'Recouvrement des amendes et dépens',
                'prefixe_compte' => 'REDJ',
                'agios_annuels' => 0,
                'source_fichier' => 'COMPTE DE RECOUVREMENT DES AMENCDES ET DEPENS.xlsx',
            ],
            [
                'code' => 'DL',
                'libelle' => 'Descente sur les lieux',
                'prefixe_compte' => 'DL',
                'agios_annuels' => 0,
                'source_fichier' => 'COMPTE DESCENTE SUR LES LIEUX TPI YDE CA.xlsx',
            ],
            [
                'code' => 'P',
                'libelle' => 'Provisions pour consignation',
                'prefixe_compte' => 'P',
                'agios_annuels' => 2000,
                'source_fichier' => 'fichier Provision2.0.xlsx',
            ],
            [
                'code' => 'PC',
                'libelle' => 'Consignations judiciaires',
                'prefixe_compte' => 'PC',
                'agios_annuels' => 2000,
                'source_fichier' => 'fichier Consignations 2.0.xlsx',
            ],
            [
                'code' => 'C',
                'libelle' => 'Cautionnements',
                'prefixe_compte' => 'C',
                'agios_annuels' => 2000,
                'source_fichier' => 'fichier cautionnement 2.0.xlsx',
            ],
        ];

        foreach ($registres as $registre) {
            // Jamais d'écrasement : un registre déjà présent peut avoir été
            // désactivé ou renommé manuellement.
            CompteRegistre::firstOrCreate(['code' => $registre['code']], $registre);
        }
    }
}
