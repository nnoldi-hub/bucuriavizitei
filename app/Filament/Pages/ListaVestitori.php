<?php

namespace App\Filament\Pages;

use App\Models\ServiceGroup;
use App\Services\PublisherList;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Livewire\Attributes\Computed;

/** Listă de vestitori configurabilă: coloane, ordine, filtre → tipărire/PDF, Excel, CSV. */
class ListaVestitori extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';
    protected static ?string $navigationGroup = 'Congregație';
    protected static ?string $navigationLabel = 'Liste de vestitori';
    protected static ?string $title = 'Listă de vestitori';
    protected static ?string $slug = 'liste';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.lista-vestitori';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(PublisherList::DEFAULTS);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Section::make('Ce coloane apar')->collapsible()->schema([
                Forms\Components\CheckboxList::make('columns')->hiddenLabel()
                    ->options(PublisherList::columns())->columns(3)->bulkToggleable()->required()->live(),
                Forms\Components\Radio::make('name_format')->label('Numele scris ca')->inline()
                    ->options(['nume_prenume' => 'Popescu Ion', 'prenume_nume' => 'Ion Popescu'])->live(),
            ]),
            Forms\Components\Section::make('Ordine și titlu')->columns(2)->collapsible()->schema([
                Forms\Components\Select::make('sort')->label('Ordonare')->options(PublisherList::SORTS)->selectablePlaceholder(false)->live(),
                Forms\Components\TextInput::make('title')->label('Titlul listei')->live(debounce: 600),
                Forms\Components\Toggle::make('split_groups')->label('Câte o secțiune pentru fiecare grupă / localitate (pagină nouă la tipărire)')
                    ->visible(fn (Forms\Get $get) => in_array($get('sort'), ['grupa', 'localitate'], true))->live(),
                Forms\Components\Toggle::make('numbered')->label('Numerotare (Nr.)')->live(),
            ]),
            Forms\Components\Section::make('Pe cine includ')->columns(3)->collapsible()->schema([
                Forms\Components\Select::make('groups')->label('Grupele de serviciu')->placeholder('Toate')
                    ->options(fn () => ServiceGroup::orderBy('sort')->pluck('name', 'id')->all())->multiple()->live(),
                Forms\Components\Select::make('gender')->label('Frați / surori')
                    ->options(['' => 'Toți', 'M' => 'Doar frați', 'F' => 'Doar surori'])->selectablePlaceholder(false)->live(),
                Forms\Components\CheckboxList::make('only')->label('Doar cei care')
                    ->options([
                        'elderly' => 'primesc vizite (vârstnici)',
                        'visitors' => 's-au oferit să viziteze',
                        'car' => 'au mașină',
                        'inactive' => 'include și pe cei scoși din evidență',
                    ])->live(),
                Forms\Components\TextInput::make('age_min')->label('Vârsta de la')->numeric()->minValue(0)->live(debounce: 600),
                Forms\Components\TextInput::make('age_max')->label('până la')->numeric()->minValue(0)->live(debounce: 600),
            ]),
        ]);
    }

    #[Computed]
    public function result(): array
    {
        return app(PublisherList::class)->build($this->data ?? []);
    }

    protected function query(): array
    {
        return array_filter(PublisherList::normalize($this->data ?? []), fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')->label('Tipărește / PDF')->icon('heroicon-o-printer')
                ->url(fn () => route('lista.print', $this->query()), shouldOpenInNewTab: true),
            Action::make('xlsx')->label('Excel')->icon('heroicon-o-table-cells')->color('success')
                ->url(fn () => route('lista.xlsx', $this->query())),
            Action::make('csv')->label('CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->url(fn () => route('lista.csv', $this->query())),
        ];
    }
}
