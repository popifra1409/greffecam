@include('filament.partials.topbar-shortcuts', [
    'actions' => [
        [
            'label' => 'Utilisateurs',
            'title' => 'Gérer les utilisateurs',
            'url' => '/portal/users',
            'icon' => 'heroicon-o-users',
            'visible' => auth()->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']) ?? false,
        ],
        [
            'label' => 'Journal d\'audit',
            'title' => 'Consulter le journal d\'audit',
            'url' => \App\Modules\Portal\Filament\Pages\JournalAudit::getUrl(),
            'icon' => 'heroicon-o-shield-check',
            'visible' => \App\Modules\Portal\Filament\Pages\JournalAudit::canAccess(),
        ],
    ],
])
