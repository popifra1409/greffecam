<?php

namespace App\Modules\Comptabilite\Filament\Resources;

use App\Models\CompteEcriture;
use App\Modules\Comptabilite\Filament\Resources\CompteEcritureResource\Pages;
use App\Traits\HasResourcePermissions;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompteEcritureResource extends Resource
{
    use HasResourcePermissions;

    protected static ?string $model = CompteEcriture::class;

    protected static ?string $slug = 'ecritures';

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'Comptabilité';

    protected static ?string $modelLabel = 'Écriture comptable';

    protected static ?string $pluralModelLabel = 'Écritures comptables';

    protected static ?int $navigationSort = 10;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static function getViewPermission(): string
    {
        return 'view_comptabilite';
    }

    protected static function getCreatePermission(): string
    {
        return 'view_comptabilite';
    }

    protected static function getEditPermission(): string
    {
        return 'view_comptabilite';
    }

    protected static function getDeletePermission(): string
    {
        return 'view_comptabilite';
    }

    // Consultation seule : les écritures viennent de l'import des registres.
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('registre.code')
                    ->label('Registre')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('numero_ordre')
                    ->label('N°')
                    ->sortable(),

                Tables\Columns\TextColumn::make('date_operation')
                    ->label('Date')
                    ->date('d/m/Y')
                    ->placeholder('Non datée')
                    ->sortable(),

                Tables\Columns\TextColumn::make('numero_compte')
                    ->label('N° de compte')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('parties')
                    ->label('Parties')
                    ->searchable()
                    ->wrap()
                    ->limit(70)
                    ->tooltip(fn (?string $state): ?string => $state),

                Tables\Columns\TextColumn::make('credit')
                    ->label('Crédit')
                    ->numeric(0, ',', ' ')
                    ->sortable(),

                Tables\Columns\TextColumn::make('debit')
                    ->label('Débit')
                    ->numeric(0, ',', ' ')
                    ->sortable(),

                Tables\Columns\TextColumn::make('montant_initial')
                    ->label('Montant initial')
                    ->numeric(0, ',', ' ')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('montant_remboursement')
                    ->label('Remboursement')
                    ->numeric(0, ',', ' ')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('amendes')
                    ->label('Amendes')
                    ->numeric(0, ',', ' ')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('depens')
                    ->label('Dépens')
                    ->numeric(0, ',', ' ')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('annee_enregistrement')
                    ->label('Année')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('observation')
                    ->label('Observation')
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('registre_id')
                    ->label('Registre')
                    ->relationship('registre', 'libelle')
                    ->preload(),

                SelectFilter::make('annee_enregistrement')
                    ->label('Année d\'enregistrement')
                    ->options(fn (): array => CompteEcriture::query()
                        ->whereNotNull('annee_enregistrement')
                        ->distinct()
                        ->orderBy('annee_enregistrement')
                        ->pluck('annee_enregistrement', 'annee_enregistrement')
                        ->all()),

                Filter::make('periode')
                    ->label('Période')
                    ->form([
                        DatePicker::make('du')
                            ->label('Du')
                            ->native(false),
                        DatePicker::make('au')
                            ->label('Au')
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['du'] ?? null, fn (Builder $q, $date) => $q->whereDate('date_operation', '>=', $date))
                        ->when($data['au'] ?? null, fn (Builder $q, $date) => $q->whereDate('date_operation', '<=', $date))),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                ])
                    ->label('Actions')
                    ->icon('heroicon-o-ellipsis-vertical')
                    ->size('sm')
                    ->color('primary')
                    ->button(),
            ], position: ActionsPosition::BeforeColumns)
            ->defaultSort('id')
            ->emptyStateIcon('heroicon-o-calculator')
            ->emptyStateHeading('Aucune écriture importée')
            ->emptyStateDescription('Les écritures proviennent de l\'import des registres comptables (commande comptabilite:importer).');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Écriture')
                    ->schema([
                        TextEntry::make('registre.libelle')
                            ->label('Registre'),
                        TextEntry::make('numero_ordre')
                            ->label('N°'),
                        TextEntry::make('numero_compte')
                            ->label('N° de compte'),
                        TextEntry::make('date_operation')
                            ->label('Date de l\'opération')
                            ->date('d/m/Y')
                            ->placeholder('Non datée'),
                        TextEntry::make('annee_enregistrement')
                            ->label('Année d\'enregistrement'),
                        TextEntry::make('nature')
                            ->label('Nature de l\'opération'),
                        TextEntry::make('parties')
                            ->label('Parties')
                            ->columnSpanFull(),
                        TextEntry::make('observation')
                            ->label('Observation')
                            ->columnSpanFull()
                            ->placeholder('—'),
                    ])
                    ->columns(3),

                Section::make('Montants')
                    ->schema([
                        TextEntry::make('credit')
                            ->label('Crédit')
                            ->numeric(0, ',', ' '),
                        TextEntry::make('debit')
                            ->label('Débit')
                            ->numeric(0, ',', ' '),
                        TextEntry::make('montant_initial')
                            ->label('Montant initial')
                            ->numeric(0, ',', ' '),
                        TextEntry::make('montant_remboursement')
                            ->label('Remboursement')
                            ->numeric(0, ',', ' '),
                        TextEntry::make('amendes')
                            ->label('Amendes')
                            ->numeric(0, ',', ' '),
                        TextEntry::make('depens')
                            ->label('Dépens')
                            ->numeric(0, ',', ' '),
                    ])
                    ->columns(3),

                Section::make('Origine de la ligne')
                    ->schema([
                        TextEntry::make('source_fichier')
                            ->label('Fichier'),
                        TextEntry::make('source_feuille')
                            ->label('Feuille'),
                        TextEntry::make('source_ligne')
                            ->label('Ligne'),
                    ])
                    ->columns(3)
                    ->collapsed(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompteEcritures::route('/'),
        ];
    }
}
