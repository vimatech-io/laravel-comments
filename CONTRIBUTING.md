# Contributing

Thanks for contributing to Laravel Comments.

## Development Setup

```bash
git clone https://github.com/vimatech-io/laravel-comments.git
cd laravel-comments
composer install
```

## Running Tests

```bash
composer test
```

## Running the tests on MySQL, MariaDB or PostgreSQL

The suite runs on SQLite in memory by default. SQLite serialises every write,
so it cannot show a race between two writers. Point the suite at a real engine
to run the concurrency test and to check each query on that engine:

```bash
COMMENTS_TEST_DRIVER=mysql COMMENTS_TEST_PORT=3306 COMMENTS_TEST_DATABASE=comments \
COMMENTS_TEST_USERNAME=comments COMMENTS_TEST_PASSWORD=secret \
vendor/bin/pest
```

`COMMENTS_TEST_DRIVER` accepts `mysql`, `mariadb` or `pgsql`.
`COMMENTS_TEST_HOST` defaults to `127.0.0.1`. `COMMENTS_TEST_PORT` has no
default, so the driver's own port is used when you leave it out.
`COMMENTS_TEST_DATABASE`, `COMMENTS_TEST_USERNAME` and `COMMENTS_TEST_PASSWORD`
default to `comments`.
`COMMENTS_TEST_ITERATIONS` sets how many times each race runs (10 by default).
The tests drop and recreate every table of that database, so use a throwaway
one. The concurrency test also needs the `pcntl` extension.

Continuous integration runs the concurrency test on MySQL 8.4 and
PostgreSQL 17, in the `concurrency-mysql` and `concurrency-postgres` jobs of
`ci.yml`.

## Code Style

```bash
composer format
```

## Static Analysis

```bash
composer analyse
```

## Pull Requests

- Fork the repo and create a feature branch.
- Add tests for new features.
- Make sure the tests pass and PHPStan is clean.
- Open a pull request against `main`.

## Security Vulnerabilities

Email security issues to hello@adelzemzemi.com. Do not open a public issue.
