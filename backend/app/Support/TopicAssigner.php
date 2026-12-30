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
 */
class TopicAssigner
{
    /** @var array<int, array<int, int>> Free seats as [tag id => [slot id => seats]]. */
    private array $seats = [];

    /**
     * @param array<int, int[]> $preferences [student id => tag ids, most preferred first]
     * @param array<int, array<int, int>> $seats [tag id => [slot id => capacity]]
     * @return array<int, array<int, int>> [student id => [tag id => slot id]]
     */
    public function assign(array $preferences, array $seats, int $topicsPerStudent): array
    {
        $this->seats = $seats;
        $assigned = array_fill_keys(array_keys($preferences), []);
        $candidates = [];

        // Entries are [number of topics, place in line, student id]. The place in line is drawn once
        // and then only grows, so students with equally many topics are served first come, first served.
        $queue = new SplMinHeap();
        $place = 0;
        $ids = array_keys($preferences);
        shuffle($ids);
        foreach ($ids as $id) {
            $queue->insert([0, $place++, $id]);

            $others = array_diff(array_keys($seats), $preferences[$id]);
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
     * Adds a topic to a student's schedule. The student's other topics may move to another slot to
     * make room for it.
     *
     * @param array<int, int> $schedule [tag id => slot id]
     * @return array<int, int>|null The new schedule, or null if the topic cannot be fitted in.
     */
    private function book(array $schedule, int $tagId): ?array
    {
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
     * handful of each). Emptier sessions are tried first, which spreads students over the slots.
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
        $free = array_filter($this->seats[$tag] ?? [], fn (int $seats, int $slot) => $seats > 0 && ! isset($taken[$slot]), ARRAY_FILTER_USE_BOTH);
        arsort($free);

        foreach (array_keys($free) as $slot) {
            $rest = $this->place($tags, $taken + [$slot => true]);
            if ($rest !== null) {
                return [$tag => $slot] + $rest;
            }
        }

        return null;
    }
}
