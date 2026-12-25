<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Who may read and change what, what a form may send, and what every answer
 * carries. The first seeded account is the administrator, Anna and Ewa are
 * customers.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $anna;

    private User $ewa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['demo.enabled' => false]);
        $this->admin = User::where('role_id', 1)->firstOrFail();
        [$this->anna, $this->ewa] = User::where('role_id', 2)->orderBy('id')->take(2)->get()->all();
    }

    private function enrol(User $user, int $course): Enrollment
    {
        $enrollment = Enrollment::create(['status' => 'pending', 'lesson_date' => now()->addDays(3)->toDateString(), 'user_id' => $user->id]);
        $enrollment->lessons()->attach(Course::findOrFail($course)->lessons->pluck('id'));

        return $enrollment;
    }

    public function test_every_admin_route_refuses_guests_and_customers(): void
    {
        $routes = collect(Route::getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'admin'));
        $this->assertGreaterThan(12, $routes->count());

        foreach ($routes as $route) {
            $method = strtolower(collect($route->methods())->reject(fn ($verb) => $verb === 'HEAD')->first());
            $path = '/'.preg_replace('/\{\w+\??\}/', '2', $route->uri());
            $this->app['auth']->forgetGuards();
            $this->{$method}($path)->assertRedirect(route('login'));
            $this->actingAs($this->anna)->{$method}($path)->assertForbidden();
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_signing_out_needs_a_post(): void
    {
        $this->actingAs($this->anna)->get('/logout')->assertNotFound();
        $this->get('/auth/logout')->assertNotFound();
        $this->assertAuthenticatedAs($this->anna);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_the_demo_still_lets_a_visitor_sign_out(): void
    {
        config(['demo.enabled' => true]);
        $this->actingAs($this->anna)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_a_profile_shows_only_the_enrolments_of_its_owner(): void
    {
        Enrollment::query()->each(function (Enrollment $enrollment) {
            $enrollment->lessons()->detach();
            $enrollment->delete();
        });
        $this->enrol($this->anna, 1);
        $this->enrol($this->ewa, 3);

        $this->actingAs($this->anna)->get('/profile')->assertOk()
            ->assertViewHas('enrollments', fn ($list) => $list->pluck('user_id')->unique()->all() === [$this->anna->id]);
    }

    public function test_the_cart_keeps_only_the_date_and_reads_the_course_again(): void
    {
        $this->actingAs($this->anna)->post(route('cart.add', 1));
        $this->post(route('cart.add', 2));
        $this->assertSame([1 => ['selected_date' => null], 2 => ['selected_date' => null]], session('cart'));

        Course::whereKey(1)->update(['name' => 'Nowa nazwa kursu']);
        $this->get(route('user.cart'))->assertOk()->assertSee('Nowa nazwa kursu');

        $gone = Course::findOrFail(2);
        $name = $gone->name;
        $gone->lessons->each(function ($lesson) {
            $lesson->enrollments()->detach();
            $lesson->delete();
        });
        $gone->delete();
        $this->get(route('user.cart'))->assertOk()->assertDontSee('id="date-2"', false);
        $this->assertSame([1], array_keys(session('cart')), $name.' left the cart');
    }

    public function test_an_enrolment_takes_only_a_known_status(): void
    {
        $enrollment = $this->enrol($this->anna, 1);
        $this->actingAs($this->admin);

        $this->from('/admin/enrollments')->put(route('admin.enrollments.update', $enrollment->id), ['status' => '<b>x</b>'])
            ->assertSessionHasErrors('status');
        $this->assertSame('pending', $enrollment->fresh()->status);

        $this->put(route('admin.enrollments.update', $enrollment->id), ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $enrollment->fresh()->status);
    }

    public function test_an_administrator_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin);
        $this->put(route('admin.users.update', $this->admin->id), ['name' => 'Jan Kowalski', 'email' => $this->admin->email])
            ->assertSessionHas('error');
        $this->delete(route('admin.users.delete', $this->admin->id))->assertSessionHas('error');

        $this->assertSame(1, (int) $this->admin->fresh()->role_id);
    }

    public function test_the_role_never_comes_from_a_form(): void
    {
        $this->assertNull((new User)->fill(['role_id' => 1])->role_id);

        $this->post('/register', [
            'name' => 'Ola Testowa', 'email' => 'ola@example.com', 'role_id' => 1,
            'password' => 'Haslo12345&', 'password_confirmation' => 'Haslo12345&',
        ])->assertRedirect(route('home'));
        $this->assertSame(2, (int) User::where('email', 'ola@example.com')->value('role_id'));
    }

    /** @return array<string, array{UploadedFile}> */
    public static function refusedPictures(): array
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        return [
            'svg' => [fn () => UploadedFile::fake()->createWithContent('a.svg', $svg)],
            'gif' => [fn () => UploadedFile::fake()->image('a.gif')],
            'svg called png' => [fn () => UploadedFile::fake()->createWithContent('a.png', $svg)],
            'too large' => [fn () => UploadedFile::fake()->image('a.png')->size(3000)],
            'too wide' => [fn () => UploadedFile::fake()->image('a.png', 4100, 10)],
        ];
    }

    #[DataProvider('refusedPictures')]
    public function test_only_ordinary_pictures_are_taken(\Closure $file): void
    {
        Storage::fake('public');

        $this->actingAs($this->anna)->put(route('user.update_avatar'), ['avatar' => $file()])->assertSessionHasErrors('avatar');
        $this->actingAs($this->admin)->put(route('admin.updateCourse', 1), [
            'name' => 'Kurs', 'description' => 'Opis', 'language' => 'Angielski', 'teacher_id' => 1, 'image' => $file(),
        ])->assertSessionHasErrors('image');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_new_avatar_replaces_the_old_file_of_the_same_person(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/shared.png', 'x');
        $this->anna->forceFill(['avatar' => 'storage/avatars/shared.png'])->save();
        $this->actingAs($this->anna);

        $this->put(route('user.update_avatar'), ['avatar' => UploadedFile::fake()->image('../../a.png')])->assertSessionHasNoErrors();
        $first = substr($this->anna->fresh()->avatar, strlen('storage/'));
        $this->put(route('user.update_avatar'), ['avatar' => UploadedFile::fake()->image('b.png')])->assertSessionHasNoErrors();
        $second = substr($this->anna->fresh()->avatar, strlen('storage/'));

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists([$second, 'avatars/shared.png']);
    }

    public function test_a_course_picture_of_the_project_is_never_deleted(): void
    {
        Storage::fake('public');
        $course = Course::findOrFail(1);
        $original = 'img/'.$course->path;
        Storage::disk('public')->put($original, 'x');
        $form = ['name' => 'Kurs', 'description' => 'Opis', 'language' => 'Angielski', 'teacher_id' => 1];
        $this->actingAs($this->admin);

        $this->put(route('admin.updateCourse', 1), $form + ['image' => UploadedFile::fake()->image('a.png')])->assertSessionHasNoErrors();
        $first = 'img/'.$course->fresh()->path;
        $this->put(route('admin.updateCourse', 1), $form + ['image' => UploadedFile::fake()->image('b.png')])->assertSessionHasNoErrors();
        $second = 'img/'.$course->fresh()->path;

        $this->assertDoesNotMatchRegularExpression('~/\d+\.png$~', $second, 'the name must not be guessed from the time');
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists([$original, $second]);

        $this->delete(route('admin.deleteCourse', 1))->assertSessionHas('error');
        Storage::disk('public')->assertExists($second);
    }

    public function test_a_new_password_signs_the_other_browsers_out(): void
    {
        $this->anna->forceFill(['password' => 'Stare123&haslo', 'remember_token' => 'old-token'])->save();
        $other = ['password_hash_web' => $this->anna->fresh()->password];

        $this->actingAs($this->anna->fresh())->from('/user/settings')->put(route('user.change_password'), [
            'current_password' => 'Stare123&haslo', 'new_password' => 'Nowe123&#haslo', 'new_password_confirmation' => 'Nowe123&#haslo',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Nowe123&#haslo', $this->anna->fresh()->password));
        $this->assertNotSame('old-token', $this->anna->fresh()->remember_token);
        $this->get('/profile')->assertOk();

        $this->withSession($other)->get('/profile')->assertRedirect(route('login'));
    }

    public function test_forms_with_passwords_are_limited(): void
    {
        foreach (range(1, 6) as $try) {
            $this->post('/register', []);
        }
        $this->post('/register', [])->assertStatus(429);

        $this->actingAs($this->anna);
        foreach (range(1, 6) as $try) {
            $this->put(route('user.change_password'), []);
        }
        $this->put(route('user.change_password'), [])->assertStatus(429);
    }

    public function test_the_sign_in_form_does_not_judge_the_password(): void
    {
        $this->from('/auth/login')->post('/auth/login', ['email' => $this->anna->email, 'password' => 'krotkie'])
            ->assertSessionHasErrors('email')->assertSessionDoesntHaveErrors('password');
    }

    public function test_sign_in_returns_to_the_page_that_asked_for_it(): void
    {
        $this->anna->forceFill(['password' => 'Haslo12345&'])->save();
        $this->get('/cart')->assertRedirect(route('login'));
        $before = session()->getId();
        $this->post('/auth/login', ['email' => $this->anna->email, 'password' => 'Haslo12345&'])->assertRedirect(route('user.cart'));
        $this->assertNotSame($before, session()->getId());
    }

    public function test_the_course_filter_takes_only_plain_text(): void
    {
        $this->get('/courses?name[]=a&language[]=b')->assertOk();
        $this->get('/courses?page[]=2')->assertOk();
        $this->get('/courses?name=%25')->assertOk()->assertViewHas('courses', fn ($courses) => $courses->total() === 0);
        $this->get('/courses?name=_')->assertOk()->assertViewHas('courses', fn ($courses) => $courses->total() === 0);
        $this->get('/courses/1abc')->assertNotFound();
    }

    public function test_a_polish_name_can_be_saved(): void
    {
        $this->actingAs($this->anna)->put(route('user.update_name'), ['name' => 'Łucja Żak-Nowak'])->assertSessionHasNoErrors();
        $this->assertSame('Łucja Żak-Nowak', $this->anna->fresh()->name);
        $this->put(route('user.update_name'), ['name' => '<b>x</b>'])->assertSessionHasErrors('name');
    }

    public function test_names_and_descriptions_are_printed_as_text(): void
    {
        $bad = '"><img src=x onerror=alert(1)>\'';
        $this->anna->forceFill(['name' => $bad])->save();
        Course::whereKey(1)->update(['name' => $bad, 'description' => $bad]);
        $this->enrol($this->anna, 1);

        foreach (['/', '/courses', '/courses/1', '/profile'] as $path) {
            $this->actingAs($this->anna)->get($path)->assertOk()->assertDontSee('<img src=x', false);
        }
        foreach (['/admin', '/admin/users', '/admin/courses', '/admin/enrollments'] as $path) {
            $this->actingAs($this->admin)->get($path)->assertOk()->assertDontSee('<img src=x', false);
        }
    }

    public function test_every_answer_carries_the_security_headers(): void
    {
        foreach (['/', '/auth/login', '/no-such-page', '/robots.txt'] as $path) {
            $this->get($path)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Content-Security-Policy');
        }
        $this->assertStringContainsString('no-store', $this->actingAs($this->anna)->get('/profile')->headers->get('Cache-Control'));
    }

    public function test_the_container_sends_the_same_policy_as_the_application(): void
    {
        $this->assertStringContainsString(
            'Content-Security-Policy "'.\App\Http\Middleware\SecurityHeaders::POLICY.'"',
            file_get_contents(base_path('deploy/nginx-headers.conf'))
        );
    }
}
