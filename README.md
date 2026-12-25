# House Rules — AI-First Brand Guidelines & MCP Platform

**House Rules** is an open-source, multi-tenant, AI-first brand guidelines repository, Romaniuk Distinctive Asset grid, Prompt Builder, REST API, and Model Context Protocol (MCP) server built by [TheScovells](https://scovell.xyz/).

> **The Unscrapable Insight:** Companies spend six figures crafting a 120-page brand book PDF, then every human and AI tool ignores it and produces generic slop. Brand guidelines only work when they are structured, queryable, and piped directly into the tools where copy and visuals get made.

- **Live App:** [scovell.xyz/house-rules](https://scovell.xyz/house-rules/)
- **All Tools:** [scovell.xyz/tools-database](https://scovell.xyz/tools-database/)
- **Source Code License:** GPL 3.0
- **Written & Visual Content License:** CC BY-SA 4.0

---

## Key Features

- **Workspace Multi-Tenancy:** Every user automatically receives a private workspace (as Owner) and can create or join team workspaces via invite codes (`HR-XXXXXXXX`). All brands, settings, REST API responses, and MCP tool calls are strictly scoped by `workspace_id`.
- **Structured Visual Identity:** Hex/RGB palettes with usage domains (`any`, `external`, `internal_only`), WCAG-safe color pairing matrices, light/dark/symbol logo specs, and typography scales.
- **Romaniuk Distinctive Assets Grid:** Interactive Fame vs. Uniqueness scatter grid classifying assets into Capitalize, Maintain, Invest, or Avoid.
- **Tone of Voice & Competitor Red Lines:** Structured pillars, Do/Don't rules, benchmark copy, and competitor watchouts.
- **Prompt Builder & Gemini Ingestion:** Assemble copy-ready system prompts or upload brand books to extract structured rules via Google Gemini.
- **Native MCP Server & REST API:** Expose live workspace-scoped brand context directly to AI agents via `/house-rules/api/mcp.php` (JSON-RPC 2.0) and `/house-rules/api/v1/` using per-user Bearer API keys.

---

## Self-Hosting & Deployment

- **Requirements:** PHP 8.1+ (`pdo_mysql`) and MySQL 8.0+ / MariaDB 10.4+.
- **Database Setup:** Execute `schema.sql` for fresh installs, or `migrations/001_multitenancy.sql` to upgrade an existing `brandy_*` database.
- **Configuration:**
  - Inside `scovell.xyz`, `config.php` automatically loads `../api/db-config.php`.
  - For standalone hosting, copy `config.example.php` to `config.local.php` and define `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
- **First Run:** Sign in via passwordless Magic Link at `/house-rules/`.
