<?php

namespace App\Models;

use App\Traits\JournaliseActivite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matiere extends Model
{
    use JournaliseActivite;

    use HasFactory;

    protected $fillable = [
        'section_id',
        'designation',
        'delai_signification_jours',
        'description',
        'is_active',
    ];

    protected $casts = [
        'delai_signification_jours' => 'integer',
        'is_active' => 'boolean',
    ];

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id'); 
    }

    public function decisions()
    {
        return $this->hasMany(Decision::class);
    }

    /**
     * Un greffier ne voit que les matières de ses sections.
     */
    public function scopeVisiblesPar(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || ! $user->estRestreintAuxSections()) {
            return $query;
        }

        return $query->whereIn('matieres.section_id', $user->sectionsAutorisees());
    }
}
