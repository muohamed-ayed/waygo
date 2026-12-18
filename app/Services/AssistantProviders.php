<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Multi-provider AI layer for the WAYGO assistant.
 *
 * Chain (first configured provider that answers wins):
 *   gemini -> groq -> openrouter -> custom OpenAI-compatible -> anonymous (off by default)
 * The local grounded engine in AssistantService is the final fallback, so the chat
 * always answers even with no key, no network or every provider rate limited.
 *
 * Every provider is a normal free-tier API key set in .env. Nothing here needs a paid plan.
 * Failures are isolated: a provider that returns 401/429/5xx is put on a short cooldown so
 * the next message goes straight to the next provider instead of waiting on a dead one.
 */
class AssistantProviders
{
    private array $cfg;

    /** Reads the assistant's provider settings. */
    public function __construct(?array $config = null)
    {
        $this->cfg = $config ?? (array) config('waygo.assistant', []);
    }

    /** Providers that have a key/base URL configured, in try order. */
    public function chain(): array
    {
        $chain = [];
        if ($this->val('gemini_key')) {
            $chain[] = 'gemini';
        }
        if ($this->val('groq_key')) {
            $chain[] = 'groq';
        }
        if ($this->val('openrouter_key')) {
            $chain[] = 'openrouter';
        }
        if ($this->val('openai_base') && $this->val('openai_key')) {
            $chain[] = 'openai';
        }
        if (! empty($this->cfg['free_provider'])) {
            $chain[] = 'anonymous';
        }

        return $chain;
    }

    /** Human-readable state for the admin diagnostics panel. */
    public function status(): array
    {
        $out = [];
        foreach ($this->chain() as $name) {
            $out[$name] = $this->cooling($name) ? 'cooling down' : 'ready';
        }

        return $out;
    }

