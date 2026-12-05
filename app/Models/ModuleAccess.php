<?php

namespace App\Models;

use App\Traits\JournaliseActivite;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class ModuleAccess extends Model
{
    use JournaliseActivite;

    protected $fillable = [
        'role_id',
        'module_code',
        'can_access',
    ];

    protected $casts = [
        'can_access' => 'boolean',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    // Liste des modules disponibles
    public static function getAvailableModules(): array
    {
        return [
            'decision_recours' => [
                'name' => 'Décision & Recours',
                'description' => 'Gestion des dossiers, décisions judiciaires, recours et transmissions',
                'icon' => 'heroicon-o-scale',
                'color' => 'amber',
                'url' => '/decision-recours',
                'features' => [
                    'Enrôlement des dossiers',
                    'Rédaction et suivi des décisions',
                    'Gestion des voies de recours',
                    'Transmissions entre services',
                    'Alertes de délais',
                ],
            ],
            'sequestre_caution' => [
                'name' => 'Séquestre & Caution',
                'description' => 'Gestion des séquestres judiciaires et des cautions',
                'icon' => 'heroicon-o-lock-closed',
                'color' => 'green',
                'url' => '/sequestre-caution',
                'features' => [
                    'Enregistrement des séquestres',
                    'Gestion des cautions',
                    'Suivi des montants',
                    'Historique des mouvements',
                ],
                'available' => true,
            ],
            'comptabilite' => [
                'name' => 'Comptabilité',
                'description' => 'Registres comptables du tribunal : provisions, consignations, cautions, amendes et frais',
                'icon' => 'heroicon-o-calculator',
                'color' => 'purple',
                'url' => '/comptabilite',
                'features' => [
                    'Tableau de bord par période',
                    'Écritures de tous les registres',
                    'Ventilation Trésor / Greffe des amendes',
                    'Consultation en lecture seule',
                ],
                'available' => true,
            ],
            'documents_judiciaires' => [
                'name' => 'Documents Judiciaires',
                'description' => 'Délivrance de documents : casiers, RCCM, certificats de nationalité',
                'icon' => 'heroicon-o-document-text',
                'color' => 'blue',
                'url' => '/documents-judiciaires',
                'features' => [
                    'Extraits de casier judiciaire',
                    'Certificats RCCM',
                    'Certificats de nationalité',
                    'Notes administratives',
                ],
                'available' => false,
            ],
        ];
    }

    /**
     * Modules accessibles à un utilisateur : tous pour un administrateur,
     * sinon ceux accordés explicitement aux rôles de l'utilisateur.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function modulesPour(?User $utilisateur): array
    {
        if ($utilisateur === null) {
            return [];
        }

        $tous = self::getAvailableModules();

        if ($utilisateur->hasRole(['Super Administrateur', 'Administrateur'])) {
            return $tous;
        }

        $codes = self::query()
            ->whereIn('role_id', $utilisateur->roles->pluck('id'))
            ->where('can_access', true)
            ->pluck('module_code')
            ->all();

        return array_intersect_key($tous, array_flip($codes));
    }
}
