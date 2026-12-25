<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // When the speaker last saved their own profile or session. Admin edits and logins
            // don't touch it (unlike updated_at).
            $table->timestamp('last_saved_at')->nullable()->after('last_login_at');
        });

        $this->backfill();
    }

    /**
     * Best guess for existing speakers: a profile changed after its creation, or a session with
     * chosen slots (an admin tagging a speaker creates a session without any).
     */
    private function backfill(): void
    {
        $profiles = DB::table('consultant_profiles')
            ->whereColumn('updated_at', '>', 'created_at')
            ->pluck('updated_at', 'user_id');

        // Filtered in PHP: Postgres has no `!=` operator for json columns.
        $sessions = DB::table('topics')
            ->whereNotNull('selected_slots')
            ->get(['consultant_id', 'selected_slots', 'updated_at'])
            ->filter(fn ($topic) => ! empty(json_decode($topic->selected_slots, true)))
            ->pluck('updated_at', 'consultant_id');

        foreach ($profiles->keys()->merge($sessions->keys())->unique() as $userId) {
            DB::table('users')
                ->where('id', $userId)
                ->where('role', 'consultant')
                ->update(['last_saved_at' => max($profiles->get($userId), $sessions->get($userId))]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_saved_at');
        });
    }
};
