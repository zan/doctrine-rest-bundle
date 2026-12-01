## Zan Doctrine Bundle

Utilities for working with large data sets.

WIP - not for production use

### Compatibility

This branch targets Symfony **6.4 and 7.4**, with PHP **8.1+** for Symfony 6.4
and **8.2+** for Symfony 7.4. Symfony 5.4 and PHP 8.0 support have been removed;
consumers using those versions must remain on the previous release. This is a
breaking compatibility change for the next release.

Both Symfony versions require `zan/common-bundle` 2.x. Update any direct
`zan/common-bundle` 1.x constraint in your application when upgrading this bundle.

The bundle supports Doctrine ORM 2.14+ and 3.8+ with DBAL 3. It uses Doctrine
Collections 1.5+ or 2.x to preserve the collection APIs. ORM 3 requires
Collections 2.2+. The Symfony integration tests use DoctrineBundle 2.19.4 or
later in the 2.x series.

### Installation

Add to `config/routes/zan_doctrine_rest.yaml`:

```yaml
zan_doctrine_rest_bundle:
  resource: '@ZanDoctrineRestBundle/Resources/config/routing.yaml'
```

Excel import and template downloads additionally require `phpoffice/phpspreadsheet`.

Use PHP attributes for bundle metadata such as `#[ApiEnabled]` and
`#[ApiPermissions]`. Import these classes from `Zan\DoctrineRestBundle\Annotation`.
If your application explicitly configures Doctrine mapping for this bundle's
`GeneratedPublicIdStateEntry`, set that mapping's `type` to `attribute`. Existing
public ID state tables need no schema migration.

### Tests

Install Docker (Docker Desktop on macOS/Windows) and Bash. Run these commands from
the repository root; host PHP and Composer are unnecessary:

```bash
# Test Symfony 6.4 on PHP 8.1:
./scripts/test --php 8.1 --symfony 6.4

# Test Doctrine ORM 3:
./scripts/test --php 8.4 --symfony 7.4 --orm 3

# Test the lowest resolvable dependencies:
./scripts/test --php 8.1 --symfony 6.4 --dependencies lowest

# Pass arguments through to PHPUnit:
./scripts/test --php 8.1 --symfony 6.4 -- --testsuite unit
./scripts/test --php 8.1 --symfony 6.4 -- --filter EntityControllerTest

# Run every CI combination, continuing after failures:
./scripts/test --matrix
```

Without options, `./scripts/test` selects PHP 8.2, Symfony 7.4, Doctrine ORM 2,
and latest dependencies. The runner accepts PHP 8.1 through 8.6. Symfony 7.4
requires PHP 8.2 or later.

The first run builds a PHP CLI image with Composer and the test extensions.
Subsequent builds reuse Docker layers. Source is mounted read-only and copied to
a temporary directory inside the container; dependencies, SQLite databases,
kernel caches, and PHPUnit output stay there and are removed when it exits.
Your working `composer.json`, `composer.lock`, and `vendor/` are untouched.
Containers run as your host user so the Composer download cache stays writable.

Composer downloads are cached at
`${XDG_CACHE_HOME:-$HOME/.cache}/doctrine-rest-tests/composer`. Set
`TEST_COMPOSER_CACHE_DIR` to use another directory. Installed dependencies are
resolved afresh per run, without a lockfile. A global Symfony Flex plugin in the
test image uses `SYMFONY_REQUIRE` to constrain transitive Symfony components too;
the runner verifies their resolved versions before invoking PHPUnit. Lowest runs
use Composer's `--prefer-lowest --prefer-stable`, respecting platform constraints
and Composer's security advisory filtering.

The suite includes unit tests for filters and API errors, kernel/container and
route-loading tests, SQLite query/serialization tests, and HTTP tests for listing,
filtering, pagination, permission filtering, and API error responses. Fixture data
is reset for each database test and the timezone is UTC. HTTP tests use Symfony's
in-process browser; they do not start a web server.

GitHub Actions runs the same wrapper on Ubuntu for pull requests and pushes to
`main`. It caches image layers and Composer downloads.

The matrix tests PHP 8.4, 8.5, and 8.6 with both Symfony versions and both ORM
majors. Each job uses the latest compatible dependencies.

Every combination reports its own result; dependency and test failures produce
nonzero exit codes. CI sets `TEST_IMAGE_PREBUILT=1` after loading the test image
with Buildx. Local runs normally leave this unset so Docker checks for Dockerfile
changes. SQLite tests do not validate database-engine-specific SQL, locking, or
concurrency; add an engine-specific job when those behaviors need coverage.
