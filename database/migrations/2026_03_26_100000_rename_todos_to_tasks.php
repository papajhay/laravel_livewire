<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('todos') && ! Schema::hasTable('tasks')) {
            Schema::rename('todos', 'tasks');
        }
        if (! Schema::hasTable('tasks')) {
            return;
        }

        Schema::table('tasks', function (Blueprint $table): void {
            if (! Schema::hasColumn('tasks', 'description')) {
                $table->text('description')->nullable();
            }
            if (! Schema::hasColumn('tasks', 'status')) {
                $table->string('status')->default('todo');
            }
        });

        if (Schema::hasColumn('tasks', 'done')) {
            DB::table('tasks')->where('done', true)->update(['status' => 'done']);
            Schema::table('tasks', function (Blueprint $table): void {
                $table->dropColumn('done');
            });
        }

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'pgsql'], true)) {
            DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_status_check CHECK (status IN ('todo', 'progress', 'done'))");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tasks')) {
            return;
        }
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'pgsql'], true)) {
            DB::statement('ALTER TABLE tasks DROP CONSTRAINT tasks_status_check');
        }
        Schema::table('tasks', function (Blueprint $table): void {
            $table->boolean('done')->default(false);
        });
        DB::table('tasks')->where('status', 'done')->update(['done' => true]);
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropColumn(['description', 'status']);
        });
        Schema::rename('tasks', 'todos');
    }
};
