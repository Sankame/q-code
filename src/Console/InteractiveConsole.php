<?php

namespace QCode\Console;

use QCode\Agent\MainAgent;
use QCode\Session\ConversationSession;

class InteractiveConsole
{
    public function __construct(
        private MainAgent $mainAgent,
        private ConversationSession $session,
        private Output $output,
    ) {}

    public function start(): void
    {
        echo "qcode interactive mode. Type /help for commands, /exit to quit.\n";
        $this->output->separator();

        while (true) {
            $input = $this->prompt();

            if ($input === null || in_array($input, ['/exit', '/quit'], true)) {
                echo "Bye.\n";
                break;
            }

            if ($input === '') {
                continue;
            }

            if ($this->handleSlashCommand($input)) {
                continue;
            }

            $response = $this->mainAgent->chat($input, $this->session);
            $this->session->addTurn($input, $response);
        }
    }

    private function prompt(): ?string
    {
        $line = readline("\nYou: ");

        if ($line === false) {
            // EOF (Ctrl+D)
            echo "\n";
            return null;
        }

        $line = trim($line);

        if ($line !== '') {
            readline_add_history($line);
        }

        return $line;
    }

    private function handleSlashCommand(string $input): bool
    {
        switch ($input) {
            case '/clear':
                $this->session->clear();
                echo "Context cleared.\n";
                return true;

            case '/history':
                $turns = $this->session->getTurns();
                if (empty($turns)) {
                    echo "No history yet.\n";
                } else {
                    $this->output->separator();
                    foreach ($turns as $i => $turn) {
                        echo "--- Turn " . ($i + 1) . " ---\n";
                        echo "You: {$turn['user']}\n";
                        echo "Assistant: {$turn['assistant']}\n";
                    }
                    $this->output->separator();
                }
                return true;

            case '/help':
                echo "/clear    Clear conversation context\n";
                echo "/history  Show conversation history\n";
                echo "/exit     Exit (also: /quit or Ctrl+D)\n";
                return true;
        }

        return false;
    }
}
