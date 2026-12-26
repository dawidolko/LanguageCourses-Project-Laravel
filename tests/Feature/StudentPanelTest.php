<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Polish;
use App\Support\Timetable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What a learner sees after enrolling: the timetable, the confirmation, the
 * calendar file and the way out. Nobody sees or changes what is not theirs.
 */
class StudentPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function anna(): User
    {
        return User::where('email', 'nowak@example.com')->firstOrFail();
    }

    private function enrollment(string $status): Enrollment
    {
        return $this->anna()->enrollments()->where('status', $status)->firstOrFail();
    }

    /** @return array<string, array{string, string}> */
    public static function ownPages(): array
    {
        return [
            'timetable' => ['get', 'user.enrollment'],
            'confirmation' => ['get', 'user.enrollment.confirmation'],
            'calendar' => ['get', 'user.enrollment.calendar'],
            'taking it back' => ['delete', 'user.enrollment.cancel'],
        ];
    }

    #[DataProvider('ownPages')]
    public function test_the_panel_of_somebody_else_is_refused(string $method, string $route): void
    {
        $enrollment = $this->enrollment('pending');
        $address = route($route, $enrollment->id);

        $this->$method($address)->assertRedirect(route('login'));
        $this->actingAs(User::where('email', 'krol@example.com')->firstOrFail())->$method($address)->assertNotFound();
        $this->actingAs(User::where('role_id', 1)->firstOrFail())->$method($address)->assertNotFound();
        $this->actingAs($this->anna())->$method(route($route, 99999))->assertNotFound();

        $this->assertModelExists($enrollment);
    }

    public function test_the_panel_lists_courses_progress_and_the_next_lessons(): void
    {
        $page = $this->actingAs($this->anna())->get(route('user.profile'))->assertOk();
        foreach ($page->viewData('enrollments') as $enrollment) {
            $page->assertSee($enrollment->course()->name)->assertSee(route('user.enrollment', $enrollment->id));
        }
        $upcoming = $page->viewData('upcoming');
        $this->assertNotEmpty($upcoming);
        foreach ($upcoming as $entry) {
            $this->assertTrue($entry['start']->isFuture() || $entry['end']->isFuture());
        }
    }

    public function test_the_timetable_has_every_lesson_on_a_day_of_the_course(): void
    {
        $enrollment = $this->enrollment('approved');
        $course = $enrollment->course();
        $page = $this->actingAs($this->anna())->get(route('user.enrollment', $enrollment->id))->assertOk();

        $plan = $page->viewData('plan');
        $this->assertCount($course->lessons()->count(), $plan);
        foreach ($plan as $entry) {
            $this->assertContains($entry['start']->dayOfWeekIso, $course->lessonDays());
            $this->assertSame($course->lesson_time, $entry['start']->format('H:i'));
            $page->assertSee($entry['lesson']->title);
        }
    }

    public function test_the_confirmation_says_it_is_a_sample(): void
    {
        $enrollment = $this->enrollment('completed');

        $this->actingAs($this->anna())->get(route('user.enrollment.confirmation', $enrollment->id))->assertOk()
            ->assertSee('Wzór. Ten dokument jest przykładem i niczego nie poświadcza.')
            ->assertSee('Anna Nowak')
            ->assertSee($enrollment->course()->name)
            ->assertSee(Polish::price($enrollment->price));
    }

    public function test_the_calendar_file_has_one_event_for_each_lesson(): void
    {
        $enrollment = $this->enrollment('approved');
        $file = $this->actingAs($this->anna())->get(route('user.enrollment.calendar', $enrollment->id))->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')->getContent();

        $this->assertSame($enrollment->lessons()->count(), substr_count($file, 'BEGIN:VEVENT'));
        foreach (explode("\r\n", $file) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
        }
    }

    public function test_only_a_waiting_enrolment_can_be_taken_back(): void
    {
        $this->actingAs($this->anna());

        foreach (['approved', 'completed'] as $status) {
            $kept = $this->enrollment($status);
            $this->delete(route('user.enrollment.cancel', $kept->id))->assertRedirect(route('user.enrollment', $kept->id))->assertSessionHas('error');
            $this->assertModelExists($kept);
        }

        $waiting = $this->enrollment('pending');
        $this->delete(route('user.enrollment.cancel', $waiting->id))->assertRedirect(route('user.profile'));
        $this->assertModelMissing($waiting);
        $this->assertDatabaseMissing('enrollment_lesson', ['enrollment_id' => $waiting->id]);
    }

    public function test_the_demo_customer_may_enrol_and_take_it_back(): void
    {
        config(['demo.enabled' => true]);
        $course = $this->freeCourse();
        $this->actingAs($this->anna());

        $this->post(route('cart.add', $course->id), ['selected_date' => Timetable::starts($course, 1)[0]->toDateString()])->assertRedirect(route('user.cart'));
        $this->post(route('cart.checkout'))->assertRedirect(route('user.profile'));
        $enrollment = $this->anna()->enrollments()->toCourse($course->id)->firstOrFail();
        $this->delete(route('user.enrollment.cancel', $enrollment->id))->assertRedirect(route('user.profile'));
        $this->assertModelMissing($enrollment);
    }

    public function test_the_cart_adds_up_and_the_price_of_the_day_stays_with_the_enrolment(): void
    {
        [$first, $second] = [Course::where('name', 'Turecki dla biznesu')->firstOrFail(), Course::where('name', 'Angielski na co dzień')->firstOrFail()];
        $this->actingAs($this->anna());
        foreach ([$first, $second] as $course) {
            $this->post(route('cart.add', $course->id), ['selected_date' => now()->addWeek()->toDateString()]);
        }
        $this->get(route('user.cart'))->assertOk()->assertSee(Polish::price($first->price + $second->price));

        $this->post(route('cart.checkout'), ['price' => 1])->assertRedirect(route('user.profile'));
        $enrollment = $this->anna()->enrollments()->toCourse($first->id)->firstOrFail();
        $old = $first->price;
        $this->assertSame($old, $enrollment->price);

        $first->update(['price' => 9999]);
        $this->assertSame($old, $enrollment->refresh()->price);
        $this->get(route('user.enrollment', $enrollment->id))->assertSee(Polish::price($old))->assertDontSee(Polish::price(9999));
    }

    public function test_the_same_course_cannot_be_taken_twice_until_it_is_finished(): void
    {
        $this->actingAs($this->anna());

        $open = $this->enrollment('approved')->course();
        $this->post(route('cart.add', $open->id))->assertRedirect(route('courses.show', $open->id))->assertSessionHas('error');
        $this->get(route('courses.show', $open->id))->assertSee('Zobacz swój plan lekcji');

        $finished = $this->enrollment('completed')->course();
        $this->post(route('cart.add', $finished->id))->assertRedirect(route('user.cart'));
    }

    public function test_a_course_without_a_programme_takes_no_enrolments(): void
    {
        $empty = Course::create(['name' => 'Pusty', 'description' => 'Opis', 'language' => 'Angielski', 'teacher_id' => Course::first()->teacher_id, 'path' => 'courses/english.jpg']);

        $this->actingAs($this->anna())->post(route('cart.add', $empty->id))->assertRedirect(route('courses.show', $empty->id))->assertSessionHas('error');
        $this->get(route('user.cart'))->assertSee('Twój koszyk jest pusty');
    }

    public function test_signing_in_brings_a_guest_back_to_the_chosen_course_and_date(): void
    {
        config(['demo.enabled' => true]);
        $course = $this->freeCourse();
        $date = Timetable::starts($course, 2)[1]->toDateString();

        $this->get(route('login', ['kurs' => $course->id, 'termin' => $date]))->assertOk();
        $this->followsTo($this->post(route('demo.login')), $course, $date);
    }

    public function test_the_way_back_after_signing_in_stays_on_this_site(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/auth/login?kurs=https://example.org&termin=//example.org')->assertOk();
        $this->post(route('demo.login'))->assertRedirect(route('home'));
    }

    private function followsTo(TestResponse $response, Course $course, string $date): void
    {
        $response->assertRedirect(route('courses.show', ['id' => $course->id, 'termin' => $date]));
        $page = $this->get(route('courses.show', ['id' => $course->id, 'termin' => $date]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="'.$date.'"\s+checked/', $page);
    }

    private function freeCourse(): Course
    {
        return Course::where('name', 'Turecki dla biznesu')->firstOrFail();
    }
}
