<x-filament-panels::page>
    <x-filament::section>
        <div style="font-size:14px;line-height:1.6">
            <b>De ce:</b> bătrânii se interesează cu iubire de fiecare familie și comunică regulat cu ea – prin vizite,
            dar și prin discuții la întruniri sau în lucrarea de predicare – ca în congregație să crească un spirit iubitor, de familie.
            <br><span style="opacity:.75">🔒 Vizibil doar bătrânilor. Se notează doar <b>data și ocazia</b> contactului – niciodată conținutul.
            Roșu = fără contact notat de peste {{ config('vizite.shepherding_months', 12) }} luni.</span>
        </div>
    </x-filament::section>
    {{ $this->table }}
</x-filament-panels::page>
