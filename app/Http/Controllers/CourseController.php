<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $courses = Course::query()->where('is_published', true)->with('trainer')->withCount('lessons', 'students')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)).'%';
                $query->whereRaw('lower(title) like ?', [$like]);
            })
            ->latest()->limit(48)->get();

        return view('courses.index', ['courses' => $courses, 'q' => $q]);
    }

    public function show(Request $request, Course $course)
    {
        if ($redirect = $course->canonicalRedirect($request, 'courses.show', 'course')) {
            return $redirect;
        }
        $user = $request->user();
        abort_unless($course->is_published || $course->isOwnedBy($user), 404);
        $course->load('trainer', 'lessons');
        $previewIds = $course->lessons->sortBy([['position', 'asc'], ['id', 'asc']])->take(Course::FREE_PREVIEW_LESSONS)->pluck('id')->all();
        $done = $user ? $user->completedLessons()->whereIn('lessons.id', $course->lessons->pluck('id'))->pluck('lessons.id')->all() : [];

        return view('courses.show', [
            'course' => $course,
            'canView' => $course->canViewLessons($user),
            'done' => $done,
            'previewIds' => $previewIds,
        ]);
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);
        $course->students()->syncWithoutDetaching([$request->user()->id]);

        return redirect()->route('courses.show', $course)->with('status', __('تم تسجيلك في الدورة. ابدأ من الدرس الأول.'));
    }

    public function leave(Request $request, Course $course): RedirectResponse
    {
        $course->students()->detach($request->user()->id);

        return redirect()->route('courses.show', $course)->with('status', __('تم إلغاء تسجيلك من الدورة.'));
    }

    public function lesson(Request $request, Course $course, Lesson $lesson)
    {
        abort_unless((int) $lesson->course_id === (int) $course->id, 404);
        $user = $request->user();
        abort_unless($course->is_published || $course->isOwnedBy($user), 404);
        if (! $course->canViewLessons($user) && ! $course->isFreePreview($lesson)) {
            if (! $user) {
                return redirect()->guest(route('login'))->with('status', __('سجّل دخولك لمتابعة باقي دروس الدورة.'));
            }

            return redirect()->route('courses.show', $course)->with('status', __('سجّل في الدورة أولاً لتصل إلى باقي الدروس.'));
        }
        $course->load('lessons');
        $list = $course->lessons->values();
        $idx = $list->search(fn ($l) => (int) $l->id === (int) $lesson->id);

        return view('courses.lesson', [
            'course' => $course,
            'lesson' => $lesson,
            'prev' => $idx > 0 ? $list[$idx - 1] : null,
            'next' => $list[$idx + 1] ?? null,
            'completed' => $user ? $user->completedLessons()->whereKey($lesson->id)->exists() : false,
            'preview' => ! $course->canViewLessons($user),
            'previewIds' => $list->take(Course::FREE_PREVIEW_LESSONS)->pluck('id')->all(),
        ]);
    }

    public function toggleComplete(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        abort_unless((int) $lesson->course_id === (int) $course->id, 404);
        $user = $request->user();
        abort_unless($course->isEnrolled($user), 403, __('سجّل في الدورة أولاً.'));
        $user->completedLessons()->toggle([$lesson->id]);

        return back();
    }
}
