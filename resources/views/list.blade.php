{{-- v-pre: what stands in the content is shown as it is and never read as a template --}}
<div v-pre style="display:grid;gap:12px">
    @foreach (['content' => ['Your content', 'What a visitor would trip over.'], 'server' => ['This server', 'Settings differ per machine, so read this part again on the one that goes live.']] as $part => [$head, $line])
    <div style="margin-top:{{ $loop->first ? 0 : 20 }}px"><h2 style="font-size:16px;font-weight:600">{{ $head }}</h2><p style="opacity:.7">{{ $line }}</p></div>
    @php($open = collect($found)->where('part', $part)->where('level', '!=', 'ok'))
    @if ($open->isEmpty())<p>Nothing to mend.</p>@endif
    @foreach ($open as $f)
        <div style="display:flex;gap:16px;padding:16px;border:1px solid rgba(128,128,128,.25);border-radius:10px">
            <div style="flex:0 0 56px;font-weight:600;color:{{ $f['level'] === 'mend' ? '#c81e1e' : '#a16207' }}">{{ $f['level'] === 'mend' ? 'Mend' : 'Look' }}</div>
            <div style="min-width:0;overflow-wrap:anywhere">
                <strong>{{ $f['check'] }}</strong>: {{ $f['found'] }}.
                @if ($f['where'])
                    <ul style="margin-top:8px;display:grid;gap:4px">
                        @foreach ($f['where'] as $w)
                            <li>@if ($w['url'])<a href="{{ $w['url'] }}" style="text-decoration:underline">{{ $w['title'] }}</a>@else{{ $w['title'] }}@endif @if ($w['note'] !== '')<span style="opacity:.7">{{ $w['note'] }}</span>@endif</li>
                        @endforeach
                        @if ($f['more'])<li style="opacity:.7">and {{ $f['more'] }} more</li>@endif
                    </ul>
                @endif
                @if ($f['mend'] !== '')<div style="margin-top:6px;opacity:.7"><code>{{ $f['mend'] }}</code></div>@endif
            </div>
        </div>
    @endforeach
    @endforeach
    @php($ok = collect($found)->where('level', 'ok')->pluck('check'))
    @if ($ok->isNotEmpty())<p style="opacity:.7">Fine: {{ $ok->implode(', ') }}.</p>@endif
</div>
