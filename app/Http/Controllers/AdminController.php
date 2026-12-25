<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    /** Uploaded course pictures live apart from the ones that belong to the project; the path in the database starts at img/. */
    private const PICTURES = 'uploads';

    private const PICTURE_RULES = 'file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000';

    /**
     * Admin dashboard: totals for the three managed areas and links to them.
     */
    public function index() {
        $stats = [
            'courses' => Course::count(),
            'users' => User::count(),
            'enrollments' => Enrollment::count(),
            'pending' => Enrollment::where('status', Enrollment::STATUSES[0])->count(),
            'teachers' => Teacher::count(),
        ];

        $latestEnrollments = Enrollment::with(['user', 'lessons.course'])
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.index', compact('stats', 'latestEnrollments'));
    }

    public function users() {
        $users = User::paginate(10);
        return view('admin.editUsers', compact('users'));
    }

    public function updateUser(Request $request, $id) {
        $user = User::findOrFail($id);
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user),
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'
            ],
        ]);

        $isAdmin = $request->boolean('admin');
        if ($user->is(Auth::user()) && ! $isAdmin) {
            return redirect()->route('admin.users')->with('error', 'Nie możesz odebrać uprawnień administratora własnemu kontu.');
        }

        $user->fill($validatedData);
        $user->role_id = $isAdmin ? 1 : 2;
        $user->save();

        return redirect()->route('admin.users')->with('success', 'Dane użytkownika zostały zaktualizowane.');
    }

    public function deleteUser($id) {
        if ((int) $id === Auth::id()) {
            return redirect()->route('admin.users')->with('error', 'Nie możesz usunąć własnego konta.');
        }

        try {
            User::destroy($id);
            return redirect()->route('admin.users')->with('success', 'Użytkownik został usunięty.');
        } catch (\Exception $e) {
            return redirect()->route('admin.users')->with('error', 'Nie udało się usunąć użytkownika. Najpierw usuń jego zapisy na kursy.');
        }
    }

    public function courses() {
        $courses = Course::with('teacher')->paginate(10);
        $teachers = Teacher::all();
        return view('admin.editCourses', compact('courses', 'teachers'));
    }

    public function addCourse(Request $request) {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'language' => 'required|string|max:255',
            'teacher_id' => 'required|exists:teachers,id',
            'image' => 'bail|required|' . self::PICTURE_RULES,
        ]);

        $validatedData['path'] = $this->storePicture($request);
        Course::create($validatedData);

        return redirect()->route('admin.courses')->with('success', 'Kurs został dodany.');
    }   

    public function updateCourse(Request $request, $id) {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'language' => 'required|string|max:255',
            'teacher_id' => 'required|exists:teachers,id',
            'image' => 'bail|sometimes|' . self::PICTURE_RULES,
        ]);

        $course = Course::findOrFail($id);
        $previous = null;
        if ($request->hasFile('image')) {
            $previous = $course->path;
            $validatedData['path'] = $this->storePicture($request);
        }
        $course->update($validatedData);
        $this->deletePicture($previous);

        return redirect()->route('admin.courses')->with('success', 'Kurs został zaktualizowany.');
    }

    public function deleteCourse($id) {
        try {
            $course = Course::findOrFail($id);
            $course->delete();
            $this->deletePicture($course->path);
            return redirect()->route('admin.courses')->with('success', 'Kurs został usunięty.');
        } catch (\Exception $e) {
            return redirect()->route('admin.courses')->with('error', 'Nie udało się usunąć kursu, bo ma lekcje.');
        }
    }

    private function storePicture(Request $request): string
    {
        return substr($request->file('image')->store('img/' . self::PICTURES, 'public'), strlen('img/'));
    }

    /** Only a picture that came from this panel is deleted, never one of the project's own. */
    private function deletePicture(?string $path): void
    {
        if ($path && str_starts_with($path, self::PICTURES . '/')) {
            Storage::disk('public')->delete('img/' . $path);
        }
    }

    public function addLesson(Request $request) {
        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'course_id' => 'required|exists:courses,id',
        ]);

        Lesson::create($validatedData);

        return redirect()->route('admin.courses')->with('success', 'Lekcja została dodana.');
    }

    public function addTeacher(Request $request) {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:teachers,email',
            'phone' => 'required|string|max:15',
        ]);

        Teacher::create($validatedData);

        return redirect()->route('admin.courses')->with('success', 'Nauczyciel został dodany.');
    }

    public function enrollments() {
        $enrollments = Enrollment::with(['user', 'lessons.course'])->paginate(10);
        return view('admin.enrollments', compact('enrollments'));
    }

    public function editEnrollment($id) {
        $enrollment = Enrollment::with('user', 'lessons.course')->findOrFail($id);
        $statuses = Enrollment::STATUSES;
        return view('admin.editEnrollment', compact('enrollment', 'statuses'));
    }

    public function updateEnrollment(Request $request, $id) {
        $enrollment = Enrollment::findOrFail($id);
        $enrollment->update($request->validate(['status' => ['required', Rule::in(Enrollment::STATUSES)]]));

        return redirect()->route('admin.enrollment')->with('success', 'Status zapisu został zaktualizowany.');
    }

    public function deleteEnrollment($id) {
        DB::beginTransaction();
        try {
            $enrollment = Enrollment::findOrFail($id);
            $enrollment->lessons()->detach();
            $enrollment->delete();
            DB::commit();
            return redirect()->route('admin.enrollment')->with('success', 'Zapis został usunięty.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.enrollment')->with('error', 'Nie udało się usunąć zapisu.');
        }
    }
}
