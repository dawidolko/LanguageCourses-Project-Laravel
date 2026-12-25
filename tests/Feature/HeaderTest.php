<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Polish;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * The account control of the header: a sign-in link for a guest, one avatar
 * and a menu for a signed-in person, on every page, the error pages included.
 */
class HeaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['demo.enabled' => false]);
    }

    public function test_a_guest_sees_a_sign_in_link_and_no_face(): void
    {
        foreach (['/', '/courses', '/no-such-page'] as $path) {
            $this->get($path)->assertSee('lc-user-menu--guest', false)->assertSee(__('account_sign_in'))
                ->assertDontSee('user.png')->assertDontSee('lc-avatar', false);
        }
    }

    public function test_a_signed_in_person_keeps_the_avatar_on_every_page(): void
    {
        $person = User::where('role_id', 2)->firstOrFail();
        $person->forceFill(['name' => 'Łucja Żak', 'password' => 'Haslo12345&'])->save();
        $this->post('/auth/login', ['email' => $person->email, 'password' => 'Haslo12345&'])->assertRedirect(route('home'));

        foreach (['/', '/profile', '/courses/1', '/no-such-page', '/admin'] as $path) {
            $this->app['auth']->forgetGuards();
            $this->get($path)->assertSee('ŁŻ')->assertSee('action="'.route('logout').'"', false)
                ->assertDontSee('lc-user-menu--guest', false)->assertDontSee('user.png');
        }
    }

    public function test_an_unknown_address_reads_the_session_too(): void
    {
        foreach (['GET', 'POST'] as $method) {
            $route = app('router')->getRoutes()->match(Request::create('/no-such-page', $method));
            $this->assertContains('web', $route->gatherMiddleware());
            $this->call($method, '/no-such-page')->assertNotFound();
        }
    }

    public function test_both_languages_have_the_same_keys(): void
    {
        $keys = fn (string $file) => array_keys(json_decode(file_get_contents(lang_path($file)), true));

        $this->assertSame($keys('pl.json'), $keys('en.json'));
    }

    public function test_numbers_take_the_right_polish_form(): void
    {
        $expected = [0 => 'lekcji', 1 => 'lekcja', 2 => 'lekcje', 4 => 'lekcje', 5 => 'lekcji', 12 => 'lekcji', 22 => 'lekcje', 112 => 'lekcji'];
        foreach ($expected as $count => $word) {
            $this->assertSame($count.' '.$word, Polish::lessons($count));
        }
    }
}
