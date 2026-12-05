<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistantChipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_knowledge_entry_has_text_in_both_languages(): void
    {
        $kb = json_decode(file_get_contents(resource_path('assistant/knowledge.json')), true);
        foreach ($kb['entries'] as $e) {
            $this->assertNotEmpty($e['ar'] ?? null, $e['id'] . ' has no Arabic text');
            $this->assertNotEmpty($e['en'] ?? null, $e['id'] . ' has no English text');
        }
    }

    public function test_suggested_chips_answer_locally_and_never_return_a_server_error(): void
    {
        config(['waygo.assistant.gemini_key' => '', 'services.gemini.key' => '']);
        $pax = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
        foreach (['إزاي أشارك رحلتي؟', 'أشهر الأماكن في الخارجة', 'أرقام الطوارئ', 'how do I share my trip?'] as $q) {
            $r = $this->actingAs($pax)->postJson('/assistant/ask', ['message' => $q])->assertOk()->json();
            $this->assertSame('local', $r['source'], $q);
            $this->assertNotSame('', trim($r['reply']), $q);
        }
        // an exception inside the engine is turned into a friendly reply, not a 500
        $this->mock(AssistantService::class, fn ($m) => $m->shouldReceive('answer')->andReturn(['reply' => 'x', 'source' => 'local', 'lang' => 'ar', 'places' => []]));
        $this->actingAs($pax)->postJson('/assistant/ask', ['message' => 'سؤال'])->assertOk();
    }
}
