<?php

return [
    'model'             => 'claude-sonnet-4.5',
    'q_flags'           => '--trust-all-tools --no-interactive --wrap never',
    'max_subtasks'      => 5,
    'max_history_turns' => 10,
    'parallel'          => true,   // run independent subtasks concurrently
    'max_retries'       => 2,      // review-fail retries per build subtask
];
