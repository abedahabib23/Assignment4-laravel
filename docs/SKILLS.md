# Skills used

The five skills required by the assignment are in `.claude/skills/` (only the five skill folders are tracked; no settings, hooks, memory, MCP or credentials files).

Which repository each skill came from was **not recorded**; the mapping below is inferred from the SKILL.md author field and content and needs confirmation.

| Skill | Purpose | Version (SKILL.md) | License (SKILL.md) | Source |
|---|---|---|---|---|
| `laravel-owasp-security` | OWASP Top 10 audit and secure-coding rules | 1.2.3 | MIT | https://github.com/AsyrafHussin/agent-skills (author field: AsyrafHussin) |
| `laravel-database-optimization` | Queries, indexes, N+1, caching | 1.2.2 | MIT | https://github.com/AsyrafHussin/agent-skills (author field: agent-skills) |
| `laravel-best-practices` | Laravel structure, validation, Eloquent | 2.2.4 | MIT | https://github.com/AsyrafHussin/agent-skills (author field: Laravel Community) |
| `laravel-testing` | Feature/unit testing (Pest and PHPUnit) | 1.2.3 | MIT | https://github.com/AsyrafHussin/agent-skills (author field: Laravel Community) |
| `laravel-performance` | Caching, queries, Big O, profiling | not stated | not stated | https://github.com/hadyfayed/laravel-agent (inferred from its `/laravel-agent:` references; no author field) |

Previously reviewed source commits (given with the assignment, **not re-verified here** because no network access was used): `AsyrafHussin/agent-skills` `6c9bfb8`; `hadyfayed/laravel-agent` `a41cb756735381d6293fed5523d8140bb287a9b3`.

Notes
- The skills target Laravel 13 and Pest; this project is Laravel 12 with PHPUnit 11, so their advice was adapted, not applied blindly.
- No separate `LICENSE` or `NOTICE` file exists inside the skill folders; the MIT license is declared only in the SKILL.md front matter of four skills, and `laravel-performance` declares none. Upstream license files were not checked. **Requires verification before public redistribution**; if it cannot be confirmed, replace the folders by the source links above.
- Installation reference: copy the skill folders from the source repositories into `.claude/skills/`.
