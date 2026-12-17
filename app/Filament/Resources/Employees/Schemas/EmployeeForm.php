<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\Employee;
use App\Models\User;
use App\Models\WorkingStation;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Spatie\Permission\Models\Role;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data Karyawan')
                    ->description('Informasi pribadi dan penempatan kerja karyawan.')
                    ->icon(Heroicon::OutlinedUser)
                    ->columns(2)
                    ->compact()
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Karyawan')
                            ->autocomplete('off')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->native(false)
                            ->options([
                                'laki-laki' => 'Laki-laki',
                                'perempuan' => 'Perempuan',
                            ])
                            ->required(),
                        DatePicker::make('dob')
                            ->label('Tanggal Lahir')
                            ->native(false)
                            ->required(),
                        Select::make('station_id')
                            ->label('Meja Kerja')
                            ->relationship('workingStation', 'name')
                            ->getOptionLabelFromRecordUsing(fn (WorkingStation $record): string => "{$record->name} ({$record->job}) - {$record->employees()->count()}/{$record->max_employees}")
                            ->native(false)
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                $job = filled($state)
                                    ? WorkingStation::query()->whereKey($state)->value('job')
                                    : null;

                                $set('job', $job);
                            })
                            ->required()
                            ->rules([
                                fn (?Employee $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                                    $station = WorkingStation::find($value);

                                    if (! $station) {
                                        return;
                                    }

                                    $currentCount = $station->employees()
                                        ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                        ->count();

                                    if ($currentCount >= $station->max_employees) {
                                        $fail("Meja Kerja {$station->name} sudah penuh (maksimal {$station->max_employees} karyawan).");
                                    }
                                },
                            ]),
                        TextInput::make('job')
                            ->label('Pekerjaan')
                            ->placeholder('Otomatis dari Meja Kerja')
                            ->readOnly()
                            ->dehydrated()
                            ->required()
                            ->maxLength(255),
                    ]),
                Section::make('Informasi Akun Login')
                    ->description('Kredensial dan hak akses untuk masuk ke sistem.')
                    ->icon(Heroicon::OutlinedKey)
                    ->columns(2)
                    ->compact()
                    ->schema([
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->autocomplete('off')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                table: User::class,
                                column: 'email',
                                ignorable: fn (?Employee $record): ?User => $record?->user,
                            ),
                        Select::make('role')
                            ->label('Role')
                            ->options(fn (): array => Role::query()
                                ->pluck('name', 'name')
                                ->map(fn (string $name): string => match ($name) {
                                    'prod_admin' => 'Admin Produksi',
                                    'raw_admin' => 'Admin Baku',
                                    'aux_admin' => 'Admin Penolong',
                                    'mkt_admin' => 'Admin Marketing',
                                    'super_admin' => 'Admin Super',
                                    default => $name,
                                })
                                ->all())
                            ->native(false)
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan jika tidak ingin mengubah password.' : null)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
