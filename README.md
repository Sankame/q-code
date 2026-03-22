# q-code

A PHP CLI AI agent with a sub-agents system, powered by Amazon Q Developer (`q chat`).

Inspired by the architecture of [OpenCode](https://zenn.dev/epicai_techblog/articles/20b78066cac63f), this tool improves AI output quality by decomposing complex tasks into specialized sub-agents, each running as an independent `q chat` session.

---

## How it works

When you give `qcode` a task, it runs in four phases:

1. **Plan** — The `MainAgent` sends your request to `q chat` and asks it to break the task into subtasks, each tagged as `explore` or `build`.
2. **Phase 1: Explore** — All explore subtasks run in parallel via concurrent `q chat` processes. Results are combined as context for the next phase.
3. **Phase 2: Build** — All build subtasks run in parallel (each receives the combined explore context). Each result is then passed to the `ReviewAgent`; on failure it retries with the reviewer's feedback (up to `max_retries` times).
4. **Synthesize** — The `MainAgent` sends all results back to `q chat` to produce a final, coherent answer.

```
User Input
    ↓
MainAgent → q chat (decompose into subtasks)
    ↓
Phase 1 ── ExploreAgent × N ── parallel ──► combined explore context
    ↓
Phase 2 ── BuildAgent × N ──── parallel ──► each result reviewed
               └── REVIEW_FAIL → retry with feedback (up to max_retries)
    ↓
MainAgent → q chat (synthesize final answer)
    ↓
Output to user
```

---

## Requirements

- PHP 8.2+
- [Composer](https://getcomposer.org/)
- Amazon Q Developer CLI (`q`) — installed and authenticated

---

## Installation

```bash
git clone <this repo>
cd q-code
composer install
```

---

## Usage

### One-shot mode

```bash
# Pass task as argument
./bin/qcode "Refactor the auth module and add unit tests"

# Or pipe from stdin
echo "Explain how the payment flow works" | ./bin/qcode
```

### Interactive mode

Run `qcode` with no arguments to start a conversation session. Context is preserved across turns automatically.

```
qcode
(Enter adds a newline. Ctrl+D submits your prompt)

You: Explain the auth module
... focusing on the login flow
^D                              ← Ctrl+D submits
>>> (sub-agents run, result shown)

You: Now add error handling to it
^D
>>> (previous context included — Q knows what "it" refers to)
```

**Input controls:**

| Key | Action |
|-----|--------|
| `Enter` | Add a newline (multi-line prompt) |
| `Ctrl+D` | Submit the prompt |
| `Ctrl+D` on empty prompt | Exit the session |

**Slash commands** (submit immediately on `Enter`, no `Ctrl+D` needed):

| Command | Action |
|---------|--------|
| `/clear` | Wipe conversation context |
| `/history` | Print all past turns |
| `/exit` | Exit (also `/quit`) |

Each response is added to the session history. Up to `max_history_turns` (default: 10) recent turns are included as context in every subsequent request.

---

## Configuration

Edit `config.php` to change defaults:

```php
return [
    'model'             => 'claude-sonnet-4.5',   // Model passed to q chat --model
    'q_flags'           => '--trust-all-tools --no-interactive --wrap never',
    'max_subtasks'      => 5,                      // Cap on number of sub-agents per run
    'max_history_turns' => 10,                     // Turns kept in context (interactive mode)
    'parallel'          => true,                   // Run independent subtasks concurrently
    'max_retries'       => 2,                      // Review-fail retries per build subtask
];
```

---

## Project Structure

```
bin/
└── qcode                      # CLI entry point (auto-detects one-shot vs interactive)
src/
├── Agent/
│   ├── MainAgent.php          # Orchestrator: decomposes task, synthesizes result
│   ├── SubAgentManager.php    # Phase-based parallel execution with review + retry
│   ├── ExploreAgent.php       # Read-only investigation agent
│   ├── BuildAgent.php         # Code generation / editing agent
│   └── ReviewAgent.php        # Critiques build results; triggers retries on failure
├── QChat/
│   └── QChatClient.php        # Wrapper around shell_exec(q chat ...)
├── Parser/
│   └── ResponseParser.php     # Regex-based marker extraction from Q's output
├── Session/
│   └── ConversationSession.php  # Stores turn history, builds context block
└── Console/
    ├── Output.php               # Terminal output formatting
    └── InteractiveConsole.php   # readline loop + slash command handling
config.php                     # Model, flags, limits
```

---

## What's NOT included

- **Streaming output** — Q's response is captured after completion, not streamed in real time
- **Intra-phase ordering guarantees** — within a parallel phase, subtasks start simultaneously; if one finishes much earlier, it waits for the rest before the next phase begins
- **Cross-run persistence** — conversation history lives in memory only; a new `qcode` process starts fresh
- **MCP (Model Context Protocol) integration** — no external tool servers
- **TUI / rich terminal UI** — plain text output only
