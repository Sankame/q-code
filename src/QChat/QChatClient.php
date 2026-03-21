<?php

namespace QCode\QChat;

class QChatClient
{
    private string $model;
    private string $flags;

    public function __construct(array $config)
    {
        $this->model = $config['model'] ?? 'claude-sonnet-4.5';
        $this->flags = $config['q_flags'] ?? '--trust-all-tools --no-interactive --wrap never';
    }

    public function getCommand(string $prompt): string
    {
        $escaped = escapeshellarg($prompt);
        return "q chat {$this->flags} --model {$this->model} {$escaped}";
    }

    public function chat(string $prompt): string
    {
        $result = shell_exec($this->getCommand($prompt) . ' 2>&1');
        return $result ?? '';
    }
}
