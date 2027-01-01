<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\SlotOption;
use App\Models\StudentAssignment;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Printable handouts after referentenTemplate.pdf: per speaker one page with room, co-speakers,
 * students per session and coffee voucher, followed by the site map for the back side.
 */
class AdminSpeakerHandoutsPdfController extends Controller
{
    /** Layouts, tried in order until the front page fits: [largest student font size in pt, tight spacing]. */
    private const LAYOUTS = [[8.5, false], [8.5, true], [7, true], [6, true], [5, true]];

    /** Text width of a session column: the 170 mm table is shared by the slots, minus 2 mm padding per side. */
    private const TABLE_WIDTH_MM = 170;
    private const CELL_PADDING_MM = 4;

    public function __invoke(): Response
    {
        // Rendering many pages is heavy.
        set_time_limit(300);
        ini_set('memory_limit', '1G');

        $data = $this->data();
        $data['speakers'] = $data['speakers']->map(fn (array $speaker) => $this->fitToOnePage($speaker, $data));

        return response($this->render(view('pdf.speaker-handouts', $data)->render())->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="referenten-handouts-'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    /** Everything the view needs; public so the content can be tested without parsing a PDF. */
    public function data(): array
    {
        $slots = SlotOption::where('kind', SlotOption::KIND_PRESENTATION)->orderBy('start_time')->get();
        $reception = SlotOption::where('kind', SlotOption::KIND_RECEPTION)->orderBy('start_time')->first();

        // Only speakers who take part and are there in at least one presentation slot.
        $slotIds = $slots->map(fn (SlotOption $slot) => "in_person_{$slot->id}")->all();
        $confirmed = User::where('role', User::ROLE_CONSULTANT)
            ->where('is_participating', true)
            ->with(['consultantProfile', 'topics.tag'])
            ->get()
            ->filter(fn (User $u) => array_intersect($slotIds, $u->topics->first()?->selected_slots ?? []) !== [])
            ->sortBy(fn (User $u) => $this->sortKey($u->consultantProfile?->last_name ?? $u->last_name, $u->name))
            ->values();

        $assignments = StudentAssignment::with('student')->get()
            ->sortBy(fn (StudentAssignment $a) => $this->sortKey($a->student->last_name, $a->student->first_name ?: $a->student->name))
            ->groupBy(fn (StudentAssignment $a) => "{$a->tag_id}-{$a->slot_option_id}");

        $fontMetrics = (new Dompdf())->getFontMetrics();
        $font = $fontMetrics->getFont('DejaVu Sans');
        $columnPt = (self::TABLE_WIDTH_MM / max(1, $slots->count()) - self::CELL_PADDING_MM) * 72 / 25.4;

        $speakers = $confirmed->map(function (User $u) use ($confirmed, $slots, $assignments, $fontMetrics, $font, $columnPt) {
            $topic = $u->topics->first();
            $tag = $topic->tag;

            // One list per presentation slot; empty where the speaker is not there.
            $attending = $slots->map(function (SlotOption $slot) use ($tag, $topic, $assignments) {
                if (! $tag || ! in_array("in_person_{$slot->id}", $topic->selected_slots, true)) {
                    return [];
                }

                return $assignments->get("{$tag->id}-{$slot->id}", collect())->values()->all();
            });

            $students = $attending->map(fn (array $list) => array_map(
                fn (StudentAssignment $a) => $this->fullName($a->student)
                    .($a->student->class ? " ({$a->student->class})" : ''),
                $list,
            ))->all();
            // Same shape as "students": true where the name is to be struck through.
            $absent = $attending->map(fn (array $list) => array_map(
                fn (StudentAssignment $a) => ! $a->student->is_participating,
                $list,
            ))->all();

            // The largest font size at which the longest entry still fits on one line.
            $widestAt10pt = collect($students)->flatten()
                ->map(fn (string $line) => $fontMetrics->getTextWidth($line, $font, 10))
                ->max();
            $fitSize = $widestAt10pt ? floor($columnPt / $widestAt10pt * 10 * 9.8) / 10 : self::LAYOUTS[0][0];

            $others = $tag === null ? '' : $confirmed
                ->filter(fn (User $o) => $o->id !== $u->id && $o->topics->first()->tag_id === $tag->id)
                ->map(function (User $o) {
                    $year = $o->consultantProfile?->graduation_year;

                    return $this->fullName($o).($year ? " (Abi {$year})" : '');
                })
                ->implode(', ');
            $roomMates = $others === '' ? null : "zusammen im Raum mit {$others}";

            // Stays on one line across the whole page width, however many speakers share the room.
            $roomMatesSize = $roomMates === null ? 9.5 : min(9.5, floor(
                self::TABLE_WIDTH_MM * 72 / 25.4 / $fontMetrics->getTextWidth($roomMates, $font, 10) * 10 * 9.8
            ) / 10);

            return [
                'name' => $this->fullName($u),
                'topic' => $tag?->name,
                'room' => $tag?->room,
                // Later: data URI of the speaker's Wi-Fi QR code. The space stays empty until then.
                'wifiQr' => null,
                'roomMates' => $roomMates,
                'roomMatesSize' => $roomMatesSize,
                'students' => $students,
                'absent' => $absent,
                // Per presentation slot, whether the speaker offers it at all.
                'offered' => $slots->map(fn (SlotOption $slot) => in_array("in_person_{$slot->id}", $topic->selected_slots, true))->all(),
                'fitSize' => $fitSize,
                'fontSize' => min($fitSize, self::LAYOUTS[0][0]),
                'compact' => self::LAYOUTS[0][1],
            ];
        });

        $date = AppSetting::get('event_datetime');

        return [
            'speakers' => $speakers,
            'slots' => $slots->map(fn (SlotOption $s) => str_replace(':', 'h', $s->start_time).' - '.str_replace(':', 'h', $s->end_time))->all(),
            'receptionTime' => $reception?->start_time,
            'eventTitle' => AppSetting::get('event_title_de', 'Forum der Berufe'),
            'eventDate' => $date ? Carbon::parse($date)->locale('de')->translatedFormat('j. F Y') : null,
            'strike' => $this->strikeImage(),
            'map' => 'data:image/jpeg;base64,'.base64_encode(file_get_contents(resource_path('pdf/handout-map.jpg'))),
        ];
    }

    /** A diagonal line (bottom left to top right) that is stretched over a session cell. */
    private function strikeImage(): string
    {
        $image = imagecreatetruecolor(400, 900);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagesetthickness($image, 4);
        imageline($image, 0, 899, 399, 0, imagecolorallocate($image, 0, 0, 0));
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    private function fullName(User $user): string
    {
        $profile = $user->isConsultant() ? $user->consultantProfile : null;

        return trim(($profile?->first_name ?: $user->first_name).' '.($profile?->last_name ?: $user->last_name))
            ?: $user->name;
    }

    private function sortKey(?string $last, ?string $first): string
    {
        return Str::lower(Str::ascii("{$last} {$first}"));
    }

    /** Shrinks the student table until the speaker's front page is really one page. */
    private function fitToOnePage(array $speaker, array $data): array
    {
        foreach (self::LAYOUTS as [$fontSize, $compact]) {
            $speaker = ['fontSize' => min($speaker['fitSize'], $fontSize), 'compact' => $compact] + $speaker;
            $html = view('pdf.speaker-handouts', ['speakers' => new Collection([$speaker]), 'map' => null] + $data)->render();

            if ($this->render($html)->getCanvas()->get_page_count() <= 1) {
                break;
            }
        }

        return $speaker;
    }

    private function render(string $html): Dompdf
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return $dompdf;
    }
}
