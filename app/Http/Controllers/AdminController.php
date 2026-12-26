<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Teacher;
use App\Support\Levels;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * The administration panel: courses with their programme, teachers, accounts
 * and enrolments. Every route stands behind IsAdmin (routes/web.php).
 */
class AdminController extends Controller
{
    /** Uploaded course pictures live apart from the ones that belong to the project; the path in the database starts at img/. */
    private const PICTURES = 'uploads';

    private const PICTURE_RULES = 'file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000';

    /**
     * Admin dashboard: totals that link to each managed area, the enrolments that wait for a decision and the newest
     * of the others.
     */
    public function index() {
        $stats = [
            'courses' => Course::count(),
            'users' => User::count(),
            'enrollments' => Enrollment::count(),
            'pending' => Enrollment::where('status', Enrollment::STATUSES[0])->count(),
            'teachers' => Teacher::count(),
            'lessons' => Lesson::count(),
        ];

        $enrollments = Enrollment::with(['user', 'lessons.course'])->latest('id');
        $pendingEnrollments = (clone $enrollments)->where('status', Enrollment::STATUSES[0])->take(10)->get();
        $latestEnrollments = $enrollments->where('status', '!=', Enrollment::STATUSES[0])->take(5)->get();

        return view('admin.index', compact('stats', 'pendingEnrollments', 'latestEnrollments'));
    }

    public function users() {
        $users = User::orderBy('id')->paginate(10);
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
        $courses = Course::query()->forList()->orderBy('id')->paginate(10);

        return view('admin.courses', compact('courses'));
    }

    public function createCourse() {
        return view('admin.course', ['course' => new Course, 'teachers' => $this->teacherNames()]);
    }

    public function editCourse($id) {
        return view('admin.course', ['course' => Course::with('lessons')->findOrFail($id), 'teachers' => $this->teacherNames()]);
    }

    private function teacherNames() {
        return Teacher::orderBy('name')->limit(500)->get(['id', 'name']);
    }

    /** The rules of the course form, the same for a new course and an old one. */
    private function courseRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'language' => 'required|string|max:100',
            'teacher_id' => 'required|integer|exists:teachers,id',
            'level' => ['sometimes', 'nullable', Rule::in(Levels::codes())],
            'price' => 'sometimes|required|integer|min:0|max:100000',
            'days' => 'sometimes|nullable|array|max:7',
            'days.*' => 'integer|between:1,7|distinct',
            'lesson_time' => 'sometimes|nullable|date_format:H:i',
            'placement_hint' => 'sometimes|nullable|string|max:500',
            'outcomes' => 'sometimes|nullable|string|max:2000',
            'phrases' => ['sometimes', 'nullable', 'string', 'max:4000', function (string $field, string $value, \Closure $fail) {
                foreach ($this->lines($value) as $line) {
                    if (! in_array(count(explode('|', $line)), [2, 3], true)) {
                        $fail('Każdy zwrot zapisz w osobnej linii: zwrot | odczyt | tłumaczenie. Odczyt można pominąć.');

                        return;
                    }
                }
            }],
        ];
    }

    /** Turns the text areas and the boxes of the form into what the course keeps. */
    private function courseFields(array $data): array
    {
        if (array_key_exists('days', $data)) {
            $days = array_map('intval', $data['days'] ?? []);
            sort($days);
            $data['lesson_days'] = implode(',', $days) ?: null;
        }
        if (array_key_exists('outcomes', $data)) {
            $data['outcomes'] = $this->lines((string) $data['outcomes']) ?: null;
        }
        if (array_key_exists('phrases', $data)) {
            $data['phrases'] = array_map(function (string $line) {
                $parts = array_map('trim', explode('|', $line));

                return count($parts) === 3 ? [$parts[0], $parts[1] ?: null, $parts[2]] : [$parts[0], null, $parts[1]];
            }, $this->lines((string) $data['phrases'])) ?: null;
        }

        return $data;
    }

    /** @return list<string> */
    private function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), fn (string $line) => $line !== ''));
    }

    public function addCourse(Request $request) {
        $validatedData = $this->courseFields($request->validate($this->courseRules() + ['image' => 'bail|required|' . self::PICTURE_RULES]));

        $validatedData['path'] = $this->storePicture($request);
        $course = Course::create($validatedData);

        return redirect()->route('admin.editCourse', $course->id)->with('success', 'Kurs został dodany. Teraz ułóż program.');
    }

    public function updateCourse(Request $request, $id) {
        $validatedData = $this->courseFields($request->validate($this->courseRules() + ['image' => 'bail|sometimes|' . self::PICTURE_RULES]));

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
            return redirect()->route('admin.courses')->with('error', 'Nie udało się usunąć kursu, bo ma lekcje. Najpierw usuń program.');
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

    private const LESSON_RULES = [
        'title' => 'required|string|max:255',
        'description' => 'required|string|max:2000',
        'minutes' => 'sometimes|required|integer|between:15,300',
    ];

    public function addLesson(Request $request) {
        $lesson = Lesson::create($request->validate(self::LESSON_RULES + ['course_id' => 'required|integer|exists:courses,id']));

        return redirect()->to(route('admin.editCourse', $lesson->course_id).'#program')->with('success', 'Lekcja została dodana.');
    }

    public function updateLesson(Request $request, $id) {
        $lesson = Lesson::findOrFail($id);
        $lesson->update($request->validate(self::LESSON_RULES));

        return redirect()->to(route('admin.editCourse', $lesson->course_id).'#program')->with('success', 'Lekcja została zmieniona.');
    }

    /** A lesson somebody is enrolled for stays: their timetable is made of it. */
    public function deleteLesson($id) {
        $lesson = Lesson::findOrFail($id);
        $back = redirect()->to(route('admin.editCourse', $lesson->course_id).'#program');
        if ($lesson->enrollments()->exists()) {
            return $back->with('error', 'Tej lekcji nie można usunąć, bo ktoś jest na nią zapisany.');
        }
        $lesson->delete();

        return $back->with('success', 'Lekcja została usunięta.');
    }

    public function teachers() {
        $teachers = Teacher::withCount('courses')->orderBy('id')->paginate(10);

        return view('admin.teachers', compact('teachers'));
    }

    private function teacherRules(?Teacher $teacher = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('teachers', 'email')->ignore($teacher)],
            'phone' => 'required|string|max:15',
            'bio' => 'sometimes|nullable|string|max:1000',
        ];
    }

    public function addTeacher(Request $request) {
        Teacher::create($request->validate($this->teacherRules()));

        return redirect()->route('admin.teachers')->with('success', 'Lektor został dodany.');
    }

    public function updateTeacher(Request $request, $id) {
        $teacher = Teacher::findOrFail($id);
        $teacher->update($request->validate($this->teacherRules($teacher)));

        return redirect()->route('admin.teachers')->with('success', 'Dane lektora zostały zmienione.');
    }

    public function enrollments(Request $request) {
        $status = in_array($request->query('status'), Enrollment::STATUSES, true) ? $request->query('status') : null;
        $enrollments = Enrollment::with(['user', 'lessons.course'])->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(10);
        $counts = Enrollment::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.enrollments', compact('enrollments', 'status', 'counts'));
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
