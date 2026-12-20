# AGENTS.md

Guidance for coding agents working in this repository.

## Project overview

TYPO3 extension (`typo3_solr_dashboard_widgets`, `konradmichalik/typo3-solr-dashboard-widgets`) that ships a Solr Overview dashboard preset and nine widgets for EXT:solr. It is a thin adapter on the TYPO3 Dashboard: all domain knowledge lives in data providers, widgets assemble view data and the Chart.js config.

- Namespace: `KonradMichalik\SolrDashboardWidgets\`
- Supported PHP and TYPO3 versions: `require` in `composer.json` (with `apache-solr-for-typo3/solr`)
- License: GPL-2.0-or-later

## Structure

- `Classes/Widgets/`: the nine widgets and `DashboardWidgetViewTrait`
- `Classes/Widgets/Provider/`: button providers. `ModuleButtonProvider` links to a backend module (accepts a string or an array as fallback chain), `SolrAdminUiButtonProvider` derives the Solr admin URL from the first connection
- `Classes/DataProvider/`: data sources (Solr connection status and metrics, index queue, last indexing run, search statistics, documents per type)
- `Configuration/Services.yaml`: widgets and button providers, tagged `dashboard.widget`, group `solr`
- `Configuration/Backend/`: `DashboardWidgetGroups.php` and `DashboardPresets.php` (`solrSearchInsights` and `solrOverview`)
- `Configuration/Icons.php`, `Resources/`: icons, Fluid templates, CSS
- `Tests/Unit/DataProvider/`: PHPUnit tests
- `.ddev/`: managed by the DDEV add-on `konradmichalik/ddev-typo3-multi-version-extension`, never edited by hand. `config.yaml` is the project's own
- `Tests/Acceptance/Fixtures/`: dev-only seed data and scripts (`solr_seed.sh`, `scheduler_seed.sh`) consumed by the DDEV setup, no acceptance test framework runs them
- `Tests/CGL/`: isolated Composer project with the code style and analysis tooling
- `docs/images/`: screenshots for the README

### Widget pipeline

- A widget implements `WidgetInterface` and `RequestAwareWidgetInterface`. Chart widgets add `EventDataInterface` and `JavaScriptInterface`, widgets with custom CSS add `AdditionalCssInterface`
- A `ButtonProviderInterface` is injected via `Services.yaml` for the footer button
- Templates use `<f:layout name="Widget/Widget" />` from EXT:dashboard with `main` and `footer` sections
- Chart widgets return a `graphConfig` array from `getEventData()`
- All HTTP calls to Solr use short timeouts and swallow `Throwable`, so an unreachable Solr never breaks the dashboard
- No production code for demo-only concerns, seeding lives in the fixture scripts

## Development commands

Requires [DDEV](https://ddev.readthedocs.io/en/stable/). It provides per-version TYPO3 installs under `.Build/13/` and `.Build/14/` plus an Apache Solr container.

```bash
ddev start
ddev install all               # TYPO3 13 and 14, seeds Solr and fixtures
ddev install 13                # single version
ddev 13 typo3 cache:flush      # TYPO3 CLI for one version

ddev cgl lint                  # Composer, EditorConfig, language files, PHP CS Fixer
ddev cgl fix                   # auto-fix
ddev cgl sca                   # PHPStan
ddev cgl analyze               # composer-dependency-analyser
ddev cgl migration             # Rector
```

`Tests/CGL/composer.json` replaces `typo3/cms-core` and `typo3/cms-extbase`. Its `composer.lock` is committed and updated by Renovate, so tool releases only reach CI through a Renovate PR. Anything PHPStan needs beyond that must be added to its `require-dev`.

## Testing

```bash
ddev composer test             # PHPUnit, no coverage
ddev composer test:coverage    # PHPUnit with coverage (pcov)
ddev exec vendor/bin/phpunit -c phpunit.xml --filter <testName>
```

CI runs the reusable `tests-typo3` workflow on the PHP and TYPO3 versions in `.github/workflows/tests.yml`, with highest and lowest dependencies. It also runs CGL (PHPStan against the locked TYPO3 13.4 and against 14.3), a security workflow and OpenSSF Scorecard. `docs-check.yml` runs the shared repo-docs check (check-docs and markdownlint) on pull requests and pushes to `main`. `phpunit.xml` fails on warnings and risky tests.

Test gotchas:

- The QueryBuilder mock must stub `createNamedParameter` with `willReturn(':p0')`. `willReturnArgument(0)` returns ints for timestamp parameters and violates the `: string` return type
- Percent-returning methods of `SearchStatisticsDataProvider` need both `fetchAllAssociative` and `fetchAssociative` mocked

Translation files and keys are checked by `ddev composer lint:translations` (`move-elevator/typo3-translation-validator`, validation errors and missing references fail the run, orphans are only reported). The validator is not in `composer.json`: `.github/workflows/translations.yml` calls the reusable translations workflow, which installs it in CI. Locally add it first with `ddev composer config allow-plugins.move-elevator/composer-translation-validator true` and `ddev composer require --dev move-elevator/typo3-translation-validator`, and restore `composer.json` and `composer.lock` afterwards.

## Code style and static analysis

- PHP CS Fixer with `konradmichalik/php-cs-fixer-preset`. It generates the license header, run `ddev cgl fix:php`
- PHPStan with `konradmichalik/phpstan-typo3-preset`. Cognitive complexity caps: 40 per class, 10 per function-like, so extract helpers before adding branches
- Annotate `array` returns in PHPDoc (`@return array<string, mixed>`, `@return list<string>`), a bare `: array` trips `missingType.iterableValue`
- Exceptions go below the marked line in `Tests/CGL/phpstan.neon` with a comment, the baseline is a last resort
- Dead code detection (`shipmonk/dead-code-detector` with `konradmichalik/phpstan-typo3-dead-code`) runs inside `sca`. Usages in tests do not count. Public API that nothing in the repository calls needs `@api`
- The ttt rule `ttt.directGlobalState` flags direct changes of `$GLOBALS`, `putenv()` and singletons in tests. Use the ttt attribute instead
- Read the current time from the injected `Context`. `time()`, `date()` without a timestamp and `new DateTimeImmutable()` without an argument are disallowed in `Classes/`. Exception codes must lie between `1000000000` and `2147483647` and be unique
- Rector migrates to the lowest supported PHP and TYPO3 versions, composer-dependency-analyser checks the dependencies, both via `ddev cgl`
- Every label in `locallang.xlf` needs its `de.locallang.xlf` counterpart, `ddev cgl lint:language` checks it

## Git workflow

- Branch from `main`, open a pull request
- Commit format: `<type>: <description>` with type one of feat, fix, refactor, docs, test, chore, perf, ci
- The type is mandatory on commits and on PR titles. `.github/workflows/pr-labels.yml` turns it into a label and `.github/release.yml` sorts the generated release notes by it: `feat` and `perf` are Improved, `fix` is Fixed, `docs` is Documentation, `chore(deps)` is Dependencies, `refactor`, `test`, `ci` and `chore` are Changed. Other types end up in Other changes. The scope `security` (`fix(security):`) marks a security fix, a `!` (`feat!:`) a breaking change
- No co-author trailers
