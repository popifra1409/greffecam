<?php

namespace App\Models;

use App\Traits\JournaliseActivite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TypeDocument extends Model
{
    use JournaliseActivite;

    public const CATEGORIE_GROSSE = 'grosse';

    public const CATEGORIE_RECOURS = 'recours';

    /** Types de la mise en état communs aux deux procédures (antérieurs au partage). */
    public const CATEGORIE_COMMUNS = 'commun';

    protected $table = 'type_documents';

    protected $fillable = [
        'code',
        'libelle',
        'categorie',
        'icone',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function categories(): array
    {
        return [
            self::CATEGORIE_GROSSE => 'Documents de la grosse',
            self::CATEGORIE_RECOURS => 'Documents de recours',
            self::CATEGORIE_COMMUNS => 'Communs (grosse et recours)',
        ];
    }

    /**
     * Options (code => libellé) des types actifs d'une famille de procédure,
     * y compris les types communs aux deux familles.
     */
    public static function optionsPour(string $categorie): array
    {
        return static::query()
            ->where('is_active', true)
            ->whereIn('categorie', array_unique([$categorie, self::CATEGORIE_COMMUNS]))
            ->orderBy('libelle')
            ->get()
            ->mapWithKeys(fn (self $type) => [$type->code => $type->libelle_avec_icone])
            ->all();
    }

    public function scopeDeCategorie(Builder $query, string $categorie): Builder
    {
        return $query->where('categorie', $categorie);
    }

    public function getLibelleAvecIconeAttribute(): string
    {
        return ($this->icone ? $this->icone . ' ' : '') . $this->libelle;
    }
}
