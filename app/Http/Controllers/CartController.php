<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Polish;
use App\Support\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

/**
 * The cart lives in the session as course id => chosen date. The courses are
 * read from the database each time, so a changed name or a removed course
 * shows at once.
 */
class CartController extends Controller
{
    public function showCart()
    {
        $cart = Session::get('cart', []);
        $courses = Course::with(['teacher', 'lessons'])->findMany(array_keys($cart))->keyBy('id');
        $cart = array_intersect_key($cart, $courses->all());
        Session::put('cart', $cart);

        $cartItems = [];
        foreach ($cart as $courseId => $item) {
            $date = $item['selected_date'] ?? null;
            $cartItems[$courseId] = [
                'course' => $courses[$courseId],
                'selected_date' => $date,
                'first_lesson' => $date ? $this->firstLesson($courses[$courseId], $date) : null,
                'starts' => Timetable::starts($courses[$courseId], 3),
            ];
        }
        $total = array_sum(array_map(fn (array $item) => $item['course']->price, $cartItems));

        return view('user.cart', compact('cartItems', 'total'));
    }

    /** The day and hour of the first lesson, in the words of the page. */
    private function firstLesson(Course $course, string $date): string
    {
        $first = Timetable::plan($course, $course->lessons->take(1), Carbon::parse($date))[0]['start'] ?? null;

        return $first ? 'Pierwsza lekcja: '.Polish::day($first).($course->lesson_time ? ', '.$first->format('H:i') : '').'.' : '';
    }

    public function addToCart(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);
        $cart = Session::get('cart', []);

        if ($refusal = $this->refusal($request->user(), $course)) {
            return redirect()->route('courses.show', $course->id)->with('error', $refusal);
        }

        /* The course page offers dates but one may also be chosen later, in the cart. Whatever arrives has to be
           inside the booking window. */
        $selectedDate = null;
        if ($request->filled('selected_date')) {
            $selectedDate = $this->validatedDate($request->input('selected_date'), $courseId);
        }

        $cart[$course->id] = ['selected_date' => $selectedDate];

        Session::put('cart', $cart);

        return redirect()->route('user.cart')->with('success', 'Kurs został dodany do koszyka.');
    }

    public function updateCart(Request $request, $courseId)
    {
        $cart = Session::get('cart', []);
        
        if (! isset($cart[$courseId])) {
            return redirect()->route('user.cart')->with('error', 'Tego kursu nie ma w koszyku.');
        }

        $cart[$courseId]['selected_date'] = $this->validatedDate($request->input('selected_date'), $courseId);
        Session::put('cart', $cart);
        if ($request->expectsJson()) {
            return response()->json(['first_lesson' => $this->firstLesson(Course::with('lessons')->findOrFail($courseId), $cart[$courseId]['selected_date'])]);
        }

        return redirect()->route('user.cart')->with('success', 'Data kursu została zaktualizowana.');
    }

    public function removeFromCart(Request $request, $courseId)
    {
        $cart = Session::get('cart', []);
        
        if (isset($cart[$courseId])) {
            unset($cart[$courseId]);
            Session::put('cart', $cart);
        }

        return redirect()->route('user.cart')->with('success', 'Kurs został usunięty z koszyka.');
    }

    public function checkout(Request $request)
    {
        $user = Auth::user();
        $cartItems = Session::get('cart', []);

        if (empty($cartItems)) {
            return redirect()->route('user.cart')->with('error', 'Koszyk jest pusty.');
        }

        // The dates come with the form; the ones already saved in the cart fill the gaps.
        foreach ($cartItems as $courseId => $item) {
            $cartItems[$courseId]['selected_date'] = $request->input('dates.' . $courseId, $item['selected_date'] ?? null);
        }

        // Every course needs a start date inside the booking window before any
        // enrolment is saved: the limits of the date field are only a hint.
        $dates = [];
        $rules = [];
        $messages = [];
        foreach ($cartItems as $courseId => $item) {
            $field = 'date-' . $courseId;
            $dates[$field] = $item['selected_date'] ?? null;
            $rules[$field] = Enrollment::lessonDateRules();
            $messages += Enrollment::lessonDateMessages($field);
        }
        Validator::make($dates, $rules, $messages)->validate();

        $courses = Course::with('lessons')->findMany(array_keys($cartItems))->keyBy('id');
        if ($courses->count() !== count($cartItems)) {
            return redirect()->route('user.cart')->with('error', 'Jeden z kursów w koszyku nie jest już dostępny. Usuń go i spróbuj ponownie.');
        }
        foreach ($courses as $course) {
            if ($refusal = $this->refusal($user, $course)) {
                return redirect()->route('user.cart')->with('error', $course->name.': '.$refusal);
            }
        }

        DB::transaction(function () use ($cartItems, $courses, $user) {
            foreach ($cartItems as $courseId => $item) {
                $enrollment = Enrollment::create([
                    'status' => Enrollment::STATUSES[0],
                    'lesson_date' => $item['selected_date'],
                    'user_id' => $user->id,
                    'price' => $courses[$courseId]->price,
                ]);

                $enrollment->lessons()->attach($courses[$courseId]->lessons->pluck('id'));
            }
        });

        Session::forget('cart');

        return redirect()->route('user.profile')->with('success', 'Zapis przyjęty. Plan lekcji i potwierdzenie znajdziesz przy kursie poniżej.');
    }

    /** Why a person cannot take a course now, or null when they can. */
    private function refusal(User $user, Course $course): ?string
    {
        if ($course->lessons()->doesntExist()) {
            return 'Ten kurs nie ma jeszcze programu, więc zapisy nie są otwarte.';
        }

        return $user->enrollments()->open()->toCourse($course->id)->exists()
            ? 'Masz już ten kurs na liście swoich zapisów.'
            : null;
    }

    /**
     * Checks one start date against the booking window and returns it.
     * The error key matches the date input's id in the cart, so the
     * validation summary links straight to the field.
     */
    private function validatedDate(mixed $date, $courseId): string
    {
        $field = 'date-' . $courseId;

        return Validator::make(
            [$field => $date],
            [$field => Enrollment::lessonDateRules()],
            Enrollment::lessonDateMessages($field)
        )->validate()[$field];
    }
}
