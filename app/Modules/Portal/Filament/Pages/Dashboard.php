<?php

namespace App\Modules\Portal\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use App\Models\ModuleAccess;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static string $view = 'modules.portal.dashboard';

    protected static ?string $title = 'Portail d\'accès';

    public function getModules(): array
    {
        return ModuleAccess::modulesPour(auth()->user());
    }

    public function estAdministrateur(): bool
    {
        return auth()->user()->hasRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Nombre total de modules réellement disponibles (hors "Bientôt disponible").
     */
    public function getNombreModulesActifs(): int
    {
        return collect($this->getModules())
            ->filter(fn($module) => !isset($module['available']) || $module['available'])
            ->count();
    }
}
