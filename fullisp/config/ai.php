<?php

return [

    /*
    |---------------------------------------------------------------------------
    | Provider
    |---------------------------------------------------------------------------
    |
    | 'none' keeps the platform fully offline and serves the heuristic
    | analysis on its own. Any other value is treated as an OpenAI-compatible
    | chat-completions endpoint, which covers OpenAI, Ollama, LM Studio,
    | vLLM and most local gateways.
    |
    | Everything in this file except the two secrets is only the fallback. A
    | value stored in the settings table as 'ai_<key>' wins at runtime, so an
    | operator can switch provider, model, endpoint or context caps from the
    | admin AI settings screen without editing the environment.
    |
    | api_key and api_token are the exception: they are environment-only and
    | are never written to the database or rendered into a form.
    |
    */

    'provider' => env('AI_PROVIDER', 'none'),

    'model' => env('AI_MODEL', 'gpt-4o-mini'),

    'api_key' => env('AI_API_KEY'),

    'base_url' => rtrim((string) env('AI_BASE_URL', 'https://api.openai.com/v1'), '/'),

    /*
    |---------------------------------------------------------------------------
    | Assistant
    |---------------------------------------------------------------------------
    |
    | The assistant is read-only: it explains and summarises platform data and
    | can never run a command against a router or change a subscription. The
    | grounded analysis below is assembled from an explicit field allow-list so
    | credentials never reach the model.
    |
    */

    'assistant_enabled' => env('AI_ASSISTANT_ENABLED', false),

    'max_tokens' => (int) env('AI_MAX_TOKENS', 2000),

    'timeout' => (int) env('AI_TIMEOUT', 30),

    /*
    | Shared token for the machine-facing API in routes/api.php. Those routes
    | return live subscriber state, so they stay closed until this is set.
    */
    'api_token' => env('AI_API_TOKEN', ''),

    /*
    |---------------------------------------------------------------------------
    | Grounding limits
    |---------------------------------------------------------------------------
    |
    | Caps how much platform data may be placed in a single prompt, so a broad
    | question cannot turn into a full database dump leaving the network.
    |
    */

    'max_clients_in_context' => (int) env('AI_MAX_CLIENTS_IN_CONTEXT', 25),

    'max_routers_in_context' => (int) env('AI_MAX_ROUTERS_IN_CONTEXT', 20),

    'max_alerts_in_context' => (int) env('AI_MAX_ALERTS_IN_CONTEXT', 20),

    /*
    |---------------------------------------------------------------------------
    | Detection thresholds
    |---------------------------------------------------------------------------
    |
    | The defaults the intelligence engine used to hard-code. Each one can be
    | overridden at runtime from the admin AI settings screen, which stores it
    | in the settings table as 'ai_<key>'. Change the env var only to change the
    | fallback for a fresh install.
    |
    | hotspot_device_limit   distinct MACs on one hotspot account before it
    |                        counts as sharing. PPPoE gets its own, smaller
    |                        limit because a second line on the same account is
    |                        rarely legitimate either.
    | churn_score_threshold  score at which a subscriber is reported at risk.
    | router_cpu_threshold   RouterOS cpu-load percentage that raises an alert.
    | router_stale_minutes   minutes since the last sync before a router that
    |                        is nominally online is called stale.
    | dedupe_minutes         window in which an identical open alert is not
    |                        raised again, so a daily job does not flood the list.
    |
    */

    'thresholds' => [
        'hotspot_device_limit' => (int) env('AI_HOTSPOT_DEVICE_LIMIT', 2),
        'pppoe_device_limit' => (int) env('AI_PPPOE_DEVICE_LIMIT', 1),
        'churn_score_threshold' => (int) env('AI_CHURN_SCORE_THRESHOLD', 50),
        'router_cpu_threshold' => (int) env('AI_ROUTER_CPU_THRESHOLD', 90),
        'router_stale_minutes' => (int) env('AI_ROUTER_STALE_MINUTES', 30),
        'dedupe_minutes' => (int) env('AI_DEDUPE_MINUTES', 60),
        'bandwidth_burst_mbps' => (int) env('AI_BANDWIDTH_BURST_MBPS', 100),
        'window_minutes' => (int) env('AI_WINDOW_MINUTES', 15),
    ],

];
