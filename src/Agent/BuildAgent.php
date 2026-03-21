<?php

namespace QCode\Agent;

use QCode\QChat\QChatClient;
use QCode\Console\Output;

class BuildAgent
{
    public function __construct(
        private QChatClient $client,
        private Output $output,
    ) {}

    public function run(string $prompt, string $context = ''): string
    {
        $this->output->info("BuildAgent running...");

        $contextSection = $context !== ''
            ? "Context from previous investigation:\n{$context}\n\n"
            : '';

        $fullPrompt = <<<PROMPT
You are a code generation and editing agent. Use all available tools to complete the task.

{$contextSection}Task:
{$prompt}

When done, output a summary starting with:
BUILD_RESULT:
(followed by what you did)
PROMPT;

        $response = $this->client->chat($fullPrompt);
        $this->output->result('BuildAgent', $response);

        return $response;
    }
}
