# EZStudio — instructions for contributors and agents

## Scope and current architecture

EZStudio is evolving from a visual prototype into a modular application. The repository already contains Symfony Security, Doctrine ORM/DBAL, PostgreSQL migrations, the Identity model and protected workspace routes. These components are part of the current application and are not prohibited prototype features.

Implement only work explicitly included in the active issue, approved plan or user instruction. Do not infer permission to expand into audio processing, Python workers, GPU orchestration, Messenger/job scheduling, scientific analysis or unrelated business workflows.

The public site, catalogue, orchestrator and laboratory remain parts of one Symfony application. Keep controllers and templates in their owning module and shared code limited to genuine cross-module concerns.

## Identity, authentication and authorization

- Use the existing Doctrine entities and repositories as the source of truth; do not introduce a parallel identity store.
- PostgreSQL is the transactional database. Automated tests must use the dedicated `ezstudio_test` database, never `ezstudio`.
- Keep access denied by default and preserve the declared role hierarchy and route access rules.
- Do not weaken firewall, CSRF, account-status, session or role checks to make tests pass.
- Test both denied and permitted access through the real HTTP firewall.
- First-administrator setup is permitted only while no user with `ROLE_ADMIN` exists. It must become unavailable after the first administrator is created; it is not public registration.
- Do not add test users or fixtures to production migrations or production data.

## Architecture and implementation

- Prefer existing Symfony, Doctrine and project abstractions over speculative layers.
- Keep Doctrine ORM entities as the object persistence model; use DBAL for justified specialized SQL and controlled data operations.
- Keep PHP strict: `declare(strict_types=1);`, explicit parameter, property and return types; justify any `mixed`.
- Preserve PSR-4 namespace and file naming.
- User-facing text must support French and English.
- Text files must be UTF-8 without BOM.
- No required CDN, hard-coded host, domain, port or installation path.
- Keep dependencies minimal and avoid adding infrastructure unrelated to the approved scope.
- Do not modify the read-only `EZStudio_plateforme_DEV` reference repository.

## Quality, security and ISO integrated framework

Apply the repository's `docs/governance/ISO-INTEGRATED-FRAMEWORK.md` proportionately. For each increment:
- identify requirements, risks and affected interfaces;
- add or update automated tests, including negative security tests;
- run the relevant checks and record exact results;
- update technical documentation and the tracking issue;
- distinguish verified results from assumptions and unexecuted checks;
- preserve traceability from requirement to implementation, test evidence and change request.

Adopting ISO references does not constitute certification or a claim of conformity to a certified management system.

## Git and pull requests

- Do not commit or push to `main`.
- Work on a dedicated, narrowly scoped branch and submit a pull request targeting `main`.
- Keep the PR focused, describe scope, evidence, risks and remaining work, and do not merge it without explicit authorization.
- Do not rewrite history or force-push unless explicitly authorized.
- Preserve local user changes and never overwrite unreviewed work.
