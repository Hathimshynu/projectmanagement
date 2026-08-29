<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->decimal('estimated_hours', 6, 2)->nullable()->after('due_date');
            $table->decimal('actual_hours', 6, 2)->nullable()->after('estimated_hours');
            $table->text('notes')->nullable()->after('actual_hours');
            $table->integer('sort_order')->default(0)->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['estimated_hours', 'actual_hours', 'notes', 'sort_order']);
        });
    }
};
