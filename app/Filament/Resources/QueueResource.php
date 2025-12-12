<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QueueResource\Pages;
use App\Models\Event;
use App\Models\Queue;
use App\Models\Service;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QueueResource extends Resource
{
    protected static ?string $model = Queue::class;

    protected static ?string $navigationLabel = 'Daftar Antrian';

    protected static ?string $Label = 'Antrian';

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationGroup = 'Admin';

    public static function canAccess(): bool
    {
        return auth()->user()->role === 'admin';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canUpdate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Nomor')
                    ->weight('bold')
                    ->searchable(isIndividual: true, isGlobal: false)
                    ->alignment(Alignment::Center),
                Tables\Columns\TextColumn::make('event.name')
                    ->label('Event')
                    ->wrap(),
                Tables\Columns\TextColumn::make('service.name')
                    ->label('Layanan')
                    ->wrap(),
                Tables\Columns\TextColumn::make('handler.name')
                    ->label('Petugas'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn(Queue $record) => $record->status_label),
                Tables\Columns\TextColumn::make('called_at')
                    ->label('Dipanggil')
                    ->formatStateUsing(fn($state) => $state ? Carbon::parse($state)->format('(H:i), d M Y') : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('serving_at')
                    ->label('Dilayani')
                    ->formatStateUsing(fn($state) => $state ? Carbon::parse($state)->format('(H:i), d M Y') : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('finished_at')
                    ->label('Selesai')
                    ->formatStateUsing(fn($state) => $state ? Carbon::parse($state)->format('(H:i), d M Y') : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('canceled_at')
                    ->label('Dibatalkan')
                    ->formatStateUsing(fn($state) => $state ? Carbon::parse($state)->format('(H:i), d M Y') : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_show_at')
                    ->label('Tidak Hadir')
                    ->formatStateUsing(fn($state) => $state ? Carbon::parse($state)->format('(H:i), d M Y') : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                Filter::make('event_id')
                    ->form([
                        Forms\Components\Select::make('event_id')
                            ->label('Event')
                            ->options(fn() => Event::active()->orderByDesc('starts_at')->pluck('name', 'id'))
                            ->placeholder('Semua Event'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['event_id'])) {
                            $query->where('event_id', $data['event_id']);
                        }
                    })
                    ->indicateUsing(
                        fn(array $data): ?string =>
                        !empty($data['event_id']) ? 'Event: ' . Event::find($data['event_id'])?->name : null
                    ),

                Filter::make('service_id')
                    ->form([
                        Forms\Components\Select::make('service_id')
                            ->label('Layanan')
                            ->options(fn() => Service::all()->pluck('name', 'id'))
                            ->placeholder('Semua Layanan'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['service_id'])) {
                            $query->where('service_id', $data['service_id']);
                        }
                    })
                    ->indicateUsing(
                        fn(array $data): ?string =>
                        !empty($data['service_id']) ? 'Layanan: ' . Service::find($data['service_id'])?->name : null
                    ),

                Filter::make('status')
                    ->form([
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                Queue::STATUS_WAITING => 'Menunggu',
                                Queue::STATUS_CALLED => 'Dipanggil',
                                Queue::STATUS_SERVING => 'Sedang Dilayani',
                                Queue::STATUS_DONE => 'Selesai',
                                Queue::STATUS_CANCELED => 'Dibatalkan',
                                Queue::STATUS_NO_SHOW => 'Tidak hadir',
                            ])
                            ->placeholder('Semua Status'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (!empty($data['status'])) {
                            $query->where('status', $data['status']);
                        }
                    })
                    ->indicateUsing(
                        fn(array $data): ?string =>
                        !empty($data['status']) ? 'Status: ' . ucfirst(str_replace('_', ' ', $data['status'])) : null
                    ),

                Filter::make('selected_date')
                    ->form([
                        DatePicker::make('selected_date')
                            ->label('Tanggal')
                            ->default(Carbon::today())
                            ->closeOnDateSelection(),
                    ])
                    ->query(
                        fn(Builder $query, array $data) =>
                        !empty($data['selected_date'])
                            ? $query->whereDate('created_at', $data['selected_date'])
                            : $query
                    )
                    ->indicateUsing(
                        fn(array $data) =>
                        !empty($data['selected_date'])
                            ? 'Tanggal: ' . Carbon::parse($data['selected_date'])->format('d M Y')
                            : null
                    ),

            ], layout: Tables\Enums\FiltersLayout::AboveContent)
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageQueues::route('/'),
        ];
    }
}
