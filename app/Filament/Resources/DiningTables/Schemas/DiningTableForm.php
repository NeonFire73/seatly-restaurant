<?php

namespace App\Filament\Resources\DiningTables\Schemas;

use App\Enums\TableShape;
use App\Filament\Support\Translations;
use App\Models\DiningTable;
use App\Models\Hall;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class DiningTableForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Столик')
                    ->columns(2)
                    ->schema([
                        Select::make('hall_id')
                            ->label('Зал')
                            ->options(fn () => Translations::options(Hall::orderBy('sort')))
                            ->live()
                            ->required(),
                        TextInput::make('number')
                            ->label('Номер')
                            ->helperText('Його бачать гості й офіціанти; має бути унікальним у закладі.')
                            ->live(debounce: 400)
                            ->required()
                            ->maxLength(10)
                            ->unique(ignoreRecord: true),
                        TextInput::make('min_guests')
                            ->label('Гостей від')
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->lte('seats'),
                        TextInput::make('seats')
                            ->label('Гостей до (місць)')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(30)
                            ->default(4)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Доступний для бронювання')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
                Section::make('На схемі залу')
                    ->columns(2)
                    ->schema([
                        Select::make('shape')
                            ->label('Форма')
                            ->options(TableShape::class)
                            ->default(TableShape::Square)
                            ->live()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('x')
                            ->label('Відступ зліва')
                            ->suffix('px')
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->live(debounce: 400)
                            ->required(),
                        TextInput::make('y')
                            ->label('Відступ згори')
                            ->suffix('px')
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->live(debounce: 400)
                            ->required(),
                        TextInput::make('width')
                            ->label('Ширина')
                            ->suffix('px')
                            ->integer()
                            ->minValue(30)
                            ->default(100)
                            ->live(debounce: 400)
                            ->required(),
                        TextInput::make('height')
                            ->label('Висота')
                            ->suffix('px')
                            ->integer()
                            ->minValue(30)
                            ->default(100)
                            ->live(debounce: 400)
                            ->required(),
                        TextInput::make('rotation')
                            ->label('Поворот')
                            ->suffix('°')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(359)
                            ->default(0)
                            ->live(debounce: 400)
                            ->required(),
                    ]),
                Section::make('Попередній перегляд схеми')
                    ->description('Так столик стоятиме серед інших у вибраному залі. Схема оновлюється, щойно змінюються поля вище.')
                    ->columnSpanFull()
                    ->schema([
                        View::make('filament.tables.plan-preview')
                            ->viewData(fn (Get $get, ?DiningTable $record): array => self::preview($get, $record)),
                    ]),
            ]);
    }

    /**
     * Дані для схеми: зал, решта його столиків і поточний столик зі ще не збережених полів форми.
     *
     * @return array{hall: Hall|null, others: iterable<DiningTable>, current: array<string, int|string|bool>}
     */
    private static function preview(Get $get, ?DiningTable $record): array
    {
        $hall = Hall::find($get('hall_id'));
        $others = [];

        if ($hall !== null) {
            $others = $hall->tables()
                ->when($record !== null, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->get();
        }

        $shape = $get('shape');

        if ($shape instanceof TableShape) {
            $shape = $shape->value;
        }

        return [
            'hall' => $hall,
            'others' => $others,
            'current' => [
                'number' => (string) $get('number'),
                'round' => $shape === TableShape::Round->value,
                // Поки поле порожнє чи з помилкою, столик малюється в межах дозволених значень
                'x' => max(0, (int) $get('x')),
                'y' => max(0, (int) $get('y')),
                'width' => max(30, (int) $get('width')),
                'height' => max(30, (int) $get('height')),
                'rotation' => (int) $get('rotation'),
            ],
        ];
    }
}
