<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * L'assistant IA local a ete retire au profit du chat Dialo (decision du
 * 10/12/2026), mais ses tables sont conservees : aucune donnee n'est supprimee.
 */
class AiChatSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_ai_chat_tables_are_kept(): void
    {
        foreach (['ai_chat_settings', 'ai_knowledge_sources', 'ai_knowledge_chunks', 'ai_chat_sessions', 'ai_chat_messages', 'ai_chat_leads'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to be kept.");
        }
    }

    public function test_local_assistant_routes_are_gone(): void
    {
        $this->post('/ai-chat/message', ['message' => 'Bonjour'])->assertNotFound();
        $this->assertFalse(app('router')->has('admin.ai.knowledge.index'));
    }
}
