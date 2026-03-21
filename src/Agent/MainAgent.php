<?php

namespace QCode\Agent;

use QCode\QChat\QChatClient;
use QCode\Parser\ResponseParser;
use QCode\Console\Output;

class MainAgent
{
    public function __construct(
        private QChatClient $client,
        private ResponseParser $parser,
        private SubAgentManager $subAgentManager,
        private Output $output,
    ) {}

    public function run(string $userInput): void
    {
        $this->output->step("MainAgent: Analyzing task...");
        $this->output->separator();

        // Step 1: Ask Q to decompose the task into subtasks
        $plan = $this->requestPlan($userInput);
        $subtasks = $this->parser->extractSubtasks($plan);

        if (empty($subtasks)) {
            // No subtasks found — treat as a single build task
            $this->output->info("No subtasks detected. Running as a single task.");
            $subtasks = [['type' => 'build', 'prompt' => $userInput]];
        } else {
            $this->output->info("Subtasks found: " . count($subtasks));
        }

        // Step 2: Run sub-agents
        $this->output->separator();
        $allResults = $this->subAgentManager->run($subtasks);

        // Step 3: Synthesize final answer
        $this->output->step("MainAgent: Synthesizing final answer...");
        $this->output->separator();
        $finalAnswer = $this->synthesize($userInput, $allResults);

        $this->output->separator();
        $this->output->step("Result:");
        echo $finalAnswer . "\n";
    }

    private function requestPlan(string $userInput): string
    {
        $prompt = <<<PROMPT
You are an AI orchestrator. Break the following task into subtasks.

Rules:
- Use "explore" type for investigation/reading tasks (read files, search code, gather info).
- Use "build" type for implementation tasks (write code, edit files, run commands).
- Output each subtask in this exact format (no extra text between markers):
  SUBTASK_TYPE:explore
  SUBTASK_PROMPT:your prompt here
- Output at most 5 subtasks.
- If the task is simple enough to do in one step, output just one subtask of type "build".

Task:
{$userInput}
PROMPT;

        return $this->client->chat($prompt);
    }

    private function synthesize(string $originalInput, string $subAgentResults): string
    {
        $prompt = <<<PROMPT
The following subtasks were completed for the original request below.
Summarize what was accomplished and present the final result clearly to the user.

Original request:
{$originalInput}

Subtask results:
{$subAgentResults}
PROMPT;

        return $this->client->chat($prompt);
    }
}
