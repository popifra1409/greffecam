<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompteEcriture extends Model
{
    protected $fillable = [
        'registre_id',
        'numero_ordre',
        'numero_compte',
        'date_operation',
        'parties',
        'nature',
        'observation',
        'credit',
        'debit',
        'amendes',
        'depens',
        'montant_initial',
        'montant_remboursement',
        'annee_enregistrement',
        'source_fichier',
        'source_feuille',
        'source_ligne',
    ];

    protected $casts = [
        'date_operation' => 'date',
        'numero_ordre' => 'integer',
        'annee_enregistrement' => 'integer',
        'credit' => 'decimal:2',
        'debit' => 'decimal:2',
        'amendes' => 'decimal:2',
        'depens' => 'decimal:2',
        'montant_initial' => 'decimal:2',
        'montant_remboursement' => 'decimal:2',
    ];

    public function registre(): BelongsTo
    {
        return $this->belongsTo(CompteRegistre::class, 'registre_id');
    }
}
