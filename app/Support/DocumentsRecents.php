<?php

namespace App\Support;

use App\Models\BanqueReleve;
use App\Models\Decision;
use App\Models\Dossier;
use App\Models\Recours;
use App\Models\Sequestre;
use App\Models\User;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Documents récemment traités par un utilisateur, reconstitués depuis le
 * journal d'audit, avec un lien direct vers leur page d'édition.
 */
class DocumentsRecents
{
    /**
     * Documents disposant d'une page d'édition, avec leur panneau.
     *
     * @var array<class-string<Model>, array{resource: class-string<Resource>, panel: string}>
     */
    private const DOCUMENTS = [
        Dossier::class => [
            'resource' => \App\Modules\DecisionRecours\Filament\Resources\DossierResource::class,
            'panel' => 'decision-recours',
        ],
        Decision::class => [
            'resource' => \App\Modules\DecisionRecours\Filament\Resources\DecisionResource::class,
            'panel' => 'decision-recours',
        ],
        Recours::class => [
            'resource' => \App\Modules\DecisionRecours\Filament\Resources\RecoursResource::class,
            'panel' => 'decision-recours',
        ],
        Sequestre::class => [
            'resource' => \App\Modules\SequestreCaution\Filament\Resources\SequestreResource::class,
            'panel' => 'sequestre-caution',
        ],
        BanqueReleve::class => [
            'resource' => \App\Modules\SequestreCaution\Filament\Resources\BanqueReleveResource::class,
            'panel' => 'sequestre-caution',
        ],
    ];

    /**
     * @return array<int, array{libelle: string, action: string, temps: string, url: string}>
     */
    public static function pour(?User $utilisateur, int $limite = 10): array
    {
        if ($utilisateur === null) {
            return [];
        }

        $activites = Activity::query()
            ->with('subject')
            ->where('causer_type', $utilisateur->getMorphClass())
            ->where('causer_id', $utilisateur->getKey())
            ->whereIn('event', ['created', 'updated', 'restored'])
            ->whereIn('subject_type', array_keys(self::DOCUMENTS))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limite * 3)
            ->get();

        $documents = [];

        foreach ($activites as $activite) {
            $cle = $activite->subject_type . '#' . $activite->subject_id;

            if (isset($documents[$cle])) {
                continue;
            }

            $sujet = $activite->subject;
            $configuration = self::DOCUMENTS[$activite->subject_type] ?? null;

            if (! $sujet instanceof Model || $configuration === null) {
                continue;
            }

            if (! $configuration['resource']::canEdit($sujet)) {
                continue;
            }

            $documents[$cle] = [
                'libelle' => JournalAudit::libelleSujet($activite),
                'action' => JournalAudit::libelleEvenement($activite->event),
                'temps' => $activite->created_at?->diffForHumans() ?? '',
                'url' => $configuration['resource']::getUrl(
                    'edit',
                    ['record' => $sujet],
                    panel: $configuration['panel'],
                ),
            ];

            if (count($documents) >= $limite) {
                break;
            }
        }

        return array_values($documents);
    }
}
