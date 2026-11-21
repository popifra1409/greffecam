<?php

namespace App\Console\Commands;

use App\Models\CompteEcriture;
use App\Models\CompteRegistre;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;

class ImporterCompteRegistre extends Command
{
    /**
     * Profils d'import par registre.
     *
     * Seules les colonnes littérales sont lues : la source n'a aucune valeur
     * en cache, donc un solde, un agios ou un N° de compte en formule serait
     * importé comme du texte. Les colonnes dérivées sont recalculées ici ou
     * laissées à l'affichage.
     *
     * - `compte_format` : le N° de compte est une formule dans la source
     *   (CONCATENATE), il est reconstruit à l'identique.
     * - `credit_amendes_depens` : dans REDJ, le crédit est la somme des
     *   amendes et des dépens (formule sans valeur).
     * - `observation_complementaire` : colonne de note libre à concaténer au
     *   statut (CONSIGNATION).
     * - `credit = montant initial` pour P/PC/C : c'est la base utilisée par
     *   les formules de solde du classeur.
     */
    private const PROFILS = [
        'EX' => [
            'feuille' => 'Feuil1',
            'premiere_ligne' => 3,
            'annee_min' => 2018,
            'colonnes' => [
                'numero_ordre' => 'A',
                'date_operation' => 'B',
                'numero_compte' => 'D',
                'parties' => 'F',
                'nature' => 'H',
                'credit' => 'J',
                'debit' => 'K',
                'observation' => 'M',
            ],
        ],
        'FRDP' => [
            'feuille' => 'Feuil1',
            'premiere_ligne' => 3,
            'annee_min' => 2009,
            'colonnes' => [
                'numero_ordre' => 'A',
                'date_operation' => 'B',
                'numero_compte' => 'C',
                'parties' => 'D',
                'nature' => 'E',
                'credit' => 'F',
                'debit' => 'G',
                'observation' => 'I',
            ],
        ],
        'REDJ' => [
            'feuille' => 'Feuil1',
            'premiere_ligne' => 3,
            'annee_min' => 2018,
            'credit_amendes_depens' => true,
            'colonnes' => [
                'numero_ordre' => 'A',
                'date_operation' => 'B',
                'numero_compte' => 'D',
                'parties' => 'F',
                'nature' => 'H',
                'amendes' => 'J',
                'depens' => 'K',
                'debit' => 'M',
                'observation' => 'O',
            ],
        ],
        'DL' => [
            'feuille' => 'Feuil1',
            'premiere_ligne' => 3,
            'annee_min' => 2018,
            'colonnes' => [
                'numero_ordre' => 'A',
                'date_operation' => 'B',
                'numero_compte' => 'D',
                'parties' => 'F',
                'nature' => 'H',
                'credit' => 'J',
                'debit' => 'K',
                'observation' => 'M',
            ],
        ],
        'P' => [
            'feuille' => 'PROVISION',
            'premiere_ligne' => 2,
            'annee_min' => 2018,
            'compte_format' => ['suffixe' => 'P'],
            'observations_attendues' => ['enregistrement', 'enregistrement + remboursement'],
            'colonnes' => [
                'numero_ordre' => 'A',
                'date_operation' => 'B',
                'parties' => 'G',
                'montant_initial' => 'I',
                'credit' => 'I',
                'observation' => 'N',
            ],
        ],
        'PC' => [
            'feuille' => 'CONSIGNATION',
            'premiere_ligne' => 2,
            'annee_min' => 2018,
            'compte_format' => ['suffixe' => 'PC'],
            'observations_attendues' => ['remboursement', 'compensation'],
            'colonnes' => [
                'numero_ordre' => 'A',
                'date_operation' => 'B',
                'parties' => 'G',
                'montant_initial' => 'I',
                'credit' => 'I',
                'observation' => 'N',
            ],
            'observation_complementaire' => 'P',
        ],
        'C' => [
            'feuille' => 'CAUTION',
            'premiere_ligne' => 2,
            'annee_min' => 2018,
            'compte_format' => ['suffixe' => 'C'],
            'observations_attendues' => ['remboursement', 'compensation'],
            'colonnes' => [
                'numero_ordre' => 'A',
                'date_operation' => 'B',
                'parties' => 'G',
                'montant_initial' => 'I',
                'credit' => 'I',
                'observation' => 'N',
            ],
        ],
    ];

