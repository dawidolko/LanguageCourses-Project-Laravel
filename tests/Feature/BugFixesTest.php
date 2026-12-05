<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\CoursesSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TeachersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Behaviour fixes of 2026-12-05: the cart route, the admin dashboard, the
 * server-side check of the start date, Polish language labels and the footer
 * social links.
 */
class BugFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Carbon::setTestNow('2026-12-05 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create(['role_id' => Role::where('name', 'admin')->value('id')]);
    }

    private function learner(): User
    {
        return User::factory()->create(['role_id' => Role::where('name', 'user')->value('id')]);
    }

    private function course(): Course
    {
        $teacher = Teacher::query()->create([
            'name' => 'Anna Lektorka',
            'email' => 'anna'.uniqid().'@example.com',
            'phone' => '123 456 789',
        ]);

        $course = Course::query()->create([
            'name' => 'Koreański od zera',
            'description' => 'Kurs dla początkujących.',
            'language' => 'Koreański',
            'teacher_id' => $teacher->id,
            'path' => 'courses/korean.jpg',
        ]);

        Lesson::query()->create(['title' => 'Hangul', 'description' => 'Alfabet.', 'course_id' => $course->id]);
        Lesson::query()->create(['title' => 'Powitania', 'description' => 'Podstawy.', 'course_id' => $course->id]);

        return $course;
    }

    // Routes -----------------------------------------------------------------

    public function test_every_route_name_is_unique_so_route_cache_works(): void
    {
        $names = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->getName())
            ->filter();

        $this->assertSame([], $names->duplicates()->values()->all());
    }

    public function test_old_auth_logout_address_redirects_to_logout(): void
    {
        $this->get('/auth/logout')->assertStatus(301)->assertRedirect('/logout');
    }

    // Cart -------------------------------------------------------------------

    public function test_course_page_form_posts_to_the_real_cart_route(): void
    {
        $course = $this->course();

        $this->actingAs($this->learner())
            ->get(route('courses.show', $course->id))
            ->assertOk()
            ->assertSee('action="'.url('/cart/add/'.$course->id).'"', false);
    }

    public function test_add_to_cart_puts_the_course_in_the_cart(): void
    {
        $course = $this->course();

        $this->actingAs($this->learner())
            ->post('/cart/add/'.$course->id)
            ->assertRedirect(route('user.cart'))
            ->assertSessionHas('cart', fn ($cart) => isset($cart[$course->id]) && $cart[$course->id]['selected_date'] === null);

        $this->get(route('user.cart'))->assertOk()->assertSee('Koreański od zera');
    }

    public function test_add_to_cart_needs_a_login(): void
    {
        $course = $this->course();

        $this->post('/cart/add/'.$course->id)->assertRedirect(route('login'));
    }

    public function test_the_broken_query_string_cart_route_is_gone(): void
    {
        $course = $this->course();

        $this->actingAs($this->learner())
            ->post('/cart/add?course_id='.$course->id)
            ->assertNotFound();
    }

    // Start date validation ----------------------------------------------------

    private function cartWith(Course $course, ?string $date): array
    {
        return ['cart' => [$course->id => ['course' => $course, 'selected_date' => $date]]];
    }

    public function test_checkout_refuses_a_missing_date(): void
    {
        $course = $this->course();

        $this->actingAs($this->learner())
            ->withSession($this->cartWith($course, null))
            ->from(route('user.cart'))
            ->post(route('cart.checkout'))
            ->assertRedirect(route('user.cart'))
            ->assertSessionHasErrors('date-'.$course->id);

        $this->assertSame(0, Enrollment::count());
    }

    public function test_checkout_refuses_a_past_date(): void
    {
        $course = $this->course();

        $this->actingAs($this->learner())
            ->withSession($this->cartWith($course, '2026-12-04'))
            ->from(route('user.cart'))
            ->post(route('cart.checkout'))
            ->assertSessionHasErrors('date-'.$course->id);

        $this->assertSame(0, Enrollment::count());
    }

    public function test_checkout_refuses_a_date_more_than_six_months_ahead(): void
    {
        $course = $this->course();

        $this->actingAs($this->learner())
            ->withSession($this->cartWith($course, '2027-06-06'))
            ->from(route('user.cart'))
            ->post(route('cart.checkout'))
            ->assertSessionHasErrors('date-'.$course->id);

        $this->assertSame(0, Enrollment::count());
    }

    public function test_checkout_saves_a_date_inside_the_window(): void
    {
        $course = $this->course();
        $user = $this->learner();

        $this->actingAs($user)
            ->withSession($this->cartWith($course, '2027-06-05'))
            ->post(route('cart.checkout'))
            ->assertRedirect(route('user.profile'))
            ->assertSessionHasNoErrors();

        $enrollment = Enrollment::sole();
        $this->assertSame($user->id, $enrollment->user_id);
        $this->assertStringStartsWith('2027-06-05', (string) $enrollment->lesson_date);
        $this->assertSame(2, $enrollment->lessons()->count());
    }

    public function test_checkout_with_an_empty_cart_saves_nothing(): void
    {
        $this->actingAs($this->learner())
            ->post(route('cart.checkout'))
            ->assertRedirect(route('user.cart'))
            ->assertSessionHas('error');

        $this->assertSame(0, Enrollment::count());
    }

    public function test_update_cart_refuses_bad_dates_and_keeps_good_ones(): void
    {
        $course = $this->course();
        $this->actingAs($this->learner())->withSession($this->cartWith($course, null));

        foreach (['', 'jutro', '2026-12-01', '2027-07-01'] as $bad) {
            $this->from(route('user.cart'))
                ->post(route('cart.update', $course->id), ['selected_date' => $bad])
                ->assertSessionHasErrors('date-'.$course->id);
        }
        $this->assertNull(session('cart')[$course->id]['selected_date']);

        $this->post(route('cart.update', $course->id), ['selected_date' => '2026-12-05'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-12-05', session('cart')[$course->id]['selected_date']);
    }

    public function test_cart_date_picker_uses_the_server_window(): void
    {
        $course = $this->course();

        $this->actingAs($this->learner())
            ->withSession($this->cartWith($course, null))
            ->get(route('user.cart'))
            ->assertOk()
            ->assertSee('min="2026-12-05" max="2027-06-05"', false);
    }

    // Admin dashboard ----------------------------------------------------------

    public function test_admin_dashboard_shows_counts_and_section_links(): void
    {
        $course = $this->course();
        $admin = $this->admin();
        $learner = $this->learner();
        $enrollment = Enrollment::create(['status' => 'pending', 'lesson_date' => '2027-01-10', 'user_id' => $learner->id]);
        $enrollment->lessons()->attach($course->lessons->pluck('id'));

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Podsumowanie')
            ->assertSee(route('admin.courses'), false)
            ->assertSee(route('admin.users'), false)
            ->assertSee(route('admin.enrollment'), false)
            ->assertViewHas('stats', fn ($stats) => $stats['courses'] === 1
                && $stats['users'] === 2
                && $stats['enrollments'] === 1
                && $stats['pending'] === 1)
            ->assertSee('Koreański od zera')
            ->assertSee('10.01.2027');
    }

    public function test_admin_dashboard_is_forbidden_for_a_learner(): void
    {
        $this->actingAs($this->learner())->get('/admin')->assertForbidden();
    }

    public function test_admin_dashboard_sends_a_guest_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    // Language labels ----------------------------------------------------------

    public function test_seeded_language_labels_are_polish(): void
    {
        $this->seed([TeachersSeeder::class, CoursesSeeder::class]);

        $languages = Course::pluck('language');
        $this->assertContains('Koreański', $languages);
        $this->assertContains('Japoński', $languages);
        foreach (['English', 'Korean', 'Japanese', 'German'] as $english) {
            $this->assertNotContains($english, $languages);
        }

        $this->get(route('courses.index'))->assertOk()->assertSee('Koreański')->assertDontSee('>Korean<', false);
    }

    public function test_migration_renames_english_labels_left_by_an_older_seed(): void
    {
        $course = $this->course();
        $course->update(['language' => 'Korean']);

        $migration = require database_path('migrations/2026_12_05_000000_translate_course_languages_to_polish.php');
        $migration->up();

        $this->assertSame('Koreański', $course->fresh()->language);
    }

    // Footer -------------------------------------------------------------------

    public function test_footer_has_no_placeholder_social_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('href="https://facebook.com"', false)
            ->assertDontSee('href="https://twitter.com"', false)
            ->assertDontSee('Social media');
    }

    public function test_footer_shows_a_configured_social_link(): void
    {
        config(['social.links.facebook.url' => 'https://www.facebook.com/languagecourses-test']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Social media')
            ->assertSee('href="https://www.facebook.com/languagecourses-test"', false)
            ->assertDontSee('instagram.com', false);
    }
}
