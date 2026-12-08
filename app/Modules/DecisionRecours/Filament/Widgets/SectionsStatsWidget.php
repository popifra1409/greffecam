<?php

namespace App\Modules\DecisionRecours\Filament\Widgets;

use App\Models\Section;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class SectionsStatsWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('📊 Tableau de bord par section')
            ->description('Indicateurs de chaque section ouverte à votre compte')
            ->query(
                Section::query()
                    ->visiblesPar(auth()->user())
                    ->where('is_active', true)
                    ->with('chef')
                    ->withCount([
                        'dossiers',
                        'decisions',
                        'recours',
                        'decisions as decisions_en_cours_count' => fn ($query) => $query
                            ->whereIn('statut', ['brouillon', 'validee', 'saisie']),
                        'decisions as decisions_signees_count' => fn ($query) => $query
                            ->where('statut', 'signee'),
                        'decisions as decisions_enregistrees_count' => fn ($query) => $query
                            ->where('statut', 'enregistree'),
                        'decisions as decisions_avec_recours_count' => fn ($query) => $query
                            ->has('recours'),
                    ])
                    ->orderBy('libelle')
            )
            ->columns([
                Tables\Columns\TextColumn::make('libelle')
                    ->label('Section')
                    ->weight('bold')
                    ->description(fn (Section $record): string => $record->chef
                        ? 'Chef : ' . $record->chef->nom_complet
                        : 'Aucun chef désigné'),

                Tables\Columns\TextColumn::make('dossiers_count')
                    ->label('Dossiers')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('decisions_en_cours_count')
                    ->label('Décisions en cours')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('decisions_signees_count')
                    ->label('Décisions signées')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('decisions_enregistrees_count')
                    ->label('Enregistrées')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('recours_count')
                    ->label('Recours')
                    ->badge()
                    ->color('danger'),

                Tables\Columns\TextColumn::make('taux_recours')
                    ->label('Taux de recours')
                    ->state(fn (Section $record): string => $record->decisions_count > 0
                        ? round(($record->decisions_avec_recours_count / $record->decisions_count) * 100, 1) . ' %'
                        : '0 %')
                    ->badge()
                    ->color(fn (Section $record): string => $record->decisions_count > 0
                        && ($record->decisions_avec_recours_count / $record->decisions_count) > 0.2
                        ? 'warning'
                        : 'gray'),

                Tables\Columns\TextColumn::make('decisions_count')
                    ->label('Total décisions')
                    ->badge()
                    ->color('gray'),
            ])
            ->paginated(false)
            ->emptyStateHeading('Aucune section ouverte')
            ->emptyStateDescription('Aucune section ne vous est affectée.');
    }
}
