<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantProviderTest extends TestCase
{
    use RefreshDatabase;

    private function passenger(): User
    {
        return User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'phone' => '01000000123']);
    }

    private function configure(array $overrides = []): void
    {
        config()->set('waygo.assistant', array_merge([
            'gemini_key' => null,
            'groq_key' => null,
            'openrouter_key' => null,
            'openai_base' => null,
            'openai_key' => null,
            'free_provider' => false,
            'timeout' => 5,
            'per_user_per_hour' => 40,
            'global_per_day' => 1200,
            'google_places' => false,
        ], $overrides));
    }

    private function geminiOk(string $text = 'الخارجة مدينة هادية وخدماتها أحسن من باقي الواحات.'): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => $text]]]]]];
    }

    public function test_gemini_answers_when_configured(): void
    {
        $this->configure(['gemini_key' => 'test-key']);
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response($this->geminiOk(), 200),
        ]);

        $out = app(AssistantService::class)->answer($this->passenger(), 'ايه رأيك في الحياة في الخارجة؟');

        $this->assertSame('gemini', $out['source']);
        $this->assertStringContainsString('الخارجة', $out['reply']);
    }

    public function test_gemini_rate_limit_falls_through_to_groq(): void
    {
        $this->configure(['gemini_key' => 'test-key', 'groq_key' => 'groq-key']);
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response(['error' => ['code' => 429]], 429, ['Retry-After' => '30']),
            '*api.groq.com*' => Http::response(['choices' => [['message' => ['content' => 'من الخارجة للداخلة حوالي 200 كيلومتر.']]]], 200),
        ]);

        $out = app(AssistantService::class)->answer($this->passenger(), 'ايه رأيك في الحياة في الخارجة؟');

        $this->assertSame('groq', $out['source']);
    }

    public function test_gemini_retired_model_falls_through_to_next_model(): void
    {
        $this->configure(['gemini_key' => 'test-key', 'gemini_model' => 'gemini-old-flash']);
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'gemini-old-flash')) {
                return Http::response(['error' => ['message' => 'models/gemini-old-flash is not found for API version v1beta']], 404);
            }

            return Http::response($this->geminiOk('إجابة من الموديل الاحتياطي.'), 200);
        });

        $out = app(AssistantService::class)->answer($this->passenger(), 'ايه رأيك في الحياة في الخارجة؟');

        $this->assertSame('gemini', $out['source']);
        $this->assertStringContainsString('الاحتياطي', $out['reply']);
    }

    public function test_bad_key_cools_down_and_next_request_skips_provider(): void
    {
        $this->configure(['gemini_key' => 'bad-key', 'groq_key' => 'groq-key']);
        $geminiCalls = 0;
        Http::fake(function (Request $request) use (&$geminiCalls) {
            if (str_contains($request->url(), 'generativelanguage')) {
                $geminiCalls++;

                return Http::response(['error' => ['code' => 401, 'message' => 'API key not valid']], 401);
            }

            return Http::response(['choices' => [['message' => ['content' => 'إجابة من Groq.']]]], 200);
        });

        $svc = app(AssistantService::class);
        $svc->answer($this->passenger(), 'ايه رأيك في الحياة في الخارجة؟');
        $svc->answer($this->passenger(), 'ايه رأيك في الحياة في الداخلة؟');

        $this->assertSame(1, $geminiCalls, 'a 401 must put the provider on cooldown');
    }

    public function test_every_provider_failing_falls_back_to_local_grounded_answer(): void
    {
        $this->configure(['gemini_key' => 'k1', 'groq_key' => 'k2', 'openrouter_key' => 'k3']);
        Http::fake(['*' => Http::response(['error' => 'boom'], 500)]);

        $out = app(AssistantService::class)->answer($this->passenger(), 'ايه رأيك في الحياة في الخارجة؟');

        $this->assertSame('local', $out['source']);
        $this->assertNotSame('', trim($out['reply']));
        $this->assertStringContainsString('الخارجة', $out['reply']);
    }

    public function test_prompt_sent_to_the_model_carries_new_valley_grounding(): void
    {
        $this->configure(['gemini_key' => 'test-key']);
        $sent = '';
        Http::fake(function (Request $request) use (&$sent) {
            $sent = json_encode($request->data(), JSON_UNESCAPED_UNICODE);

            return Http::response($this->geminiOk(), 200);
        });

        app(AssistantService::class)->answer($this->passenger(), 'ايه رأيك في الحياة في الخارجة؟');

        $this->assertStringContainsString('New Valley', $sent);
        $this->assertStringContainsString('الخارجة', $sent);      // grounded facts
        $this->assertStringContainsString('الفرافرة', $sent);      // Farafra fact present
        $this->assertStringContainsString('passenger', $sent);
    }

    public function test_answer_is_cached_and_costs_one_provider_call(): void
    {
        $this->configure(['gemini_key' => 'test-key']);
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;

            return Http::response($this->geminiOk(), 200);
        });

        $svc = app(AssistantService::class);
        $user = $this->passenger();
        $svc->answer($user, 'ايه رأيك في الحياة في الخارجة؟');
        $svc->answer($user, 'ايه رأيك في الحياة في الخارجة؟');

        $this->assertSame(1, $calls);
    }

    public function test_per_user_budget_hands_over_to_local_engine(): void
    {
        $this->configure(['gemini_key' => 'test-key', 'per_user_per_hour' => 1]);
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;

            return Http::response($this->geminiOk(), 200);
        });

        $svc = app(AssistantService::class);
        $user = $this->passenger();
        $first = $svc->answer($user, 'ايه رأيك في الحياة في الخارجة؟');
        $second = $svc->answer($user, 'ايه أحسن حاجة في الداخلة؟');

        $this->assertSame('gemini', $first['source']);
        $this->assertSame('local', $second['source']);
        $this->assertSame(1, $calls);
    }

    public function test_english_question_gets_english_grounded_answer_without_any_key(): void
    {
        $this->configure();

        $out = app(AssistantService::class)->answer($this->passenger(), 'What is special about Farafra?');

        $this->assertSame('en', $out['lang']);
        $this->assertStringContainsString('Farafra', $out['reply']);
    }
}
