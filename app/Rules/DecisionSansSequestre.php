<?php

namespace App\Rules;

use App\Models\Sequestre;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Une décision ne produit qu'un seul séquestre : refuse la création d'un
 * second séquestre sur la même décision.
 *
 * Le séquestre en cours d'édition est ignoré, pour qu'une modification ne se
 * voie pas refuser sa propre décision.
 */
class DecisionSansSequestre implements ValidationRule
{
    public function __construct(private ?int $sequestreIgnoreId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $existant = Sequestre::query()
            ->where('decision_id', $value)
            ->when($this->sequestreIgnoreId, fn ($requete) => $requete->whereKeyNot($this->sequestreIgnoreId))
            ->first();

        if ($existant) {
            $numero = $existant->numero_dossier_sequestre ?: '#' . $existant->getKey();

            $fail("Cette décision est déjà rattachée au séquestre {$numero}. Une décision ne peut produire qu'un seul séquestre.");
        }
    }
}
