<x-filament-panels::page>
    {{ $this->form }}

    <x-filament::section>
        <x-slot name="heading">Previzualizare · {{ $this->result['count'] }} persoane</x-slot>
        <x-slot name="description">Butoanele de sus scot exact această listă: tipărire / PDF, Excel sau CSV.</x-slot>
        <div wire:loading.delay style="opacity:.6;font-size:14px">Se actualizează…</div>
        @include('lista.table', ['l' => $this->result, 'preview' => true])
    </x-filament::section>
</x-filament-panels::page>
