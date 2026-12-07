{{-- Mesaje WhatsApp: câte unul pe grupă. $items = [['group'=>VisitGroup,'visits'=>Collection,'text'=>string,'links'=>[...]], ...] --}}
<div style="display:flex;flex-direction:column;gap:20px">
    @forelse ($items as $i => $item)
        <div style="border:1px solid rgba(127,127,127,.25);border-radius:12px;padding:16px">
            <div style="margin-bottom:8px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px">
                <div>
                    <div class="font-semibold">{{ $item['group']->name }}</div>
                    <div class="text-sm text-gray-500">{{ $item['group']->membersLabel() }} · {{ $item['visits']->count() }} {{ $item['visits']->count() === 1 ? 'vizită' : 'vizite' }}</div>
                </div>
                @if ($item['visits']->every(fn ($v) => $v->whatsapp_sent_at))
                    <span style="background:#dcfce7;color:#166534;padding:2px 10px;border-radius:99px;font-size:12px;font-weight:600">✓ trimis</span>
                @endif
            </div>

            <textarea id="wa-msg-{{ $i }}" readonly rows="8"
                style="width:100%;font-size:13px;border:1px solid rgba(127,127,127,.35);border-radius:8px;padding:8px;background:transparent;color:inherit">{{ $item['text'] }}</textarea>

            <div style="margin-top:12px;display:flex;flex-wrap:wrap;gap:8px">
                @foreach ($item['links'] as $link)
                    @if ($link['url'])
                        <a href="{{ $link['url'] }}" target="_blank"
                           style="background:#25D366;color:#fff;padding:8px 12px;border-radius:8px;font-weight:600;font-size:14px;display:inline-flex;align-items:center;text-decoration:none">
                            WhatsApp → {{ $link['name'] }}
                        </a>
                    @else
                        <span style="padding:8px 12px;border-radius:8px;font-size:14px;opacity:.6;border:1px dashed rgba(127,127,127,.4)">
                            {{ $link['name'] }}: fără telefon
                        </span>
                    @endif
                @endforeach

                <button type="button"
                    x-data="{ ok: false }"
                    x-on:click="
                        const t = document.getElementById('wa-msg-{{ $i }}');
                        t.select(); t.setSelectionRange(0, 99999);
                        (navigator.clipboard && window.isSecureContext ? navigator.clipboard.writeText(t.value) : Promise.resolve(document.execCommand('copy')));
                        ok = true; setTimeout(() => ok = false, 2000)"
                    style="border:1px solid rgba(127,127,127,.4);padding:8px 12px;border-radius:8px;font-weight:600;font-size:14px">
                    <span x-show="!ok">Copiază mesajul</span>
                    <span x-show="ok" x-cloak>✓ Copiat</span>
                </button>
            </div>
        </div>
    @empty
        <p class="text-sm text-gray-500">Nu există vizite programate cu echipă în această campanie. Generează mai întâi vizitele.</p>
    @endforelse
</div>
