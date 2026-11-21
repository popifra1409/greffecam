<?php

namespace App\Modules\Comptabilite\Filament\Pages;

use App\Models\CompteEcriture;
use App\Models\CompteRegistre;
use Carbon\Carbon;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static string $view = 'modules.comptabilite.dashboard';

    protected static ?string $title = 'Tableau de bord comptable';

    protected static ?int $navigationSort = -10;

    public ?string $dateDebut = null;

    public ?string $dateFin = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_comptabilite') ?? false;
    }

    public function reinitialiser(): void
    {
        $this->dateDebut = null;
        $this->dateFin = null;
    }

    /**
     * Synthèse calculée à l'affichage : aucune donnée dérivée n'est stockée.
     */
    public function donnees(): array
    {
        $debut = $this->dateOuNull($this->dateDebut);
        $fin = $this->dateOuNull($this->dateFin);
        $invalide = $debut !== null && $fin !== null && $debut->gt($fin);
        $filtre = ! $invalide && ($debut !== null || $fin !== null);

        $registres = CompteRegistre::query()
            ->where('actif', true)
            ->orderBy('id')
            ->get()
            ->keyBy('code');

        $agregats = collect();

        if (! $invalide) {
            $agregats = CompteEcriture::query()
                ->when($debut, fn ($q) => $q->whereDate('date_operation', '>=', $debut->toDateString()))
                ->when($fin, fn ($q) => $q->whereDate('date_operation', '<=', $fin->toDateString()))
                ->groupBy('registre_id')
                ->selectRaw(<<<'SQL'
                    registre_id,
                    COUNT(*) AS lignes,
                    SUM(CASE WHEN date_operation IS NULL THEN 1 ELSE 0 END) AS sans_date,
                    COALESCE(SUM(credit), 0) AS credit,
                    COALESCE(SUM(debit), 0) AS debit,
                    COALESCE(SUM(amendes), 0) AS amendes,
                    COALESCE(SUM(depens), 0) AS depens,
                    COALESCE(SUM(montant_initial), 0) AS montant_initial,
                    COALESCE(SUM(montant_initial) FILTER (
                        WHERE observation ILIKE '%remboursement%'
                           OR observation ILIKE '%compensation%'
                    ), 0) AS rembourse,
                    COALESCE(SUM(
                        GREATEST(
                            1,
                            EXTRACT(YEAR FROM CURRENT_DATE)::int
                                - EXTRACT(YEAR FROM date_operation)::int
                                + 1
                        )
                    ) FILTER (
                        WHERE date_operation IS NOT NULL
                          AND COALESCE(observation, '') NOT ILIKE '%remboursement%'
                          AND COALESCE(observation, '') NOT ILIKE '%compensation%'
                    ), 0) AS annees
                SQL)
                ->get()
                ->keyBy('registre_id');
        }

        $flux = [];
        $provisions = [];

        $totaux = [
            'lignes' => 0,
            'credit' => 0.0,
            'debit' => 0.0,
            'solde' => 0.0,
            'amendes' => 0.0,
            'depens' => 0.0,
            'montant_initial' => 0.0,
            'rembourse' => 0.0,
            'encours' => 0.0,
            'agios' => 0.0,
        ];

        foreach ($invalide ? [] : $registres as $code => $registre) {
            $a = $agregats->get($registre->id);

            $lignes = (int) ($a->lignes ?? 0);
            $credit = (float) ($a->credit ?? 0);
            $debit = (float) ($a->debit ?? 0);
            $amendes = (float) ($a->amendes ?? 0);
            $depens = (float) ($a->depens ?? 0);
            $montantInitial = (float) ($a->montant_initial ?? 0);
            $rembourse = (float) ($a->rembourse ?? 0);
            $annees = (int) ($a->annees ?? 0);

            $totaux['lignes'] += $lignes;
            $totaux['credit'] += $credit;
            $totaux['debit'] += $debit;
            $totaux['amendes'] += $amendes;
            $totaux['depens'] += $depens;
            $totaux['montant_initial'] += $montantInitial;
            $totaux['rembourse'] += $rembourse;

            $ligne = [
                'code' => $code,
                'libelle' => $registre->libelle,
                'lignes' => $lignes,
                'sans_date' => (int) ($a->sans_date ?? 0),
                'credit' => $credit,
                'debit' => $debit,
                'solde' => $credit - $debit,
                'amendes' => $amendes,
                'depens' => $depens,
                'montant_initial' => $montantInitial,
                'rembourse' => $rembourse,
                'encours' => $montantInitial - $rembourse,
                'agios' => $annees * (float) $registre->agios_annuels,
            ];

            if (in_array($code, ['EX', 'FRDP', 'REDJ', 'DL'], true)) {
                $totaux['solde'] += $ligne['solde'];
                $flux[$code] = $ligne;
            } else {
                $totaux['encours'] += $ligne['encours'];
                $totaux['agios'] += $ligne['agios'];
                $provisions[$code] = $ligne;
            }
        }

        $nonDatees = ['lignes' => 0, 'credit' => 0.0, 'debit' => 0.0, 'montant_initial' => 0.0, 'detail' => []];

        if ($filtre) {
            $sansDate = CompteEcriture::query()
                ->whereNull('date_operation')
                ->groupBy('registre_id')
                ->selectRaw(<<<'SQL'
                    registre_id,
                    COUNT(*) AS lignes,
                    COALESCE(SUM(credit), 0) AS credit,
                    COALESCE(SUM(debit), 0) AS debit,
                    COALESCE(SUM(montant_initial), 0) AS montant_initial
                SQL)
                ->get()
                ->keyBy('registre_id');

            foreach ($registres as $code => $registre) {
                $a = $sansDate->get($registre->id);

                if (! $a) {
                    continue;
                }

                $nonDatees['lignes'] += (int) $a->lignes;
                $nonDatees['credit'] += (float) $a->credit;
                $nonDatees['debit'] += (float) $a->debit;
                $nonDatees['montant_initial'] += (float) $a->montant_initial;
                $nonDatees['detail'][$code] = [
                    'lignes' => (int) $a->lignes,
                    'credit' => (float) $a->credit,
                    'debit' => (float) $a->debit,
                    'montant_initial' => (float) $a->montant_initial,
                ];
            }
        }

        $tresor = round($totaux['amendes'] * 0.8, 2);

        return [
            'periode' => [
                'debut' => $debut,
                'fin' => $fin,
                'active' => $filtre,
                'invalide' => $invalide,
            ],
            'flux' => $flux,
            'provisions' => $provisions,
            'totaux' => $totaux,
            'nonDatees' => $nonDatees,
            'amendes' => [
                'montant' => $totaux['amendes'],
                'tresor' => $tresor,
                'greffe' => round($totaux['amendes'] - $tresor, 2),
            ],
        ];
    }

    private function dateOuNull(?string $valeur): ?Carbon
    {
        $valeur = trim((string) $valeur);

        if ($valeur === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $valeur)->startOfDay();
    }
}
