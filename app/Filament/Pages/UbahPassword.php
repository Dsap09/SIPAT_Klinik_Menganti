<?php

namespace App\Filament\Pages;

use App\Models\Pengguna;
use App\Services\AuditLogger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class UbahPassword extends Page
{
    public ?array $data = [];

    protected static string|UnitEnum|null $navigationGroup = 'Akun';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Ubah Password';

    protected static ?string $title = 'Ubah Password';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'ubah-password';

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('password_lama')
                    ->label('Password saat ini')
                    ->password()
                    ->required()
                    ->autocomplete('current-password'),
                TextInput::make('password_baru')
                    ->label('Password baru')
                    ->password()
                    ->required()
                    ->minLength(12)
                    ->autocomplete('new-password')
                    ->helperText('Minimal 12 karakter.'),
                TextInput::make('password_baru_confirmation')
                    ->label('Konfirmasi password baru')
                    ->password()
                    ->required()
                    ->same('password_baru')
                    ->autocomplete('new-password'),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('simpan')
                    ->footer([
                        Actions::make([
                            Action::make('simpan')
                                ->label('Simpan Password')
                                ->submit('simpan'),
                        ])->alignment(Alignment::Start),
                    ]),
            ]);
    }

    public function simpan(): void
    {
        $data = $this->form->getState();

        /** @var Pengguna|null $pengguna */
        $pengguna = Filament::auth()->user();

        if (! $pengguna instanceof Pengguna || ! Hash::check((string) $data['password_lama'], $pengguna->Password)) {
            throw ValidationException::withMessages([
                'data.password_lama' => 'Password saat ini tidak cocok.',
            ]);
        }

        $pengguna->Password = $data['password_baru'];
        $pengguna->save();

        app(AuditLogger::class)->catat('Akun', "Ubah password staf: {$pengguna->Username}");

        $this->form->fill();

        Notification::make()
            ->title('Password berhasil diubah')
            ->success()
            ->send();
    }
}
