<?php

namespace App\Support;

use SplMinHeap;

/**
 * Distributes students over the topics (tags). A topic is held once per presentation slot in which
 * it has a speaker, each time with limited seats, and a student can only attend one talk per slot.
 *
 * Students wait in a priority queue ordered by the number of topics they already have, so everybody
 * gets their n-th topic before anybody gets their (n+1)-th. The student at the head gets the next
 * topic on their list; if that one has no seat left, they stay at the head and try the one after it:
 * first their own choices by priority, then all other topics in random order.
 *
 * Within a topic the student goes to the session with the fewest students per speaker, so sessions
 * with more speakers get more students.
 *
 * Students taking part voluntarily only ever get topics they chose, so they may end up with fewer
 * than the others, or with none.
 */
class TopicAssigner
{
    /** @var array<int, array<int, int>> Free seats as [tag id => [slot id => seats]]. */
    private array $seats = [];

    /** @var array<int, array<int, int>> [tag id => [slot id => seats]] before anyone was booked. */
    private array $capacity = [];

    /** @var array<int, array<int, int>> [tag id => [slot id => number of speakers]] */
    private array $speakers = [];

    /**
     * @param array<int, int[]> $preferences [student id => tag ids, most preferred first]
     * @param array<int, array<int, int>> $seats [tag id => [slot id => capacity]]
     * @param array<int, array<int, int>> $speakers [tag id => [slot id => number of speakers]];
     *        a session not listed counts as having one.
     * @param int[] $voluntary Ids of the students who get no topics beyond their own choices.
     * @return array<int, array<int, int>> [student id => [tag id => slot id]]
     */
    public function assign(array $preferences, array $seats, int $topicsPerStudent, array $speakers = [], array $voluntary = []): array
    {
        $this->seats = $this->capacity = $seats;
        $this->speakers = $speakers;
        $assigned = array_fill_keys(array_keys($preferences), []);
        $candidates = [];

        // Entries are [number of topics, place in line, student id]. The place in line is drawn once
        // and then only grows, so students with equally many topics are served first come, first served.
        $queue = new SplMinHeap();
        $place = 0;
        $ids = array_keys($preferences);
        shuffle($ids);
        $voluntary = array_flip($voluntary);
        foreach ($ids as $id) {
            $queue->insert([0, $place++, $id]);

            $others = isset($voluntary[$id]) ? [] : array_diff(array_keys($seats), $preferences[$id]);
            shuffle($others);
            $candidates[$id] = array_merge($preferences[$id], $others);
        }

        while ($topicsPerStudent > 0 && ! $queue->isEmpty()) {
            [$count, , $id] = $queue->extract();

            // A topic that does not fit now never will (seats only get fewer), so it is dropped.
            while ($candidates[$id] !== []) {
                $schedule = $this->book($assigned[$id], array_shift($candidates[$id]));
                if ($schedule === null) {
                    continue;
                }

                $assigned[$id] = $schedule;
                if ($count + 1 < $topicsPerStudent) {
                    $queue->insert([$count + 1, $place++, $id]);
                }
                break;
            }
        }

        return $assigned;
    }

    /**
     * Adds a topic to a student's schedule, in the best slot the student still has free. Only if
     * there is none with a free seat, the student's other topics move to make room.
     *
     * @param array<int, int> $schedule [tag id => slot id]
     * @return array<int, int>|null The new schedule, or null if the topic cannot be fitted in.
     */
    private function book(array $schedule, int $tagId): ?array
    {
        $direct = $this->slotsFor($tagId, array_fill_keys($schedule, true));
        if ($direct !== []) {
            $this->seats[$tagId][$direct[0]]--;

            return $schedule + [$tagId => $direct[0]];
        }

        foreach ($schedule as $tag => $slot) {
            $this->seats[$tag][$slot]++;
        }

        $new = $this->place([...array_keys($schedule), $tagId], []);

        foreach ($new ?? $schedule as $tag => $slot) {
            $this->seats[$tag][$slot]--;
        }

        return $new;
    }

    /**
     * Finds a different slot with a free seat for each of the tags (backtracking; there are only a
     * handful of each).
     *
     * @param int[] $tags
     * @param array<int, true> $taken Slots already used by this student.
     * @return array<int, int>|null
     */
    private function place(array $tags, array $taken): ?array
    {
        if ($tags === []) {
            return [];
        }

        $tag = array_shift($tags);
        foreach ($this->slotsFor($tag, $taken) as $slot) {
            $rest = $this->place($tags, $taken + [$slot => true]);
            if ($rest !== null) {
                return [$tag => $slot] + $rest;
            }
        }

        return null;
    }

    /**
     * The topic's slots that have a free seat and are not taken, best first: fewest students per
     * speaker, then most speakers.
     *
     * @param array<int, true> $taken
     * @return int[]
     */
    private function slotsFor(int $tag, array $taken): array
    {
        $slots = array_keys(array_filter(
            $this->seats[$tag] ?? [],
            fn (int $seats, int $slot) => $seats > 0 && ! isset($taken[$slot]),
            ARRAY_FILTER_USE_BOTH,
        ));

        $students = fn (int $slot) => $this->capacity[$tag][$slot] - $this->seats[$tag][$slot];
        $speakers = fn (int $slot) => $this->speakers[$tag][$slot] ?? 1;

        // students(a)/speakers(a) <=> students(b)/speakers(b), without fractions.
        usort($slots, fn (int $a, int $b) => ($students($a) * $speakers($b) <=> $students($b) * $speakers($a))
            ?: $speakers($b) <=> $speakers($a));

        return $slots;
    }
}
