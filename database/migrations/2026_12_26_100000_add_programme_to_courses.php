<?php

/*
 * What a course needs to be worth opening: its level, price, weekly rhythm, photograph, results and phrases; the length
 * of a lesson, a few words about the teacher and the price an enrolment was made at. Every column has a default or may
 * stay empty, so an installation with courses of its own keeps working and shows only what it has.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('level', 2)->nullable()->index();
            $table->unsignedInteger('price')->default(0);
            $table->string('lesson_days', 20)->nullable();
            $table->string('lesson_time', 5)->nullable();
            $table->string('photo', 40)->nullable();
            $table->string('placement_hint', 500)->nullable();
            $table->json('outcomes')->nullable();
            $table->json('phrases')->nullable();
        });
        Schema::table('lessons', fn (Blueprint $table) => $table->unsignedSmallInteger('minutes')->default(90));
        Schema::table('teachers', fn (Blueprint $table) => $table->string('bio', 1000)->nullable());
        Schema::table('enrollments', fn (Blueprint $table) => $table->unsignedInteger('price')->default(0));
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['level']);
            $table->dropColumn(['level', 'price', 'lesson_days', 'lesson_time', 'photo', 'placement_hint', 'outcomes', 'phrases']);
        });
        Schema::table('lessons', fn (Blueprint $table) => $table->dropColumn('minutes'));
        Schema::table('teachers', fn (Blueprint $table) => $table->dropColumn('bio'));
        Schema::table('enrollments', fn (Blueprint $table) => $table->dropColumn('price'));
    }
};
