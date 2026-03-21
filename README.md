# q-code

A PHP CLI AI agent with a sub-agents system, powered by Amazon Q Developer (`q chat`).

Inspired by the architecture of [OpenCode](https://zenn.dev/epicai_techblog/articles/20b78066cac63f), this tool improves AI output quality by decomposing complex tasks into specialized sub-agents, each running as an independent `q chat` session.

---

## How it works

When you give `qcode` a task, it runs in three phases:

1. **Plan** — The `MainAgent` sends your request to `q chat` and asks it to break the task into subtasks, each tagged as `explore` or `build`.
2. **Execute** — The `SubAgentManager` runs each subtask sequentially:
   - `ExploreAgent` — read-only investigation (find files, read code, gather context)
   - `BuildAgent` — implementation (write code, edit files, run commands)
3. **Synthesize** — The `MainAgent` sends all sub-agent results back to `q chat` and asks it to produce a final, coherent answer.

```
User Input
    ↓
MainAgent → q chat (decompose into subtasks)
    ↓
SubAgentManager
    ├── ExploreAgent → q chat (read-only prompt)
    └── BuildAgent   → q chat (build prompt + explore context)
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

```bash
# Pass task as argument
./bin/qcode "Refactor the auth module and add unit tests"

# Or pipe from stdin
echo "Explain how the payment flow works" | ./bin/qcode
```

---

## Configuration

Edit `config.php` to change defaults:

```php
return [
    'model'        => 'claude-sonnet-4.5',   // Model passed to q chat --model
    'q_flags'      => '--trust-all-tools --no-interactive --wrap never',
    'max_subtasks' => 5,                      // Cap on number of sub-agents per run
];
```

---

## Project Structure

```
bin/
└── qcode                      # CLI entry point
src/
├── Agent/
│   ├── MainAgent.php          # Orchestrator: decomposes task, synthesizes result
│   ├── SubAgentManager.php    # Runs subtasks sequentially
│   ├── ExploreAgent.php       # Read-only investigation agent
│   └── BuildAgent.php         # Code generation / editing agent
├── QChat/
│   └── QChatClient.php        # Wrapper around shell_exec(q chat ...)
├── Parser/
│   └── ResponseParser.php     # Regex-based marker extraction from Q's output
└── Console/
    └── Output.php             # Terminal output formatting
config.php                     # Model, flags, limits
```

---

## What's NOT included

- **Streaming output** — Q's response is captured after completion, not streamed in real time
- **Parallel sub-agent execution** — subtasks run sequentially, one after another
- **Session/context persistence** — no conversation history is saved between runs
- **MCP (Model Context Protocol) integration** — no external tool servers
- **TUI / rich terminal UI** — plain text output only
