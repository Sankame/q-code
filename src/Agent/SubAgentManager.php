<?php

namespace QCode\Agent;

use QCode\Console\Output;

class SubAgentManager
{
    private array $results = [];

    public function __construct(
        private ExploreAgent $exploreAgent,
        private BuildAgent $buildAgent,
        private Output $output,
        private int $maxSubtasks = 5,
    ) {}

    /**
     * Run a list of subtasks sequentially.
     * Each subtask: ['type' => 'explore'|'build', 'prompt' => '...']
     *
     * Returns concatenated results from all subtasks.
     */
    public function run(array $subtasks): string
    {
        if (count($subtasks) > $this->maxSubtasks) {
            $this->output->error("Too many subtasks (" . count($subtasks) . "), capping at {$this->maxSubtasks}.");
            $subtasks = array_slice($subtasks, 0, $this->maxSubtasks);
        }

        $this->results = [];
        $lastResult = '';

        foreach ($subtasks as $i => $subtask) {
            $type   = strtolower($subtask['type'] ?? 'build');
            $prompt = $subtask['prompt'] ?? '';

            $this->output->step("Subtask " . ($i + 1) . " [{$type}]: {$prompt}");
            $this->output->separator();

            $result = match ($type) {
                'explore' => $this->exploreAgent->run($prompt),
                'build'   => $this->buildAgent->run($prompt, $lastResult),
                default   => $this->buildAgent->run($prompt, $lastResult),
            };

            $this->results[] = ['type' => $type, 'result' => $result];
            $lastResult = $result;
        }

        return $this->buildSummary();
    }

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
