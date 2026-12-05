<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Models\Material;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode Bahan')
                    ->placeholder('Contoh: BB-001 atau BP-001')
                    ->required()
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtoupper(trim($state)) : null)
                    ->unique(
                        table: Material::class,
                        column: 'code',
                        ignorable: fn (?Material $record): ?Material => $record,
                    ),
                TextInput::make('name')
                    ->label('Nama bahan')
                    ->required(),
                Select::make('material_type')
                    ->label('Jenis bahan')
                    ->native(false)
                    ->options([
                        'baku' => 'Bahan Baku',
                        'penolong' => 'Bahan Penolong',
                    ])
                    ->required(),
                TextInput::make('unit')
                    ->required(),
                Textarea::make('description')
                    ->columnSpan(2)
                    ->label('Deskripsi'),
            ]);
    }
}
