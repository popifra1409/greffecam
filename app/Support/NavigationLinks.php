<?php

namespace App\Support;

use Filament\Navigation\NavigationItem;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Aplatit la navigation du panneau courant en une liste de liens recherchables
 * (libellé, URL, groupe), y compris les sous-éléments.
 */
class NavigationLinks
{
    /**
     * @return array<int, array{label: string, url: string, groupe: string}>
     */
    public static function actuels(): array
    {
        $liens = [];

        foreach (filament()->getNavigation() as $groupe) {
            $libelleGroupe = (string) $groupe->getLabel();

            foreach ($groupe->getItems() as $item) {
                self::ajouter($liens, $item, $libelleGroupe);

                foreach ($item->getChildItems() as $enfant) {
                    self::ajouter($liens, $enfant, $libelleGroupe);
                }
            }
        }

        return $liens;
    }

    /**
     * @param  array<int, array{label: string, url: string, groupe: string}>  $liens
     */
    private static function ajouter(array &$liens, NavigationItem $item, string $groupe): void
    {
        $url = $item->getUrl();

        if (blank($url) || $url === '#') {
            return;
        }

        $label = $item->getLabel();

        if ($label instanceof Htmlable) {
            $label = $label->toHtml();
        }

        $liens[] = [
            'label' => trim(strip_tags((string) $label)),
            'url' => (string) $url,
            'groupe' => $groupe,
        ];
    }
}
