<?php

namespace Tests\Feature;

use App\Support\Photos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every photograph of the site has both of its files, a description, an author, a licence and a source, and is
 * listed in CREDITS.md and on the credits page, because the licences ask for it.
 */
class PhotoCreditsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_photograph_is_complete_and_credited(): void
    {
        $credits = file_get_contents(base_path('CREDITS.md'));
        $page = $this->get(route('credits'))->assertOk();

        $this->assertNotEmpty(config('photos'));

        foreach (config('photos') as $key => $photo) {
            $this->assertFileExists(public_path("img/places/{$key}-640.webp"));
            $this->assertFileExists(public_path("img/places/{$key}-1280.webp"));

            foreach (['place', 'alt', 'title', 'author', 'licence', 'source'] as $field) {
                $this->assertNotSame('', trim($photo[$field]), "{$key} has no {$field}");
            }

            $this->assertStringStartsWith('https://commons.wikimedia.org/', $photo['source']);
            $this->assertStringContainsString("| `{$key}` |", $credits);
            $page->assertSee($photo['source'], false);
        }

        $this->assertNotNull(Photos::info('hero'));
    }

    public function test_no_picture_file_is_left_without_a_credit(): void
    {
        $keys = array_map(
            fn (string $file) => preg_replace('/-(640|1280)\.webp$/', '', basename($file)),
            glob(public_path('img/places/*'))
        );

        $this->assertEqualsCanonicalizing(array_keys(config('photos')), array_values(array_unique($keys)));
    }
}
