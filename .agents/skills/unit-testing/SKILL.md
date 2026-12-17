---
name: unit-testing
description: Use when writing or changing tests in tests/. Covers PHPUnit in this Craft plugin, testing a flow by asserting which collaborators were called and with what, test doubles (stubs, mocks, fakes), and when to use the integration suite instead. Use together with the test-audit skill.
---

# Unit Testing

A unit test runs one unit of behavior with its collaborators replaced by test doubles. It proves two things: the unit returns or produces the right result, and it drives its collaborators correctly. Follow [test-audit](../test-audit/SKILL.md) before adding any test. `docs/rules/` and `docs/decision/` take precedence over anything here.

## Tooling

PHPUnit, configured in `phpunit.xml`, with two suites:

- `Unit` (`tests/Unit/`): no application boot, network, database or LLM calls.
- `Integration` (`tests/Integration/`): boots Craft through Orchestra Testbench with in-memory SQLite.
- Shared fixtures and base classes live in `tests/Support/`.
- `composer test` runs both. `composer test -- --testsuite Unit` runs one suite, and `composer test -- --filter testName` one test.

The pre-commit hook runs the `Unit` suite.

## Testing a flow with doubles

This style is called **interaction testing**, or **behavior verification**. The test asserts that the unit called its collaborators correctly:

- **Stub:** returns canned data so the unit can run. It is not asserted on. `createStub()`.
- **Mock:** has expectations about how it is called. `createMock()` with `expects()`.
- **Fake:** a working lightweight implementation, such as OpenTelemetry's `InMemoryExporter`. Prefer it when one exists.

### When to use it

Use interaction tests where the unit's job is to coordinate, so the collaborator call is the observable outcome. For pure functions, assert the returned value and double nothing.

### How to write one

1. **Arrange.** Pass doubles through the constructor or method signature.
2. **Act.** Call the unit once through its public interface.
3. **Assert the result.** Check the return value or the thrown exception first.
4. **Assert the interactions that matter.** Which collaborator was called, with what, how many times, and in what order when order is part of the contract.
5. **Assert what must not happen.** On a failure path, use `expects($this->never())` on the follow-up calls.

```php
public function testLogsAFailedExportWithoutThrowing(): void
{
    $exporter = $this->createStub(Exporter::class);
    $exporter->method('export')->willThrowException(new RuntimeException('offline'));

    $logger = $this->createMock(LoggerInterface::class);
    $logger->expects($this->once())->method('warning');

    (new Sender($exporter, $logger))->send(['id' => 1]);
}
```

`Sender` and `Exporter` are illustrations, not classes in this repo.

### Keep interaction tests honest

- Assert calls that are part of the contract, such as a write or an external request. Do not assert incidental ones such as debug logging.
- Do not double the unit under test, or what you are asserting on.
- A double must not reimplement the behavior being tested. If setting it up takes more logic than the unit has, use a fake or move the test up a boundary.
- Do not mock the language, the standard library or a value object.
- `expects($this->once())` when "exactly once" matters.
- One behavior per test, with a name that states it.

## Where tests live

- `tests/Unit/<Name>Test.php` for one class or feature.
- `tests/Integration/` for anything that needs the application: service providers, routes, config, database and real agent runs.

## Coverage

No coverage driver or threshold is configured. Do not report a coverage number you did not measure. Adding a threshold needs a decision.

## Before finishing

- Run `composer test` and report the result.
- Run `composer lint` and `composer fmt:check`. Both must pass.
- Report anything you skipped or could not run.
