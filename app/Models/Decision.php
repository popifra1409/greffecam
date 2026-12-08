<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Decision extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    public const DELAI_SIGNIFICATION_DEFAUT_JOURS = 10;

    public const DELAI_NON_OPPOSITION_JOURS = 10;

    public const DELAI_NON_APPEL_JOURS = 15;

    protected $fillable = [
        'dossier_id',
        'numero_repertoire',
        'numero_parquet',
        //ENREGISTREMENT
        'numero_volume',
        'numero_folio',
        'numero_case_bd',
        'numero_quittance',
        'montant_quittance',

        'nature_decision_id',
        'tribunal_id',
        'section_id',
        'matiere_id',
        'annee_judiciaire_id',

        // Hiérarchie
        'categorie_decision_id',
        'type_decision_id',
        //DATES
        'date_decision',
        'date_premiere_audience',
        'date_factum',
        'date_saisie',
        'date_modification',
        'date_signature',
        'date_enregistrement',

        // Signification
        'est_signifiee',
        'date_signification',
        'reference_acte_huissier',
        'fichier_signification',

        // Recours 
        'type_recours',
        'lettre_appel_reference',
        'lettre_appel_date',
        'lettre_appel_fichier',
        'lettre_opposition_reference',
        'lettre_opposition_date',
        'lettre_opposition_fichier',

        //COMPOSITION
        'mode_composition',
        'juge_unique_id',
        'assesseur_1',
        'assesseur_2',
        'college_juge_id',
        'greffier_id',

        // Anciens champs compatibilité
        'president',
        'juge_1',
        'juge_2',
        'assesseur',
        'greffier',
        'ministere_public',

        'resume',
        'dispositif',
        'montant_amende',
        'montant_depens',
        'duree_peine',
        'statut',
        //FICHIERS
        'fichier_scan',
        'fichier_saisi',
        'fichier_saisi_modifie',
        'fichier_signe',
        'fichier_enregistre',
        //CERTIFICAT ET GROSSE
        'certificat_non_appel_reference',
        'certificat_non_appel_date',
        'certificat_non_appel_fichier',
        'certificat_non_opposition_reference',
        'certificat_non_opposition_date',
        'certificat_non_opposition_fichier',
        'date_remise_tribunal',
        'grosse_reference',
        'grosse_date',
        'grosse_fichier',
        'documents_mise_en_etat',
        //OPPOSITION
        'a_opposition',
        'lettre_opposition_reference',
        'lettre_opposition_date',
        'lettre_opposition_fichier',

        'greffier_responsable_id',
        'detenteur_actuel_id',
        'is_archived',
        'date_archivage',
        'motif_transmission',
    ];

    protected $casts = [
        'date_decision' => 'date',
        'date_premiere_audience' => 'date',
        'date_factum' => 'date',
        'date_saisie' => 'date',
        'date_modification' => 'date',
        'date_signature' => 'date',
        'date_enregistrement' => 'date',
        'date_signification' => 'date',
        'lettre_appel_date' => 'date',
        'date_archivage' => 'date',
        'certificat_non_appel_date' => 'date',
        'certificat_non_opposition_date' => 'date',
        'date_remise_tribunal' => 'date',
        'grosse_date' => 'date',
        'documents_mise_en_etat' => 'array',
        'est_signifiee' => 'boolean',
        'lettre_opposition_date' => 'date',
        'montant_amende' => 'decimal:2',
        'montant_depens' => 'decimal:2',
        'montant_quittance' => 'decimal:2',
        'is_archived' => 'boolean',
        'a_opposition' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('decisions')
            ->setDescriptionForEvent(fn(string $event) => \App\Support\JournalAudit::libelleEvenement($event));
    }

    public function categorieDecision(): BelongsTo
    {
        return $this->belongsTo(CategorieDecision::class);
    }

    public function typeDecision(): BelongsTo
    {
        return $this->belongsTo(TypeDecision::class);
    }

    public function dossier()
    {
        return $this->belongsTo(Dossier::class);
    }

    public function jugeUnique()
    {
        return $this->belongsTo(Juge::class, 'juge_unique_id');
    }

    public function collegeJuge()
    {
        return $this->belongsTo(CollegeJuge::class);
    }

    public function greffierDecision()
    {
        return $this->belongsTo(Greffier::class, 'greffier_id');
    }

    public function matiere()
    {
        return $this->belongsTo(Matiere::class);
    }

    // Relations existantes
    public function validateurUser()
    {
        return $this->belongsTo(User::class, 'validee_par');
    }

    public function natureDecision()
    {
        return $this->belongsTo(NatureDecision::class);
    }

    public function tribunal()
    {
        return $this->belongsTo(Tribunal::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function detenteurActuel()
    {
        return $this->belongsTo(User::class, 'detenteur_actuel_id');
    }

    public function transmissions()
    {
        return $this->hasMany(TransmissionDecision::class)->orderBy('date_transmission', 'desc');
    }

    public function parties()
    {
        return $this->hasMany(Partie::class);
    }

    public function infractions()
    {
        return $this->belongsToMany(Infraction::class, 'decision_infractions');
    }

    public function greffierResponsable()
    {
        return $this->belongsTo(User::class, 'greffier_responsable_id');
    }

    public function anneeJudiciaire()
    {
        return $this->belongsTo(AnneeJudiciaire::class);
    }

    public function recours()
    {
        return $this->hasMany(Recours::class);
    }

    public function sequestres(): HasMany
    {
        return $this->hasMany(Sequestre::class);
    }

    // ✅ ACCESSEURS POUR COMPOSITION
    public function getCompositionAttribute()
    {
        if ($this->mode_composition === 'juge_assesseurs') {
            $juge = $this->jugeUnique?->nom_complet ?? 'Juge non défini';
            $assesseurs = collect([$this->assesseur_1, $this->assesseur_2])
                ->filter(fn($nom) => filled($nom))
                ->values();

            if ($assesseurs->isEmpty()) {
                return $juge;
            }

            return $juge
                . ' + assesseur' . ($assesseurs->count() > 1 ? 's' : '')
                . ' : ' . $assesseurs->join(', ');
        }

        if ($this->mode_composition === 'juge_unique') {
            return $this->jugeUnique?->nom_complet ?? 'Juge unique non défini';
        }

        return $this->collegeJuge?->designation ?? 'Collège non défini';
    }

    // Helpers
    public function estModifiable(): bool
    {
        return in_array($this->statut, ['brouillon', 'validee']);
    }

    public function peutEtreValidee(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function peutEtreSaisie(): bool
    {
        return $this->statut === 'validee';
    }

    public function peutEtreSignee(): bool
    {
        return $this->statut === 'saisie';
    }

    public function peutEtreEnregistree(): bool
    {
        return $this->statut === 'signee';
    }

    public function peutEtreArchivee(): bool
    {
        return $this->statut === 'enregistree';
    }

    /**
     * Une grosse est réputée levée dès qu'une de ses pièces est renseignée.
     */
    public function aUneGrosse(): bool
    {
        return filled($this->grosse_reference)
            || filled($this->grosse_date)
            || filled($this->grosse_fichier);
    }

    /**
     * Recours le plus récent rattaché à la décision.
     */
    public function recoursActif(): ?Recours
    {
        if ($this->relationLoaded('recours')) {
            return $this->recours->sortByDesc('id')->first();
        }

        return $this->recours()->with('typeRecours')->latest('id')->first();
    }

    /**
     * La relation prime sur l'ancien champ texte (jamais renseigné par la
     * création d'un recours via sa fiche).
     */
    public function aUnRecours(): bool
    {
        if (filled($this->type_recours)) {
            return true;
        }

        return $this->relationLoaded('recours')
            ? $this->recours->isNotEmpty()
            : $this->recours()->exists();
    }

    /**
     * Code du référentiel TypeRecours (AP, OP, TOP, RE), avec repli sur les
     * clés de l'ancien champ texte.
     */
    public function getCodeRecoursActuelAttribute(): ?string
    {
        $code = $this->recoursActif()?->typeRecours?->code;

        if (filled($code)) {
            return $code;
        }

        return match ($this->type_recours) {
            'appel', 'AP' => 'AP',
            'opposition', 'OP' => 'OP',
            'tierce_opposition', 'TOP' => 'TOP',
            'retractation', 'RE' => 'RE',
            default => filled($this->type_recours) ? $this->type_recours : null,
        };
    }

    public function getLibelleRecoursActuelAttribute(): ?string
    {
        return match ($this->code_recours_actuel) {
            'AP' => 'APPEL',
            'OP' => 'OPPOSITION',
            'TOP' => 'TIERCE OPPOSITION',
            'RE' => 'RÉTRACTATION',
            default => $this->code_recours_actuel,
        };
    }

    /**
     * Décision par défaut : la signification est obligatoire avant la levée
     * de la grosse. Nature 2 = « Contradictoire et Par Défaut »,
     * nature 4 = « DEFAUT ».
     */
    public function estDecisionParDefaut(): bool
    {
        return in_array((int) $this->nature_decision_id, [2, 4], true);
    }

    /**
     * Délai de signification : la matière prime, sinon la section, sinon
     * le délai légal de 10 jours.
     */
    public function getDelaiSignificationJoursAttribute(): int
    {
        $matiere = $this->relationLoaded('matiere') ? $this->matiere : $this->matiere()->first();

        if ($matiere && filled($matiere->delai_signification_jours)) {
            return (int) $matiere->delai_signification_jours;
        }

        $section = $this->relationLoaded('section') ? $this->section : $this->section()->first();

        if ($section && filled($section->delai_signification_jours)) {
            return (int) $section->delai_signification_jours;
        }

        return self::DELAI_SIGNIFICATION_DEFAUT_JOURS;
    }

    public function dateLimiteSignification(): ?Carbon
    {
        $depart = $this->date_enregistrement ?? $this->date_signature;

        return $depart?->copy()->addDays($this->delai_signification_jours);
    }

    public function dateLimiteNonOpposition(): ?Carbon
    {
        return $this->date_signification?->copy()->addDays(self::DELAI_NON_OPPOSITION_JOURS);
    }

    public function dateLimiteNonAppel(): ?Carbon
    {
        return $this->date_signification?->copy()->addDays(self::DELAI_NON_APPEL_JOURS);
    }

    /**
     * Chronologie d'expédition : du prononcé à la grosse.
     */
    public function getChronologieAttribute(): array
    {
        $date = fn($value): ?string => $value ? $value->format('d/m/Y') : null;

        return [
            [
                'etape' => 'Prononcé',
                'date' => $date($this->date_decision),
                'detail' => 'Date de la décision rendue',
                'fait' => filled($this->date_decision),
            ],
            [
                'etape' => 'Saisie (minute)',
                'date' => $date($this->date_saisie),
                'detail' => 'Saisie de la minute au greffe',
                'fait' => filled($this->date_saisie),
            ],
            [
                'etape' => 'Signature (expédition)',
                'date' => $date($this->date_signature),
                'detail' => 'La décision signée devient l\'expédition',
                'fait' => filled($this->date_signature),
            ],
            [
                'etape' => 'Enregistrement / levée de l\'expédition',
                'date' => $date($this->date_enregistrement),
                'detail' => 'Copie enregistrée, timbrée et signée par le chef de greffe',
                'fait' => filled($this->date_enregistrement),
            ],
            [
                'etape' => 'Signification',
                'date' => $date($this->date_signification),
                'detail' => 'Délai : ' . $this->delai_signification_jours . ' jours',
                'fait' => (bool) $this->est_signifiee,
            ],
            [
                'etape' => 'Certificat de non-opposition',
                'date' => $date($this->certificat_non_opposition_date),
                'detail' => 'Délai : ' . self::DELAI_NON_OPPOSITION_JOURS . ' jours',
                'fait' => filled($this->certificat_non_opposition_date),
            ],
            [
                'etape' => 'Certificat de non-appel',
                'date' => $date($this->certificat_non_appel_date),
                'detail' => 'Délai : ' . self::DELAI_NON_APPEL_JOURS . ' jours après signification',
                'fait' => filled($this->certificat_non_appel_date),
            ],
            [
                'etape' => 'Grosse',
                'date' => $date($this->grosse_date),
                'detail' => 'Grosse levée et délivrée',
                'fait' => $this->aUneGrosse(),
            ],
        ];
    }

    public function peutEtreTransmise(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function estVisiblePar(User $user): bool
    {
        if ($this->detenteur_actuel_id === $user->id) {
            return true;
        }

        if ($this->greffier_responsable_id === $user->id) {
            return true;
        }

        if ($user->hasAnyRole(['Administrateur', 'Greffier en Chef'])) {
            return true;
        }

        return false;
    }

    // Scopes

    /**
     * Décisions visibles par un greffier : celles de ses sections, de ses
     * dossiers et celles qui lui sont affectées. Les rôles non restreints
     * voient tout.
     */
    public function scopeVisiblesPar(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (! $user || ! $user->estRestreintAuxSections()) {
            return $query;
        }

        $sectionIds = $user->sectionsAutorisees();
        $greffierId = $user->greffier_id;

        return $query->where(function (Builder $q) use ($sectionIds, $greffierId, $user) {
            $q->where('greffier_responsable_id', $user->id)
                ->orWhere('detenteur_actuel_id', $user->id)
                ->orWhere('validee_par', $user->id)
                ->when($greffierId, fn (Builder $q2) => $q2->orWhere('greffier_id', $greffierId))
                ->when($sectionIds->isNotEmpty(), fn (Builder $q2) => $q2
                    ->orWhereIn('section_id', $sectionIds)
                    ->orWhereHas('dossier', fn (Builder $dossier) => $dossier->whereIn('section_id', $sectionIds)));
        });
    }

    public function scopeNonArchivees($query)
    {
        return $query->where('is_archived', false);
    }

    public function scopeArchivees($query)
    {
        return $query->where('is_archived', true);
    }

    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeParAnnee($query, $annee)
    {
        return $query->whereYear('date_decision', $annee);
    }

    // Accesseur pour affichage dans les selects
    public function getIdentificationAttribute(): string
    {
        // Priorité : numero_repertoire > numero_rg > "Décision #ID"
        if ($this->numero_repertoire) {
            return $this->numero_repertoire;
        }

        if ($this->numero_rg) {
            return $this->numero_rg;
        }

        return 'Décision #' . $this->id . ' du ' . $this->date_decision?->format('d/m/Y');
    }

    // Ajouter dans $appends pour que ce soit toujours disponible
    protected $appends = ['identification'];
}
