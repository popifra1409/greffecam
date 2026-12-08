<?php

namespace App\Modules\DecisionRecours\Filament\Widgets;

use App\Models\Recours;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class DocumentsRecoursWidget extends BaseWidget
{
    protected static ?int $sort = 11;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('📎 Documents de recours')
            ->description('Pièces de la mise en état des dossiers de recours')
            ->query(
                Recours::query()
                    ->visiblesPar(auth()->user())
                    ->whereNotNull('documents_mise_en_etat')
                    ->whereRaw('json_array_length(documents_mise_en_etat) > 0')
                    ->with(['decision.dossier.section'])
            )
            ->columns([
                Tables\Columns\TextColumn::make('numero_recours')
                    ->label('N° Recours')
                    ->searchable()
                    ->badge()
                    ->color('primary')
                    ->copyable(),

                Tables\Columns\TextColumn::make('decision.numero_repertoire')
                    ->label('Décision attaquée')
                    ->searchable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('decision.dossier.numero_dossier')
                    ->label('N° Dossier')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('decision.dossier.section.libelle')
                    ->label('Section')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('documents_mise_en_etat')
                    ->label('Pièces')
                    ->badge()
                    ->color('warning')
                    ->state(fn(Recours $record): int => count($record->documents_mise_en_etat ?? [])),

                Tables\Columns\TextColumn::make('date_recours')
                    ->label('Date du recours')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('date_recours', 'desc');
    }
}
