<?php

namespace App\Filament\Resources\Antreans\Schemas;

use App\Models\Jadwal;
use App\Models\Pasien;
use App\Support\NomorTelepon;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AntreanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('ID_Jadwal')
                    ->label('Poli / Jadwal')
                    ->options(fn () => Jadwal::query()
                        ->with(['poli', 'dokter'])
                        ->where('Sisa_Kuota', '>', 0)
                        ->get()
                        ->mapWithKeys(fn (Jadwal $jadwal) => [
                            $jadwal->ID_Jadwal => "{$jadwal->poli->Nama_Poli} - {$jadwal->dokter->Nama_Dokter} - {$jadwal->Hari_Layanan}, "
                                .substr($jadwal->Jam_Mulai, 0, 5).'–'.substr($jadwal->Jam_Selesai, 0, 5)
                                ." (sisa {$jadwal->Sisa_Kuota})",
                        ]))
                    ->searchable()
                    ->required(),
                Radio::make('jenis')
                    ->label('Jenis Pasien')
                    ->options([
                        'BPJS' => 'BPJS (dari Mobile JKN)',
                        'UMUM' => 'Umum (walk-in)',
                    ])
                    ->default('BPJS')
                    ->live()
                    ->required(),
                TextInput::make('No_BPJS')
                    ->label('Nomor BPJS')
                    ->visible(fn (Get $get): bool => $get('jenis') === 'BPJS')
                    ->required(fn (Get $get): bool => $get('jenis') === 'BPJS')
                    ->maxLength(50),
                TextInput::make('Nama_Lengkap')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(255)
                    ->rule('regex:'.Pasien::POLA_NAMA),
                TextInput::make('Nama_Ibu_Kandung')
                    ->label('Nama Ibu Kandung')
                    ->maxLength(255)
                    ->rule('regex:'.Pasien::POLA_NAMA)
                    ->helperText('Opsional. Isi bila tersedia untuk kelengkapan identitas.'),
                DatePicker::make('Tgl_Lahir')
                    ->label('Tanggal Lahir')
                    ->maxDate(today())
                    ->required(),
                TextInput::make('No_Telepon')
                    ->label('Nomor HP')
                    ->tel()
                    ->maxLength(25)
                    ->rule(function (): Closure {
                        return function (string $attribute, mixed $value, Closure $fail): void {
                            if (filled($value) && Pasien::query()
                                ->where('No_Telepon', NomorTelepon::normalisasi((string) $value))
                                ->exists()) {
                                $fail('Nomor HP sudah terdaftar pada pasien lain.');
                            }
                        };
                    })
                    ->helperText('Opsional. Dipakai pasien untuk login ke akunnya (bersama No RM).'),
                Textarea::make('Alamat')
                    ->label('Alamat sesuai KTP')
                    ->columnSpanFull(),
                Textarea::make('Alamat_Domisili')
                    ->label('Alamat Domisili')
                    ->helperText('Opsional. Alamat tempat tinggal saat ini bila berbeda dengan KTP.')
                    ->columnSpanFull(),
                TextInput::make('Penanggung_Jawab')
                    ->label('Nama Kontak Darurat')
                    ->maxLength(255)
                    ->rule('regex:'.Pasien::POLA_NAMA),
                Select::make('Hubungan_Penanggung_Jawab')
                    ->label('Hubungan Kontak Darurat')
                    ->options(array_combine(Pasien::HUBUNGAN_PENANGGUNG_JAWAB, Pasien::HUBUNGAN_PENANGGUNG_JAWAB)),
                TextInput::make('No_Telepon_Penanggung_Jawab')
                    ->label('Nomor HP Kontak Darurat')
                    ->tel()
                    ->maxLength(25)
                    ->rule('regex:/^[0-9+\-\s()]{8,25}$/'),
            ]);
    }
}
