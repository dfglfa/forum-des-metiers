<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setRoles(['admin', 'consultant', 'student', 'guest']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'guest')->delete();
        $this->setRoles(['admin', 'consultant', 'student']);
    }

    private function setRoles(array $roles): void
    {
        // Postgres implements enum() as a check constraint, which change() cannot rewrite.
        if (DB::getDriverName() === 'pgsql') {
            $list = implode(', ', array_map(fn ($role) => "'{$role}'", $roles));
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ({$list}))");

            return;
        }

        Schema::table('users', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)->default('student')->change();
        });
    }
};
