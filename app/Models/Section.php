<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Section extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'libelle',
        'code',
        'type',
        'chef_greffier_id',
        'delai_signification_jours',
        'description',
        'utilise_assesseur',
        'is_active',
    ];

    protected $casts = [
        'delai_signification_jours' => 'integer',
        'utilise_assesseur' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['libelle', 'code', 'type', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('sections')
            ->setDescriptionForEvent(fn(string $event) => \App\Support\JournalAudit::libelleEvenement($event));
    }

    // Relations
    public function matieres()
    {
        return $this->hasMany(Matiere::class);
    }

    public function decisions()
    {
        return $this->hasMany(Decision::class);
    }

    public function infractions()
    {
        return $this->hasMany(Infraction::class);
    }

    public function dossiers()
    {
        return $this->hasMany(Dossier::class);
    }

    public function greffiers()
    {
        return $this->belongsToMany(Greffier::class, 'greffier_section')
            ->withTimestamps();
    }

    public function chef(): BelongsTo
    {
        return $this->belongsTo(Greffier::class, 'chef_greffier_id');
    }

    public function recours(): HasManyThrough
    {
        return $this->hasManyThrough(Recours::class, Decision::class);
    }

    /**
     * Un greffier ne voit que ses sections ; les autres rôles gardent l'accès global.
     */
    public function scopeVisiblesPar(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || ! $user->estRestreintAuxSections()) {
            return $query;
        }

        return $query->whereIn('sections.id', $user->sectionsAutorisees());
    }

    // Helpers
    public function estRepressive(): bool
    {
        return $this->type === 'repressive';
    }

    public function estNonRepressive(): bool
    {
        return $this->type === 'non_repressive';
    }

    // Obtenir les types de parties selon le type de section
    public function getTypesPartiesAttribute(): array
    {
        if ($this->type === 'repressive') {
            return [
                'ministere_public' => 'Ministère Public',
                'partie_civile' => 'Partie Civile',
                'prevenu' => 'Prévenu',
                'temoin' => 'Témoin',
            ];
        }

        // Non répressive
        return [
            'demandeur' => 'Demandeur',
            'defendeur' => 'Défendeur',
            'temoin' => 'Témoin',
        ];
    }
}