    /**
     * @param  array<int, array{role:string, text:string}>  $history
     * @return array{text:string, provider:string}|null
     */
    public function ask(string $system, array $history, string $message): ?array
    {
        foreach ($this->chain() as $name) {
            if ($this->cooling($name)) {
                continue;
            }
            $text = $name === 'gemini'
                ? $this->gemini($system, $history, $message)
                : $this->openaiCompatible($name, $system, $history, $message);
            if ($text !== null) {
                Cache::forget($this->coolKey($name));

                return ['text' => $text, 'provider' => $name];
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------ *
     |  Gemini (Google AI Studio free tier)
     * ------------------------------------------------------------------ */

    private function gemini(string $system, array $history, string $message): ?string
    {
        $contents = [];
        foreach (array_slice($history, -6) as $h) {
            $contents[] = [
                'role' => ($h['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => mb_substr((string) ($h['text'] ?? ''), 0, 500)]],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        $models = $this->models('gemini_model', [
            'gemini-flash-lite-latest',
            'gemini-3.1-flash-lite',
            'gemini-2.5-flash-lite',
            'gemini-flash-latest',
            'gemini-2.5-flash',
        ]);

        foreach ($models as $model) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
            $res = $this->send('gemini', 'post', $url, [
                'headers' => ['x-goog-api-key' => $this->val('gemini_key'), 'Content-Type' => 'application/json'],
                'json' => [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => $contents,
                    // No thinkingConfig here: Gemini 3 flash-lite rejects it with 400 INVALID_ARGUMENT.
                    'generationConfig' => [
                        'maxOutputTokens' => 700,
                        'temperature' => 0.5,
                    ],
                ],
            ]);
            if ($res === null) {
                return null;
            }
            if ($res->successful()) {
                return $this->clean($res->json('candidates.0.content.parts.0.text'));
            }
            // 401/403 means the key itself is wrong: stop. Everything else (retired model, 429 quota,
            // 503 high demand, 400 invalid arg) is worth trying with the next model in the list.
            if (in_array($res->status(), [401, 403], true)) {
                return null;
            }
            // try the next model in the list
        }

        return null;
    }

    /* ------------------------------------------------------------------ *
     |  OpenAI-compatible providers (Groq, OpenRouter, custom base, anonymous)
     * ------------------------------------------------------------------ */

    private function openaiCompatible(string $name, string $system, array $history, string $message): ?string
    {
        $ep = $this->endpoints()[$name] ?? null;
        if (! $ep) {
            return null;
        }

        $messages = [['role' => 'system', 'content' => $system]];
        foreach (array_slice($history, -6) as $h) {
            $messages[] = [
                'role' => ($h['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user',
                'content' => mb_substr((string) ($h['text'] ?? ''), 0, 400),
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        foreach ($ep['models'] as $model) {
            $body = ['model' => $model, 'messages' => $messages, 'max_tokens' => 700, 'temperature' => 0.5];
            $headers = ['Content-Type' => 'application/json'] + $ep['headers'];
            if ($ep['key']) {
                $headers['Authorization'] = 'Bearer ' . $ep['key'];
            }

            if ($name === 'anonymous' && ! $this->anonymousSlotFree()) {
                return null;
            }

            $res = $this->send($name, 'post', $ep['url'], ['headers' => $headers, 'json' => $body]);
            if ($name === 'anonymous') {
                $this->markAnonymousSent();
            }
            if ($res === null) {
                return null;
            }
            if ($res->successful()) {
                return $this->clean($res->json('choices.0.message.content'));
            }
            if (! $this->isModelProblem($res)) {
                return null;
            }
        }

        return null;
    }

    /** The provider endpoints and the keys they use. */
    private function endpoints(): array
    {
        return [
            'groq' => [
                'url' => 'https://api.groq.com/openai/v1/chat/completions',
                'key' => (string) $this->val('groq_key'),
                'models' => $this->models('groq_model', ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'openai/gpt-oss-20b']),
                'headers' => [],
            ],
            'openrouter' => [
                'url' => 'https://openrouter.ai/api/v1/chat/completions',
                'key' => (string) $this->val('openrouter_key'),
                'models' => $this->models('openrouter_model', [
                    'meta-llama/llama-3.3-70b-instruct:free',
                    'deepseek/deepseek-chat-v3-0324:free',
                    'google/gemma-3-27b-it:free',
                ]),
                'headers' => [
                    'HTTP-Referer' => (string) (config('app.url') ?: 'https://waygo.local'),
                    'X-Title' => 'WAYGO',
                ],
            ],
            'openai' => [
                'url' => rtrim((string) $this->val('openai_base'), '/') . '/chat/completions',
                'key' => (string) $this->val('openai_key'),
                'models' => $this->models('openai_model', ['gpt-4o-mini']),
                'headers' => [],
            ],
            'anonymous' => [
                'url' => 'https://text.pollinations.ai/openai',
                'key' => null,
                'models' => ['openai-fast'],
                'headers' => [],
            ],
        ];
    }

    /* ------------------------------------------------------------------ *
     |  Transport, cooldowns, limits
     * ------------------------------------------------------------------ */

    private function send(string $name, string $method, string $url, array $payload)
    {
        $timeout = max(5, (int) ($this->cfg['timeout'] ?? 12));
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $res = Http::connectTimeout(5)->timeout($timeout)->withHeaders($payload['headers'])->{$method}($url, $payload['json'] ?? []);
            } catch (\Throwable $e) {
                Log::info("assistant {$name} transport failed: " . $e->getMessage());
                $res = null;
            }

            if ($res === null) {
                if ($attempt === 2) {
                    $this->cooldown($name, 120);

                    return null;
                }
                usleep(300000);
                continue;
            }

            if ($res->successful()) {
                return $res;
            }

            $status = $res->status();
            if ($status === 429) {
                // Free-tier quota: back off this provider, the next one in the chain answers.
                $this->cooldown($name, (int) ($res->header('Retry-After') ?: 60));
                Log::info("assistant {$name} rate limited");

                return null;
            }
            if ($status >= 500 && $attempt === 1) {
                usleep(300000);
                continue;
            }
            if ($status >= 500) {
                $this->cooldown($name, 120);
            } elseif (in_array($status, [401, 403], true)) {
                $this->cooldown($name, 900); // bad key: stop hammering it
            }

            return $res;
        }

        return null;
    }

    /** A 404/400 that mentions the model means "try the next model", anything else is a real failure. */
    private function isModelProblem($res): bool
    {
        if (! in_array($res->status(), [400, 404], true)) {
            return false;
        }
        $body = mb_strtolower((string) $res->body());

        return str_contains($body, 'model') && (str_contains($body, 'not found') || str_contains($body, 'decommission') || str_contains($body, 'does not exist') || str_contains($body, 'not supported') || str_contains($body, 'invalid model') || str_contains($body, 'not_found'));
    }

    /** Whether this provider is in a cooldown. */
    private function cooling(string $name): bool
    {
        try {
            return (bool) Cache::get($this->coolKey($name));
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Starts a cooldown for a provider. */
    private function cooldown(string $name, int $seconds): void
    {
        try {
            Cache::put($this->coolKey($name), true, now()->addSeconds(max(30, $seconds)));
        } catch (\Throwable $e) {
            // cache unavailable: no cooldown, next request simply tries again
        }
    }

    /** The cache key a provider's cooldown is stored under. */
    private function coolKey(string $name): string
    {
        return 'waygo.assist.cool.' . $name;
    }

    /** Anonymous provider: at most one request every 45 s and a daily cap, per server IP. */
    private function anonymousSlotFree(): bool
    {
        try {
            if ((int) Cache::get('waygo.assist.anon.day.' . now('UTC')->format('Ymd'), 0) >= 90) {
                return false;
            }

            return Cache::lock('waygo.assist.anon.lock', 45)->get();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Counts one anonymous request against its daily limit. */
    private function markAnonymousSent(): void
    {
        try {
            $key = 'waygo.assist.anon.day.' . now('UTC')->format('Ymd');
            Cache::put($key, (int) Cache::get($key, 0) + 1, now()->addDay());
        } catch (\Throwable $e) {
            // counter is best effort
        }
    }

    /** The model list for a provider, from the settings or the defaults. */
    private function models(string $key, array $defaults): array
    {
        $value = trim((string) ($this->cfg[$key] ?? ''));
        if ($value === '') {
            return $defaults;
        }
        $list = array_values(array_filter(array_map('trim', explode(',', $value))));
        foreach ($defaults as $d) {
            if (! in_array($d, $list, true)) {
                $list[] = $d;
            }
        }

        return $list;
    }

    /** One assistant setting. */
    private function val(string $key)
    {
        return $this->cfg[$key] ?? null;
    }

    /** Trims a provider's answer and drops an empty one. */
    private function clean(?string $text): ?string
    {
        $text = trim((string) $text);
        $text = preg_replace('/\s{3,}/u', "\n", $text);

        return $text === '' ? null : mb_substr($text, 0, 1200);
    }
}
