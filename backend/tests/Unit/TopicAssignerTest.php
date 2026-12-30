<?php

namespace Tests\Unit;

use App\Support\TopicAssigner;
use PHPUnit\Framework\TestCase;

class TopicAssignerTest extends TestCase
{
    /** Each of the tags is held in slots 1-4. */
    private function seats(array $tags, int $capacity): array
    {
        return array_fill_keys($tags, array_fill_keys([1, 2, 3, 4], $capacity));
    }

    public function test_students_get_their_top_four_in_four_different_slots(): void
    {
        $result = (new TopicAssigner())->assign([7 => [1, 2, 3, 4, 5, 6]], $this->seats(range(1, 6), 30), 4);

        $this->assertEqualsCanonicalizing([1, 2, 3, 4], array_keys($result[7]));
        $this->assertEqualsCanonicalizing([1, 2, 3, 4], array_values($result[7]));
    }

    public function test_a_full_topic_is_replaced_by_the_fifth_then_sixth_then_a_random_one(): void
    {
        $seats = $this->seats(range(1, 7), 30);
        foreach ([1, 2, 5] as $full) {
            $seats[$full] = array_fill_keys([1, 2, 3, 4], 0);
        }

        $result = (new TopicAssigner())->assign([7 => [1, 2, 3, 4, 5, 6]], $seats, 4);

        // 1, 2 and 5 are full: 3, 4 and 6 are left of the choices, and only 7 remains for the rest.
        $this->assertEqualsCanonicalizing([3, 4, 6, 7], array_keys($result[7]));
    }

    public function test_earlier_topics_move_to_another_slot_to_make_room_for_a_choice(): void
    {
        // Tag 2 only takes place in slot 1; tag 1 must not keep that slot.
        for ($run = 0; $run < 20; $run++) {
            $result = (new TopicAssigner())->assign([7 => [1, 2]], [1 => [1 => 9, 2 => 1], 2 => [1 => 1]], 2);

            $this->assertSame([2, 1], [$result[7][1], $result[7][2]]);
        }
    }

    public function test_capacity_is_never_exceeded_and_scarce_seats_are_shared_out(): void
    {
        $preferences = array_fill_keys(range(1, 20), [1, 2, 3, 4, 5, 6]);
        $seats = $this->seats(range(1, 8), 3);

        $result = (new TopicAssigner())->assign($preferences, $seats, 4);

        $used = [];
        foreach ($result as $schedule) {
            $this->assertSame(count($schedule), count(array_unique($schedule)));
            foreach ($schedule as $tag => $slot) {
                $used["$tag-$slot"] = ($used["$tag-$slot"] ?? 0) + 1;
            }
        }
        $this->assertLessThanOrEqual(3, max($used));

        // 96 seats for 80 wishes: the queue must not leave anyone far behind.
        $counts = array_map('count', $result);
        $this->assertGreaterThanOrEqual(3, min($counts));
    }

    public function test_students_are_spread_in_proportion_to_the_speakers_per_slot(): void
    {
        $preferences = array_fill_keys(range(1, 60), [1]);

        $result = (new TopicAssigner())->assign($preferences, [1 => [1 => 100, 2 => 100, 3 => 100]], 1, [1 => [1 => 1, 2 => 3, 3 => 2]]);

        $perSlot = array_count_values(array_map(fn (array $schedule) => $schedule[1], $result));
        ksort($perSlot);
        $this->assertSame([1 => 10, 2 => 30, 3 => 20], $perSlot);
    }

    public function test_the_first_student_goes_to_the_slot_with_more_speakers(): void
    {
        $result = (new TopicAssigner())->assign([7 => [1]], [1 => [1 => 9, 2 => 9]], 1, [1 => [1 => 1, 2 => 2]]);

        $this->assertSame([1 => 2], $result[7]);
    }

    public function test_voluntary_students_only_get_topics_they_chose(): void
    {
        $seats = $this->seats(range(1, 6), 30);
        $seats[2] = array_fill_keys([1, 2, 3, 4], 0);

        $result = (new TopicAssigner())->assign([7 => [1, 2, 3], 8 => [], 9 => [1]], $seats, 4, [], [7, 8, 9]);

        // Tag 2 is full and is not replaced; no choice, no topic.
        $this->assertEqualsCanonicalizing([1, 3], array_keys($result[7]));
        $this->assertSame([], $result[8]);
        $this->assertSame([1], array_keys($result[9]));
    }

    public function test_nobody_gets_a_second_topic_before_everybody_has_a_first_one(): void
    {
        $result = (new TopicAssigner())->assign(array_fill_keys(range(1, 4), [1, 2]), [1 => [1 => 2], 2 => [2 => 2]], 2);

        $this->assertSame([1, 1, 1, 1], array_values(array_map('count', $result)));
    }
}
