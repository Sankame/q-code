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

    public function chat(string $prompt): string
    {
        $escaped = escapeshellarg($prompt);
        $cmd = "q chat {$this->flags} --model {$this->model} {$escaped} 2>&1";
        $result = shell_exec($cmd);

        return $result ?? '';
    }
}
