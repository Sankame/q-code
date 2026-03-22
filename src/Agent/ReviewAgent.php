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
Be critical. If anything is missing, incomplete, or incorrect, output REVIEW_FAIL.

Task:
{$task}

Result:
{$result}

Your response must be EXACTLY one of the following two lines — no other text, no explanation:
REVIEW_PASS
REVIEW_FAIL:brief reason
PROMPT;

        $response = $this->client->chat($prompt);

        // Match REVIEW_PASS only as a standalone word on its own line
        if (preg_match('/^\s*REVIEW_PASS\s*$/m', $response)) {
            $this->output->info("Review: PASS");
            return ['pass' => true, 'reason' => ''];
        }

        if (preg_match('/^\s*REVIEW_FAIL\s*:\s*(.+)/m', $response, $matches)) {
            $reason = trim($matches[1]);
            $this->output->info("Review: FAIL — {$reason}");
            return ['pass' => false, 'reason' => $reason];
        }

        // Unparseable — default to fail so the task gets retried rather than silently accepted
        $this->output->info("Review: Could not parse response, defaulting to FAIL");
        return ['pass' => false, 'reason' => "Reviewer response was unparseable: {$response}"];
    }
}
