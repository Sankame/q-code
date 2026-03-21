<?php

namespace QCode\Agent;

use QCode\QChat\QChatClient;
use QCode\Console\Output;

class SubAgentManager
{
    private array $results = [];

    public function __construct(
        private QChatClient $client,
        private ExploreAgent $exploreAgent,
        private BuildAgent $buildAgent,
        private ReviewAgent $reviewAgent,
        private Output $output,
        private int $maxSubtasks = 5,
        private bool $parallel = true,
        private int $maxRetries = 2,
    ) {}

    /**
     * Orchestrate subtasks in two phases:
     *   Phase 1 — all explore tasks (parallel if enabled)
     *   Phase 2 — all build tasks (parallel if enabled) with review + retry
     *
     * @param string $conversationContext  Full prior conversation history to inject into every sub-agent prompt.
     */
    public function run(array $subtasks, string $conversationContext = ''): string
    {
        if (count($subtasks) > $this->maxSubtasks) {
            $this->output->error("Too many subtasks (" . count($subtasks) . "), capping at {$this->maxSubtasks}.");
            $subtasks = array_slice($subtasks, 0, $this->maxSubtasks);
        }

        $this->results = [];

        $explores = array_values(array_filter($subtasks, fn($s) => strtolower($s['type'] ?? '') === 'explore'));
        $builds   = array_values(array_filter($subtasks, fn($s) => strtolower($s['type'] ?? '') !== 'explore'));

        // ── Phase 1: Explore ──────────────────────────────────────────────
        $exploreContext = '';
        if (!empty($explores)) {
            $count = count($explores);
            $mode  = ($this->parallel && $count > 1) ? 'parallel' : 'serial';
            $this->output->step("Phase 1: {$count} explore task(s) [{$mode}]");
            $this->output->separator();

            $exploreResults = ($this->parallel && $count > 1)
                ? $this->runParallelExplores($explores, $conversationContext)
                : $this->runSerialExplores($explores, $conversationContext);

            foreach ($exploreResults as $result) {
                $this->results[] = ['type' => 'explore', 'result' => $result];
            }

            $exploreContext = implode("\n\n", $exploreResults);
        }

        // ── Phase 2: Build (with review + retry) ─────────────────────────
        if (!empty($builds)) {
            $count = count($builds);
            $mode  = ($this->parallel && $count > 1) ? 'parallel' : 'serial';
            $this->output->step("Phase 2: {$count} build task(s) [{$mode}]");
            $this->output->separator();

            $buildResults = ($this->parallel && $count > 1)
                ? $this->runParallelBuilds($builds, $exploreContext, $conversationContext)
                : $this->runSerialBuilds($builds, $exploreContext, $conversationContext);

            foreach ($buildResults as $result) {
                $this->results[] = ['type' => 'build', 'result' => $result];
            }
        }

        return $this->buildSummary();
    }

    // ── Explore runners ───────────────────────────────────────────────────

    private function runParallelExplores(array $subtasks, string $conversationContext): array
    {
        $prompts = [];
        foreach ($subtasks as $i => $subtask) {
            $this->output->info("Spawning explore task " . ($i + 1) . ": {$subtask['prompt']}");
            $prompts[$i] = $this->exploreAgent->buildPrompt($subtask['prompt'], $conversationContext);
        }
        return $this->executeParallel($prompts);
    }

    private function runSerialExplores(array $subtasks, string $conversationContext): array
    {
        $results = [];
        foreach ($subtasks as $i => $subtask) {
            $this->output->info("Explore task " . ($i + 1) . ": {$subtask['prompt']}");
            $results[] = $this->exploreAgent->run($subtask['prompt'], $conversationContext);
        }
        return $results;
    }

    // ── Build runners ─────────────────────────────────────────────────────

    private function runParallelBuilds(array $subtasks, string $exploreContext, string $conversationContext): array
    {
        $prompts = [];
        foreach ($subtasks as $i => $subtask) {
            $this->output->info("Spawning build task " . ($i + 1) . ": {$subtask['prompt']}");
            $prompts[$i] = $this->buildAgent->buildPrompt($subtask['prompt'], $exploreContext, '', $conversationContext);
        }

        $rawResults = $this->executeParallel($prompts);

        // Review + retry each result (serially — retries need sequential feedback)
        $final = [];
        foreach ($subtasks as $i => $subtask) {
            $final[] = $this->reviewAndRetry($subtask['prompt'], $exploreContext, $conversationContext, $rawResults[$i]);
        }
        return $final;
    }

    private function runSerialBuilds(array $subtasks, string $exploreContext, string $conversationContext): array
    {
        $results = [];
        foreach ($subtasks as $i => $subtask) {
            $this->output->info("Build task " . ($i + 1) . ": {$subtask['prompt']}");
            $result    = $this->buildAgent->run($subtask['prompt'], $exploreContext, '', $conversationContext);
            $results[] = $this->reviewAndRetry($subtask['prompt'], $exploreContext, $conversationContext, $result);
        }
        return $results;
    }

    // ── Review + retry ────────────────────────────────────────────────────

    private function reviewAndRetry(string $task, string $exploreContext, string $conversationContext, string $result): string
    {
        for ($retry = 0; $retry <= $this->maxRetries; $retry++) {
            $review = $this->reviewAgent->review($task, $result);

            if ($review['pass']) {
                return $result;
            }

            if ($retry === $this->maxRetries) {
                $this->output->info("Max retries ({$this->maxRetries}) reached. Using last result.");
                return $result;
            }

            $this->output->info("Retrying build task (" . ($retry + 1) . "/{$this->maxRetries})...");
            $result = $this->buildAgent->run($task, $exploreContext, $review['reason'], $conversationContext);
        }

        return $result;
    }

    // ── Parallel executor ─────────────────────────────────────────────────

    /**
     * Spawn all prompts as concurrent q chat processes.
     * Each writes to a temp file; we wait for all and collect results.
     */
    private function executeParallel(array $prompts): array
    {
        $tmpFiles = [];
        $procs    = [];

        foreach ($prompts as $i => $prompt) {
            $tmpFiles[$i] = tempnam(sys_get_temp_dir(), 'qcode_');
            $cmd          = $this->client->getCommand($prompt) . ' > ' . escapeshellarg($tmpFiles[$i]) . ' 2>&1';
            $procs[$i]    = proc_open($cmd, [], $pipes);

            if (!is_resource($procs[$i])) {
                $this->output->error("Failed to spawn process for task " . ($i + 1));
            }
        }

        $results = [];
        foreach ($procs as $i => $proc) {
            if (is_resource($proc)) {
                proc_close($proc);
            }
            $results[$i] = file_get_contents($tmpFiles[$i]) ?: '';
            if (file_exists($tmpFiles[$i])) {
                unlink($tmpFiles[$i]);
            }
        }

        return $results;
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function buildSummary(): string
    {
        $parts = [];
        foreach ($this->results as $i => $entry) {
            $parts[] = "=== Subtask " . ($i + 1) . " [{$entry['type']}] ===\n{$entry['result']}";
        }
        return implode("\n\n", $parts);
    }

    public function getResults(): array
    {
        return $this->results;
    }
}
