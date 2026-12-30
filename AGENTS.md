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


## Doctrine schema and data lifecycle

- Treat Doctrine ORM mappings as the canonical application schema model and versioned Doctrine Migrations as the only supported schema-change history.
- Prefer the standard Symfony/Doctrine commands exposed by the installed project dependencies: `make:migration` (when MakerBundle is installed) to generate a migration from mapping changes, `doctrine:migrations:migrate` to apply it, `doctrine:migrations:status` to inspect applied/pending versions, and `doctrine:schema:validate` to validate mapping/schema consistency.
- Use DoctrineFixturesBundle and `doctrine:fixtures:load` for repeatable development/test reference data when the bundle is installed and the fixture is appropriate. Do not put environment-specific users, passwords, secrets or production test accounts in schema migrations. The first administrator remains a one-time application setup flow, not a fixture.
- Do not use ad hoc SQL or direct schema mutation when Doctrine migrations, ORM repositories or fixtures provide the required mechanism. DBAL SQL is acceptable only for a documented specialized operation that is not reasonably expressed through Doctrine ORM/schema tooling.
- Never use `doctrine:schema:update --force` as a deployment or shared-environment synchronization mechanism. Generate, review, test and apply an explicit migration instead.
- Run schema-changing commands only after confirming the effective database and environment. Tests and fixtures must target `ezstudio_test`; never point test tooling at `ezstudio`. Do not infer the effective target solely from an environment variable or filename: verify it through Doctrine/DBAL before any write.
- A migration status showing no pending migrations is necessary but not sufficient evidence of schema synchronization. Also run `doctrine:schema:validate` and record its actual result. Never claim the database is synchronized until both checks pass.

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
