<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Training;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PeopleController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $role = $request->query('role');
        $people = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)).'%';
                $query->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(coalesce(headline, \'\')) like ?', [$like])->orWhereRaw('lower(coalesce(city, \'\')) like ?', [$like]));
            })
            ->when(in_array($role, ['trainer', 'trainee'], true), fn ($query) => $query->where('role', $role))
            ->orderByDesc('is_public')->orderBy('name')->paginate(48, ['id', 'name', 'role', 'headline', 'city', 'is_public'])->withQueryString();
        // Members who keep their profile private are listed by name and role only: no link, headline or city.
        $people->getCollection()->transform(function ($p) {
            if (! $p->is_public) {
                $p->headline = null;
                $p->city = null;
            }

            return $p;
        });

        return view('people.index', ['people' => $people, 'q' => $q, 'role' => $role]);
    }

    public function show(Request $request, User $user)
    {
        $viewer = $request->user();
        abort_unless($user->profileVisibleTo($viewer), 404);
        $trainings = $user->isTrainer() ? Training::where('trainer_id', $user->id)->upcoming()->limit(6)->get() : collect();
        $courses = $user->isTrainer() ? Course::where('trainer_id', $user->id)->where('is_published', true)->limit(6)->get() : collect();
        $rating = $user->isTrainer()
            ? \App\Models\Review::whereIn('training_id', Training::where('trainer_id', $user->id)->select('id'))->selectRaw('avg(rating) as a, count(*) as c')->first()
            : null;

        return view('people.show', [
            'person' => $user,
            'trainings' => $trainings,
            'courses' => $courses,
            'rating' => $rating,
            'posts' => $user->posts()->visible()->latest()->limit(5)->get(),
            // Certificates are public only when the owner opted in (and the profile itself is public or it's their own view).
            'certificates' => $user->show_certificates ? $user->certificates()->orderByDesc('created_at')->limit(30)->get() : collect(),
            'streak' => $user->show_certificates ? \App\Support\Streak::for($user) : null,
            'followersCount' => $user->followers()->count(),
            'isFollowing' => $viewer ? $viewer->isFollowing($user) : false,
            'isMe' => $viewer && (int) $viewer->id === (int) $user->id,
        ]);
    }

    public function follow(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->is_public, 404);
        abort_if((int) $user->id === (int) $request->user()->id, 422, __('لا يمكنك متابعة نفسك.'));
        $request->user()->following()->syncWithoutDetaching([$user->id]);

        return back()->with('status', __('تمت المتابعة.'));
    }

    public function unfollow(Request $request, User $user): RedirectResponse
    {
        $request->user()->following()->detach($user->id);

        return back()->with('status', __('أُلغيت المتابعة.'));
    }

    public function editProfile(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:600'],
            'city' => ['nullable', 'string', 'max:60'],
        ]);
        $request->user()->update($data + ['is_public' => $request->boolean('is_public'), 'accepts_messages' => $request->boolean('accepts_messages'), 'notify_messages' => $request->boolean('notify_messages'), 'show_certificates' => $request->boolean('show_certificates')]);

        return back()->with('status', __('تم حفظ ملفك.'));
    }
}
