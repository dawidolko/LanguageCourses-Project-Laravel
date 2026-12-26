<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Support\Languages;
use App\Support\Levels;
use App\Support\Photos;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The catalogue: its filters stay in the address and take any value, and every
 * sample course has what a course page promises.
 */
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_sample_course_is_worth_opening(): void
    {
        $courses = Course::with('lessons', 'teacher')->get();
        $this->assertGreaterThan(20, $courses->count());

        foreach ($courses as $course) {
            $lessons = $course->lessons->count();
            $this->assertTrue($lessons >= 6 && $lessons <= 10, "$course->name has $lessons lessons");
            $this->assertContains($course->level, Levels::codes(), $course->name);
            $this->assertNotNull(Languages::code($course->language), $course->name);
            $this->assertNotNull($course->flag(), $course->name);
            $this->assertTrue(Photos::exists($course->photo), "$course->name has no photograph");
            $this->assertGreaterThan(0, $course->price, $course->name);
            $this->assertNotEmpty($course->lessonDays(), $course->name);
            $this->assertNotEmpty($course->outcomes, $course->name);
            $this->assertGreaterThanOrEqual(3, count($course->phrases), $course->name);
            $this->assertNotNull($course->teacher->bio, $course->teacher->name);
        }
        $this->assertSame($courses->count(), $courses->pluck('photo')->unique()->count(), 'Two courses share a photograph.');
    }

    public function test_the_course_page_shows_the_hours_the_lessons_add_up_to(): void
    {
        $course = Course::where('name', 'Koreański dla początkujących')->firstOrFail();
        $this->assertSame($course->lessons()->sum('minutes'), $course->minutes());

        $page = $this->get(route('courses.show', $course->id))->assertOk()
            ->assertSee('9 lekcji, 12 godzin')
            ->assertSee('lang="ko"', false)
            ->assertSee($course->teacher->name);
        $course->lessons->each(fn ($lesson) => $page->assertSee($lesson->title));
    }

    /** @return array<string, array{array<string, string>, \Closure(Course): bool}> */
    public static function filters(): array
    {
        return [
            'language' => [['language' => 'Hiszpański'], fn (Course $course) => $course->language === 'Hiszpański'],
            'level' => [['level' => 'B1'], fn (Course $course) => $course->level === 'B1'],
            'price' => [['price' => '450'], fn (Course $course) => $course->price <= 450],
            'length' => [['length' => 'short'], fn (Course $course) => $course->lessons()->sum('minutes') <= 600],
            'name' => [['name' => 'biznes'], fn (Course $course) => str_contains($course->name, 'biznes')],
            'two at once' => [['language' => 'Niemiecki', 'level' => 'A1'], fn (Course $course) => $course->language === 'Niemiecki' && $course->level === 'A1'],
        ];
    }

    #[DataProvider('filters')]
    public function test_a_filter_leaves_only_matching_courses(array $query, \Closure $matches): void
    {
        $expected = Course::all()->filter($matches);
        $this->assertNotEmpty($expected);

        $shown = $this->get(route('courses.index', $query))->assertOk()->viewData('courses');
        $this->assertSame($expected->count(), $shown->total());
        foreach ($shown as $course) {
            $this->assertTrue($matches($course), $course->name);
        }
    }

    public function test_the_order_of_the_list_can_be_chosen(): void
    {
        $prices = collect($this->get(route('courses.index', ['sort' => 'price']))->viewData('courses')->items())->pluck('price');
        $this->assertSame($prices->sort()->values()->all(), $prices->all());

        $this->get(route('courses.index', ['sort' => 'level']))->assertOk();
        $this->get(route('courses.index', ['sort' => 'length']))->assertOk();
    }

    /** @return array<string, array{string}> */
    public static function strangeAddresses(): array
    {
        return [
            'unknown values' => ['level=Z9&price=1&length=huge&sort=password'],
            'lists instead of text' => ['name[]=a&language[]=b&level[]=A1&price[]=450&length[]=short&sort[]=price'],
            'a page that does not exist' => ['page=9999'],
        ];
    }

    #[DataProvider('strangeAddresses')]
    public function test_a_strange_address_still_opens_the_list(string $query): void
    {
        $this->assertSame(Course::count(), $this->get('/courses?'.$query)->assertOk()->viewData('courses')->total());
    }

    public function test_a_very_long_name_and_the_wildcards_are_plain_text(): void
    {
        $this->get('/courses?name='.str_repeat('a', 5000))->assertOk()->assertSee('Żaden kurs nie spełnia');
        $this->assertSame(0, $this->get('/courses?name=%25')->viewData('courses')->total());
        $this->assertSame(0, $this->get('/courses?name=_')->viewData('courses')->total());
        $this->get('/courses?name='.urlencode('"><script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_filters_survive_a_change_of_page(): void
    {
        $page = $this->get(route('courses.index', ['price' => '650', 'sort' => 'price']));
        $this->assertGreaterThan(1, $page->viewData('courses')->lastPage());
        $page->assertSee('price=650&amp;sort=price&amp;page=2', false);
    }

    public function test_a_course_without_the_new_details_still_opens(): void
    {
        $old = Course::create([
            'name' => 'Stary kurs', 'description' => 'Opis sprzed zmiany.', 'language' => 'Esperanto',
            'teacher_id' => Course::first()->teacher_id, 'path' => 'courses/english.jpg',
        ]);

        $this->get(route('courses.show', $old->id))->assertOk()->assertSee('Program w przygotowaniu');
        $this->get(route('courses.index', ['name' => 'Stary kurs']))->assertOk()->assertSee('Stary kurs')->assertSee('storage/img/courses/english.jpg');
    }

    public function test_the_new_pages_open_and_are_in_the_sitemap(): void
    {
        $sitemap = $this->get('/sitemap.xml')->getContent();
        foreach (['levels', 'teachers', 'phrases', 'credits', 'placement.index'] as $name) {
            $this->get(route($name))->assertOk();
            $this->assertStringContainsString('<loc>'.route($name).'</loc>', $sitemap);
        }
    }
}
