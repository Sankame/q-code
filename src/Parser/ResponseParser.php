<?php

namespace QCode\Parser;

class ResponseParser
{
    /**
     * Extract a single marker value from Q's response.
     * e.g. "MILESTONE_ID:123" → "123"
     */
    public function extractMarker(string $response, string $marker): ?string
    {
        if (preg_match('/' . preg_quote($marker, '/') . ':(.+)/m', $response, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    /**
     * Extract subtask list from Q's orchestration response.
     * Expects repeated blocks of:
     *   SUBTASK_TYPE:explore
     *   SUBTASK_PROMPT:some prompt text
     *
     * Returns array of ['type' => '...', 'prompt' => '...']
     */
    public function extractSubtasks(string $response): array
    {
        $subtasks = [];

        // Split on SUBTASK_TYPE to find each block
        $pattern = '/SUBTASK_TYPE:(\w+)\s+SUBTASK_PROMPT:(.+?)(?=SUBTASK_TYPE:|$)/s';
        preg_match_all($pattern, $response, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $subtasks[] = [
                'type'   => trim($match[1]),
                'prompt' => trim($match[2]),
            ];
        }

        return $subtasks;
    }

    /**
     * Extract the final answer marker from a synthesis response.
     */
    public function extractFinalAnswer(string $response): string
    {
        $marker = $this->extractMarker($response, 'FINAL_ANSWER');
        if ($marker !== null) {
            return $marker;
        }

        // Fallback: return the full response if no marker found
        return trim($response);
    }
}
