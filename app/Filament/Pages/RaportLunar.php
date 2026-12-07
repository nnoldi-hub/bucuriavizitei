<?php

namespace App\Filament\Pages;

use App\Services\MonthlyReport;
use App\Support\Access;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Livewire\Attributes\Computed;

class RaportLunar extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static ?string $navigationGroup = 'Vizite';
    protected static ?string $navigationLabel = 'Raport lunar';
    protected static ?string $title = 'Raport lunar';
    protected static ?string $slug = 'raport-lunar';
    protected static ?int $navigationSort = 5;
    protected static string $view = 'filament.pages.raport-lunar';

    public string $month = '';

    /** mine = grupa mea, all = toată congregația (supraveghetorii pot alege) */
    public string $scope = 'mine';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public static function canAccess(): bool
    {
        return \App\Support\Features::on('raport');
    }

    #[Computed]
    public function report(): array
    {
        $month = preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : now()->format('Y-m');

        return app(MonthlyReport::class)->build(
            CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfDay(),
            Access::isLimited() && $this->scope === 'mine' ? Access::groupIds() : null,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Tipărește / PDF')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('raport.print', ['month' => $this->month, 'scope' => $this->scope]), shouldOpenInNewTab: true),
        ];
    }
}
