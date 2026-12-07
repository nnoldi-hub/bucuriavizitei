<x-filament-panels::page>
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <span style="font-weight:600">Luna:</span>
        <div style="min-width:220px">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="month">
                    @foreach (\App\Services\MonthlyReport::monthOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
        @if (\App\Support\Access::isLimited())
            <div style="min-width:200px">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="scope">
                        <option value="mine">Grupa mea</option>
                        <option value="all">Toată congregația</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        @endif
        <span style="font-size:13px;opacity:.7">Pentru PDF: „Tipărește / PDF” → în fereastra de tipărire alege „Salvează ca PDF”.</span>
    </div>

    <x-filament::section>
        <div wire:loading.delay style="opacity:.6;font-size:14px">Se calculează…</div>
        @include('raport.body', ['r' => $this->report])
    </x-filament::section>
</x-filament-panels::page>
