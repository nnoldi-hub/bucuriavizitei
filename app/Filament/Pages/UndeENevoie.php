<?php

namespace App\Filament\Pages;

use App\Filament\HelpWidgets\UnableVisits;
use App\Filament\HelpWidgets\UnassignedNeeds;
use App\Filament\HelpWidgets\UnassignedVisitees;
use Filament\Pages\Page;

/** Panou comun: unde ar fi nevoie de o echipă sau de o mână de ajutor, în toată congregația. */
class UndeENevoie extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-heart';
    protected static ?string $navigationGroup = 'Vizite';
    protected static ?string $navigationLabel = 'Cine s-ar bucura de o vizită';
    protected static ?string $title = 'Cine s-ar bucura de o vizită';
    protected static ?string $slug = 'unde-e-nevoie';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.unde-e-nevoie';

    public static function getNavigationBadge(): ?string
    {
        $n = UnassignedVisitees::query()->count() + UnableVisits::query()->count() + UnassignedNeeds::query()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    protected function getFooterWidgets(): array
    {
        return [UnassignedVisitees::class, UnableVisits::class, UnassignedNeeds::class];
    }

    public function getFooterWidgetsColumns(): int | array
    {
        return 1;
    }
}
