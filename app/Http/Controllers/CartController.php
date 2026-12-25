<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\Request;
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
        $courses = Course::with('teacher')->findMany(array_keys($cart))->keyBy('id');
        $cart = array_intersect_key($cart, $courses->all());
        Session::put('cart', $cart);

        $cartItems = [];
        foreach ($cart as $courseId => $item) {
            $cartItems[$courseId] = ['course' => $courses[$courseId], 'selected_date' => $item['selected_date'] ?? null];
        }

        return view('user.cart', compact('cartItems'));
    }

    public function addToCart(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);
        $cart = Session::get('cart', []);

        // The course page sends no date (it is chosen in the cart), but a date
        // that does arrive must already be inside the booking window.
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
            return response()->noContent();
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

        DB::transaction(function () use ($cartItems, $courses, $user) {
            foreach ($cartItems as $courseId => $item) {
                $enrollment = Enrollment::create([
                    'status' => Enrollment::STATUSES[0],
                    'lesson_date' => $item['selected_date'],
                    'user_id' => $user->id,
                ]);

                $enrollment->lessons()->attach($courses[$courseId]->lessons->pluck('id'));
            }
        });

        Session::forget('cart');

        return redirect()->route('user.profile')->with('success', 'Zapis przyjęty. Kursy są na liście poniżej.');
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
