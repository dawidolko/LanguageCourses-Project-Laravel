<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Teacher;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The search-facing contract of the public pages: robots.txt, the document
 * language, one address per page, dated sitemap entries and structured data
 * that cannot break out of its script tag.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function course(array $overrides = []): Course
    {
        $teacher = Teacher::query()->create([
            'name' => 'Anna Lektorka',
            'email' => 'anna@example.com',
            'phone' => '123 456 789',
        ]);

        return Course::query()->create(array_merge([
            'name' => 'Angielski testowy',
            'description' => 'Kurs testowy dla początkujących.',
            'language' => 'Angielski',
            'teacher_id' => $teacher->id,
        ], $overrides));
    }

    public function test_robots_txt_names_the_sitemap_with_a_full_url(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'), false);
        $this->assertMatchesRegularExpression('#^https?://#', route('sitemap'));
    }

    public function test_shared_links_show_a_picture_that_exists(): void
    {
        [$width, $height] = getimagesize(public_path('og-image.jpg'));
        $this->assertSame([1200, 630], [$width, $height]);

        $this->get('/')->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('og-image.jpg').'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('property="og:image:alt"', false);

        $this->get('/courses/'.$this->course()->id)->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('storage/img/'), false)
            ->assertDontSee('og:image:width', false);
    }

    public function test_pages_are_served_in_polish(): void
    {
        $this->assertSame('pl', app()->getLocale());
        $this->get('/')->assertOk()->assertSee('<html lang="pl">', false);
    }

    public function test_home_has_one_address(): void
    {
        $this->get('/home')->assertStatus(301)->assertRedirect('/');
    }

    public function test_sitemap_dates_every_url(): void
    {
        $this->course();
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(substr_count($xml, '<url>'), substr_count($xml, '<lastmod>'));
    }

    public function test_a_script_tag_in_a_course_name_cannot_escape_the_json_ld_block(): void
    {
        $hostile = '</script><script>alert(1)</script>';
        $course = $this->course(['name' => $hostile, 'description' => $hostile]);

        $html = $this->get('/courses/'.$course->id)->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $block) {
            $this->assertStringNotContainsStringIgnoringCase('</script', $block);
            $this->assertIsArray(json_decode($block, true, flags: JSON_THROW_ON_ERROR));
        }
        $this->assertStringContainsString('"@type":"Course"', $html);
    }

    public function test_seo_helper_lengths(): void
    {
        $title = Seo::title('Regulamin serwisu', ['zasady zapisu na kursy językowe', 'zasady zapisu na kursy']);
        $this->assertGreaterThanOrEqual(50, mb_strlen($title));
        $this->assertLessThanOrEqual(60, mb_strlen($title));

        $description = Seo::description('Pełna lista kursów językowych. Filtruj po nazwie i języku, sprawdź plan lekcji i lektora każdego kursu w katalogu.');
        $this->assertGreaterThanOrEqual(140, mb_strlen($description));
        $this->assertLessThanOrEqual(160, mb_strlen($description));
    }
}
