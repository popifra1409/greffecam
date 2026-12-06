<?php

namespace App\Modules\SequestreCaution\Filament\Pages;

use App\Filament\Filters\PeriodeFilter;
use App\Models\MouvementSequestre;
use App\Services\RapportConsolideService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;

class RapportConsolide extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup = 'Rapports';

    protected static ?string $navigationLabel = 'Rapport consolidé';

    protected static ?string $title = 'Rapport Consolidé des Séquestres';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'sequestres.pages.rapport-consolide';

    public function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('exporter_pdf')
                ->label('📊 Exporter en PDF')
                ->color('primary')
                ->url(fn() => $this->getExportUrl())
                ->openUrlInNewTab()
                ->tooltip('Le PDF reprend la période et les filtres actifs (statut, nature).'),
        ];
    }

    protected function getExportUrl(): string
    {
        return route('sequestres.rapport-consolide.pdf', array_filter([
            'date_debut' => $this->dateDebutFiltre(),
            'date_fin' => $this->dateFinFiltre(),
            'statut_sequestre_id' => $this->tableFilters['statut_sequestre_id']['value'] ?? null,
            'nature_sequestre_id' => $this->tableFilters['nature_sequestre_id']['value'] ?? null,
            'type_rapport' => $this->typeRapport(),
        ], fn($valeur) => filled($valeur)));
    }

    protected function typeRapport(): string
    {
        return app(RapportConsolideService::class)
            ->typeRapport($this->tableFilters['type_rapport']['value'] ?? null);
    }

    protected function afficheEntrees(): bool
    {
        return in_array($this->typeRapport(), ['complet', 'entrees'], true);
    }

    protected function afficheSorties(): bool
    {
        return in_array($this->typeRapport(), ['complet', 'sorties'], true);
    }

    protected function afficheSoldes(): bool
    {
        return in_array($this->typeRapport(), ['complet', 'soldes'], true);
    }

    protected function dateDebutFiltre(): ?string
    {
        return $this->tableFilters['periode']['date_debut'] ?? null;
    }

    protected function dateFinFiltre(): ?string
    {
        return $this->tableFilters['periode']['date_fin'] ?? null;
    }

    /**
     * Rappel visible de la période active, au-dessus du tableau.
     */
    public function getSubheading(): ?string
    {
        $type = RapportConsolideService::TYPES[$this->typeRapport()];
        $debut = $this->dateDebutFiltre();
        $fin = $this->dateFinFiltre();

        if (! $debut && ! $fin) {
            return $type . ' — toutes périodes confondues';
        }

        return $type . ' — Période : ' . ($debut ? Carbon::parse($debut)->format('d/m/Y') : 'origine')
            . ' → ' . ($fin ? Carbon::parse($fin)->format('d/m/Y') : 'aujourd\'hui')
            . ($this->afficheSoldes()
                ? ' — soldes arrêtés au ' . ($fin ? Carbon::parse($fin)->format('d/m/Y') : Carbon::today()->format('d/m/Y'))
                : '');
    }

    public function table(Table $table): Table
    {
        return $table
            // ✅ Requête construite à la lecture des lignes (et non à la
            // construction du tableau) : les dates du filtre sont donc prises
            // en compte dès le premier changement, sans rechargement.
            ->query(fn(): Builder => $this->getBaseQuery())
            ->columns([
                Tables\Columns\TextColumn::make('numero_dossier_sequestre')
                    ->label('N° Dossier Séquestre')
                    ->badge()
                    ->color('primary')
                    ->searchable(),

                Tables\Columns\TextColumn::make('intitule')
                    ->label('Intitulé')
                    ->wrap(),

                Tables\Columns\TextColumn::make('natureSequestre.libelle')
                    ->label('Nature')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('statutSequestre.libelle')
                    ->label('Statut')
                    ->badge()
                    ->color(fn($record) => $record->statutSequestre?->couleur ?? 'gray'),

                Tables\Columns\TextColumn::make('total_entrees_periode')
                    ->label('Entrées (période)')
                    ->money('XAF')
                    ->color('success')
                    ->alignEnd()
                    ->visible(fn(): bool => $this->afficheEntrees())
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('XAF')->label('Total')),

                Tables\Columns\TextColumn::make('total_sorties_periode')
                    ->label('Sorties (période)')
                    ->money('XAF')
                    ->color('danger')
                    ->alignEnd()
                    ->visible(fn(): bool => $this->afficheSorties())
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('XAF')->label('Total')),

                Tables\Columns\TextColumn::make('total_precompte_periode')
                    ->label('Montant Séquestre (période)')
                    ->money('XAF')
                    ->color('warning')
                    ->alignEnd()
                    ->visible(fn(): bool => $this->afficheSorties())
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('XAF')->label('Total')),

                Tables\Columns\TextColumn::make('solde_ouverture')
                    ->label(fn(): string => app(RapportConsolideService::class)->libelleOuverture($this->dateDebutFiltre()))
                    ->money('XAF')
                    ->alignEnd()
                    ->color('gray')
                    ->visible(fn(): bool => $this->afficheSoldes())
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('XAF')->label('Total')),

                Tables\Columns\TextColumn::make('solde_arrete')
                    ->label(fn(): string => app(RapportConsolideService::class)->libelleSolde($this->dateFinFiltre()))
                    ->money('XAF')
                    ->weight('bold')
                    ->alignEnd()
                    ->color(fn($state) => $state >= 0 ? 'success' : 'danger')
                    ->visible(fn(): bool => $this->afficheSoldes())
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->money('XAF')->label('Total général')),
            ])
            ->filters([
                // ✅ Période : une année remplit les deux dates, et une date
                // effacée revient à « toutes périodes ». Les champs sont live
                // pour que le tableau et les totaux suivent immédiatement.
                Tables\Filters\Filter::make('periode')
                    ->label('Période')
                    ->form([
                        \Filament\Forms\Components\Select::make('raccourci')
                            ->label('Période prédéfinie')
                            ->placeholder('Personnalisée')
                            ->options(RapportConsolideService::RACCOURCIS_PERIODE)
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                [$debut, $fin] = app(RapportConsolideService::class)->datesRaccourci((string) $state);
                                $set('date_debut', $debut);
                                $set('date_fin', $fin);
                                $set('annee', null);
                            })
                            ->helperText('Un raccourci remplit les deux dates ; vous pouvez ensuite les affiner.'),

                        \Filament\Forms\Components\Select::make('annee')
                            ->label('Année')
                            ->placeholder('Toutes les périodes')
                            ->options(fn(): array => PeriodeFilter::anneesDisponibles(
                                MouvementSequestre::class,
                                'date_mouvement',
                            ))
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('date_debut', filled($state) ? "{$state}-01-01" : null);
                                $set('date_fin', filled($state) ? "{$state}-12-31" : null);
                                $set('raccourci', null);
                            })
                            ->helperText('Choisir une année remplit les deux dates ; vous pouvez ensuite les affiner.'),

                        \Filament\Forms\Components\DatePicker::make('date_debut')
                            ->label('Du')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live()
                            // Une date saisie à la main ne correspond plus au
                            // raccourci ni à l'année entière : on les vide.
                            ->afterStateUpdated(function (callable $set) {
                                $set('annee', null);
                                $set('raccourci', null);
                            }),

                        \Filament\Forms\Components\DatePicker::make('date_fin')
                            ->label('Au')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live()
                            ->afterStateUpdated(function (callable $set) {
                                $set('annee', null);
                                $set('raccourci', null);
                            }),
                    ])
                    // La période alimente les totaux et les soldes dans
                    // getBaseQuery(), elle ne masque aucun séquestre.
                    ->indicateUsing(function (array $data): array {
                        $debut = $data['date_debut'] ?? null;
                        $fin = $data['date_fin'] ?? null;

                        if (! $debut && ! $fin) {
                            return [];
                        }

                        return [
                            'Période : ' . ($debut ? Carbon::parse($debut)->format('d/m/Y') : 'origine')
                                . ' → ' . ($fin ? Carbon::parse($fin)->format('d/m/Y') : 'aujourd\'hui'),
                        ];
                    }),

                Tables\Filters\SelectFilter::make('type_rapport')
                    ->label('Type de rapport')
                    ->options(RapportConsolideService::TYPES)
                    ->default('complet')
                    // Le type pilote les colonnes et getBaseQuery(), il ne
                    // filtre aucune colonne SQL : on neutralise le filtre.
                    ->query(fn(Builder $query): Builder => $query),

                Tables\Filters\SelectFilter::make('statut_sequestre_id')
                    ->label('Statut')
                    ->relationship('statutSequestre', 'libelle'),

                Tables\Filters\SelectFilter::make('nature_sequestre_id')
                    ->label('Nature')
                    ->relationship('natureSequestre', 'libelle'),
            ])
            ->defaultSort('numero_dossier_sequestre')
            ->emptyStateIcon(fn(): string => $this->typeRapport() === 'soldes'
                ? 'heroicon-o-banknotes'
                : 'heroicon-o-document-magnifying-glass')
            ->emptyStateHeading(fn(): string => $this->typeRapport() === 'soldes'
                ? 'Aucun séquestre trouvé'
                : 'Aucun mouvement sur la période sélectionnée')
            ->emptyStateDescription(fn(): string => match ($this->typeRapport()) {
                'entrees' => 'Aucune entrée n’a été enregistrée sur cette période. Élargissez la période ou choisissez « Entrées, sorties et soldes ».',
                'sorties' => 'Aucune sortie n’a été enregistrée sur cette période. Élargissez la période ou choisissez « Entrées, sorties et soldes ».',
                'soldes' => 'Aucun séquestre ne correspond aux filtres de statut ou de nature.',
                default => 'Aucune entrée, sortie ou précompte n’a été enregistré sur cette période. Élargissez la période pour afficher les soldes.',
            });
    }

    /**
     * Requête de base : totaux de la période filtrée et solde arrêté à la
     * date de fin (ou solde actuel), avec repli sur le fonds initial pour
     * les séquestres sans mouvement.
     */
    protected function getBaseQuery(): Builder
    {
        return app(RapportConsolideService::class)->requete(
            dateDebut: $this->dateDebutFiltre(),
            dateFin: $this->dateFinFiltre(),
            statutId: $this->tableFilters['statut_sequestre_id']['value'] ?? null,
            natureId: $this->tableFilters['nature_sequestre_id']['value'] ?? null,
            typeRapport: $this->typeRapport(),
        );
    }
}
