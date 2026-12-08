<?php

namespace App\Modules\DecisionRecours\Filament\Widgets;

use App\Models\Decision;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class DocumentsGrosseWidget extends BaseWidget
{
    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('🧾 Documents de la grosse')
            ->description('Pièces de la mise en état de la grosse')
            ->query(
                Decision::query()
                    ->visiblesPar(auth()->user())
                    ->whereNotNull('documents_mise_en_etat')
                    ->whereRaw('json_array_length(documents_mise_en_etat) > 0')
                    ->with(['dossier.section'])
            )
            ->columns([
                Tables\Columns\TextColumn::make('numero_repertoire')
                    ->label('N° Décision')
                    ->searchable()
                    ->badge()
                    ->color('primary')
                    ->copyable(),

                Tables\Columns\TextColumn::make('dossier.numero_dossier')
                    ->label('N° Dossier')
                    ->searchable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('dossier.section.libelle')
                    ->label('Section')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('documents_mise_en_etat')
                    ->label('Pièces')
                    ->badge()
                    ->color('warning')
                    ->state(fn(Decision $record): int => count($record->documents_mise_en_etat ?? [])),

                Tables\Columns\TextColumn::make('grosse_reference')
                    ->label('Référence grosse')
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Dernière mise à jour')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
