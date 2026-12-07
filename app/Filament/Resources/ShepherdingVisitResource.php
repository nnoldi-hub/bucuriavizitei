<?php

namespace App\Filament\Resources;

use App\Enums\Privilege;
use App\Filament\Resources\ShepherdingVisitResource\Pages;
use App\Models\Publisher;
use App\Models\ShepherdingVisit;
use App\Support\Access;
use App\Support\Phone;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/**
 * Vizite de păstorire – doar pentru bătrâni (slujitorii auxiliari văd vizitele la care îi însoțesc).
 * Nu se notează conținutul discuțiilor.
 */
class ShepherdingVisitResource extends Resource
{
    protected static ?string $model = ShepherdingVisit::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationGroup = 'Păstorire';
    protected static ?string $modelLabel = 'vizită de păstorire';
    protected static ?string $pluralModelLabel = 'Vizite de păstorire';
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return \App\Support\Features::on('pastorire') && (Access::isElder() || Access::isServant());
    }

    public static function canCreate(): bool
    {
        return \App\Support\Features::on('pastorire') && Access::isElder();
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Access::isElder();
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Access::isElder();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo();
    }

    protected static function companionIsServant(Get $get): bool
    {
        return (bool) Publisher::find($get('companion_id'))?->isServant();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('purpose')->hiddenLabel()->columnSpanFull()
                ->content(new HtmlString(
                    '<div style="border-left:3px solid rgb(var(--primary-500));padding:6px 12px;font-size:14px;line-height:1.6">'
                    .'<b>Scopul vizitei:</b> laude, încurajări și un dar spiritual care întărește credința. '
                    .'Pregătește-te sub rugăciune, gândindu-te la necesitățile persoanei sau ale familiei; folosește Cuvântul lui Dumnezeu; '
                    .'fii prompt la ascultare și flexibil; încadrează-te în timpul stabilit; rugați-vă împreună, menționând persoana pe nume. '
                    .'Nu te amesteca în chestiuni personale și păstrează confidențialitatea.'
                    .'</div>'
                    .'<div style="opacity:.75;margin-top:6px;font-size:13px">🔒 Aici se notează doar <b>cine, când și cu cine</b>. Conținutul discuțiilor nu se scrie în aplicație.</div>'
                )),
            Forms\Components\Section::make('Pe cine vizităm')->columns(2)->schema([
                Forms\Components\Select::make('publisher_id')->label('Vestitorul')
                    ->options(fn () => Publisher::where('active', true)->orderBy('last_name')->get()
                        ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name]))
                    ->default(fn () => request()->integer('publisher') ?: null)
                    ->searchable()->required(),
                Forms\Components\Toggle::make('with_family')->label('Vizită la familie')->inline(false),
            ]),
            Forms\Components\Section::make('Cine face vizita')->columns(2)->schema([
                Forms\Components\Select::make('elder_id')->label('Bătrânul care conduce vizita')
                    ->options(fn () => Publisher::where('active', true)->where('privilege', Privilege::Batran->value)
                        ->orderBy('last_name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->full_name]))
                    ->default(fn () => Access::user()?->publisher?->isElder() ? Access::myPublisherId() : null)
                    ->searchable()->required()->live(),
                Forms\Components\Select::make('companion_id')->label('Însoțitor')
                    ->options(fn (Get $get) => Publisher::where('active', true)
                        ->whereIn('privilege', [Privilege::Batran->value, Privilege::Slujitor->value])
                        ->where('id', '!=', $get('elder_id') ?? 0)
                        ->orderByRaw("privilege = 'batran' desc")->orderBy('last_name')->get()
                        ->mapWithKeys(fn (Publisher $p) => [$p->id => $p->full_name.' – '.$p->privilege->getLabel()]))
                    ->searchable()->live()
                    ->helperText('Dacă se așteaptă subiecte confidențiale sau probleme serioase, vizita se face de doi bătrâni. Altfel, bătrânul poate fi însoțit de un slujitor auxiliar capabil, iar bătrânul conduce vizita.'),
                Forms\Components\Fieldset::make('Ce îi cer slujitorului auxiliar')
                    ->visible(fn (Get $get) => static::companionIsServant($get))
                    ->schema([
                        Forms\Components\Placeholder::make('hint')->hiddenLabel()->columnSpanFull()
                            ->content('Înainte de vizită, discută cu el cum vă așteptați să decurgă vizita.'),
                        Forms\Components\Toggle::make('companion_prepares_idea')->label('Pregătește o idee biblică încurajatoare sau o experiență'),
                        Forms\Components\Toggle::make('companion_closes_prayer')->label('Încheie vizita cu rugăciune'),
                    ]),
            ]),
            Forms\Components\Section::make('Când')->columns(3)->schema([
                Forms\Components\DateTimePicker::make('scheduled_at')->label('Data și ora')
                    ->seconds(false)->native(false)->displayFormat('d.m.Y H:i'),
                Forms\Components\Select::make('duration_minutes')->label('Durata stabilită')
                    ->options([20 => '20 min', 30 => '30 min', 45 => '45 min', 60 => '1 oră'])->default(45)
                    ->selectablePlaceholder(false)
                    ->helperText('Încadrează-te în timpul stabilit; la nevoie planifică altă vizită.'),
                Forms\Components\Select::make('status')->label('Status')->options(ShepherdingVisit::STATUSES)
                    ->default('planificata')->selectablePlaceholder(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['publisher.serviceGroup', 'elder', 'companion']))
            ->columns([
                Tables\Columns\TextColumn::make('scheduled_at')->label('Data')->dateTime('d.m.Y H:i')->sortable()->placeholder('de stabilit')
                    ->description(fn (ShepherdingVisit $r) => $r->duration_minutes.' min'),
                Tables\Columns\TextColumn::make('publisher.last_name')->label('Pe cine')
                    ->formatStateUsing(fn (ShepherdingVisit $r) => $r->visitedLabel())
                    ->description(fn (ShepherdingVisit $r) => $r->publisher?->serviceGroup?->name)
                    ->searchable(['first_name', 'last_name']),
                Tables\Columns\TextColumn::make('elder.full_name')->label('Bătrân')
                    ->description(fn (ShepherdingVisit $r) => $r->companion ? 'cu '.$r->companion->full_name.' ('.$r->companion->privilege?->getLabel().')' : 'fără însoțitor'),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => ShepherdingVisit::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'efectuata' => 'success', 'anulata' => 'gray', default => 'info' }),
                Tables\Columns\TextColumn::make('follow_up_on')->label('Următoarea')->date('d.m.Y')->placeholder('—')->toggleable(),
                Tables\Columns\IconColumn::make('debrief_done')->label('Discuție cu SA')->boolean()
                    ->visible(fn () => Access::isElder())->toggleable()
                    ->state(fn (ShepherdingVisit $r) => $r->companion?->isServant() && $r->status === 'efectuata' ? $r->debrief_done : null),
            ])
            ->filters([
                Tables\Filters\Filter::make('mine')->label('Ale mele')->default((bool) Access::myPublisherId())
                    ->query(fn (Builder $query) => $query->where(fn ($q) => $q
                        ->where('elder_id', Access::myPublisherId() ?? 0)->orWhere('companion_id', Access::myPublisherId() ?? 0))),
                Tables\Filters\SelectFilter::make('status')->label('Status')->options(ShepherdingVisit::STATUSES),
                Tables\Filters\Filter::make('debrief')->label('De discutat cu slujitorul auxiliar')
                    ->query(fn (Builder $query) => $query->where('status', 'efectuata')->where('debrief_done', false)
                        ->whereHas('companion', fn ($c) => $c->where('privilege', Privilege::Slujitor->value))),
            ])
            ->actions([
                Tables\Actions\Action::make('held')->label('A avut loc')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (ShepherdingVisit $r) => $r->status === 'planificata' && Access::isElder())
                    ->form(fn (ShepherdingVisit $record) => array_filter([
                        Forms\Components\Toggle::make('follow_up_needed')->label('Mai e nevoie de o vizită')->live(),
                        Forms\Components\DatePicker::make('follow_up_on')->label('Când (aproximativ)')
                            ->native(false)->displayFormat('d.m.Y')
                            ->visible(fn (Get $get) => (bool) $get('follow_up_needed'))
                            ->required(fn (Get $get) => (bool) $get('follow_up_needed')),
                        $record->companion?->isServant()
                            ? Forms\Components\Toggle::make('debrief_done')->label('Am discutat cu slujitorul auxiliar cum a decurs vizita (apreciere + sugestii)')
                            : null,
                    ]))
                    ->action(function (ShepherdingVisit $record, array $data) {
                        $record->update([
                            'status' => 'efectuata',
                            'held_at' => $record->scheduled_at && $record->scheduled_at->isPast() ? $record->scheduled_at : now(),
                            'follow_up_needed' => (bool) ($data['follow_up_needed'] ?? false),
                            'follow_up_on' => $data['follow_up_on'] ?? null,
                            'debrief_done' => (bool) ($data['debrief_done'] ?? false),
                        ]);
                        if (! empty($data['follow_up_needed']) && ! empty($data['follow_up_on'])) {
                            ShepherdingVisit::create([
                                'publisher_id' => $record->publisher_id, 'with_family' => $record->with_family,
                                'elder_id' => $record->elder_id, 'companion_id' => $record->companion_id,
                                'scheduled_at' => \Carbon\Carbon::parse($data['follow_up_on'])->setTime(18, 0),
                                'duration_minutes' => $record->duration_minutes, 'status' => 'planificata',
                            ]);
                        }
                        Notification::make()->title('Notat. Mulțumim!')
                            ->body(! empty($data['follow_up_needed']) ? 'Următoarea vizită a fost planificată.' : null)->success()->send();
                    }),
                Tables\Actions\Action::make('debrief')->label('Discuție cu SA făcută')->icon('heroicon-o-chat-bubble-left-ellipsis')->color('gray')
                    ->visible(fn (ShepherdingVisit $r) => Access::isElder() && $r->status === 'efectuata' && ! $r->debrief_done && $r->companion?->isServant())
                    ->requiresConfirmation()
                    ->modalDescription('După vizită, bătrânul discută cu slujitorul auxiliar cum a decurs vizita, lăudându-l și oferindu-i sugestiile necesare.')
                    ->action(fn (ShepherdingVisit $record) => $record->update(['debrief_done' => true])),
                Tables\Actions\Action::make('wa')->label('WhatsApp însoțitor')->icon('heroicon-o-chat-bubble-left-right')->color('success')
                    ->visible(fn (ShepherdingVisit $r) => Access::isElder() && $r->status === 'planificata' && Phone::forWhatsApp($r->companion?->phone))
                    ->url(fn (ShepherdingVisit $r) => static::whatsappUrl($r), shouldOpenInNewTab: true),
                Tables\Actions\ViewAction::make()->hidden(fn ($record) => static::canEdit($record)),
                Tables\Actions\EditAction::make()->visible(fn ($record) => static::canEdit($record)),
            ])
            ->defaultSort('scheduled_at', 'desc');
    }

    /** Mesaj către însoțitor – fără subiectul vizitei. */
    public static function whatsappUrl(ShepherdingVisit $v): ?string
    {
        $phone = Phone::forWhatsApp($v->companion?->phone);
        if (! $phone) {
            return null;
        }
        $p = $v->publisher;
        $address = collect([$p?->address, $p?->city])->filter()->implode(', ');
        $tasks = collect([
            $v->companion_prepares_idea ? '• să pregătești o idee biblică încurajatoare sau o experiență' : null,
            $v->companion_closes_prayer ? '• să închei vizita cu rugăciune' : null,
        ])->filter()->implode("\n");

        $text = "Bună, {$v->companion->first_name}! Mergem împreună într-o vizită de păstorire:\n"
            .'👤 '.$v->visitedLabel()."\n"
            .($v->scheduled_at ? '🗓 '.ucfirst($v->scheduled_at->locale('ro')->translatedFormat('l, j F, \o\r\a H:i'))." ({$v->duration_minutes} min)\n" : '')
            .($address ? "📍 {$address}\n🚗 Waze: https://waze.com/ul?q=".rawurlencode($address.', România')."&navigate=yes\n" : '')
            .($tasks ? "\nTe rog:\n{$tasks}\n" : '')
            ."\nVorbim înainte despre vizită. Mulțumesc! – {$v->elder?->first_name}";

        return "https://wa.me/{$phone}?text=".rawurlencode($text);
    }

    public static function getNavigationBadge(): ?string
    {
        if (! Access::isElder()) {
            return null;
        }
        $n = ShepherdingVisit::where('status', 'planificata')
            ->where(fn ($q) => $q->where('elder_id', Access::myPublisherId() ?? 0)->orWhere('companion_id', Access::myPublisherId() ?? 0))
            ->count();

        return $n ? (string) $n : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShepherdingVisits::route('/'),
            'create' => Pages\CreateShepherdingVisit::route('/create'),
            'edit' => Pages\EditShepherdingVisit::route('/{record}/edit'),
        ];
    }
}
