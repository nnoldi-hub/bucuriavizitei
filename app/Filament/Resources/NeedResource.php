<?php

namespace App\Filament\Resources;

use App\Enums\NeedStatus;
use App\Enums\NeedType;
use App\Filament\Resources\NeedResource\Pages;
use App\Models\Need;
use App\Models\Publisher;
use App\Support\Access;
use App\Support\Phone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Nevoi de urmărit: transport, cumpărături, ajutor… apărute la vizite. */
class NeedResource extends Resource
{
    protected static ?string $model = Need::class;

    protected static ?string $navigationIcon = 'heroicon-o-hand-raised';
    protected static ?string $navigationGroup = 'Vizite';
    protected static ?string $modelLabel = 'nevoie';
    protected static ?string $pluralModelLabel = 'Ajutor practic';
    protected static ?int $navigationSort = 4;

    /** Vestitorii care pot prelua nevoia: întâi cei din aceeași grupă, care s-au oferit. */
    public static function helperOptions(?int $serviceGroupId): array
    {
        return Access::scopeByGroup(Publisher::query())->where('active', true)->where('is_elderly', false)
            ->orderByRaw('service_group_id = ? desc', [$serviceGroupId ?? 0])
            ->orderByDesc('can_visit')->orderBy('last_name')->with('serviceGroup')->get()
            ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name
                .($p->has_car ? ' 🚗' : '')
                .($p->service_group_id !== $serviceGroupId && $p->serviceGroup ? ' · '.$p->serviceGroup->name : '')])
            ->all();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Select::make('visitee_id')->label('Pentru')
                    ->relationship('visitee', 'name', fn (Builder $query) => Access::scopeByGroup($query))
                    ->searchable()->preload()->required()->live(),
                Forms\Components\ToggleButtons::make('type')->label('Ce nevoie')
                    ->options(NeedType::class)->inline()->required()->columnSpanFull(),
                Forms\Components\Textarea::make('description')->label('Detalii')->rows(2)->columnSpanFull(),
                Forms\Components\Select::make('assigned_publisher_id')->label('Cine se ocupă')
                    ->options(fn (Forms\Get $get) => static::helperOptions(\App\Models\Visitee::find($get('visitee_id'))?->service_group_id))
                    ->searchable()
                    ->helperText('🚗 = are mașină. Întâi apar frații din aceeași grupă de serviciu.'),
                Forms\Components\DatePicker::make('due_on')->label('Până când (opțional)')->native(false)->displayFormat('d.m.Y')
                    ->visible(fn () => ! \App\Support\Features::simple()),
                Forms\Components\Select::make('status')->label('Status')->options(NeedStatus::class)
                    ->default(NeedStatus::Deschisa)->required()->selectablePlaceholder(false),
                Forms\Components\Textarea::make('resolution')->label('Cum s-a rezolvat')->rows(2)
                    ->visible(fn (Forms\Get $get) => $get('status') === NeedStatus::Rezolvata->value || $get('status') === NeedStatus::Rezolvata),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['visitee', 'assignee', 'serviceGroup']))
            ->columns([
                Tables\Columns\TextColumn::make('type')->label('Nevoie')->badge()->color('gray')
                    ->description(fn (Need $r) => \Illuminate\Support\Str::limit((string) $r->description, 60)),
                Tables\Columns\TextColumn::make('visitee.name')->label('Pentru')->searchable()
                    ->description(fn (Need $r) => collect([$r->visitee?->address, $r->visitee?->city])->filter()->implode(', ')),
                Tables\Columns\TextColumn::make('serviceGroup.name')->label('Grupa')->badge()->color('gray')->toggleable(),
                Tables\Columns\TextColumn::make('assignee.full_name')->label('Cine se ocupă')->placeholder('cine ar putea?'),
                Tables\Columns\TextColumn::make('due_on')->label('Termen')->date('d.m.Y')->sortable()
                    ->color(fn (Need $r) => $r->isOverdue() ? 'danger' : null)
                    ->description(fn (Need $r) => $r->isOverdue() ? 'depășit' : null)
                    ->visible(fn () => ! \App\Support\Features::simple()),
                Tables\Columns\TextColumn::make('created_at')->label('Din')->since()
                    ->visible(fn () => \App\Support\Features::simple()),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
                Tables\Columns\TextColumn::make('created_at')->label('Apărută')->date('d.m.Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('Status')->options(NeedStatus::class)
                    ->multiple()->default(NeedStatus::openValues()),
                Tables\Filters\SelectFilter::make('type')->label('Nevoie')->options(NeedType::class),
                Tables\Filters\Filter::make('mine')->label('Ale grupei mele')
                    ->visible(fn () => Access::isLimited())
                    ->default(Access::isLimited())
                    ->query(fn (Builder $query) => $query->where(fn ($q) => $q
                        ->whereIn('service_group_id', Access::groupIds() ?: [0])
                        ->orWhereHas('assignee', fn ($a) => $a->whereIn('service_group_id', Access::groupIds() ?: [0])))),
                Tables\Filters\SelectFilter::make('service_group_id')->label('Grupa de serviciu')
                    ->relationship('serviceGroup', 'name'),
                Tables\Filters\Filter::make('unassigned')->label('Fără responsabil')
                    ->query(fn (Builder $query) => $query->whereNull('assigned_publisher_id')),
                Tables\Filters\Filter::make('overdue')->label('Termen depășit')
                    ->visible(fn () => ! \App\Support\Features::simple())
                    ->query(fn (Builder $query) => $query->open()->whereDate('due_on', '<', today())),
            ])
            ->actions([
                Tables\Actions\Action::make('assign')->label('Atribuie')->icon('heroicon-o-user-plus')->color('gray')
                    ->visible(fn (Need $r) => in_array($r->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true) && Access::canManageNeed($r))
                    ->fillForm(fn (Need $r) => ['assigned_publisher_id' => $r->assigned_publisher_id, 'due_on' => $r->due_on])
                    ->form(fn (Need $record) => [
                        Forms\Components\Select::make('assigned_publisher_id')->label('Cine se ocupă')
                            ->options(static::helperOptions($record->service_group_id))->searchable()->required(),
                        Forms\Components\DatePicker::make('due_on')->label('Termen')->native(false)->displayFormat('d.m.Y'),
                    ])
                    ->action(fn (Need $record, array $data) => $record->update($data + ['status' => NeedStatus::InLucru])),
                Tables\Actions\Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->visible(fn (Need $r) => $r->assignee && Phone::forWhatsApp($r->assignee->phone)
                        && in_array($r->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true) && Access::canManageNeed($r))
                    ->url(fn (Need $r) => static::whatsappUrl($r), shouldOpenInNewTab: true),
                Tables\Actions\Action::make('resolve')->label('Rezolvată')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Need $r) => in_array($r->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true) && Access::canManageNeed($r))
                    ->form([Forms\Components\Textarea::make('resolution')->label('Cum s-a rezolvat (opțional)')->rows(2)])
                    ->action(function (Need $record, array $data) {
                        $record->resolve($data['resolution'] ?? null);
                        Notification::make()->title('Nevoie rezolvată – mulțumim!')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()->hidden(fn ($record) => static::canEdit($record)),
                    Tables\Actions\EditAction::make()->visible(fn ($record) => static::canEdit($record)),
                    Tables\Actions\Action::make('cancel')->label('Anulează (nu mai e nevoie)')->icon('heroicon-o-x-mark')
                        ->requiresConfirmation()
                        ->visible(fn (Need $r) => in_array($r->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true) && Access::canManageNeed($r))
                        ->action(fn (Need $record) => $record->update(['status' => NeedStatus::Anulata, 'resolved_at' => now()])),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->defaultSort(\App\Support\Features::simple() ? 'created_at' : 'due_on', \App\Support\Features::simple() ? 'desc' : 'asc');
    }

    public static function whatsappUrl(Need $n): ?string
    {
        $phone = Phone::forWhatsApp($n->assignee?->phone);
        if (! $phone) {
            return null;
        }
        $v = $n->visitee;
        $text = "Bună, {$n->assignee->first_name}! 🙂\n"
            ."Te rugăm, poți ajuta cu: *{$n->type->getLabel()}*\n"
            ."Pentru: *{$v?->name}*\n"
            .($n->description ? "📝 {$n->description}\n" : '')
            .($v?->address ? '📍 '.collect([$v->address, $v->city])->filter()->implode(', ')."\n" : '')
            .($v?->phone ? "📞 {$v->phone}\n" : '')
            .($v?->wazeUrl() ? "🚗 Waze: {$v->wazeUrl()}\n" : '')
            .($n->due_on ? "🗓 Până pe: {$n->due_on->format('d.m.Y')}\n" : '')
            ."\nMulțumim mult! Spune-ne când s-a rezolvat. 🙏";

        return "https://wa.me/{$phone}?text=".rawurlencode($text);
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Access::canManageNeed($record);
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Access::canManageNeed($record);
    }

    public static function canDeleteAny(): bool
    {
        return Access::isCoordinator();
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Access::scopeByGroup(Need::query())->open()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return \App\Support\Features::simple() ? 'gray' : 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNeeds::route('/'),
            'create' => Pages\CreateNeed::route('/create'),
            'edit' => Pages\EditNeed::route('/{record}/edit'),
        ];
    }
}
