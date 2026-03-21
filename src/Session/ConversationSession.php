<?php

namespace QCode\Session;

class ConversationSession
{
    private array $turns = [];

    public function __construct(private int $maxTurns) {}

    public function addTurn(string $userInput, string $assistantResponse): void
    {
        $this->turns[] = [
            'user'      => $userInput,
            'assistant' => $assistantResponse,
        ];

        // Sliding window: drop oldest turn when limit exceeded
        if (count($this->turns) > $this->maxTurns) {
            array_shift($this->turns);
        }
    }

    public function buildContextBlock(): string
    {
        if (empty($this->turns)) {
            return '';
        }

        $lines = ["[Conversation so far]"];
        foreach ($this->turns as $turn) {
            $lines[] = "User: {$turn['user']}";
            $lines[] = "Assistant: {$turn['assistant']}";
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    public function clear(): void
    {
        $this->turns = [];
    }

    public function getTurns(): array
    {
        return $this->turns;
    }

    public function isEmpty(): bool
    {
        return empty($this->turns);
    }
}
