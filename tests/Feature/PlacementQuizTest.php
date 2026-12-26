<?php

namespace Tests\Feature;

use App\Support\PlacementTest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The placement test: the result is counted from the address, and nothing is
 * written anywhere.
 */
class PlacementQuizTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function slugs(): array
    {
        return ['English' => ['angielski'], 'German' => ['niemiecki'], 'Spanish' => ['hiszpanski']];
    }

    /** The answers that pass the given levels and miss the others. */
    private function answers(string $slug, array $passed): array
    {
        $answers = [];
        foreach (PlacementTest::questions($slug) as $index => $question) {
            $answers['p'.($index + 1)] = (string) (in_array($question['level'], $passed, true) ? $question['right'] : ($question['right'] + 1) % count($question['answers']));
        }

        return $answers;
    }

    #[DataProvider('slugs')]
    public function test_the_questions_are_complete(string $slug): void
    {
        $questions = PlacementTest::questions($slug);
        $this->assertCount(12, $questions);
        $this->assertSame(['A1' => 3, 'A2' => 3, 'B1' => 3, 'B2' => 3], array_count_values(array_column($questions, 'level')));
        foreach ($questions as $question) {
            $this->assertSame(1, substr_count($question['sentence'], '___'), $question['sentence']);
            $this->assertArrayHasKey($question['right'], $question['answers']);
            $this->assertSameSize($question['answers'], array_unique($question['answers']));
            $this->assertNotSame('', $question['why']);
        }
    }

    #[DataProvider('slugs')]
    public function test_the_first_level_that_was_not_passed_is_the_result(string $slug): void
    {
        $level = fn (array $passed) => PlacementTest::result($slug, PlacementTest::answers($slug, $this->answers($slug, $passed)))['level'];

        $this->assertSame('A1', $level([]));
        $this->assertSame('A2', $level(['A1']));
        $this->assertSame('B1', $level(['A1', 'A2']));
        $this->assertSame('B2', $level(['A1', 'A2', 'B1']));
        $this->assertSame('C1', $level(['A1', 'A2', 'B1', 'B2']));
        $this->assertSame('A1', $level(['B1', 'B2']), 'A gap at the bottom counts first.');
    }

    public function test_two_right_answers_of_three_pass_a_level(): void
    {
        $answers = $this->answers('angielski', ['A1']);
        unset($answers['p1']);
        $this->assertSame('A2', PlacementTest::result('angielski', PlacementTest::answers('angielski', $answers))['level']);
        unset($answers['p2']);
        $this->assertSame('A1', PlacementTest::result('angielski', PlacementTest::answers('angielski', $answers))['level']);
    }

    public function test_the_result_suggests_courses_of_that_level_and_stores_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $writes = [];
        DB::listen(function ($query) use (&$writes) {
            if (! str_starts_with(strtolower($query->sql), 'select')) {
                $writes[] = $query->sql;
            }
        });

        $page = $this->get(route('placement.result', ['slug' => 'niemiecki'] + $this->answers('niemiecki', ['A1', 'A2'])))->assertOk()
            ->assertSee('Dobre odpowiedzi: 6 z 12')
            ->assertSee('Niemiecki: mieszkanie i praca');

        $this->assertSame('B1', $page->viewData('courses')->first()->level);
        $this->assertSame([], $writes);
    }

    public function test_an_address_without_answers_or_with_nonsense_opens(): void
    {
        $this->get(route('placement.result', 'hiszpanski'))->assertStatus(302);
        $this->get(route('placement.result', 'hiszpanski').'?p1[]=1&p2=99&p3=-1&p4=abc&p13=1')->assertStatus(302);
        $this->get(route('placement.show', 'hiszpanski').'?p1[]=1&p2=1')->assertOk();
        $this->get('/test-poziomujacy/klingonski')->assertNotFound();
        $this->get('/test-poziomujacy/klingonski/wynik')->assertNotFound();
    }
}
