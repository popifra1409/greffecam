<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompteRegistre extends Model
{
    protected $fillable = [
        'code',
        'libelle',
        'prefixe_compte',
        'agios_annuels',
        'source_fichier',
        'actif',
    ];

    protected $casts = [
        'agios_annuels' => 'decimal:2',
        'actif' => 'boolean',
    ];

    public function ecritures(): HasMany
    {
        return $this->hasMany(CompteEcriture::class, 'registre_id');
    }
}
