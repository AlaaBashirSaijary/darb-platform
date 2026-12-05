<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Models\Track;
use App\Models\Training;
use App\Rules\CoverImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrainerTrackController extends Controller
{
    public function index(Request $request)
    {
        $tracks = $request->user()->tracks()->withCount([
            'sessions',
            'enrollments as members_count' => fn ($q) => $q->where('status', 'confirmed'),
            'enrollments as pending_count' => fn ($q) => $q->where('status', 'pending'),
        ])->latest()->get();

        return view('trainer.tracks.index', ['tracks' => $tracks]);
    }

    public function create()
    {
        return view('trainer.tracks.form', ['track' => new Track(['category' => 'skills', 'currency' => 'USD', 'price' => 0]), 'action' => route('trainer.tracks.store')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $track = new Track($this->attributes($request));
        $track->trainer_id = $request->user()->id;
        $track->fill(Image::coverChanges($request, $request->user()));
        $track->save();

        return redirect()->route('trainer.tracks.edit', $track)->with('status', __('تم إنشاء المسار. أضف جلساته من الزر أدناه.'));
    }

    public function edit(Request $request, Track $track)
    {
        $this->authorizeOwner($request, $track);

        return view('trainer.tracks.form', [
            'track' => $track, 'action' => route('trainer.tracks.update', $track),
            'sessions' => $track->sessions()->withCount('holders')->get(),
            'members' => $track->enrollments()->with('user')->where('status', 'confirmed')->orderBy('created_at')->get(),
            'pending' => $track->enrollments()->with(['user', 'track'])->where('status', 'pending')->orderBy('created_at')->get(),
        ]);
    }

    public function update(Request $request, Track $track): RedirectResponse
    {
        $this->authorizeOwner($request, $track);
        $attrs = $this->attributes($request);
        // Changing the price after people paid would make the books inconsistent; keep it locked once anyone enrolled.
        if ($track->enrollments()->whereIn('status', ['confirmed', 'pending'])->exists()) {
            unset($attrs['price'], $attrs['currency']);
        }
        if (! empty($attrs['capacity']) && $attrs['capacity'] < $track->holdersCount()) {
            return back()->withInput()->withErrors(['capacity' => __('لا يمكن أن يقل عدد المقاعد عن عدد المسجّلين الحاليين.')]);
        }
        if (($attrs['is_published'] ?? false) && ! $track->sessions()->exists()) {
            return back()->withInput()->withErrors(['is_published' => __('أضف جلسة واحدة على الأقل قبل نشر المسار.')]);
        }
        $track->fill($attrs);
        $track->fill(Image::coverChanges($request, $request->user(), $track->cover_key));
        $track->save();

        return back()->with('status', __('تم حفظ المسار.'));
    }

    public function destroy(Request $request, Track $track): RedirectResponse
    {
        $this->authorizeOwner($request, $track);
        if ($track->enrollments()->whereIn('status', ['confirmed', 'pending'])->exists()) {
            return back()->with('error', __('لا يمكن حذف مسار فيه مسجّلون.'));
        }
        Image::forget($track->cover_key);
        $track->delete();

        return redirect()->route('trainer.tracks.index')->with('status', __('تم حذف المسار.'));
    }

    private function attributes(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'category' => ['required', Rule::in(array_keys(Training::CATEGORIES))],
            'price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'currency' => ['required', Rule::in(config('app.currencies'))],
            'pay_instructions' => [Rule::requiredIf(fn () => (float) $request->input('price') > 0), 'nullable', 'string', 'max:1000'],
            'capacity' => ['nullable', 'integer', 'between:1,1000'],
            'cover' => ['nullable', new CoverImage],
            'remove_cover' => ['sometimes', 'boolean'],
        ], ['pay_instructions.required' => __('اكتب طريقة الدفع (رقم المحفظة أو الحساب) ليعرف المتدرّب أين يحوّل.')]);
        $price = round((float) ($data['price'] ?? 0), 2);

        return [
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'category' => $data['category'],
            'price' => $price, 'currency' => $data['currency'], 'pay_instructions' => $price > 0 ? $data['pay_instructions'] : null,
            'capacity' => $data['capacity'] ?? null, 'is_published' => $request->boolean('is_published'),
        ];
    }

    private function authorizeOwner(Request $request, Track $track): void
    {
        abort_unless($track->isOwnedBy($request->user()), 403, __('هذا المسار ليس من مساراتك.'));
    }
}
