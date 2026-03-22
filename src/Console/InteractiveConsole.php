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
        // Restore terminal on Ctrl+C
        if (function_exists('pcntl_async_signals')) {
            pcntl_async_signals(true);
        }
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, function () {
                system('stty icanon echo');
                echo "\nBye.\n";
                exit(0);
            });
        }

        echo "qcode interactive mode. Type /help for commands, /exit to quit.\n";
        echo "(Enter = newline  |  Ctrl+D = submit  |  Ctrl+C = exit)\n";
        $this->output->separator();

        while (true) {
            $input = $this->readRawInput();

            if ($input === null || in_array(trim($input), ['/exit', '/quit'], true)) {
                echo "Bye.\n";
                break;
            }

            if (trim($input) === '') {
                continue;
            }

            if ($this->handleSlashCommand(trim($input))) {
                continue;
            }

            $response = $this->mainAgent->chat($input, $this->session);
            $this->session->addTurn($input, $response);
        }
    }

    private function readRawInput(): ?string
    {
        system('stty -icanon -echo');

        $buffer  = '';
        $linePos = 0; // chars typed on the current display line

        echo "\nYou: ";

        try {
            while (true) {
                $char = $this->readChar();

                if ($char === null) {
                    // Should not happen in raw mode, treat as Ctrl+D
                    echo "\n";
                    return trim($buffer) === '' ? null : $buffer;
                }

                $ord = ord($char[0]);

                if ($ord === 4) {
                    // Ctrl+D — submit
                    echo "\n";
                    return trim($buffer) === '' ? null : $buffer;

                } elseif ($char === "\r" || $char === "\n") {
                    // Enter — newline; slash commands submit immediately
                    if (str_starts_with(ltrim($buffer), '/')) {
                        echo "\n";
                        return trim($buffer);
                    }
                    $buffer  .= "\n";
                    $linePos  = 0;
                    echo "\n... ";

                } elseif ($ord === 127 || $ord === 8) {
                    // Backspace / DEL — erase last character on current line
                    if ($linePos > 0) {
                        $buffer   = mb_substr($buffer, 0, mb_strlen($buffer) - 1);
                        $linePos--;
                        echo "\x08 \x08";
                    }

                } elseif ($ord === 27) {
                    // Escape sequence (arrow keys etc.) — read and discard
                    $this->readChar();
                    $this->readChar();

                } elseif ($ord >= 32 || $ord >= 0xC0) {
                    // Printable ASCII or multi-byte UTF-8
                    $buffer  .= $char;
                    $linePos++;
                    echo $char;
                }
            }
        } finally {
            system('stty icanon echo');
        }
    }

    private function readChar(): ?string
    {
        $char = fread(STDIN, 1);
        if ($char === false || $char === '') {
            return null;
        }

        // Read remaining bytes of a multi-byte UTF-8 sequence
        $ord = ord($char);
        if ($ord >= 0xF0) {
            $char .= fread(STDIN, 3);
        } elseif ($ord >= 0xE0) {
            $char .= fread(STDIN, 2);
        } elseif ($ord >= 0xC0) {
            $char .= fread(STDIN, 1);
        }

        return $char;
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
                echo "Enter     Add a newline within your prompt\n";
                echo "Ctrl+D    Submit your prompt\n";
                echo "Ctrl+C    Exit immediately\n";
                echo "/clear    Clear conversation context\n";
                echo "/history  Show conversation history\n";
                echo "/exit     Exit gracefully (also: /quit)\n";
                return true;
        }

        return false;
    }
}
