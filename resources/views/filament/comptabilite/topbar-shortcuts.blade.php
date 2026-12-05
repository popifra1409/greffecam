@include('filament.partials.topbar-shortcuts', [
    'actions' => [
        [
            'label' => 'Écritures',
            'title' => 'Consulter les écritures de tous les registres',
            'url' => \App\Modules\Comptabilite\Filament\Resources\CompteEcritureResource::getUrl('index'),
            'icon' => 'heroicon-o-table-cells',
            'visible' => \App\Modules\Comptabilite\Filament\Resources\CompteEcritureResource::canViewAny(),
        ],
    ],
])
