<?php

namespace App\Filament\Widgets;

use App\Enums\VisitStatus;
use App\Models\Publisher;
use App\Models\Visit;
use App\Models\VisitGroup;
use App\Models\Visitee;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VisitStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        if (\App\Support\Features::simple()) {
            return $this->simpleStats();
        }

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $A = \App\Support\Access::class;
        $visits = fn () => $A::scopeVisits(Visit::query());

        $scheduled = $visits()->whereBetween('scheduled_at', [$monthStart, $monthEnd])->count();
        $done = $visits()->where('status', VisitStatus::Efectuata->value)
            ->whereBetween('completed_at', [$monthStart, $monthEnd])->count();
        $overdue = $visits()->where('status', VisitStatus::Programata->value)
            ->where('scheduled_at', '<', now())->count();

        $notVisited = $A::scopeByGroup(Visitee::query())->where('active', true)
            ->whereDoesntHave('visits', fn ($q) => $q
                ->where('status', VisitStatus::Efectuata->value)
                ->where('completed_at', '>=', now()->subDays(30)))
            ->count();

        $needsOpen = $A::scopeByGroup(\App\Models\Need::query())->open()->count();
        $needsUnassigned = $A::scopeByGroup(\App\Models\Need::query())->open()->whereNull('assigned_publisher_id')->count();

        $withoutGroup = $A::scopeByGroup(Publisher::query())->where('active', true)->where('can_visit', true)->whereDoesntHave('visitGroups')->count();

        $help = \App\Filament\HelpWidgets\UnassignedVisitees::query()->count()
            + \App\Filament\HelpWidgets\UnableVisits::query()->count()
            + \App\Filament\HelpWidgets\UnassignedNeeds::query()->count();

        return [
            Stat::make('Unde e nevoie de ajutor', $help)
                ->description('în toată congregația – poate ajuta oricine')
                ->icon('heroicon-o-lifebuoy')->color($help ? 'warning' : 'success')
                ->url(\App\Filament\Pages\UndeENevoie::getUrl()),
            Stat::make('Vizite luna aceasta', $scheduled)
                ->description("{$done} efectuate")
                ->icon('heroicon-o-calendar-days')->color('info'),
            Stat::make('Vizite restante', $overdue)
                ->description('Data a trecut, neconfirmate')
                ->icon('heroicon-o-exclamation-triangle')->color($overdue ? 'danger' : 'success'),
            Stat::make('Nevizitați > 30 zile', $notVisited)
                ->description('din '.$A::scopeByGroup(Visitee::query())->where('active', true)->count().' fișe active')
                ->icon('heroicon-o-heart')->color($notVisited ? 'warning' : 'success'),
            Stat::make('Nevoi deschise', $needsOpen)
                ->description($needsUnassigned ? "{$needsUnassigned} fără responsabil" : 'toate au responsabil')
                ->icon('heroicon-o-hand-raised')->color($needsUnassigned ? 'danger' : ($needsOpen ? 'warning' : 'gray'))
                ->url(\App\Filament\Resources\NeedResource::getUrl('index')),
            Stat::make('Echipe de vizitare', $A::scopeByGroup(VisitGroup::query())->where('active', true)->count())
                ->description($withoutGroup ? "{$withoutGroup} vizitatori fără echipă" : 'Toți vizitatorii au echipă')
                ->icon('heroicon-o-user-group')->color($withoutGroup ? 'warning' : 'success'),
        ];
    }

    /** Mod simplu: recunoștință, nu alarme. */
    protected function simpleStats(): array
    {
        $start = now()->startOfMonth();
        $done = Visit::where('status', VisitStatus::Efectuata->value)->where('completed_at', '>=', $start)->count();
        $helped = \App\Models\Need::where('status', \App\Enums\NeedStatus::Rezolvata->value)->where('resolved_at', '>=', $start)->count();
        $planned = Visit::whereIn('status', [VisitStatus::Programata->value, VisitStatus::Reprogramata->value])->count();
        $waiting = \App\Filament\HelpWidgets\UnassignedVisitees::query()->count()
            + \App\Filament\HelpWidgets\UnableVisits::query()->count()
            + \App\Filament\HelpWidgets\UnassignedNeeds::query()->count();

        return [
            Stat::make('Vizite făcute luna aceasta', $done)
                ->description($done ? 'Mulțumim tuturor! 🙏' : 'Luna abia a început')
                ->icon('heroicon-o-heart')->color('success'),
            Stat::make('Ajutor practic dat', $helped)
                ->description('transport, cumpărături, drumuri – luna aceasta')
                ->icon('heroicon-o-hand-raised')->color('success'),
            Stat::make('Vizite planificate', $planned)
                ->description('frați care urmează să fie vizitați')
                ->icon('heroicon-o-calendar-days')->color('primary'),
            Stat::make('S-ar bucura de o vizită sau de ajutor', $waiting)
                ->description('vezi cine – poate merge oricine poate')
                ->icon('heroicon-o-sparkles')->color('primary')
                ->url(\App\Filament\Pages\UndeENevoie::getUrl()),
        ];
    }
}
