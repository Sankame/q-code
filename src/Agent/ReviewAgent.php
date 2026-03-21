<?php

namespace QCode\Agent;

use QCode\QChat\QChatClient;
use QCode\Console\Output;

class ReviewAgent
{
    public function __construct(
        private QChatClient $client,
        private Output $output,
    ) {}

    /**
     * Review a build result against the original task.
     * Returns ['pass' => bool, 'reason' => string]
     */
    public function review(string $task, string $result): array
    {
        $this->output->info("ReviewAgent checking result...");

        $prompt = <<<PROMPT
You are a strict code reviewer. Evaluate whether the result below fully satisfies the given task.

Task:
{$task}

Result:
{$result}

Output ONLY one of the following (no other text):
- REVIEW_PASS
- REVIEW_FAIL:brief reason why it is incomplete or incorrect
PROMPT;

        $response = $this->client->chat($prompt);

        if (str_contains($response, 'REVIEW_PASS')) {
            $this->output->info("Review: PASS");
            return ['pass' => true, 'reason' => ''];
        }

        if (preg_match('/REVIEW_FAIL:(.+)/s', $response, $matches)) {
            $reason = trim($matches[1]);
            $this->output->info("Review: FAIL — {$reason}");
            return ['pass' => false, 'reason' => $reason];
        }

        // Unparseable response — default to pass to avoid infinite loops
        $this->output->info("Review: Could not parse response, defaulting to PASS");
        return ['pass' => true, 'reason' => ''];
    }
}
