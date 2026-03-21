<?php

namespace QCode\Console;

class Output
{
    public function info(string $message): void
    {
        echo "[INFO] {$message}\n";
    }

    public function step(string $message): void
    {
        echo "\n>>> {$message}\n";
    }

    public function result(string $label, string $message): void
    {
        echo "[{$label}]\n{$message}\n";
    }

    public function error(string $message): void
    {
        fwrite(STDERR, "[ERROR] {$message}\n");
    }

    public function separator(): void
    {
        echo str_repeat('-', 60) . "\n";
    }
}
