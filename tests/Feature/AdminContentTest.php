<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The panel of the administrator: the new content of a course can be written
 * there, within limits, and only by an administrator.
 */
class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function asAdmin(): static
    {
        return $this->actingAs(User::where('role_id', 1)->firstOrFail());
    }

    private function form(Course $course, array $changes = []): array
    {
        return $changes + ['name' => $course->name, 'description' => $course->description, 'language' => $course->language, 'teacher_id' => $course->teacher_id];
    }

    public function test_every_page_of_the_panel_opens_for_an_administrator_only(): void
    {
        $pages = [
            route('admin.index'), route('admin.courses'), route('admin.createCourse'), route('admin.editCourse', 1), route('admin.teachers'),
            route('admin.users'), route('admin.enrollment'), route('admin.enrollments.edit', 1),
        ];
        foreach ($pages as $page) {
            $this->assertNotSame(200, $this->get($page)->status(), $page);
        }
        $this->actingAs(User::where('role_id', 2)->firstOrFail());
        foreach ($pages as $page) {
            $this->assertNotSame(200, $this->get($page)->status(), $page);
        }
        $this->asAdmin();
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_the_course_form_saves_the_whole_page_of_a_course(): void
    {
        $course = Course::firstOrFail();
        $this->asAdmin()->put(route('admin.updateCourse', $course->id), $this->form($course, [
            'level' => 'B2', 'price' => '610', 'days' => ['4', '2'], 'lesson_time' => '18:30', 'placement_hint' => 'Dla odważnych.',
            'outcomes' => "Jedno.\r\n\r\n  Drugie.  ", 'phrases' => "Γεια | Jia | Cześć\nHello | Dzień dobry",
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.courses'));

        $course->refresh();
        $this->assertSame(['B2', 610, [2, 4], '18:30'], [$course->level, $course->price, $course->lessonDays(), $course->lesson_time]);
        $this->assertSame(['Jedno.', 'Drugie.'], $course->outcomes);
        $this->assertSame([['Γεια', 'Jia', 'Cześć'], ['Hello', null, 'Dzień dobry']], $course->phrases);

        $this->put(route('admin.updateCourse', $course->id), $this->form($course, ['days' => '', 'lesson_time' => '', 'level' => '']))->assertSessionHasNoErrors();
        $this->assertSame([[], null, null], [$course->refresh()->lessonDays(), $course->lesson_time, $course->level]);
        $this->get(route('courses.show', $course->id))->assertOk();
    }

    public function test_the_course_form_refuses_what_does_not_fit(): void
    {
        $course = Course::firstOrFail();
        $bad = [
            'level' => 'Z1', 'price' => '-1', 'days' => ['8'], 'lesson_time' => '25:00', 'placement_hint' => str_repeat('a', 501),
            'outcomes' => str_repeat('a', 2001), 'phrases' => 'samo zdanie', 'name' => str_repeat('a', 256), 'description' => str_repeat('a', 5001),
        ];
        $this->asAdmin()->put(route('admin.updateCourse', $course->id), $this->form($course, $bad))
            ->assertSessionHasErrors(['level', 'price', 'days.0', 'lesson_time', 'placement_hint', 'outcomes', 'phrases', 'name', 'description']);
        $this->assertSame($course->getAttributes(), $course->fresh()->getAttributes());
    }

    public function test_the_programme_can_be_changed_but_not_under_a_learner(): void
    {
        $course = Course::firstOrFail();
        $this->asAdmin()->post(route('admin.addLesson'), ['course_id' => $course->id, 'title' => 'Nowa', 'description' => 'Opis', 'minutes' => 45])->assertSessionHasNoErrors();
        $lesson = Lesson::latest('id')->firstOrFail();
        $this->assertSame(45, (int) $lesson->minutes);

        $this->put(route('admin.updateLesson', $lesson->id), ['title' => 'Inna', 'description' => 'Opis', 'minutes' => 301])->assertSessionHasErrors('minutes');
        $this->put(route('admin.updateLesson', $lesson->id), ['title' => 'Inna', 'description' => 'Opis', 'minutes' => 60])->assertSessionHasNoErrors();
        $this->assertSame('Inna', $lesson->refresh()->title);

        $this->delete(route('admin.deleteLesson', $lesson->id));
        $this->assertModelMissing($lesson);

        $taken = Enrollment::firstOrFail()->lessons->first();
        $this->delete(route('admin.deleteLesson', $taken->id))->assertSessionHas('error');
        $this->assertModelExists($taken);
    }

    public function test_the_details_of_a_teacher_are_bounded(): void
    {
        $teacher = Teacher::firstOrFail();
        $data = ['name' => 'Maria Testowa', 'email' => $teacher->email, 'phone' => '123456789', 'bio' => 'Uczy powoli.'];
        $this->asAdmin()->put(route('admin.updateTeacher', $teacher->id), $data)->assertSessionHasNoErrors();
        $this->assertSame('Uczy powoli.', $teacher->refresh()->bio);

        $other = Teacher::whereKeyNot($teacher->id)->value('email');
        $this->put(route('admin.updateTeacher', $teacher->id), ['email' => $other, 'bio' => str_repeat('a', 1001)] + $data)->assertSessionHasErrors(['email', 'bio']);
    }

    public function test_the_enrolments_can_be_narrowed_to_one_status(): void
    {
        $this->asAdmin();
        foreach (Enrollment::STATUSES as $status) {
            $shown = $this->get(route('admin.enrollment', ['status' => $status]))->assertOk()->viewData('enrollments');
            $this->assertSame(Enrollment::where('status', $status)->count(), $shown->total());
            $this->assertSame([$status], collect($shown->items())->pluck('status')->unique()->all());
        }
        $this->assertSame(Enrollment::count(), $this->get(route('admin.enrollment').'?status[]=x')->assertOk()->viewData('enrollments')->total());
    }

    public function test_the_demo_refuses_the_new_forms_too(): void
    {
        config(['demo.enabled' => true]);
        $lesson = Lesson::firstOrFail();
        $teacher = Teacher::firstOrFail();
        $this->asAdmin();

        $this->put(route('admin.updateLesson', $lesson->id), ['title' => 'x', 'description' => 'x', 'minutes' => 60])->assertSessionHas('demo_refused');
        $this->delete(route('admin.deleteLesson', Lesson::latest('id')->value('id')))->assertSessionHas('demo_refused');
        $this->put(route('admin.updateTeacher', $teacher->id), ['name' => 'x', 'email' => 'x@example.com', 'phone' => '1'])->assertSessionHas('demo_refused');

        $this->assertSame($lesson->title, $lesson->fresh()->title);
        $this->assertSame($teacher->name, $teacher->fresh()->name);
        $this->get(route('admin.editCourse', 1))->assertSee(__('demo_readonly'));
    }
}
