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

    public function run(string $prompt): string
    {
        $this->output->info("ExploreAgent running...");

        $fullPrompt = <<<PROMPT
You are a read-only code investigation agent. Your job is only to explore and report — do NOT edit or create any files.

Task:
{$prompt}

When done, output your findings starting with:
EXPLORE_RESULT:
(followed by your detailed findings)
PROMPT;

        $response = $this->client->chat($fullPrompt);
        $this->output->result('ExploreAgent', $response);

        return $response;
    }
}
