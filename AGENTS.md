# EZStudio prototype — agent instructions

## Scope
This repository is a visual and structural prototype. Implement only navigation, presentation, accessibility, responsive behavior, static fixtures, and mock JSON responses.

Do not implement authentication, ACL, persistence, business workflows, queue scheduling, Messenger, IPC, audio analysis, Python workers, GPU monitoring, or other production processing.

## Architecture
- Keep the monosite Symfony application modular: `PublicSite`, `EzScore`, `Orchestrator`, `Lab`, and `Shared`.
- Keep controllers inside their owning module.
- Keep shared code limited to genuine cross-module UI concerns, demo data, and translations.
- Do not add empty or speculative layers such as generic `Domain`, `Service`, or `Repository` directories.
- Use Twig inheritance from `templates/base.html.twig`.
- Keep page templates in the corresponding module directory.
- Keep the public landing styles separate from authenticated/workspace mock styles.

## Quality
- PHP: `declare(strict_types=1);`, typed properties, parameters, and return values.
- PSR-4 autoloading must match file and namespace names.
- French and English are mandatory for all user-facing interface text.
- All text files must be UTF-8 without BOM.
- No required CDN, hard-coded host, domain, port, or installation path.
- Keep dependencies minimal. Do not add production infrastructure packages to this prototype.
- Preserve the existing visual identity and use local assets.
- Add or update tests for routes, locale variants, and visible mock behavior.

## Source repository
`EZStudio_plateforme_DEV` is a read-only reference. Never modify it from this project.

## Git
Do not commit or push unless explicitly requested.
