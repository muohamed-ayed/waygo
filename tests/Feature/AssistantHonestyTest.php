<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The assistant answers the question that was asked, and says so plainly when it cannot.
 *
 * A clothes question in Kharga used to match the Kharga area entry on the town name alone and
 * come back as ride and food text. These tests pin the honest behaviour in both languages.
 */
class AssistantHonestyTest extends TestCase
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

    private function ask(string $question, ?array $here = null): array
    {
        return app(AssistantService::class)->answer($this->passenger(), $question, [], $here);
    }

    private function assertNothingUnrelated(string $reply): void
    {
        foreach (['مطعم', 'أكل', 'اكل', 'ميكروباص', 'اقتصادي', 'شارك رحلتك', 'احجز عربية', 'restaurant', 'food', 'microbus', 'economy car', 'share your trip'] as $word) {
            $this->assertStringNotContainsString($word, $reply, "the reply carried unrelated content: {$word}");
        }
    }

    public function test_his_clothes_question_gets_the_honest_reply(): void
    {
        $this->configure();

        $out = $this->ask('فين اشتري هدوم في الخارجة');

        $this->assertSame('local', $out['source']);
        $this->assertStringContainsString('مش عارف', $out['reply']);
        $this->assertStringContainsString('أسعار الخطوط', $out['reply']);
        $this->assertStringNotContainsString('الخارجة عاصمة', $out['reply'], 'the area entry must not answer a clothes question');
        $this->assertNothingUnrelated($out['reply']);
    }

    public function test_a_clothes_question_in_english_gets_the_honest_reply(): void
    {
        $this->configure();

        $out = $this->ask('where can i buy clothes in kharga');

        $this->assertSame('local', $out['source']);
        $this->assertStringContainsString("I don't know", $out['reply']);
        $this->assertStringNotContainsString('Kharga is the capital', $out['reply']);
        $this->assertNothingUnrelated($out['reply']);
    }

    public function test_a_clothes_question_never_reaches_the_ai_provider(): void
    {
        $this->configure(['gemini_key' => 'test-key']);
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'جرّب تروح تتمشى وتصفّي دماغك، واحجز عربية اقتصادية وشارك الرحلة مع أصحابك. بتحب أكل إيه؟']]]]],
            ], 200),
        ]);

        $out = $this->ask('فين اشتري هدوم في الخارجة');

        $this->assertStringContainsString('مش عارف', $out['reply']);
        $this->assertNothingUnrelated($out['reply']);
        Http::assertNothingSent();
    }

    public function test_a_question_the_app_covers_still_answers_locally(): void
    {
        $this->configure();

        $out = $this->ask('ازاي احجز من الخارجة للداخلة');

        $this->assertSame('local', $out['source']);
        $this->assertStringContainsString('نقطة الانطلاق', $out['reply']);
        $this->assertStringNotContainsString('مش عارف', $out['reply']);
    }

    public function test_a_plain_area_question_still_gets_the_area_answer(): void
    {
        $this->configure();

        $out = $this->ask('الخارجة');

        $this->assertSame('local', $out['source']);
        $this->assertStringContainsString('عاصمة', $out['reply']);
    }

    public function test_a_nearby_pharmacy_question_still_works(): void
    {
        $this->configure();
        Http::fake([
            '*overpass*' => Http::response(['elements' => [
                ['lat' => 25.4400, 'lon' => 30.5500, 'tags' => ['name' => 'صيدلية النور']],
            ]], 200),
        ]);

        $out = $this->ask('أقرب صيدلية', [25.4400, 30.5500]);

        $this->assertSame('places', $out['source']);
        $this->assertStringContainsString('صيدلية النور', $out['reply']);
    }
}
