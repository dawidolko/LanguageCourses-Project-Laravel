<?php

/*
 * Course language labels in Polish.
 *
 * The seed data used to store the language as an English name ("Korean",
 * "Japanese"), which then showed up as is on the Polish pages: course cards,
 * the course page and the language filter. The seeder now writes Polish names;
 * this migration renames the rows an older seed left behind. Values an admin
 * typed by hand are left alone.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** English seed name => Polish label. */
    private const LABELS = [
        'English' => 'Angielski',
        'German' => 'Niemiecki',
        'French' => 'Francuski',
        'Spanish' => 'Hiszpański',
        'Italian' => 'Włoski',
        'Russian' => 'Rosyjski',
        'Mandarin' => 'Chiński',
        'Japanese' => 'Japoński',
        'Portuguese' => 'Portugalski',
        'Korean' => 'Koreański',
        'Arabic' => 'Arabski',
        'Greek' => 'Grecki',
        'Swedish' => 'Szwedzki',
        'Dutch' => 'Niderlandzki',
        'Turkish' => 'Turecki',
    ];

    public function up(): void
    {
        foreach (self::LABELS as $english => $polish) {
            DB::table('courses')->where('language', $english)->update(['language' => $polish]);
        }
    }

    public function down(): void
    {
        foreach (self::LABELS as $english => $polish) {
            DB::table('courses')->where('language', $polish)->update(['language' => $english]);
        }
    }
};
