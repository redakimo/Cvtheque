<?php

namespace App\Http\Controllers;

use App\Models\AssistantConversation;
use App\Services\Assistant\AssistantException;
use App\Services\Assistant\AssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Conseiller carrière (/candidat/assistant) et assistant recrutement
 * (/recruteur/assistant) : même contrôleur, public fixé par la route.
 */
class AssistantController extends Controller
{
    public function __construct(private readonly AssistantService $assistant)
    {
    }

    public function index(Request $request): View
    {
        $audience = $this->audience($request);

        return view('assistant.index', [
            'audience' => $audience,
            'available' => $this->assistant->isAvailable(),
            'conversations' => $this->conversations($request, $audience),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAvailable();
        $audience = $this->audience($request);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => __('assistant.consent_required'),
        ]);

        $conversation = $this->assistant->start($request->user(), $audience, $data['message']);

        return redirect()->route("{$this->prefix($audience)}.assistant.show", $conversation);
    }

    public function show(Request $request, AssistantConversation $conversation): View
    {
        $this->authorizeConversation($request, $conversation);

        return view('assistant.show', [
            'audience' => $conversation->audience,
            'conversation' => $conversation,
            'conversations' => $this->conversations($request, $conversation->audience),
            'available' => $this->assistant->isAvailable(),
            'maxQuestions' => $this->assistant->maxQuestions(),
        ]);
    }

    public function message(Request $request, AssistantConversation $conversation): RedirectResponse
    {
        $this->authorizeConversation($request, $conversation);
        $this->ensureAvailable();

        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        try {
            $this->assistant->ask($conversation, $data['message']);
        } catch (AssistantException $e) {
            return back()->withInput()->withErrors(['message' => $e->getMessage()]);
        }

        return redirect()->route("{$this->prefix($conversation->audience)}.assistant.show", $conversation);
    }

    public function retry(Request $request, AssistantConversation $conversation): RedirectResponse
    {
        $this->authorizeConversation($request, $conversation);
        $this->ensureAvailable();

        try {
            $this->assistant->retry($conversation);
        } catch (AssistantException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back();
    }

    /** État du tour en cours, interrogé par la page pendant le traitement. */
    public function status(Request $request, AssistantConversation $conversation): JsonResponse
    {
        $this->authorizeConversation($request, $conversation);

        return response()->json([
            'status' => $conversation->status,
            'messages' => count($conversation->transcript),
        ]);
    }

    public function destroy(Request $request, AssistantConversation $conversation): RedirectResponse
    {
        $this->authorizeConversation($request, $conversation);
        $conversation->delete();

        return redirect()->route("{$this->prefix($conversation->audience)}.assistant.index")
            ->with('success', __('assistant.deleted'));
    }

    /** Réponse de l'assistant en HTML : Markdown, HTML brut échappé, liens sûrs. */
    public static function render(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    private function conversations(Request $request, string $audience)
    {
        return AssistantConversation::where('user_id', $request->user()->id)
            ->where('audience', $audience)
            ->latest('last_message_at')
            ->get(['id', 'uuid', 'title', 'status', 'last_message_at']);
    }

    private function audience(Request $request): string
    {
        return $request->route()->defaults['audience'] ?? 'candidate';
    }

    private function prefix(string $audience): string
    {
        return $audience === 'recruiter' ? 'recruiter' : 'candidate';
    }

    private function authorizeConversation(Request $request, AssistantConversation $conversation): void
    {
        abort_unless(
            $conversation->user_id === $request->user()->id && $conversation->audience === $this->audience($request),
            404
        );
    }

    private function ensureAvailable(): void
    {
        abort_unless($this->assistant->isAvailable(), 503, __('assistant.disabled'));
    }
}
