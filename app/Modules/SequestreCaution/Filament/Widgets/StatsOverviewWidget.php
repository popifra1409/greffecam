<?php

namespace App\Modules\SequestreCaution\Filament\Widgets;

use App\Models\MouvementSequestre;
use App\Models\Sequestre;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalDossiers = Sequestre::count();

        $clotures = Sequestre::whereHas(
            'statutSequestre',
            fn ($requete) => $requete->where('code', 'COL'),
        )->count();

        $enAppel = Sequestre::whereHas(
            'statutSequestre',
            fn ($requete) => $requete->where('code', 'AP'),
        )->count();

        $debutMois = now()->startOfMonth()->toDateString();
        $finMois = now()->endOfMonth()->toDateString();

        $entreesMois = (float) MouvementSequestre::query()
            ->where('type_mouvement', 'versement')
            ->whereBetween('date_mouvement', [$debutMois, $finMois])
            ->sum('montant_mouvement');

        $precompteMois = (float) MouvementSequestre::query()
            ->whereBetween('date_mouvement', [$debutMois, $finMois])
            ->sum('montant_precompte');

        $mois = now()->translatedFormat('F Y');

        return [
            Stat::make('Dossiers séquestre', $totalDossiers)
                ->description('Tous statuts confondus')
                ->descriptionIcon('heroicon-o-folder-open')
                ->color('primary')
                ->url(route('filament.sequestre-caution.resources.sequestres.index')),

            Stat::make('Séquestres clôturés', $clotures)
                ->description('Statut clôturé')
                ->descriptionIcon('heroicon-o-lock-closed')
                ->color('gray'),

            Stat::make('Séquestres en appel', $enAppel)
                ->description('Statut appel')
                ->descriptionIcon('heroicon-o-arrow-path')
                ->color('warning'),

            Stat::make('Entrées du mois', number_format($entreesMois, 0, ',', ' ') . ' FCFA')
                ->description('Versements de ' . $mois)
                ->descriptionIcon('heroicon-o-arrow-down-tray')
                ->color('success'),

            Stat::make('Précompte du mois', number_format($precompteMois, 0, ',', ' ') . ' FCFA')
                ->description('Montants précomptés en ' . $mois)
                ->descriptionIcon('heroicon-o-receipt-percent')
                ->color('warning'),
        ];
    }
}
