<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 12mm 10mm; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #000; font-size: 7.5pt; line-height: 0.95; }
    h1 { font-size: 13pt; margin: 0 0 4mm 0; }
    table { border-collapse: collapse; table-layout: fixed; width: 100%; margin-bottom: 5mm; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    th, td { border: 0.6pt solid #000; padding: 0.5mm 1.5mm 0.8mm 1.5mm; text-align: left; vertical-align: top; word-wrap: break-word; }
    th { background: #eee; }
    .room { font-weight: bold; }
    .absent td { text-decoration: line-through; color: #777; }
    .absent div { text-decoration: line-through; }
</style>
</head>
<body>
<h1>Zeitplan der Schüler</h1>
@foreach ($classes as $students)
    <table>
        <thead>
            <tr>
                <th style="width: 7%">Klasse</th>
                <th style="width: 12%">Nachname</th>
                <th style="width: 11%">Vorname</th>
                @foreach ($slots as $time)
                    <th style="width: {{ 70 / count($slots) }}%">{{ $time }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $s)
                <tr class="{{ $s['absent'] ? 'absent' : '' }}">
                    <td>{{ $s['class'] }}</td>
                    <td>{{ $s['last_name'] }}</td>
                    <td>{{ $s['first_name'] }}</td>
                    @foreach ($s['sessions'] as $session)
                        <td>
                            @if ($session)
                                <div>{{ $session['topic'] }}</div>
                                @if ($session['room'])<div class="room">{{ $session['room'] }}</div>@endif
                            @else
                                —
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach
@if (! $classes)
    <p>Noch keine Schüler.</p>
@endif
</body>
</html>
