<?php

namespace App\Modules\DecisionRecours\Filament\Pages;

use Filament\Pages\Page;

class Documentation extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-folder-open';

    protected static ?string $navigationGroup = 'Gestion judiciaire';

    protected static ?string $navigationLabel = 'Documentation';

    protected static ?string $title = 'Documentation';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.documentation';

    public static function canAccess(): bool
    {
        return auth()->user()?->canAny(['view_dossiers', 'view_recours']) ?? false;
    }
}
