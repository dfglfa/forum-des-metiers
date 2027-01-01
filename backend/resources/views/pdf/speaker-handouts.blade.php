<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #000; font-size: 9.5pt; line-height: 1.2; }
    .page + .page { page-break-before: always; }
    .front { padding: 17mm 17mm 10mm 23mm; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; text-align: left; }
    .head { margin-bottom: 5mm; }
    .head td { padding: 0; }
    .name, .topic, .wifi-title { font-size: 13pt; font-weight: bold; }
    .topic { margin-top: 6mm; }
    .head td.others { padding-top: 1mm; white-space: nowrap; }
    .wifi { width: 52mm; text-align: center; }
    .wifi img, .wifi-space { width: 28mm; height: 28mm; margin-top: 1mm; }
    .schedule { table-layout: fixed; margin-left: -3mm; }
    .schedule th, .schedule td { border: 0.8pt solid #000; padding: 0.45em 2mm; line-height: 1.1; word-wrap: break-word; }
    .students { height: 90mm; background-size: 100% 100%; background-repeat: no-repeat; }
    .student { margin-bottom: 0.4em; white-space: nowrap; }
    .absent { text-decoration: line-through; }
    .compact .schedule th { font-size: 8pt; }
    .notice { margin-top: 4mm; }
    .foot { margin-top: 8mm; page-break-inside: avoid; }
    .voucher { width: 90mm; height: 40mm; border: 0.8pt solid #000; text-align: center; }
    .voucher .big { font-size: 15pt; font-weight: bold; margin: 8mm 0 3mm 0; }
    /* Tighter spacing for crowded sessions. */
    .compact .topic { margin-top: 3mm; }
    .compact .head { margin-bottom: 3mm; }
    .compact .schedule th, .compact .schedule td { padding-top: 0.25em; padding-bottom: 0.25em; line-height: 1; }
    .compact .student { margin-bottom: 0.15em; }
    .compact .foot { margin-top: 4mm; }
    .compact .notice { margin-top: 2mm; }
    .compact .voucher { height: 32mm; }
    .compact .voucher .big { margin-top: 5mm; }
    .map { width: 210mm; height: 280mm; }
</style>
</head>
<body>
@foreach ($speakers as $s)
    <div class="page front {{ $s['compact'] ? 'compact' : '' }}">
        <div class="head">
            <table>
                <tr>
                    <td>
                        <div class="name">{{ $s['name'] }}</div>
                        <div class="topic">{{ $s['topic'] ?? 'Themengebiet noch offen' }}</div>
                        <div>{{ $s['room'] ?: 'Raum noch offen' }} (Raumplanung siehe Rückseite)</div>
                    </td>
                    <td class="wifi">
                        <div class="wifi-title">Wi-Fi</div>
                        @if ($s['wifiQr'])
                            <img src="{{ $s['wifiQr'] }}" alt="">
                        @else
                            <div class="wifi-space"></div>
                        @endif
                    </td>
                </tr>
                @if ($s['roomMates'])
                    <tr>
                        <td colspan="2" class="others" style="font-size: {{ $s['roomMatesSize'] }}pt">{{ $s['roomMates'] }}</td>
                    </tr>
                @endif
            </table>
        </div>

        @if ($slots)
            <table class="schedule">
                <tr>
                    @foreach ($slots as $i => $time)
                        <th>Session {{ $i + 1 }}<br>{{ $time }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($slots as $i => $time)
                        <td class="students" style="font-size: {{ $s['fontSize'] }}pt; @if (! $s['offered'][$i]) background-image: url('{{ $strike }}'); @endif">
                            @foreach ($s['students'][$i] as $n => $student)
                                <div class="student {{ $s['absent'][$i][$n] ? 'absent' : '' }}">{{ $student }}</div>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            </table>
        @endif
        <div class="notice">Die Schüler sollen bitte nach der letzten Session die Stühle auf die Tische stellen.</div>

        <table class="foot">
            <tr>
                <td>
                    @if ($receptionTime)<div style="padding-top: 3mm">{{ $receptionTime }}&nbsp; Apéro &amp; Ansprachen in der Aula</div>@endif
                </td>
                <td class="voucher">
                    <div class="big">Gutschein für<br>Kaffee/Tee &amp; Kuchen</div>
                    <div style="font-size: 8pt">{{ $eventTitle }} {{ $eventDate }}</div>
                </td>
            </tr>
        </table>
    </div>
    @if ($map)
        <div class="page"><img class="map" src="{{ $map }}" alt="Lageplan"></div>
    @endif
@endforeach
@if ($speakers->isEmpty())
    <div class="front">Noch keine Referent:innen mit Zeitfenster.</div>
@endif
</body>
</html>
