<?php

namespace App\Http\Controllers;

use App\Bas\MissingApiKey;
use App\Bas\Tutor;
use App\Models\Discussion;
use App\Models\Turn;
use App\Readings\ReadingLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class DiscussionController extends Controller
{
    public function index(Request $request): View
    {
        return view('discussions.index', [
            'discussions' => $request->user()->discussions()->with('turns')->latest()->get(),
        ]);
    }

    /** Start a part (terms or arguments) on a reading: Bas asks question 1. */
    public function store(Request $request, string $slug, ReadingLibrary $library, Tutor $tutor): RedirectResponse
    {
        $reading = $library->find($slug);
        abort_if($reading === null || ! $reading->isAvailable(), 404);

        $part = $request->validate(['part' => ['required', Rule::in(array_keys(Tutor::PARTS))]])['part'];

        if (! $request->user()->canDiscuss()) {
            return $this->needsKey($request);
        }

        set_time_limit(300);

        $discussion = $request->user()->discussions()->create(['reading_slug' => $slug, 'part' => $part]);

        try {
            $tutor->nextQuestion($discussion);
        } catch (MissingApiKey $e) {
            $discussion->delete();

            return $this->needsKey($request, $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            $discussion->delete();

            return back()->with('error', $this->message($e));
        }

        return redirect()->route('discussions.show', $discussion);
    }

    public function show(Request $request, Discussion $discussion): View
    {
        $this->authorizeOwner($request, $discussion);

        return view('discussions.show', [
            'discussion' => $discussion->load('turns'),
            'reading' => $discussion->reading(),
        ]);
    }

    /** Record a click on one of the set answers. No API call: the feedback was written with the question. */
    public function answer(Request $request, Discussion $discussion): RedirectResponse
    {
        $this->authorizeOwner($request, $discussion);
        $discussion->load('turns');
        abort_if($discussion->isFinished(), 409);

        $question = $discussion->openQuestion() ?? abort(409);
        $choice = (int) $request->validate([
            'choice' => ['required', 'integer', 'min:0', 'max:'.(count($question->options) - 1)],
        ])['choice'];
        $option = $question->options[$choice];

        $discussion->turns()->create([
            'role' => Turn::STUDENT,
            'body' => $option['text'],
            'choice' => $choice,
            'correct' => $option['correct'],
        ]);

        if ($discussion->questionCount() >= Tutor::QUESTIONS) {
            $discussion->forceFill(['finished_at' => now()])->save();
        }

        return redirect()->to(route('discussions.show', $discussion).'#q'.$discussion->questionCount());
    }

    /** Bas asks the next question. */
    public function next(Request $request, Discussion $discussion, Tutor $tutor): RedirectResponse
    {
        $this->authorizeOwner($request, $discussion);
        $discussion->load('turns');
        abort_if($discussion->isFinished() || $discussion->openQuestion() !== null, 409);

        set_time_limit(300);

        try {
            $tutor->nextQuestion($discussion);
        } catch (MissingApiKey $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', $this->message($e));
        }

        return redirect()->to(route('discussions.show', $discussion).'#q'.$discussion->fresh()->questionCount());
    }

    /**
     * Delete a discussion and its turns. Free credit is tracked on the user
     * (server_spend_usd), so deleting doesn't give any back.
     */
    public function destroy(Request $request, Discussion $discussion): RedirectResponse
    {
        $this->authorizeOwner($request, $discussion);

        $discussion->turns()->delete();
        $discussion->delete();

        return redirect()->route('discussions.index')->with('status', 'Discussion deleted.');
    }

    public function finish(Request $request, Discussion $discussion): RedirectResponse
    {
        $this->authorizeOwner($request, $discussion);

        if (! $discussion->isFinished()) {
            $discussion->forceFill(['finished_at' => now()])->save();
        }

        return redirect()->route('discussions.show', $discussion);
    }

    private function needsKey(Request $request, ?string $message = null): RedirectResponse
    {
        $request->session()->put('url.intended', route('home'));

        return redirect()->route('settings')->with('error', $message ?? ($request->user()->server_spend_usd > 0
            ? 'Your free credit is used up. Add your own Anthropic API key to keep going.'
            : 'Add your Anthropic API key to start a discussion.'));
    }

    private function authorizeOwner(Request $request, Discussion $discussion): void
    {
        abort_unless($discussion->user_id === $request->user()->id, 404);
    }

    private function message(Throwable $e): string
    {
        return $e instanceof \RuntimeException
            ? $e->getMessage()
            : 'Bas could not be reached just now. Please try again.';
    }
}
