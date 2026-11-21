<?php

namespace App\Modules\Comptabilite\Filament\Resources\CompteEcritureResource\Pages;

use App\Modules\Comptabilite\Filament\Resources\CompteEcritureResource;
use Filament\Resources\Pages\ListRecords;

class ListCompteEcritures extends ListRecords
{
    protected static string $resource = CompteEcritureResource::class;

    // Filament v3 ne contrôle pas canViewAny sur une liste : sans ce garde,
    // l'URL directe affiche les écritures à un utilisateur sans permission.
    protected function authorizeAccess(): void
    {
        abort_unless(CompteEcritureResource::canViewAny(), 403);
    }
}
