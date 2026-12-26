<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CoursesController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\PlacementController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UsersController;
use App\Http\Middleware\IsAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
/* One address for the home page: /home used to serve the same page. */
Route::permanentRedirect('/home', '/');
Route::get('/regulamin', [HomeController::class, 'regulamin'])->name('regulamin');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/courses', [CoursesController::class, 'index'])->name('courses.index');
Route::get('/courses/{id}', [CoursesController::class, 'show'])->whereNumber('id')->name('courses.show');

Route::controller(PagesController::class)->group(function () {
    Route::get('/poziomy', 'levels')->name('levels');
    Route::get('/lektorzy', 'teachers')->name('teachers');
    Route::get('/rozmowki', 'phrases')->name('phrases');
    Route::get('/autorzy-zdjec', 'credits')->name('credits');
});

/* The placement test only reads: the answers are in the address and nothing is saved. */
Route::controller(PlacementController::class)->prefix('test-poziomujacy')->group(function () {
    Route::get('/', 'index')->name('placement.index');
    Route::get('/{slug}', 'show')->where('slug', '[a-z]+')->name('placement.show');
    Route::get('/{slug}/wynik', 'result')->where('slug', '[a-z]+')->name('placement.result');
});

Route::controller(AuthController::class)->group(function () {
    Route::get('/auth/login', 'login')->name('login');
    Route::post('/auth/login', 'authenticate')->middleware('throttle:login')->name('login.authenticate');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    /* Both addresses take only a POST with the CSRF token, so no link or picture elsewhere can sign anybody out. */
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/auth/logout', [AuthController::class, 'logout']);
});

Route::post('/demo/login', [DemoController::class, 'login'])->name('demo.login');

Route::middleware(['auth'])->group(function () {
    Route::get('/user/settings', [UsersController::class, 'showSettings'])->name('user.settings');
    Route::get('/profile', [UsersController::class, 'showProfile'])->name('user.profile');
    Route::controller(EnrollmentController::class)->prefix('profile/zapisy/{id}')->whereNumber('id')->group(function () {
        Route::get('/', 'show')->name('user.enrollment');
        Route::get('/potwierdzenie', 'confirmation')->name('user.enrollment.confirmation');
        Route::get('/plan.ics', 'calendar')->name('user.enrollment.calendar');
        Route::delete('/', 'cancel')->name('user.enrollment.cancel');
    });
    Route::get('/cart', [CartController::class, 'showCart'])->name('user.cart');
    Route::post('/cart/add/{course_id}', [CartController::class, 'addToCart'])->name('cart.add');
    Route::post('/cart/update/{course_id}', [CartController::class, 'updateCart'])->name('cart.update');
    Route::post('/cart/remove/{course_id}', [CartController::class, 'removeFromCart'])->name('cart.remove');
    Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    Route::put('/update-avatar', [UsersController::class, 'updateAvatar'])->name('user.update_avatar');
    Route::put('/change-password', [UsersController::class, 'changePassword'])->middleware('throttle:6,1')->name('user.change_password');
    Route::put('/update-name', [UsersController::class, 'updateName'])->name('user.update_name');
});

Route::middleware(['auth', IsAdmin::class])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
    Route::put('/admin/users/{id}', [AdminController::class, 'updateUser'])->name('admin.users.update');
    Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser'])->name('admin.users.delete');

    Route::get('/admin/courses', [AdminController::class, 'courses'])->name('admin.courses');
    Route::get('/admin/courses/create', [AdminController::class, 'createCourse'])->name('admin.createCourse');
    Route::get('/admin/courses/{id}/edit', [AdminController::class, 'editCourse'])->name('admin.editCourse');
    Route::post('/admin/courses', [AdminController::class, 'addCourse'])->name('admin.addCourse');
    Route::put('/admin/courses/{id}', [AdminController::class, 'updateCourse'])->name('admin.updateCourse');
    Route::delete('/admin/courses/{id}', [AdminController::class, 'deleteCourse'])->name('admin.deleteCourse');
    Route::post('/admin/lessons', [AdminController::class, 'addLesson'])->name('admin.addLesson');
    Route::put('/admin/lessons/{id}', [AdminController::class, 'updateLesson'])->name('admin.updateLesson');
    Route::delete('/admin/lessons/{id}', [AdminController::class, 'deleteLesson'])->name('admin.deleteLesson');
    Route::get('/admin/teachers', [AdminController::class, 'teachers'])->name('admin.teachers');
    Route::post('/admin/teachers', [AdminController::class, 'addTeacher'])->name('admin.addTeacher');
    Route::put('/admin/teachers/{id}', [AdminController::class, 'updateTeacher'])->name('admin.updateTeacher');

    Route::get('/admin/enrollments', [AdminController::class, 'enrollments'])->name('admin.enrollment');
    Route::get('/admin/enrollments/{id}/edit', [AdminController::class, 'editEnrollment'])->name('admin.enrollments.edit');
    Route::put('/admin/enrollments/{id}', [AdminController::class, 'updateEnrollment'])->name('admin.enrollments.update');
    Route::delete('/admin/enrollments/{id}', [AdminController::class, 'deleteEnrollment'])->name('admin.enrollments.delete');
});

/* An unknown address goes through the session as well, so the 404 page knows who is signed in. */
Route::any('{path}', fn () => abort(404))->where('path', '.*')->fallback();
