<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Support\Access;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** Conturile de acces (doar pentru coordonator / administrator). */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationGroup = 'Congregație';
    protected static ?string $modelLabel = 'cont';
    protected static ?string $pluralModelLabel = 'Conturi de acces';
    protected static ?int $navigationSort = 9;

    public static function canViewAny(): bool
    {
        return Access::isCoordinator();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name')->label('Nume')->required(),
                Forms\Components\TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true),
                Forms\Components\Select::make('role')->label('Rol')->options(UserRole::class)->required()
                    ->helperText('Supraveghetor: vede doar grupa în care e trecut supraveghetor sau asistent (contul trebuie legat de fișa lui de vestitor).')
                    ->disabled(fn (?User $record) => $record?->id === auth()->id()),
                Forms\Components\TextInput::make('password')->label('Parolă')->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText('Lasă gol ca să păstrezi parola actuală.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('publisher.serviceGroup'))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nume')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\TextColumn::make('role')->label('Rol')->badge(),
                Tables\Columns\TextColumn::make('groups')->label('Vede grupele')
                    ->state(fn (User $r) => $r->isCoordinator()
                        ? 'toate'
                        : (\App\Models\ServiceGroup::whereIn('id', $r->overseenGroupIds())->pluck('name')->implode(', ') ?: '⚠ niciuna'))
                    ->tooltip('Un supraveghetor vede grupele în care e trecut ca supraveghetor sau asistent.'),
            ])
            ->actions([
                Tables\Actions\Action::make('reset')->label('Parolă nouă')->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->hidden(fn (User $r) => $r->id === auth()->id())
                    ->action(function (User $record, \App\Services\AccountService $accounts) {
                        $password = $accounts->resetPassword($record);
                        $p = $record->publisher;
                        $wa = $p ? $accounts->whatsappUrl($p, $accounts->welcomeMessage($p, $record->email, $password)) : null;
                        Notification::make()->title('Parolă nouă pentru '.$record->name)
                            ->body(new HtmlString('Parolă: <b>'.e($password).'</b>'))
                            ->success()->persistent()
                            ->actions(array_filter([$wa ? \Filament\Notifications\Actions\Action::make('wa')->label('Trimite pe WhatsApp')->button()->url($wa, shouldOpenInNewTab: true) : null]))
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->hidden(fn (User $r) => $r->id === auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
