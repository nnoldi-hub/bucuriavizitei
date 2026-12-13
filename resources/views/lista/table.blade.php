{{-- Tabelul listei. $l = PublisherList::build(), $preview = în admin (limitat la 60 rânduri/secțiune) --}}
@php
    $th = 'text-align:left;padding:6px 8px;border-bottom:2px solid rgba(127,127,127,.45);font-size:12px;white-space:nowrap';
    $td = 'padding:5px 8px;border-bottom:1px solid rgba(127,127,127,.2);font-size:13px;vertical-align:top';
    $limit = ($preview ?? false) ? 60 : PHP_INT_MAX;
@endphp
@foreach ($l['sections'] as $si => $section)
    <div class="sectiune" style="{{ $si > 0 ? 'margin-top:22px' : '' }}">
        @if ($section['title'])
            <div style="font-weight:700;font-size:16px;margin:0 0 6px">{{ $section['title'] }} <span style="opacity:.6;font-weight:500">({{ count($section['rows']) }})</span></div>
        @endif
        <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse">
            <thead><tr>
                @if ($l['options']['numbered'])<th style="{{ $th }};width:36px">Nr.</th>@endif
                @foreach ($l['headers'] as $key => $label)
                    <th style="{{ $th }}{{ $key === 'gol' ? ';min-width:140px' : '' }}">{{ $key === 'gol' ? '' : $label }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @foreach (array_slice($section['rows'], 0, $limit) as $i => $row)
                <tr>
                    @if ($l['options']['numbered'])<td style="{{ $td }};opacity:.6">{{ $i + 1 }}</td>@endif
                    @foreach ($row as $key => $value)
                        <td style="{{ $td }}{{ $key === 'nume' ? ';font-weight:600' : '' }}">{{ $value }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @if (count($section['rows']) > $limit)
            <div style="font-size:13px;opacity:.6;margin-top:4px">… încă {{ count($section['rows']) - $limit }} (apar toate la tipărire / Excel)</div>
        @endif
    </div>
@endforeach
@if ($l['count'] === 0)
    <div style="opacity:.7">Nicio persoană nu se potrivește cu filtrele alese.</div>
@endif
