<?php

namespace App\Filament\Resources\AuditTrails;

use App\Filament\Resources\AuditTrails\Pages\ListAuditTrails;
use App\Filament\Resources\AuditTrails\Tables\AuditTrailsTable;
use App\Models\AuditTrail;
use App\Models\Pengguna;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AuditTrailResource extends Resource
{
    protected static ?string $model = AuditTrail::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $navigationLabel = 'Audit Trail';

    protected static ?string $modelLabel = 'Audit Trail';

    protected static ?string $pluralModelLabel = 'Audit Trail';

    protected static ?int $navigationSort = 99;

    protected static ?string $recordTitleAttribute = 'Deskripsi_Aksi';

    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->Role, [Pengguna::ROLE_ADMIN, Pengguna::ROLE_MANAJEMEN], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('pengguna');
    }

    public static function table(Table $table): Table
    {
        return AuditTrailsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditTrails::route('/'),
        ];
    }
}
