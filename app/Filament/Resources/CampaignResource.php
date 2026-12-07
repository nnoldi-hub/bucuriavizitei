<?php

namespace App\Filament\Resources;

use App\Enums\CampaignStatus;
use App\Enums\VisitStatus;
use App\Filament\Resources\CampaignResource\Pages;
use App\Filament\Resources\CampaignResource\RelationManagers\VisitsRelationManager;
use App\Models\Campaign;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CampaignResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $navigationGroup = 'Vizite';
    protected static ?string $modelLabel = 'campanie vizite';
    protected static ?string $pluralModelLabel = 'Repartizare lunară (opțional)';
    protected static ?int $navigationSort = 8;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('Denumire')->required()
                    ->default(fn () => 'Vizite '.ucfirst(now()->addMonth()->locale('ro')->translatedFormat('F Y'))),
                Forms\Components\Select::make('status')->label('Status')
                    ->options(CampaignStatus::class)->default(CampaignStatus::Ciorna)->required(),
                Forms\Components\DatePicker::make('starts_on')->label('De la')->required()
                    ->native(false)->displayFormat('d.m.Y')
                    ->default(fn () => now()->addMonth()->startOfMonth()),
                Forms\Components\DatePicker::make('ends_on')->label('Până la')->required()
                    ->native(false)->displayFormat('d.m.Y')->afterOrEqual('starts_on')
                    ->default(fn () => now()->addMonth()->endOfMonth()),
                Forms\Components\Textarea::make('notes')->label('Observații')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Campanie')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('starts_on')->label('De la')->date('d.m.Y')->sortable(),
                Tables\Columns\TextColumn::make('ends_on')->label('Până la')->date('d.m.Y'),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
                Tables\Columns\TextColumn::make('visits_count')->label('Vizite')->counts('visits')->alignCenter(),
                Tables\Columns\TextColumn::make('done_count')->label('Efectuate')->alignCenter()
                    ->state(fn (Campaign $record) => $record->visits()->where('status', VisitStatus::Efectuata->value)->count()),
            ])
            ->actions([Tables\Actions\EditAction::make()->label('Deschide')])
            ->defaultSort('starts_on', 'desc');
    }

    public static function getRelations(): array
    {
        return [VisitsRelationManager::class];
    }

    /** Campaniile (generarea) sunt la coordonator. */
    public static function canViewAny(): bool
    {
        return \App\Support\Access::isCoordinator();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaigns::route('/'),
            'create' => Pages\CreateCampaign::route('/create'),
            'edit' => Pages\EditCampaign::route('/{record}/edit'),
        ];
    }
}
