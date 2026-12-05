<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    public function showCart()
    {
        $cartItems = Session::get('cart', []);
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

        $cart[$courseId] = [
            'course' => $course,
            'selected_date' => $selectedDate,
        ];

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

        // Every course needs a start date inside the booking window before any
        // enrolment is saved: the disabled button in the cart is only a hint.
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

        return redirect()->route('user.profile')->with('success', 'Zostałeś zapisany na kurs.');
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
