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

    public function buildPrompt(
        string $prompt,
        string $exploreContext = '',
        string $reviewFeedback = '',
        string $conversationContext = '',
    ): string {
        $contextSection = $conversationContext !== ''
            ? "Conversation context (for reference):\n{$conversationContext}\n\n"
            : '';

        $exploreSection = $exploreContext !== ''
            ? "Context from investigation:\n{$exploreContext}\n\n"
            : '';

        $feedbackSection = $reviewFeedback !== ''
            ? "Previous attempt was rejected. Reviewer feedback:\n{$reviewFeedback}\nPlease fix the issues and try again.\n\n"
            : '';

        return <<<PROMPT
You are a code generation and editing agent. Use all available tools to complete the task.

{$contextSection}{$exploreSection}{$feedbackSection}Task:
{$prompt}

When done, output a summary starting with:
BUILD_RESULT:
(followed by what you did)
PROMPT;
    }

    public function run(
        string $prompt,
        string $exploreContext = '',
        string $reviewFeedback = '',
        string $conversationContext = '',
    ): string {
        $this->output->info("BuildAgent running...");
        $response = $this->client->chat($this->buildPrompt($prompt, $exploreContext, $reviewFeedback, $conversationContext));
        $this->output->result('BuildAgent', $response);
        return $response;
    }
}
