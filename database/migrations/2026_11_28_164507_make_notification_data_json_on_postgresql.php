<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: on PostgreSQL the notifications of the database are read with the JSON operators (e.g.
     * `data->>'format'`, by Filament), which do not apply to a `text` column. MySQL and SQLite read JSON from text.
     */
    public function up(): void
    {
        $this->changeDataType('json');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->changeDataType('text');
    }

    /**
     * Change the type of the `data` column on PostgreSQL, converting the existing values.
     */
    private function changeDataType(string $type): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Wrapped by the grammar, which adds the table prefix (e.g. of the previews) that raw SQL would miss
        $table = DB::getQueryGrammar()->wrapTable('notifications');

        DB::statement("alter table {$table} alter column \"data\" type {$type} using \"data\"::{$type}");
    }
};
