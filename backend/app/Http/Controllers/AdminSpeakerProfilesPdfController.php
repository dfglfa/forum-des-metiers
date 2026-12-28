<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AdminSpeakerProfilesPdfController extends Controller
{
    private const PICTURE_MAX_PX = 400;

    public function __invoke(): Response
    {
        // Rendering many pages with embedded pictures is heavy.
        set_time_limit(300);
        ini_set('memory_limit', '1G');

        // Only speakers who confirmed their attendance: they take part and have saved their session
        // with at least one time slot (is_participating alone defaults to true for everybody).
        $speakers = User::where('role', User::ROLE_CONSULTANT)
            ->where('is_participating', true)
            ->with(['consultantProfile', 'topics.tag'])
            ->orderBy('name')
            ->get()
            ->filter(fn (User $u) => ! empty($u->topics->first()?->selected_slots))
            // Texts and photo may only be displayed with the speaker's poster consent.
            ->filter(fn (User $u) => (bool) $u->consultantProfile?->consent_poster)
            ->map(function (User $u) {
                $p = $u->consultantProfile;
                $topic = $u->topics->first();

                $sections = array_values(array_filter([
                    $p?->about_me ? ['Über mich', $p->about_me, null] : null,
                    $p?->career_path ? ['Laufbahn nach der Schule', $p->career_path, null] : null,
                    $p?->current_situation ? ['Aktuelle Situation', $p->current_situation, null] : null,
                    $p?->why_this_career ? ['Warum diese Laufbahn', $p->why_this_career, null] : null,
                ]));

                return [
                    // Shown above the name. The topic title falls back to the speaker's name when none
                    // was entered, so the tag is the topic in that case.
                    'topic' => $topic?->tag?->name
                        ?? ($topic && $topic->title !== $u->name && filled($topic->title) ? $topic->title : null),
                    'sortName' => trim(($p?->last_name ?? $u->last_name).' '.($p?->first_name ?? $u->first_name)) ?: $u->name,
                    'name' => trim(($p?->first_name ?? $u->first_name).' '.($p?->last_name ?? $u->last_name)) ?: $u->name,
                    'profile' => $p,
                    'sections' => $sections,
                    'truncated' => false,
                    'scale' => 1.0,
                    'picture' => $this->imageDataUri($p?->profile_picture_path, self::PICTURE_MAX_PX, true),
                ];
            })
            // Grouped by topic (alphabetical, speakers without topic last), then by last name.
            ->sort(fn (array $a, array $b) => [$a['topic'] === null, $this->sortKey($a['topic']), $this->sortKey($a['sortName'])]
                <=> [$b['topic'] === null, $this->sortKey($b['topic']), $this->sortKey($b['sortName'])])
            ->values()
            ->map(fn (array $speaker) => $this->fitToOnePage($speaker));

        $html = view('pdf.speaker-profiles', ['speakers' => $speakers] + $this->eventHeader())->render();

        $dompdf = $this->render($html);

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="referenten-profile-'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    /** Logo and title shown in the bottom right corner of every page (same view data for measuring and final render). */
    private function eventHeader(): array
    {
        static $header = null;
        if ($header) {
            return $header;
        }

        $title = AppSetting::get('event_title_de', 'Forum der Berufe');

        return $header = [
            'eventTitle' => $title,
            'eventLogo' => $this->imageDataUri(AppSetting::get('event_logo_path'), 150, false),
        ];
    }

    /** Case-insensitive sort key that files umlauts and accents next to their base letters (no intl needed). */
    private function sortKey(?string $text): string
    {
        return strtr(mb_strtolower($text ?? ''), [
            'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss', 'à' => 'a', 'â' => 'a', 'á' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o',
            'ù' => 'u', 'û' => 'u', 'ç' => 'c',
        ]);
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

    private function pageCount(array $speaker): int
    {
        $html = view('pdf.speaker-profiles', ['speakers' => collect([$speaker])] + $this->eventHeader())->render();

        return $this->render($html)->getCanvas()->get_page_count();
    }

    /** Font scales tried in order before any text is shortened. */
    private const SCALES = [1.0, 0.92, 0.85, 0.78, 0.72];

    /** Shrinks the font first, then shortens the texts (largest budget that still fits) to fit one page. */
    private function fitToOnePage(array $speaker): array
    {
        foreach (self::SCALES as $scale) {
            $candidate = ['scale' => $scale] + $speaker;
            if ($this->pageCount($candidate) <= 1) {
                return $candidate;
            }
        }

        $speaker['scale'] = self::SCALES[array_key_last(self::SCALES)];
        $total = array_sum(array_map(fn ($s) => mb_strlen($s[1]), $speaker['sections']));
        $lo = 0;
        $hi = $total;
        $best = $this->truncateSections($speaker, 0);
        while ($hi - $lo > 40) {
            $mid = intdiv($lo + $hi, 2);
            $candidate = $this->truncateSections($speaker, $mid);
            if ($this->pageCount($candidate) <= 1) {
                $best = $candidate;
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }

        return $best;
    }

    private function truncateSections(array $speaker, int $budget): array
    {
        $sections = [];
        foreach ($speaker['sections'] as [$heading, $text, $tag]) {
            $len = mb_strlen($text);
            if ($len <= $budget) {
                $sections[] = [$heading, $text, $tag];
                $budget -= $len;
                continue;
            }
            if ($budget > 0) {
                $cut = mb_substr($text, 0, $budget);
                $cut = preg_replace('/\s+\S*$/u', '', $cut) ?: $cut;
                $sections[] = [$heading, rtrim($cut, " \t\n,.;:").'…', $tag];
            }
            break;
        }

        return ['sections' => $sections, 'truncated' => true] + $speaker;
    }

    /** Downscaled JPEG/PNG as data URI, so the PDF stays small and dompdf needs no file access. */
    private function imageDataUri(?string $path, int $maxPx, bool $square): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $data = Storage::disk('public')->get($path);
        $img = @imagecreatefromstring($data);
        if (! $img) {
            return null;
        }
        $img = $this->applyExifOrientation($img, $data);

        $w = imagesx($img);
        $h = imagesy($img);
        if ($square) {
            // Centre crop so the circular mask doesn't distort the picture.
            $side = min($w, $h);
            [$sx, $sy, $sw, $sh] = [intdiv($w - $side, 2), intdiv($h - $side, 2), $side, $side];
            $dw = $dh = min($side, $maxPx);
        } else {
            [$sx, $sy, $sw, $sh] = [0, 0, $w, $h];
            $scale = min(1, $maxPx / $h);
            [$dw, $dh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
        }

        $out = imagecreatetruecolor($dw, $dh);
        if ($square) {
            imagecopyresampled($out, $img, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);
            ob_start();
            imagejpeg($out, null, 85);

            return 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
        }

        // Logos may be transparent: keep alpha, so PNG.
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $img, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);
        ob_start();
        imagepng($out);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    /**
     * Phone cameras often store pixels sideways plus an EXIF orientation tag. Browsers honour the tag,
     * GD ignores it (and drops it when re-encoding), so the pixels have to be turned here.
     */
    private function applyExifOrientation(\GdImage $img, string $data): \GdImage
    {
        if (! str_starts_with($data, "\xFF\xD8") || ! function_exists('exif_read_data')) {
            return $img;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($data));
        $orientation = (int) ($exif['Orientation'] ?? 1);

        // imagerotate() turns counter-clockwise.
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };
        if ($angle) {
            $img = imagerotate($img, $angle, 0);
        }
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }

        return $img;
    }
}
