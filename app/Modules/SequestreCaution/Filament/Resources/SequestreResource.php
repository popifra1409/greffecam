<?php

namespace App\Modules\SequestreCaution\Filament\Resources;

use App\Modules\SequestreCaution\Filament\Resources\SequestreResource\Pages;
use App\Modules\SequestreCaution\Filament\Resources\SequestreResource\RelationManagers;
use App\Models\Sequestre;
use App\Models\Decision;
use App\Rules\DecisionSansSequestre;
use App\Traits\HasResourcePermissions;
use App\Filament\Filters\PeriodeFilter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SequestreResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = Sequestre::class;
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';
    protected static ?string $navigationGroup = 'Séquestres';
    protected static ?string $modelLabel = 'Séquestre';
    protected static ?string $pluralModelLabel = 'Séquestres';
    protected static ?int $navigationSort = 10;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static function getViewPermission(): string
    {
        return 'view_sequestres';
    }

    protected static function getCreatePermission(): string
    {
        return 'create_sequestres';
    }

    protected static function getEditPermission(): string
    {
        return 'edit_sequestres';
    }

    protected static function getDeletePermission(): string
    {
        return 'delete_sequestres';
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\MouvementsRelationManager::class,
            RelationManagers\DocumentsRelationManager::class,
            RelationManagers\AyantsDroitRelationManager::class,
            RelationManagers\PartiesAdversesRelationManager::class,
            RelationManagers\PartiesTiercesRelationManager::class,
        ];
    }

    /**
     * Format : "TPI-YDCA/CIV/RE/26/00000001 - Dec. 654"
     */
    public static function formaterLabelDecision(Decision $decision): string
    {
        $numeroDossier = $decision->dossier?->numero_dossier ?? 'Dossier N/A';
        $numeroDecision = $decision->numero_repertoire ?? '-';

        return "{$numeroDossier} - Déc. {$numeroDecision}";
    }

    public static function form(Form $form): Form
    {
        return $form->schema([

            Forms\Components\Placeholder::make('numero_dossier_sequestre_display')
                ->label('N° Dossier Séquestre')
                ->content(fn($record) => $record?->numero_dossier_sequestre ?? 'Généré automatiquement à la création')
                ->visible(fn($record) => $record !== null),

            Forms\Components\Tabs::make('Sequestre')
                ->columnSpanFull()
                ->tabs([

                    Forms\Components\Tabs\Tab::make('Décision & Dossier')
                        ->icon('heroicon-o-scale')
                        ->schema([
                            Forms\Components\Select::make('decision_id')
                                ->label('Décision judiciaire')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                // ✅ Pré-remplissage automatique : si on arrive depuis ViewDossier
                                // avec un dossier n'ayant qu'UNE SEULE décision encore libre, on la
                                // sélectionne d'office
                                ->default(function () {
                                    $dossierId = request()->query('dossier_id');

                                    if (!$dossierId) {
                                        return null;
                                    }

                                    $decisions = Decision::where('dossier_id', $dossierId)
                                        ->whereDoesntHave('sequestres')
                                        ->pluck('id');

                                    return $decisions->count() === 1 ? $decisions->first() : null;
                                })
                                // Une décision ne produit qu'un séquestre : les décisions déjà
                                // rattachées sont écartées des choix (celle du séquestre en cours
                                // d'édition reste proposée).
                                ->getSearchResultsUsing(function (string $search, ?Sequestre $record) {
                                    $dossierId = request()->query('dossier_id');

                                    return Decision::query()
                                        ->with('dossier')
                                        ->when($dossierId, fn($query) => $query->where('dossier_id', $dossierId))
                                        ->whereDoesntHave('sequestres', fn($query) => blank($record?->getKey())
                                            ? $query
                                            : $query->whereKeyNot($record->getKey()))
                                        ->where(function ($query) use ($search) {
                                            $query->whereHas('dossier', fn($q) => $q->where('numero_dossier', 'like', "%{$search}%"))
                                                ->orWhere('numero_repertoire', 'like', "%{$search}%");
                                        })
                                        ->limit(50)
                                        ->get()
                                        ->mapWithKeys(fn($decision) => [
                                            $decision->id => static::formaterLabelDecision($decision),
                                        ]);
                                })
                                ->getOptionLabelUsing(function ($value) {
                                    $decision = Decision::with('dossier')->find($value);
                                    return $decision ? static::formaterLabelDecision($decision) : null;
                                })
                                ->options(function (?Sequestre $record) {
                                    $dossierId = request()->query('dossier_id');

                                    return Decision::with('dossier')
                                        ->when($dossierId, fn($query) => $query->where('dossier_id', $dossierId))
                                        ->whereDoesntHave('sequestres', fn($query) => blank($record?->getKey())
                                            ? $query
                                            : $query->whereKeyNot($record->getKey()))
                                        ->latest()
                                        ->limit(100)
                                        ->get()
                                        ->mapWithKeys(fn($decision) => [
                                            $decision->id => static::formaterLabelDecision($decision),
                                        ]);
                                })
                                ->rules(fn (?Sequestre $record): array => [
                                    new DecisionSansSequestre($record?->getKey()),
                                ])
                                ->helperText(function (?Sequestre $record) {
                                    $dossierId = request()->query('dossier_id');
                                    $portee = $dossierId ? 'Liste restreinte aux décisions de ce dossier. ' : '';

                                    return $portee . ($record?->getKey()
                                        ? 'La décision de ce séquestre ne peut pas être remplacée par une décision déjà utilisée.'
                                        : 'Les décisions déjà rattachées à un séquestre sont masquées.');
                                }),

                            Forms\Components\Placeholder::make('dossier_info')
                                ->label('')
                                ->content(function (Get $get) {
                                    $decisionId = $get('decision_id');
                                    if (!$decisionId) return 'Sélectionnez une décision pour voir les informations du dossier';

                                    $decision = Decision::with(['dossier', 'typeDecision', 'natureDecision'])->find($decisionId);
                                    if (!$decision) return '';

                                    return new \Illuminate\Support\HtmlString(
                                        '<div style="font-family: monospace; line-height: 2;">' .
                                            '<strong>Dossier :</strong> ' . ($decision->dossier?->numero_dossier ?? 'N/A') . '<br>' .
                                            '<strong>Intitulé :</strong> ' . ($decision->dossier?->demandeurs_liste ?: $decision->dossier?->demandeur_nom_complet ?? 'N/A') . '<br>' .
                                            '<strong>Type décision :</strong> ' . ($decision->typeDecision?->libelle ?? 'N/A') . '<br>' .
                                            '<strong>Nature décision :</strong> ' . ($decision->natureDecision?->libelle ?? 'N/A') . '<br>' .
                                            '<strong>Date décision :</strong> ' . ($decision->date_decision?->format('d/m/Y') ?? 'N/A') .
                                            '</div>'
                                    );
                                })
                                ->columnSpanFull()
                                ->visible(fn(Get $get) => $get('decision_id')),

                            Forms\Components\Select::make('dossier_partie_id')
                                ->label('Représentant de la famille')
                                ->options(function (Get $get) {
                                    $decisionId = $get('decision_id');
                                    if (!$decisionId) return [];

                                    $decision = Decision::find($decisionId);
                                    if (!$decision?->dossier_id) return [];

                                    return \App\Models\DossierPartie::where('dossier_id', $decision->dossier_id)
                                        ->get()
                                        ->mapWithKeys(fn($partie) => [$partie->id => $partie->nom_complet . ' (' . $partie->type_label . ')']);
                                })
                                ->searchable()
                                ->helperText('Partie déjà enrôlée dans ce dossier, désignée comme représentant'),
                        ]),

                    Forms\Components\Tabs\Tab::make('Caractéristiques')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->schema([
                            Forms\Components\Select::make('nature_sequestre_id')
                                ->label('Nature')
                                ->relationship('natureSequestre', 'libelle')
                                ->required()
                                ->preload()
                                ->live(),

                            Forms\Components\Select::make('statut_sequestre_id')
                                ->label('Statut')
                                ->relationship('statutSequestre', 'libelle')
                                ->required()
                                ->preload(),

                            Forms\Components\DatePicker::make('date_ouverture')
                                ->required()
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->default(now()),

                            Forms\Components\Section::make('Compte bancaire')
                                ->description('Compte de dépôt des fonds du séquestre — informations reprises par le module Banque')
                                ->schema([
                                    Forms\Components\TextInput::make('numero_compte_bancaire')
                                        ->label('Numéro de compte')
                                        ->maxLength(255)
                                        ->placeholder('Ex : 10001 00001 00123456789 01')
                                        ->helperText('Laisser vide tant que le compte n\'est pas ouvert'),

                                    Forms\Components\DatePicker::make('date_ouverture_compte')
                                        ->label('Date d\'ouverture du compte')
                                        ->native(false)
                                        ->displayFormat('d/m/Y')
                                        ->helperText('Point de départ du calcul des intérêts'),
                                ])
                                ->columns(2)
                                ->columnSpanFull(),

                            Forms\Components\Select::make('prefixe_intitule_override')
                                ->label('Préfixe de l\'intitulé')
                                ->options([
                                    'Dossier Famille' => 'Dossier Famille',
                                    'Dossier Société' => 'Dossier Société',
                                ])
                                ->placeholder('Utiliser le préfixe par défaut de la nature')
                                ->helperText('Laissez vide pour utiliser le préfixe configuré sur la nature du séquestre')
                                ->live()
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('nom_intitule')
                                ->label('Nom (pour l\'intitulé du dossier)')
                                ->placeholder('Ex: NGO NGO, KISINIT...')
                                ->helperText(function (Get $get) {
                                    $prefixe = $get('prefixe_intitule_override')
                                        ?: \App\Models\NatureSequestre::find($get('nature_sequestre_id'))?->prefixe_intitule
                                        ?: 'Dossier';
                                    return "Aperçu : « {$prefixe} [votre saisie] »";
                                })
                                ->live()
                                ->columnSpanFull(),

                            Forms\Components\Select::make('regle_repartition')
                                ->label('Règle de répartition du solde')
                                ->options([
                                    'succession_conjoint_enfants' => 'Décès d\'un parent : Conjoint(s) 1/4 + Enfants 3/4',
                                    'succession_enfants_seuls' => 'Pas de conjoint : parts égales entre enfants',
                                    'separation_conjoints' => 'Séparation entre conjoints : 50/50',
                                    'personnalisee' => 'La famille définit elle-même les parts',
                                ])
                                ->native(false)
                                ->columnSpanFull()
                                ->helperText('Détermine comment le solde du séquestre sera réparti entre les ayants droit'),

                            Forms\Components\TextInput::make('fonds_initial')
                                ->label('Fonds initial (à l\'ouverture)')
                                ->numeric()
                                ->suffix('FCFA')
                                ->default(0)
                                ->helperText('Montant déjà détenu au moment de l\'ouverture du séquestre, avant tout mouvement'),

                            Forms\Components\TextInput::make('taux_precompte')
                                ->label('Taux de précompte')
                                ->numeric()
                                ->step(0.01)
                                ->suffix('%')
                                ->required()
                                ->minValue(0)
                                ->maxValue(100)
                                ->dehydrateStateUsing(fn($state) => $state / 100)
                                ->formatStateUsing(fn($state) => $state !== null ? $state * 100 : null)
                                ->helperText('Pourcentage précompté sur chaque versement, selon la décision de justice'),

                            Forms\Components\Textarea::make('observations')
                                ->columnSpanFull(),
                        ])->columns(2),

                    Forms\Components\Tabs\Tab::make('Ayants droit')
                        ->icon('heroicon-o-user-group')
                        ->badge(fn($record) => $record?->ayantsDroit?->count())
                        ->schema([
                            Forms\Components\Placeholder::make('libelle_ayants_droit_info')
                                ->label('')
                                ->content(fn(Get $get) => 'Groupe : ' . (
                                    \App\Models\NatureSequestre::find($get('nature_sequestre_id'))?->terme_ayants_droit ?: 'Ayants droit'
                                ))
                                ->columnSpanFull(),

                            Forms\Components\Repeater::make('ayantsDroit')
                                ->label('')
                                ->relationship('ayantsDroit')
                                ->mutateRelationshipDataBeforeCreateUsing(fn(array $data): ?array => filled($data['nom_complet'] ?? null) ? $data : null)
                                ->mutateRelationshipDataBeforeSaveUsing(fn(array $data): ?array => filled($data['nom_complet'] ?? null) ? $data : null)
                                ->schema([
                                    Forms\Components\TextInput::make('nom_complet')->label('Nom complet')->columnSpan(2),
                                    Forms\Components\TextInput::make('numero_cni')->label('N° CNI'),
                                    Forms\Components\TextInput::make('telephone')->label('Téléphone')->tel(),
                                    Forms\Components\TextInput::make('adresse')->label('Adresse')->columnSpanFull(),
                                    Forms\Components\Select::make('role_succession')
                                        ->label('Rôle successoral')
                                        ->options([
                                            'conjoint' => 'Conjoint',
                                            'enfant' => 'Enfant',
                                            'autre' => 'Autre',
                                        ])
                                        ->helperText('Utilisé pour calculer sa part du solde'),

                                    Forms\Components\TextInput::make('pourcentage_manuel')
                                        ->label('Part manuelle (%)')
                                        ->numeric()
                                        ->suffix('%')
                                        ->visible(fn(Get $get) => $get('../../regle_repartition') === 'personnalisee')
                                        ->helperText('Uniquement si la règle "personnalisée" est choisie'),
                                ])
                                ->columns(4)
                                ->itemLabel(fn(array $state): ?string => $state['nom_complet'] ?? 'Nouvel ayant droit')
                                ->collapsible()
                                ->collapsed()
                                ->addActionLabel('➕ Ajouter un ayant droit')
                                ->columnSpanFull()
                                ->helperText('Optionnel — laissez vide si non applicable à ce stade'),
                        ]),

                    Forms\Components\Tabs\Tab::make('Parties adverses')
                        ->icon('heroicon-o-home')
                        ->badge(fn($record) => $record?->partiesAdverses?->count())
                        ->schema([
                            Forms\Components\Placeholder::make('libelle_parties_adverses_info')
                                ->label('')
                                ->content(fn(Get $get) => 'Groupe : ' . (
                                    \App\Models\NatureSequestre::find($get('nature_sequestre_id'))?->terme_parties_adverses ?: 'Parties adverses (payeurs)'
                                ))
                                ->columnSpanFull(),

                            Forms\Components\Repeater::make('partiesAdverses')
                                ->label('')
                                ->relationship('partiesAdverses')
                                ->mutateRelationshipDataBeforeCreateUsing(fn(array $data): ?array => filled($data['nom_complet'] ?? null) ? $data : null)
                                ->mutateRelationshipDataBeforeSaveUsing(fn(array $data): ?array => filled($data['nom_complet'] ?? null) ? $data : null)
                                ->schema([
                                    Forms\Components\TextInput::make('nom_complet')->label('Nom complet')->columnSpan(2),
                                    Forms\Components\TextInput::make('numero_cni')->label('N° CNI'),
                                    Forms\Components\TextInput::make('telephone')->label('Téléphone')->tel(),
                                    Forms\Components\TextInput::make('adresse')->label('Adresse')->columnSpanFull(),

                                    // ✅ Échéancier (remplace montant_loyer_attendu / jour_echeance)
                                    Forms\Components\DatePicker::make('date_debut_paiement')
                                        ->label('Date de début des paiements')
                                        ->native(false)
                                        ->displayFormat('d/m/Y')
                                        ->helperText('Généralement la date du contrat de bail suite à la décision'),

                                    Forms\Components\TextInput::make('montant_echeance')
                                        ->label('Montant par échéance')
                                        ->numeric()
                                        ->suffix('FCFA')
                                        ->helperText('Montant dû à chaque échéance selon la périodicité'),

                                    Forms\Components\Select::make('periodicite')
                                        ->label('Périodicité')
                                        ->options([
                                            'mensuel' => 'Mensuel',
                                            'trimestriel' => 'Trimestriel',
                                            'semestriel' => 'Semestriel',
                                            'annuel' => 'Annuel',
                                        ])
                                        ->default('mensuel')
                                        ->native(false),

                                    Forms\Components\TextInput::make('duree_contrat_mois')
                                        ->label('Durée du contrat (mois)')
                                        ->numeric()
                                        ->suffix('mois')
                                        ->placeholder('Laisser vide si durée indéterminée')
                                        ->helperText('Optionnel — sinon l\'échéancier est glissant'),
                                ])
                                ->columns(4)
                                ->itemLabel(fn(array $state): ?string => $state['nom_complet'] ?? 'Nouvelle partie adverse')
                                ->collapsible()
                                ->collapsed()
                                ->addActionLabel('➕ Ajouter une partie adverse')
                                ->columnSpanFull()
                                ->helperText('Optionnel — laissez vide si non applicable à ce stade'),
                        ]),

                    Forms\Components\Tabs\Tab::make('Partie Tierce')
                        ->icon('heroicon-o-briefcase')
                        ->badge(fn($record) => $record?->partiesTierces?->count())
                        ->schema([
                            Forms\Components\Placeholder::make('libelle_partie_tierce_info')
                                ->label('')
                                ->content(fn(Get $get) => 'Groupe : ' . (
                                    \App\Models\NatureSequestre::find($get('nature_sequestre_id'))?->terme_partie_tierce ?: 'Partie Tierce (Huissier, Avocat, Services)'
                                ))
                                ->columnSpanFull(),

                            Forms\Components\Repeater::make('partiesTierces')
                                ->label('')
                                ->relationship('partiesTierces')
                                ->mutateRelationshipDataBeforeCreateUsing(fn(array $data): ?array => filled($data['nom_complet'] ?? null) ? $data : null)
                                ->mutateRelationshipDataBeforeSaveUsing(fn(array $data): ?array => filled($data['nom_complet'] ?? null) ? $data : null)
                                ->schema([
                                    Forms\Components\Select::make('type_partie_tierce')
                                        ->label('Type')
                                        ->options([
                                            'huissier' => 'Huissier',
                                            'avocat' => 'Avocat',
                                            'service_public' => 'Service public (ENEO, CAMWATER...)',
                                            'autre' => 'Autre',
                                        ])
                                        ->default('autre'),

                                    Forms\Components\TextInput::make('nom_complet')
                                        ->label('Nom / Raison sociale')
                                        ->columnSpan(2),

                                    Forms\Components\TextInput::make('telephone')
                                        ->label('Téléphone')
                                        ->tel(),

                                    Forms\Components\TextInput::make('reference')
                                        ->label('Référence')
                                        ->placeholder('N° facture, n° dossier, contrat...'),

                                    Forms\Components\TextInput::make('adresse')
                                        ->label('Adresse')
                                        ->columnSpanFull(),
                                ])
                                ->columns(4)
                                ->itemLabel(fn(array $state): ?string => $state['nom_complet'] ?? 'Nouvelle partie tierce')
                                ->collapsible()
                                ->collapsed()
                                ->addActionLabel('➕ Ajouter une partie tierce')
                                ->columnSpanFull()
                                ->helperText('Optionnel — huissier, avocat, service public, etc.'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('numero_dossier_sequestre')
                    ->label('N° Dossier Séquestre')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('dossier.numero_dossier')
                    ->label('N° Dossier')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('nom_intitule')
                    ->label('Intitulé')
                    ->getStateUsing(fn($record) => $record->intitule)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('natureSequestre.libelle')
                    ->label('Nature')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('decision.numero_repertoire')
                    ->label('N° Décision')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('date_ouverture')
                    ->label('Ouverture')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('taux_pourcentage')
                    ->label('Taux'),

                Tables\Columns\TextColumn::make('solde_actuel')
                    ->label('Solde')
                    ->money('XAF')
                    ->sortable()
                    ->color(fn($state) => $state >= 0 ? 'success' : 'danger')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('statutSequestre.libelle')
                    ->label('Statut')
                    ->badge()
                    ->color(fn($record) => $record->statutSequestre?->couleur ?? 'gray')
                    ->sortable(),
            ])
            ->filters([
                PeriodeFilter::make('date_ouverture', 'Période d\'ouverture', Sequestre::class),

                Tables\Filters\SelectFilter::make('nature_sequestre_id')
                    ->label('Nature')
                    ->relationship('natureSequestre', 'libelle'),

                Tables\Filters\SelectFilter::make('statut_sequestre_id')
                    ->label('Statut')
                    ->relationship('statutSequestre', 'libelle'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ], position: Tables\Enums\ActionsPosition::BeforeColumns)
            ->defaultSort('numero_dossier_sequestre', 'asc');
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['numero_dossier_sequestre', 'numero_compte_bancaire', 'nom_intitule'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return $record->numero_dossier_sequestre ?: 'Séquestre #' . $record->id;
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Intitulé' => $record->intitule ?: '—',
            'Dossier' => $record->dossier?->numero_dossier ?? '—',
            'Statut' => $record->statutSequestre?->libelle ?? '—',
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['dossier', 'statutSequestre']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSequestres::route('/'),
            'create' => Pages\CreateSequestre::route('/create'),
            'edit' => Pages\EditSequestre::route('/{record}/edit'),
            'view' => Pages\ViewSequestre::route('/{record}'),
        ];
    }
}
