<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\User;
use App\Services\AssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A rider who asks how to travel between two towns must get the real line, the seat
 * price and a link, not a general blurb about the first town mentioned.
 */
class AssistantIntercityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\IntercitySeeder::class);
    }

    private function ask(string $question, string $lang = 'ar'): array
    {
        config(['waygo.assistant.gemini_key' => '', 'services.gemini.key' => '']);
        $user = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);

        return app(AssistantService::class)->answer($user, $question);
    }

    public function test_a_question_between_two_towns_answers_with_the_line_price(): void
    {
        $this->assertGreaterThan(0, IntercityRoute::query()->active()->count(), 'the intercity lines are seeded');

        $reply = $this->ask('كيف أروح من الخارجة للداخلة؟')['reply'];

        $this->assertStringContainsString('سعر المقعد', $reply);
        $this->assertStringContainsString('جنيه', $reply);
        $this->assertMatchesRegularExpression('/\d+/u', $reply);
        $this->assertStringContainsString('/intercity/', $reply);
    }

    public function test_the_answer_follows_the_direction_the_rider_asked_for(): void
    {
        $forward = $this->ask('كيف أروح من الخارجة للداخلة؟')['reply'];
        $back = $this->ask('كيف أروح من الداخلة للخارجة؟')['reply'];

        $this->assertStringContainsString('الخارجة ← الداخلة', $forward);
        $this->assertStringContainsString('الداخلة ← الخارجة', $back);
    }

    public function test_an_english_question_is_answered_in_english(): void
    {
        $reply = $this->ask('how do I get from Kharga to Dakhla?')['reply'];

        $this->assertStringContainsString('seat price', $reply);
        $this->assertStringContainsString('EGP', $reply);
    }

    public function test_a_question_about_one_town_only_keeps_the_place_answer(): void
    {
        $reply = $this->ask('أشهر الأماكن في الخارجة')['reply'];

        $this->assertStringNotContainsString('سعر المقعد', $reply);
    }
}
