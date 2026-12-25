<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 18mm 18mm; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #222; }
    /* Break before every page but the first (the trailing footer element must not cause an empty page). */
    .page + .page { page-break-before: always; }
    /* Fixed-height header: the picture never reaches into the sections (and their divider lines). */
    /* Fixed = repeated on every page, bottom right corner. Kept small and grey so it stays in the background. */
    .event { position: fixed; bottom: -8mm; right: -8mm; height: 7mm; font-size: 8pt; font-weight: bold; color: #888; text-align: right; }
    .event img { height: 7mm; vertical-align: middle; margin-right: 5pt; }
    .header { height: 38mm; }
    .picture { float: right; width: 42mm; height: 42mm; margin: -10mm -10mm 0 12pt; border-radius: 50%; background-size: cover; background-position: center; }
    .topic { font-size: 10pt; font-weight: bold; margin: 0; line-height: 1.25; color: #2e8b3d; }
    .topic.second { color: #1f5fa8; margin-bottom: 3pt; }
    h1 { font-size: 22pt; margin: 0 0 4pt 0; }
    .year { font-size: 16pt; color: #555; margin: 0; }
    h2 { margin: 1.4em 0 0.3em 0; color: #444; border-bottom: 1px solid #ccc; padding-bottom: 2pt; }
    p { margin: 0; white-space: pre-line; line-height: 1.4; }
    .tag { color: #666; margin-bottom: 3pt; }
    .note { margin-top: 14pt; color: #666; font-style: italic; }
</style>
</head>
<body>
@foreach ($speakers as $s)
    @php($fs = round(10 * $s['scale'], 2))
    <div class="page">
        <div class="header">
            @if ($s['picture'])
                <div class="picture" style="background-image: url('{{ $s['picture'] }}')"></div>
            @endif
            @if ($s['topic'])
                @php($parts = array_map('trim', explode('/', $s['topic'], 2)))
                <div class="topic">{{ $parts[0] }}</div>
                @if (($parts[1] ?? '') !== '') <div class="topic second">{{ $parts[1] }}</div> @endif
            @endif
            <h1>{{ $s['name'] }}</h1>
            @if ($s['profile']?->graduation_year)
                <div class="year">Abi {{ $s['profile']->graduation_year }}</div>
            @endif
        </div>

        <div style="font-size: {{ $fs }}pt">
        @foreach ($s['sections'] as [$heading, $text, $tag])
            <h2 style="font-size: {{ round($fs * 1.1, 2) }}pt">{{ $heading }}</h2>
            <p>{{ $text }}</p>
        @endforeach

        @if ($s['truncated']) <div class="note">… vollständiger Text online verfügbar</div> @endif
        </div>
    </div>
@endforeach
<div class="event">
    @if ($eventLogo)<img src="{{ $eventLogo }}" alt="">@endif<span style="vertical-align: middle">{{ $eventTitle }}</span>
</div>
</body>
</html>
