<?php

namespace QCode\Agent;

use QCode\QChat\QChatClient;
use QCode\Console\Output;

class ExploreAgent
{
    public function __construct(
        private QChatClient $client,
        private Output $output,
    ) {}

    public function buildPrompt(string $prompt, string $conversationContext = ''): string
    {
        $contextSection = $conversationContext !== ''
            ? "Conversation context (for reference):\n{$conversationContext}\n\n"
            : '';

        return <<<PROMPT
You are a read-only code investigation agent. Your job is only to explore and report — do NOT edit or create any files.

{$contextSection}Task:
{$prompt}

When done, output your findings starting with:
EXPLORE_RESULT:
(followed by your detailed findings)
PROMPT;
    }

    public function run(string $prompt, string $conversationContext = ''): string
    {
        $this->output->info("ExploreAgent running...");
        $response = $this->client->chat($this->buildPrompt($prompt, $conversationContext));
        $this->output->result('ExploreAgent', $response);
        return $response;
    }
}