    protected $signature = 'comptabilite:importer
                            {registre : Code du registre à importer}
                            {--fichier= : Classeur source (défaut : storage/app/comptabilite/<fichier source du registre>)}
                            {--dry-run : Simuler sans enregistrer d\'écriture}';

    protected $description = 'Importe les écritures d\'un registre comptable depuis son classeur Excel, avec rapport d\'anomalies';

    public function handle(): int
    {
        $code = strtoupper((string) $this->argument('registre'));
        $profil = self::PROFILS[$code] ?? null;

        if ($profil === null) {
            $this->error(sprintf(
                'Registre « %s » non pris en charge. Profils disponibles : %s.',
                $code,
                implode(', ', array_keys(self::PROFILS))
            ));

            return self::FAILURE;
        }

        $registre = CompteRegistre::query()->where('code', $code)->first();

        if ($registre === null) {
            $this->error(sprintf(
                'Registre « %s » absent de la table compte_registres : lancez php artisan db:seed --class=CompteRegistreSeeder.',
                $code
            ));

            return self::FAILURE;
        }

        $fichier = $this->option('fichier')
            ?: storage_path('app/comptabilite/' . $registre->source_fichier);

        if (! is_file($fichier)) {
            $this->error(sprintf(
                'Fichier introuvable : %s. Déposez-le dans storage/app/comptabilite/ ou passez --fichier=.',
                $fichier
            ));

            return self::FAILURE;
        }

        $this->info(sprintf('Registre %s — %s', $registre->code, $registre->libelle));
        $this->line(sprintf('Source : %s (feuille %s)', $fichier, $profil['feuille']));
        $this->newLine();

        $lecture = $this->lireClasseur($fichier, $profil, $code);

        if ($lecture === null) {
            return self::FAILURE;
        }

        $this->afficherRapport($lecture);

        if ($lecture['ecritures'] === []) {
            $this->warn('Aucune écriture retenue : rien à importer.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->newLine();
            $this->warn('Simulation : aucune écriture enregistrée.');

            return self::SUCCESS;
        }

        $this->enregistrer($registre, $fichier, $profil, $lecture['ecritures']);

        return self::SUCCESS;
    }

    /**
     * @return array{feuille: string, parcourues: int, ignorees: int, ecritures: array<int, array<string, mixed>>, anomalies: array<string, array<int, array{ligne: int, detail: string}>>, totaux: array{credit: float, debit: float, amendes: float, depens: float}}|null
     */
    private function lireClasseur(string $fichier, array $profil, string $codeRegistre): ?array
    {
        $lecteur = new Reader();
        $lecteur->open($fichier);

        $feuilleTrouvee = false;
        $parcourues = 0;
        $ignorees = 0;
        $ecritures = [];
        $anomalies = [];
        $totaux = ['credit' => 0.0, 'debit' => 0.0, 'amendes' => 0.0, 'depens' => 0.0];

        try {
            foreach ($lecteur->getSheetIterator() as $feuille) {
                if ($feuille->getName() !== $profil['feuille']) {
                    continue;
                }

                $feuilleTrouvee = true;

                foreach ($feuille->getRowIterator() as $ligne => $ligneDonnees) {
                    if ($ligne < $profil['premiere_ligne']) {
                        continue;
                    }

                    $parcourues++;
                    $cellules = $ligneDonnees->getCells();

                    $brut = [];
                    foreach ($profil['colonnes'] as $champ => $lettre) {
                        $brut[$champ] = ($cellules[ord($lettre) - 65] ?? null)?->getValue();
                    }

                    if (isset($profil['observation_complementaire'])) {
                        $brut['__complement'] = ($cellules[ord($profil['observation_complementaire']) - 65] ?? null)?->getValue();
                    }

                    [$credit, $debit, $amendes, $depens, $montantInitial] = $this->montants($brut, $profil);
                    $parties = $this->texte($brut['parties'] ?? null);

                    if ($parties === null
                        && $credit === 0.0
                        && $debit === 0.0
                        && $amendes === 0.0
                        && $depens === 0.0
                        && $montantInitial === 0.0
                    ) {
                        $ignorees++;
                        continue;
                    }

                    $analyse = $this->analyserLigne($brut, $ligne, $profil, $codeRegistre);

                    foreach ($analyse['anomalies'] as $type => $anomalie) {
                        $anomalies[$type][] = $anomalie;
                    }

                    if ($analyse['ecriture'] === null) {
                        $ignorees++;
                        continue;
                    }

                    $ecritures[] = $analyse['ecriture'];
                    $totaux['credit'] += $analyse['ecriture']['credit'];
                    $totaux['debit'] += $analyse['ecriture']['debit'];
                    $totaux['amendes'] += $analyse['ecriture']['amendes'];
                    $totaux['depens'] += $analyse['ecriture']['depens'];
                }

                break;
            }
        } finally {
            $lecteur->close();
        }

        if (! $feuilleTrouvee) {
            $this->error(sprintf('Feuille « %s » introuvable dans %s.', $profil['feuille'], $fichier));

            return null;
        }

        $anomalies = $this->ajouterDoublonsComptes($ecritures, $anomalies);

        return [
            'feuille' => $profil['feuille'],
            'parcourues' => $parcourues,
            'ignorees' => $ignorees,
            'ecritures' => $ecritures,
            'anomalies' => $anomalies,
            'totaux' => $totaux,
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float, 4: float}
     */
    private function montants(array $brut, array $profil): array
    {
        [$amendes] = $this->analyserMontant($brut['amendes'] ?? null);
        [$depens] = $this->analyserMontant($brut['depens'] ?? null);
        [$debit] = $this->analyserMontant($brut['debit'] ?? null);
        [$montantInitial] = $this->analyserMontant($brut['montant_initial'] ?? null);

        if (isset($profil['colonnes']['credit'])) {
            [$credit] = $this->analyserMontant($brut['credit'] ?? null);
        } elseif ($profil['credit_amendes_depens'] ?? false) {
            $credit = $amendes + $depens;
        } else {
            $credit = 0.0;
        }

        return [$credit, $debit, $amendes, $depens, $montantInitial];
    }

    /**
     * @return array{ecriture: array<string, mixed>|null, anomalies: array<string, array{ligne: int, detail: string}>}
     */
    private function analyserLigne(array $brut, int $ligne, array $profil, string $codeRegistre): array
    {
        $anomalies = [];
        $colonne = $profil['colonnes'];

        $texte = fn (string $champ): ?string => $this->texte($brut[$champ] ?? null);

        [$credit, $debit, $amendes, $depens, $montantInitial] = $this->montants($brut, $profil);

        $numeroOrdre = null;
        $ordreBrut = $texte('numero_ordre');

        if (($colonne['numero_ordre'] ?? null) !== null) {
            if ($ordreBrut === null) {
                $anomalies['N° d\'ordre absent'] = ['ligne' => $ligne, 'detail' => 'colonne ' . $colonne['numero_ordre'] . ' vide'];
            } elseif (! is_numeric($ordreBrut)) {
                $anomalies['N° d\'ordre non numérique'] = ['ligne' => $ligne, 'detail' => $ordreBrut];
            } else {
                $numeroOrdre = (int) $ordreBrut;
            }
        }

        [$date, $erreurDate] = $this->analyserDate($brut['date_operation'] ?? null);

        if ($erreurDate !== null) {
            $anomalies[$erreurDate === 'absente' ? 'Date absente' : 'Date illisible'] = [
                'ligne' => $ligne,
                'detail' => $erreurDate === 'absente' ? 'colonne ' . ($colonne['date_operation'] ?? '?') . ' vide' : $erreurDate,
            ];
        } elseif ($date !== null) {
            $anneeMin = $profil['annee_min'] ?? 2000;

            if ((int) $date->format('Y') < $anneeMin || (int) $date->format('Y') > now()->year + 1) {
                $anomalies['Date hors plage'] = [
                    'ligne' => $ligne,
                    'detail' => sprintf('%s (attendu : %d-%d)', $date->format('d/m/Y'), $anneeMin, now()->year + 1),
                ];
            }
        }

        $numeroCompte = null;

        if (($colonne['numero_compte'] ?? null) !== null) {
            $numeroCompte = $texte('numero_compte');

            if ($numeroCompte === null) {
                $anomalies['N° de compte absent'] = ['ligne' => $ligne, 'detail' => 'colonne ' . $colonne['numero_compte'] . ' vide'];
            } elseif (preg_match('/^\d{1,4}\s*\/\s*' . preg_quote($codeRegistre, '/') . '\s*\/\s*\d{1,4}$/i', $numeroCompte) !== 1) {
                $anomalies['Format de compte inattendu'] = ['ligne' => $ligne, 'detail' => $numeroCompte];
            }
        } elseif (isset($profil['compte_format'])) {
            if ($date === null || $ordreBrut === null) {
                $anomalies['N° de compte non reconstructible'] = [
                    'ligne' => $ligne,
                    'detail' => sprintf('N° « %s », date %s', $ordreBrut ?? 'vide', $date?->format('d/m/Y') ?? 'absente'),
                ];
            } else {
                $numeroCompte = sprintf('%s/%s/%d', $ordreBrut, $profil['compte_format']['suffixe'], $date->format('Y'));
            }
        }

        $parties = $texte('parties');

        if ($parties === null) {
            $anomalies['Parties absentes'] = ['ligne' => $ligne, 'detail' => 'colonne ' . ($colonne['parties'] ?? '?') . ' vide'];
        }

        [, $erreurCredit] = isset($colonne['credit'])
            ? $this->analyserMontant($brut['credit'] ?? null)
            : [0.0, null];
        [, $erreurDebit] = $this->analyserMontant($brut['debit'] ?? null);
        [, $erreurAmendes] = $this->analyserMontant($brut['amendes'] ?? null);
        [, $erreurDepens] = $this->analyserMontant($brut['depens'] ?? null);
        [, $erreurInitial] = $this->analyserMontant($brut['montant_initial'] ?? null);

        foreach ([
            'crédit' => $erreurCredit,
            'débit' => $erreurDebit,
            'amendes' => $erreurAmendes,
            'dépens' => $erreurDepens,
            'montant initial' => $erreurInitial,
        ] as $champ => $erreur) {
            if ($erreur !== null) {
                $anomalies['Montant illisible'] = ['ligne' => $ligne, 'detail' => $champ . ' : ' . $erreur];
            }
        }

        if ($credit === 0.0 && $debit === 0.0 && $amendes === 0.0 && $depens === 0.0 && $montantInitial === 0.0) {
            $anomalies['Montants nuls'] = ['ligne' => $ligne, 'detail' => 'aucun montant renseigné'];

            return ['ecriture' => null, 'anomalies' => $anomalies];
        }

        $observation = $texte('observation');

        // Le statut se juge seul : une note libre accrochée ensuite (PC) ne le dénature pas.
        if ($observation !== null && isset($profil['observations_attendues'])) {
            $connues = array_map('mb_strtolower', $profil['observations_attendues']);

            if (! in_array(mb_strtolower($observation), $connues, true)) {
                $anomalies['Statut non standard'] = ['ligne' => $ligne, 'detail' => $observation];
            }
        }

        if (($profil['observation_complementaire'] ?? null) !== null) {
            $complement = $this->texte($brut['__complement'] ?? null);

            if ($complement !== null && $complement !== $observation) {
                $observation = $observation === null
                    ? $complement
                    : $observation . ' — ' . $complement;
            }
        }

        return [
            'ecriture' => [
                'numero_ordre' => $numeroOrdre,
                'numero_compte' => $numeroCompte,
                'date_operation' => $date?->format('Y-m-d'),
                'parties' => $parties,
                'nature' => $texte('nature'),
                'observation' => $observation,
                'credit' => $credit,
                'debit' => $debit,
                'amendes' => $amendes,
                'depens' => $depens,
                'montant_initial' => $montantInitial,
                'montant_remboursement' => 0.0,
                'annee_enregistrement' => $date !== null ? (int) $date->format('Y') : null,
                'source_ligne' => $ligne,
            ],
            'anomalies' => $anomalies,
        ];
    }

    private function texte(mixed $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        if ($valeur instanceof DateTimeInterface) {
            return $valeur->format('d/m/Y');
        }

        if (is_string($valeur)) {
            $texte = preg_replace('/\s+/u', ' ', trim($valeur));
            $texte = $texte === '' ? null : $texte;

            return $texte !== null && str_starts_with($texte, '=') ? null : $texte;
        }

        $texte = trim((string) $valeur);

        return $texte === '' ? null : $texte;
    }

    /**
     * @return array{0: ?DateTimeImmutable, 1: ?string}
     */
    private function analyserDate(mixed $valeur): array
    {
        if ($valeur === null || (is_string($valeur) && trim($valeur) === '')) {
            return [null, 'absente'];
        }

        if ($valeur instanceof DateTimeInterface) {
            return [new DateTimeImmutable($valeur->format('Y-m-d')), null];
        }

        if (is_int($valeur) || is_float($valeur)) {
            $serial = (int) $valeur;

            if ($serial > 0 && $serial < 60000) {
                return [(new DateTimeImmutable('1899-12-30'))->modify("+{$serial} days"), null];
            }

            return [null, 'valeur numérique inattendue : ' . $valeur];
        }

        $texte = trim((string) $valeur);

        if (str_starts_with($texte, '=')) {
            return [null, 'formule non évaluée'];
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $texte);

            if ($date !== false && $date->format($format) === $texte) {
                return [$date, null];
            }
        }

        return [null, 'date illisible : ' . $texte];
    }

    /**
     * @return array{0: float, 1: ?string}
     */
    private function analyserMontant(mixed $valeur): array
    {
        if ($valeur === null || (is_string($valeur) && trim($valeur) === '')) {
            return [0.0, null];
        }

        if (is_int($valeur) || is_float($valeur)) {
            return [(float) $valeur, null];
        }

        $texte = trim((string) $valeur);

        if (str_starts_with($texte, '=')) {
            return [0.0, 'formule non évaluée'];
        }

        $normalise = str_replace(["\u{00A0}", "\u{202F}", ' '], '', $texte);
        $normalise = str_replace(',', '.', $normalise);

        if (! is_numeric($normalise)) {
            return [0.0, 'valeur illisible : ' . $texte];
        }

        return [(float) $normalise, null];
    }

    private function ajouterDoublonsComptes(array $ecritures, array $anomalies): array
    {
        $comptes = [];

        foreach ($ecritures as $ecriture) {
            if ($ecriture['numero_compte'] === null) {
                continue;
            }

            $comptes[$ecriture['numero_compte']][] = $ecriture['source_ligne'];
        }

        foreach ($comptes as $compte => $lignes) {
            if (count($lignes) < 2) {
                continue;
            }

            $anomalies['N° de compte en doublon'][] = [
                'ligne' => $lignes[1],
                'detail' => sprintf('%s apparaît aux lignes %s', $compte, implode(', ', $lignes)),
            ];
        }

        return $anomalies;
    }

    private function afficherRapport(array $lecture): void
    {
        $this->table(
            ['Lignes parcourues', 'Écritures retenues', 'Lignes ignorées'],
            [[$lecture['parcourues'], count($lecture['ecritures']), $lecture['ignorees']]]
        );

        $this->line(sprintf(
            'Totaux retenus : crédit %s FCFA — débit %s FCFA',
            number_format($lecture['totaux']['credit'], 0, ',', ' '),
            number_format($lecture['totaux']['debit'], 0, ',', ' ')
        ));

        if ($lecture['totaux']['amendes'] !== 0.0 || $lecture['totaux']['depens'] !== 0.0) {
            $this->line(sprintf(
                '                  amendes %s FCFA — dépens %s FCFA',
                number_format($lecture['totaux']['amendes'], 0, ',', ' '),
                number_format($lecture['totaux']['depens'], 0, ',', ' ')
            ));
        }

        if ($lecture['anomalies'] === []) {
            $this->newLine();
            $this->info('Aucune anomalie détectée.');

            return;
        }

        $this->newLine();

        $resume = [];
        foreach ($lecture['anomalies'] as $type => $occurrences) {
            $resume[] = [$type, count($occurrences)];
        }

        $this->warn('Anomalies détectées (aucune correction automatique) :');
        $this->table(['Type', 'Occurrences'], $resume);

        foreach ($lecture['anomalies'] as $type => $occurrences) {
            $this->line(sprintf('  • %s', $type));

            foreach (array_slice($occurrences, 0, 5) as $occurrence) {
                $this->line(sprintf('      ligne %d : %s', $occurrence['ligne'], $occurrence['detail']));
            }

            if (count($occurrences) > 5) {
                $this->line(sprintf('      … et %d autre(s)', count($occurrences) - 5));
            }
        }
    }

    private function enregistrer(CompteRegistre $registre, string $fichier, array $profil, array $ecritures): void
    {
        $sourceFichier = basename($fichier);
        $sourceFeuille = $profil['feuille'];
        $maintenant = now();

        $donnees = array_map(function (array $ecriture) use ($registre, $sourceFichier, $sourceFeuille, $maintenant): array {
            return [
                'registre_id' => $registre->id,
                'numero_ordre' => $ecriture['numero_ordre'],
                'numero_compte' => $ecriture['numero_compte'],
                'date_operation' => $ecriture['date_operation'],
                'parties' => $ecriture['parties'],
                'nature' => $ecriture['nature'],
                'observation' => $ecriture['observation'],
                'credit' => $ecriture['credit'],
                'debit' => $ecriture['debit'],
                'amendes' => $ecriture['amendes'],
                'depens' => $ecriture['depens'],
                'montant_initial' => $ecriture['montant_initial'],
                'montant_remboursement' => $ecriture['montant_remboursement'],
                'annee_enregistrement' => $ecriture['annee_enregistrement'],
                'source_fichier' => $sourceFichier,
                'source_feuille' => $sourceFeuille,
                'source_ligne' => $ecriture['source_ligne'],
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ];
        }, $ecritures);

        $lignes = array_column($donnees, 'source_ligne');

        $existantes = CompteEcriture::query()
            ->where('source_fichier', $sourceFichier)
            ->where('source_feuille', $sourceFeuille)
            ->whereIn('source_ligne', $lignes)
            ->count();

        DB::transaction(function () use ($donnees): void {
            foreach (array_chunk($donnees, 250) as $lot) {
                CompteEcriture::query()->upsert(
                    $lot,
                    ['source_fichier', 'source_feuille', 'source_ligne'],
                    [
                        'registre_id',
                        'numero_ordre',
                        'numero_compte',
                        'date_operation',
                        'parties',
                        'nature',
                        'observation',
                        'credit',
                        'debit',
                        'amendes',
                        'depens',
                        'montant_initial',
                        'montant_remboursement',
                        'annee_enregistrement',
                        'updated_at',
                    ]
                );
            }
        });

        $this->newLine();
        $this->info(sprintf(
            '%d écritures enregistrées (%d créées, %d mises à jour).',
            count($donnees),
            count($donnees) - $existantes,
            $existantes
        ));
    }
}
