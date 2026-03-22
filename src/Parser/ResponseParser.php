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
        // Strip markdown code blocks so formatting doesn't break parsing
        $cleaned = preg_replace('/```[^\n]*\n(.*?)```/s', '$1', $response);

        $subtasks = [];

        // Allow optional spaces around the colon, and any whitespace between TYPE and PROMPT blocks
        $pattern = '/SUBTASK_TYPE\s*:\s*(\w+).*?SUBTASK_PROMPT\s*:\s*(.+?)(?=SUBTASK_TYPE|$)/si';
        preg_match_all($pattern, $cleaned, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $type   = strtolower(trim($match[1]));
            // Collapse internal whitespace so multi-line prompts become one clean string
            $prompt = trim(preg_replace('/\s+/', ' ', $match[2]));

            if ($prompt !== '') {
                $subtasks[] = ['type' => $type, 'prompt' => $prompt];
            }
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
