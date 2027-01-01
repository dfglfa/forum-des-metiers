<?php

namespace App\Http\Controllers;

use App\Models\SlotOption;
use App\Models\StudentAssignment;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Printable timetable of all students: per class, with each student's topic and room in every presentation slot. */
class AdminStudentSchedulePdfController extends Controller
{
    public function __invoke(): Response
    {
        // Hundreds of table rows are heavy to lay out.
        set_time_limit(300);
        ini_set('memory_limit', '1G');

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->loadHtml(view('pdf.student-schedule', $this->data())->render(), 'UTF-8');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="schueler-zeitplan-'.now()->format('Y-m-d').'.pdf"',
        ]);
    }

    /** Everything the view needs; public so the content can be tested without parsing a PDF. */
    public function data(): array
    {
        $slots = SlotOption::where('kind', SlotOption::KIND_PRESENTATION)->orderBy('start_time')->get();

        $classes = User::where('role', User::ROLE_STUDENT)
            ->with('assignments.tag')
            ->get()
            ->sortBy(fn (User $s) => Str::lower(Str::ascii(($s->last_name ?: $s->name)." {$s->first_name}")))
            ->groupBy(fn (User $s) => (string) $s->class)
            ->sortKeys(SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn ($students, $class) => $students->map(fn (User $s) => [
                'class' => (string) $class,
                // Accounts that only have a combined name.
                'last_name' => $s->last_name ?: $s->name,
                'first_name' => (string) $s->first_name,
                'absent' => ! $s->is_participating,
                // One entry per slot, null where the student has nothing.
                'sessions' => $slots->map(function (SlotOption $slot) use ($s) {
                    $tag = $s->assignments->first(fn (StudentAssignment $a) => $a->slot_option_id === $slot->id)?->tag;

                    return $tag ? ['topic' => $tag->name, 'room' => $tag->room] : null;
                })->all(),
            ])->values()->all())
            ->values()
            ->all();

        return [
            'classes' => $classes,
            'slots' => $slots->map(fn (SlotOption $s) => "{$s->start_time} - {$s->end_time}")->all(),
        ];
    }
}
