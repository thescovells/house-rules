# Security Policy — House Rules

## Supported Versions
Only the latest version on the `main` branch is actively supported with security updates.

## Security Architecture
- **Multi-Tenant Isolation:** All brand profiles, assets, settings, REST API queries, and MCP tool calls are strictly scoped by `workspace_id` and verified against `brandy_workspace_members`.
- **Session & Cookie Isolation:** Sessions use `house_rules_session` with `path=/house-rules/`, `HttpOnly`, `Secure`, and `SameSite=Lax`.
- **CSRF Protection:** All state-changing POST forms validate a per-session `house_rules_csrf_token`.
- **Parameterized Queries:** All database access uses PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
- **Web Server Hardening:** `.htaccess` disables directory listings, blocks `.git`, `.env`, `.vscode`, `config*.php`, `db.php`, `*.sql`, `*.md`, and `migrations/`, and sets `X-Content-Type-Options`, `X-Frame-Options`, and `Referrer-Policy` headers.

## Reporting a Vulnerability
Please report security issues privately via GitHub Security Advisories on `thescovells/house-rules` or by contacting the maintainers at https://scovell.xyz/contact.php. Do not open public issues for undisclosed vulnerabilities.
