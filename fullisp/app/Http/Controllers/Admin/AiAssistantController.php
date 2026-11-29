<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Services\AiAssistantService;
use Illuminate\Http\Request;

/**
 * Operator-facing entry point to the grounded assistant.
 *
 * The assistant only ever sees the allow-listed facts in
 * `AiAssistantService::groundedContext()`, so this endpoint needs to keep the
 * operator's own scope: a question may be about a router, and that router has
 * to belong to the admin asking.
 */
class AiAssistantController extends Controller
{
    public function __construct(private readonly AiAssistantService $assistant) {}

    public function ask(Request $request)
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
            'router_id' => ['nullable', 'integer', 'exists:routers,id'],
        ]);

        $router = null;

        if ($data['router_id'] ?? null) {
            $router = Router::find($data['router_id']);

            abort_unless($router && (int) $router->admin_id === (int) auth('admin')->id(), 403);
        }

        $result = $this->assistant->ask($data['question'], $router);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('ai_answer', $result);
    }
}
