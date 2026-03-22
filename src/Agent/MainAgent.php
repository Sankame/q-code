<?php

namespace QCode\Agent;

use QCode\QChat\QChatClient;
use QCode\Parser\ResponseParser;
use QCode\Console\Output;
use QCode\Session\ConversationSession;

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

        $plan     = $this->requestPlan($userInput, '');
        $subtasks = $this->parser->extractSubtasks($plan);

        if (empty($subtasks)) {
            $this->output->info("No subtasks detected. Running as a single task.");
            $subtasks = [['type' => 'build', 'prompt' => $userInput]];
        } else {
            $this->output->info("Subtasks found: " . count($subtasks));
        }

        $this->output->separator();
        $allResults = $this->subAgentManager->run($subtasks, '');

        $this->output->step("MainAgent: Synthesizing final answer...");
        $this->output->separator();
        $finalAnswer = $this->synthesize($userInput, $allResults, '');

        $this->output->separator();
        $this->output->step("Result:");
        echo $finalAnswer . "\n";
    }

    /**
     * Interactive mode: run one turn with conversation context.
     * Returns the assistant response so the caller can store it in the session.
     */
    public function chat(string $userInput, ConversationSession $session): string
    {
        $this->output->step("MainAgent: Analyzing task...");
        $this->output->separator();

        // Build once and pass through the entire pipeline
        $conversationContext = $session->buildContextBlock();

        $plan     = $this->requestPlan($userInput, $conversationContext);
        $subtasks = $this->parser->extractSubtasks($plan);

        if (empty($subtasks)) {
            $this->output->info("No subtasks detected. Running as a single task.");
            $subtasks = [['type' => 'build', 'prompt' => $userInput]];
        } else {
            $this->output->info("Subtasks found: " . count($subtasks));
        }

        $this->output->separator();
        $allResults = $this->subAgentManager->run($subtasks, $conversationContext);

        $this->output->step("MainAgent: Synthesizing final answer...");
        $this->output->separator();
        $finalAnswer = $this->synthesize($userInput, $allResults, $conversationContext);

        $this->output->separator();
        $this->output->step("Result:");
        echo $finalAnswer . "\n";

        return $finalAnswer;
    }

    private function requestPlan(string $userInput, string $conversationContext): string
    {
        $contextSection = $conversationContext !== ''
            ? "{$conversationContext}\n"
            : '';

        $prompt = <<<PROMPT
You are an AI orchestrator. Break the following task into subtasks.

{$contextSection}Rules:
- Use "explore" type for investigation/reading tasks (read files, search code, gather info).
- Use "build" type for implementation tasks (write code, edit files, run commands).
- Output at most 5 subtasks.
- If the task is simple enough, output just one subtask of type "build".

You MUST output subtasks using EXACTLY this format — no other text, no markdown, no explanation:
SUBTASK_TYPE:explore
SUBTASK_PROMPT:your prompt text here
SUBTASK_TYPE:build
SUBTASK_PROMPT:your prompt text here

Example output for "Refactor the auth module":
SUBTASK_TYPE:explore
SUBTASK_PROMPT:Read all files in the auth directory and summarize their structure and responsibilities
SUBTASK_TYPE:build
SUBTASK_PROMPT:Refactor the auth module based on the findings to improve clarity and separation of concerns

Task:
{$userInput}
PROMPT;

        return $this->client->chat($prompt);
    }

    private function synthesize(string $originalInput, string $subAgentResults, string $conversationContext): string
    {
        $contextSection = $conversationContext !== ''
            ? "{$conversationContext}\n"
            : '';

        $prompt = <<<PROMPT
The following subtasks were completed for the original request below.
Summarize what was accomplished and present the final result clearly to the user.

{$contextSection}Original request:
{$originalInput}

Subtask results:
{$subAgentResults}
PROMPT;

        return $this->client->chat($prompt);
    }
}
