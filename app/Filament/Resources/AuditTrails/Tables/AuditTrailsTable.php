<?php

namespace App\Filament\Resources\AuditTrails\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditTrailsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('Waktu_Akses')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),
                TextColumn::make('Entitas_Terdampak')
                    ->label('Entitas')
                    ->searchable(),
                TextColumn::make('Deskripsi_Aksi')
                    ->label('Aksi')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('pengguna.Nama_Pengguna')
                    ->label('Pengguna')
                    ->placeholder('Sistem / Pasien')
                    ->searchable(),
            ])
            ->defaultSort('Waktu_Akses', 'desc')
            ->filters([
                SelectFilter::make('Entitas_Terdampak')
                    ->label('Entitas')
                    ->options([
                        'Akun' => 'Akun',
                        'Pasien' => 'Pasien',
                        'Antrean' => 'Antrean',
                    ]),
            ])
            ->paginated([25, 50, 100]);
    }
}
