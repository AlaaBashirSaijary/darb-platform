<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseRequest;
use App\Http\Requests\LessonRequest;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrainerCourseController extends Controller
{
    public function index(Request $request)
    {
        return view('trainer.courses', [
            'courses' => $request->user()->courses()->withCount('lessons', 'students')->latest()->get(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = $request->user()->courses()->create($request->safe()->except('is_published') + ['is_published' => $request->boolean('is_published')]);

        return redirect()->route('trainer.courses.edit', $course)->with('status', __('تم إنشاء الدورة. أضف دروسك الآن.'));
    }

    public function edit(Request $request, Course $course)
    {
        $this->own($request, $course);

        return view('trainer.course-edit', ['course' => $course->load('lessons')]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $this->own($request, $course);
        $course->update($request->safe()->except('is_published') + ['is_published' => $request->boolean('is_published')]);

        return back()->with('status', __('تم حفظ الدورة.'));
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $this->own($request, $course);
        $course->delete();

        return redirect()->route('trainer.courses')->with('status', __('تم حذف الدورة.'));
    }

    public function storeLesson(LessonRequest $request, Course $course): RedirectResponse
    {
        $this->own($request, $course);
        $data = $request->validated();
        $data['position'] = $data['position'] ?? (($course->lessons()->max('position') ?? 0) + 1);
        $course->lessons()->create($data);

        return back()->with('status', __('تمت إضافة الدرس.'));
    }

    public function updateLesson(LessonRequest $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $this->own($request, $course);
        abort_unless((int) $lesson->course_id === (int) $course->id, 404);
        $data = $request->validated();
        $data['position'] = $data['position'] ?? $lesson->position;
        $lesson->update($data);

        return back()->with('status', __('تم تحديث الدرس.'));
    }

    public function destroyLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $this->own($request, $course);
        abort_unless((int) $lesson->course_id === (int) $course->id, 404);
        $lesson->delete();

        return back()->with('status', __('تم حذف الدرس.'));
    }

    private function own(Request $request, Course $course): void
    {
        abort_unless($course->isOwnedBy($request->user()), 403, __('هذه الدورة ليست من دوراتك.'));
    }
}
