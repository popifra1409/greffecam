<?php

namespace App\Services;

use App\Models\MouvementSequestre;
use App\Models\Sequestre;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Requête et totaux du rapport consolidé des séquestres.
 *
 * Le solde affiché est arrêté à la date de fin de période (solde du dernier
 * mouvement à cette date). À défaut, il correspond au solde actuel. Les
 * séquestres sans mouvement retombent sur leur fonds initial, comme le
 * tableau de bord — c'est ce qui aligne les deux chiffres.
 */
class RapportConsolideService
{
    public const TYPES = [
        'complet' => 'Entrées, sorties et soldes',
        'entrees' => 'Entrées uniquement',
        'sorties' => 'Sorties uniquement',
        'soldes' => 'Soldes des séquestres',
    ];

    public const RACCOURCIS_PERIODE = [
        'aujourd_hui' => 'Aujourd’hui',
        'semaine_courante' => 'Cette semaine',
        'semaine_derniere' => 'Semaine dernière',
        'mois_courant' => 'Ce mois',
        'mois_dernier' => 'Mois dernier',
        'annee_courante' => 'Cette année',
        'annee_derniere' => 'Année dernière',
    ];

    public function typeRapport(?string $type): string
    {
        return array_key_exists($type ?? '', self::TYPES) ? $type : 'complet';
    }

    /**
     * Bornes [début, fin] d'un raccourci de période, au format Y-m-d.
     * Un raccourci inconnu renvoie deux valeurs nulles (période personnalisée).
     */
    public function datesRaccourci(string $raccourci, ?Carbon $aujourdhui = null): array
    {
        $jour = ($aujourdhui ?? Carbon::today())->copy()->startOfDay();

        return match ($raccourci) {
            'aujourd_hui' => [$jour->toDateString(), $jour->toDateString()],
            'semaine_courante' => [
                $jour->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                $jour->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(),
            ],
            'semaine_derniere' => [
                $jour->copy()->subWeek()->startOfWeek(Carbon::MONDAY)->toDateString(),
                $jour->copy()->subWeek()->endOfWeek(Carbon::SUNDAY)->toDateString(),
            ],
            'mois_courant' => [
                $jour->copy()->startOfMonth()->toDateString(),
                $jour->copy()->endOfMonth()->toDateString(),
            ],
            'mois_dernier' => [
                $jour->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $jour->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'annee_courante' => [
                $jour->copy()->startOfYear()->toDateString(),
                $jour->copy()->endOfYear()->toDateString(),
            ],
            'annee_derniere' => [
                $jour->copy()->subYear()->startOfYear()->toDateString(),
                $jour->copy()->subYear()->endOfYear()->toDateString(),
            ],
            default => [null, null],
        };
    }

    public function requete(
        ?string $dateDebut = null,
        ?string $dateFin = null,
        ?int $statutId = null,
        ?int $natureId = null,
        ?string $typeRapport = null,
    ): Builder {
        $dateDebut = $dateDebut ? Carbon::parse($dateDebut)->toDateString() : null;
        $dateFin = $dateFin ? Carbon::parse($dateFin)->toDateString() : null;
        $typeRapport = $this->typeRapport($typeRapport);

        $filtreDates = function (Builder $query) use ($dateDebut, $dateFin) {
            if ($dateDebut) {
                $query->whereDate('date_mouvement', '>=', $dateDebut);
            }
            if ($dateFin) {
                $query->whereDate('date_mouvement', '<=', $dateFin);
            }
        };

        $conditionSolde = $dateFin ? ' and m.date_mouvement <= ?' : '';
        $soldeArreteSql = 'coalesce((select m.solde_apres from mouvements_sequestre m'
            . ' where m.sequestre_id = sequestres.id' . $conditionSolde
            . ' order by m.date_mouvement desc, m.id desc limit 1), sequestres.fonds_initial)';

        // Solde avant le premier mouvement de la période : dernier solde arrêté
        // strictement avant le début, sinon fonds initial.
        $soldeOuvertureSql = $dateDebut
            ? 'coalesce((select m.solde_apres from mouvements_sequestre m'
                . ' where m.sequestre_id = sequestres.id and m.date_mouvement < ?'
                . ' order by m.date_mouvement desc, m.id desc limit 1), sequestres.fonds_initial)'
            : 'sequestres.fonds_initial';

        $requete = Sequestre::query()
            ->with(['natureSequestre', 'statutSequestre'])
            ->when($statutId, fn(Builder $q) => $q->where('statut_sequestre_id', $statutId))
            ->when($natureId, fn(Builder $q) => $q->where('nature_sequestre_id', $natureId));

        // Le rapport ne garde que les séquestres concernés par le type choisi.
        // « complet » sur une période ne garde que ceux qui y ont bougé : à
        // défaut, le tableau et le PDF affichent un état vide.
        $requete = match ($typeRapport) {
            'entrees' => $requete->whereHas('mouvements', function (Builder $query) use ($filtreDates) {
                $query->where('type_mouvement', 'versement');
                $filtreDates($query);
            }),
            'sorties' => $requete->whereHas('mouvements', function (Builder $query) use ($filtreDates) {
                $query->where('type_mouvement', 'retrait');
                $filtreDates($query);
            }),
            'complet' => ($dateDebut || $dateFin)
                ? $requete->whereHas('mouvements', function (Builder $query) use ($filtreDates) {
                    $filtreDates($query);
                })
                : $requete,
            default => $requete,
        };

        return $requete
            ->addSelect([
                'total_entrees_periode' => MouvementSequestre::selectRaw('coalesce(sum(montant_mouvement), 0)')
                    ->whereColumn('sequestre_id', 'sequestres.id')
                    ->where('type_mouvement', 'versement')
                    ->tap($filtreDates),

                'total_sorties_periode' => MouvementSequestre::selectRaw('coalesce(sum(montant_mouvement), 0)')
                    ->whereColumn('sequestre_id', 'sequestres.id')
                    ->where('type_mouvement', 'retrait')
                    ->tap($filtreDates),

                'total_precompte_periode' => MouvementSequestre::selectRaw('coalesce(sum(montant_precompte), 0)')
                    ->whereColumn('sequestre_id', 'sequestres.id')
                    ->tap($filtreDates),
            ])
            ->selectRaw("{$soldeOuvertureSql} as solde_ouverture", $dateDebut ? [$dateDebut] : [])
            ->selectRaw("{$soldeArreteSql} as solde_arrete", $dateFin ? [$dateFin] : []);
    }

    public function totaux(Collection $sequestres): array
    {
        return [
            'totalEntrees' => (float) $sequestres->sum('total_entrees_periode'),
            'totalSorties' => (float) $sequestres->sum('total_sorties_periode'),
            'totalPrecompte' => (float) $sequestres->sum('total_precompte_periode'),
            'totalOuverture' => (float) $sequestres->sum('solde_ouverture'),
            'totalSolde' => (float) $sequestres->sum('solde_arrete'),
        ];
    }

    public function libelleOuverture(?string $dateDebut): string
    {
        return $dateDebut
            ? 'Solde au ' . Carbon::parse($dateDebut)->subDay()->format('d/m/Y')
            : 'Fonds initial';
    }

    public function libelleSolde(?string $dateFin): string
    {
        return $dateFin
            ? 'Solde au ' . Carbon::parse($dateFin)->format('d/m/Y')
            : 'Solde actuel';
    }
}
