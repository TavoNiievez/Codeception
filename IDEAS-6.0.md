# Ideas for 6.0 that don't break projects when updating

This file is all that's needed to go on in a new session. It has the task, the rules, the findings of 13 agents and the patches of their prototypes.

* [Task](#task)
* [Project and state](#project-and-state)
* [Rules](#rules)
* [Set up, try out and test](#set-up-try-out-and-test)
* [First guess at what matters](#first-guess-at-what-matters)
* [Parts](#parts): the findings, unedited
* [Appendix: prototypes](#appendix-prototypes): an encoded archive at the end of the file. **Unpack it instead of reading it**

## Task

The maintainer asked for "a list of all the changes/improvements that could be done in 6.0 and that will not break users app when updating". 13 agents read the code, each one part of it or one question, and wrote down 249 ideas. Done so far: collecting. **Nothing of it is implemented.** To do:

1. **Verify** each idea: is it true (reproduce it, for regressions with 5.4 as well), is it worth the code, and is it really safe for users? Independent agents should try to disprove it. The agents verified their own findings, but nobody else did
2. **Merge** what several parts propose. The table [below](#proposed-by-several-parts) is a start
3. **Write the ranked list**: what to do before 6.0.0, what can come later, what to reject and why
4. Implement only what the maintainer picks from that list, and delete this file before the release

A short prompt to go on: "Read IDEAS-6.0.md up to 'Parts', then do steps 1 to 3 with subagents, one or two parts each. Change nothing in the code yet."

## Project and state

* Codeception 6.0 is a rewrite of the core of Codeception 5, not released yet. PHP 8.4+, PHPUnit 12.5 or 13.5+, Symfony 7.4 or 8.1+, behat/gherkin 4.19+
* It's developed in the fork `TavoNiievez/Codeception`, branch `6.0`, and goes to branch `6.0` of `Codeception/Codeception` by pull request. All findings and line numbers refer to commit `c40e401`; the commits after it only concern this file
* Codeception 5.4, the reference for what users have today, is commit `ef18b3a` (branch `main` of `Codeception/Codeception`)
* `CHANGELOG-6.x.md` lists the breaks that are intended. A difference from 5.4 that isn't listed there is a regression or a missing line of the changelog
* The code is deliberately compact

## Rules

**What doesn't break users:** a project (tests, helpers, page objects, modules, extensions, contexts, configuration, CI scripts, committed generated code) that works with 5.4 and with 6.0 as it is goes on working without edits and with the same results.

* `src/Codeception` except for `Internal`, and `ext`, are public API: names, signatures, protected members, settings, options, exit codes and events can be extended, but not changed or removed. `src/Codeception/Internal` may change freely
* New public or protected methods in classes that users extend (`Module`, `Actor`, `Extension`, `Test\Unit`, `Step`, `InitTemplate`, `GroupObject`, `Snapshot`) can collide with methods in their code. New methods in interfaces, required parameters, narrower types of parameters and new return types break subclasses
* Output that scripts parse stays compatible: JUnit XML, `_output/failed`, coverage files, exit codes. Texts for people may improve

**Decided, not to be proposed again:**

* No annotations or doc types for static analysis tools, no ignored errors, no higher level of PHPStan. Lines aren't limited to 120 characters
* No `#[\Override]`, no added `: void` on hooks that projects override, no `rector.php` in the repository
* The minimum versions of dependencies stay. Switches between PHPUnit 12 and 13 stay until 12 is dropped
* `module-lumen` isn't supported. Gherkin is read in the mode `GHERKIN_42`. Remote coverage with PHPUnit 13 waits for a release of c3
* Doc comments of `Command/*`, `ext/*`, `Module`, `InitTemplate` (private methods, too), `Util\Autoload` and `Util\Fixtures` are published on codeception.com, and the harness compares them with the website. Change them only to correct mistakes
* No unneeded comments, layers, settings or defensive code "just in case"

**Work:** few commits, with author and trailers like the last ones in `git log`. No pull requests, comments or releases unless the maintainer asks for them.

## Set up, try out and test

```bash
COMPOSER_ROOT_VERSION=5.4.x-dev composer install
git clone -q https://github.com/Codeception/Codeception ../v5
cd ../v5 && git checkout -q ef18b3a && COMPOSER_ROOT_VERSION=5.4.x-dev composer install
```

`php ../v5/codecept` then runs the reference. Compare both versions in copies of a small project of your own; `tests/_data/project`, the one of the tests, is good for 6.0, but was written for it, and some of its tests fail on purpose.

| What | Command |
|---|---|
| Unit tests (544) | `vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Unit` |
| CLI tests (502), in parts at once in separate copies of the repository | `php codecept run Cli --shard 1/4` |
| Code style, static analysis (`phpcs`, `php-cs-fixer` and `phpstan` have to be installed) | `composer cs`, `composer stan` |
| Suites of Codeception 5.4 with the code of 6.0 | `php tools/ecosystem.php install retrocompatibility`, then `run retrocompatibility` |
| Modules, libraries and published reference | see "Modules and extensions" in `CONTRIBUTING.md`; clones are expected in `../codeception` |
| Lowest dependencies, PHPUnit 12.5 | `composer update --prefer-lowest` in a copy |

`module-phpbrowser` `testCurlSslOptions` needs direct access to github.com and fails behind a proxy.

### Words and paths used by the agents

* "tried out: yes" means that a prototype of the change ran. Most are in the [appendix](#appendix-prototypes); they are no finished changes: they have no tests of their own, and names are open
* "my copy", `copies/...`, `play/...` and sample projects were directories of the agents and are gone. Rebuild a sample from the description
* `v5` is Codeception 5.4. `module-*`, `lib-*`, `c3`, `Stub`, `robo-paracept`, `codeception.github.com` are repositories of github.com/Codeception
* "the brief" is what [Rules](#rules) says. "idea 3" inside a part means the third idea **of that part**, which is numbered `<part>.3` here
* safety: **A** = nobody notices, except that something is faster, simpler or correct. **B** = additive, only for those who opt in. **C** = visible, but nothing stops working
* effort: S = less than an hour, M = half a day, L = more

## First guess at what matters

Compiled from the reports, not verified. `5.4` in the first column is the fourth idea of part 5.

### Worked in 5.4, broken in 6.0

| Idea | What |
|---|---|
| 6.1, 12.1 | HTML report: a report of a module that isn't a path gives a dead link, and one that isn't a string ends the run |
| 11.1 | Processes of RunProcess and RunBefore don't get the variables of `.env` params |
| 2.2, 3.1 | A data provider that fails ends the whole run instead of failing its test |
| 1.2 | `coverage: include: [src/]` ends the run because of the slash |
| 5.2 | A param that isn't defined is passed on as the text `%DB_DSN%` |
| 11.2 | What a test prints with `echo` is erased in a terminal |
| 8.3 | A report that can't be written keeps `_output/failed` from being updated |
| 3.10 | `addToAssertionCount()` of tests is gone |
| 3.11 | Annotations with hyphens aren't found |
| 3.9 | A broken `#[TestWithJson]` ends the run without naming the file |
| 4.6 | Snapshots with objects fail |
| 4.17 | Overriding `Actor::execute()` or `Friend::does()` with the signature of 5.4 is a fatal error |
| 4.15 | Actions with `#[\Deprecated]` print two deprecations |
| 12.2 | The first retry comes after 100 ms instead of 200 |
| 5.4 | A missing file in `extends:` of `codeception.yml` ends the run |
| 11.4 | `paths: {tests: /tests}` isn't relative to the project any more |
| 11.5 | Arrays that contain themselves fail as arguments of page objects |
| 6.3 | Lines of a diff that end in a backslash garble the colours |
| 3.6, 9.4 | Filtered runs of Gherkin are slower |
| 11.3, 1.9 | Options of `run` below `settings` have no effect (is in the changelog) |

### Before the release of 6.0.0

| Idea | What |
|---|---|
| 1.1, 13.1 | Release the modules with `^5.0 \|\| ^6.0`, lib-innerbrowser first |
| 13.7 | A tag such as `6.0.0-RC1` makes both release workflows fail |
| 13.5 | Docker needs a tag `5` before `latest` moves to 6 |
| 7.4 | `self-update` doesn't understand `~8.4.0` or `8.4.*`. It only helps if the first phar has it |
| 1.4, 1.6, 13.8 | Changelog and readme: steps of the upgrade first, missing lines, the alias pins one version |
| 6.7, 11.22 | `classname` in JUnit restarts histories in CI services once, so now or never |
| 7.5, 8.14 | `codecept clean` with `paths: output: .` deletes the project (5.4 does as well) |

### Proposed by several parts

| Topic | Ideas |
|---|---|
| Name the test that ended the process, still write the reports (needs 2.4) | 2.1, 6.2, 10.1 |
| Free passed tests, arguments of steps | 2.3, 3.4, 9.1, 11.9, "Only with a break" of 4 |
| `run --list-tests` | 2.11, 7.1, 10.4, 11.15 |
| `--retry`, `#[Retry]` | 2.10, 3.2, 10.2, 11.7 |
| `#[BeforeClass]` and `#[AfterClass]` in Cests | 3.8, 10.7, 11.6 |
| `#[Requires*]`, `#[DoesNotPerformAssertions]` in Cests | 3.15, 10.17 |
| `#[IgnoreDeprecations]` | 3.18, 10.15 |
| `#[TestDox]` | 3.20, 10.16, 11.13 |
| Why a dependency isn't met, `--with-dependencies` | 3.14, 10.18, 11.8 |
| `--fail-on` | 2.9, 10.5 |
| `run --parallel` | 9.10, 10.3 |
| Shards by duration | 2.17, 12.10 |
| Several files in `run` | 2.12, 10.14 |
| Unknown `--env` | 2.7, 5.5 |
| Output of unit tests | 2.6, 10.9 |
| Where an exception comes from | 1.3, 2.8, 3.9 |
| `config:validate` and settings without effect | 1.10, 5.1, 5.3, 7.6, 12.8 |
| JSON schema | 5.6, 11.27 |
| Hints for names of modules and helpers | 1.15, 5.7 |
| `-o` read earlier | 4.12, 11.29 |
| `dry-run` and `gherkin:snippets` select like `run` | 4.11, 7.3, 11.14 |
| Generated actors: names of classes, `@method void` | 4.1, 4.4, 11.24 |
| Text below a step of Gherkin | 3.7, 11.21 |
| Contexts and steps of Gherkin matched once | 3.6, 9.4 |
| Faster loading | 3.5, 9.5, 9.7 |
| JUnit: `classname`, screenshots | 6.6, 6.7, 11.22, 12.4 |
| Annotations on GitHub | 6.13, 10.11 |
| RunProcess: died, ready | 6.8, 12.5 |
| Coverage: cache of the analysis | 8.1, 9.2 |
| Coverage: minimum | 8.9, 10.10, 11.16 |
| Coverage: nothing covered, `include` missing | 1.5, 8.7, 8.8, 11.32 |
| Coverage: PCOV sees only a part | 8.5, 13.2 |
| Shell completion | 7.2, 10.20 |
| Published docs: `lint`, default of Cobertura | 1.18, 2.16, 5.12, 6.17, 7.18, 8.17, 11.35 |

## Parts

1. [Upgrade from 5.x](#part-1) (20 ideas)
2. [Runner](#part-2) (17 ideas)
3. [Test formats, attributes, data providers, Gherkin](#part-3) (26 ideas)
4. [Actors, steps, snapshots, console, dry run](#part-4) (18 ideas)
5. [Configuration, params, modules](#part-5) (14 ideas)
6. [Console output, reports, extensions](#part-6) (17 ideas)
7. [Commands, templates, self-update](#part-7) (19 ideas)
8. [Code coverage and security](#part-8) (18 ideas)
9. [Performance](#part-9) (11 ideas)
10. [Features of PHPUnit, Symfony, PHP and other test tools](#part-10) (23 ideas)
11. [Open issues and user requests](#part-11) (36 ideas)
12. [What modules and guides need](#part-12) (10 ideas)
13. [Package, phar, Docker, CI, tests](#part-13) (20 ideas)

<a id="part-1"></a>

## 1. Upgrade from 5.x

**How it was checked.** Besides reading, v5.4 and 6.0 were compared mechanically, with public projects as test data (only read, nothing of them was executed):

| Compared | Data | Result |
|---|---|---|
| public/protected API by reflection | 220 classes of v5, 204 of 6.0 | list in idea 6, changelog misses some |
| `Configuration::config()`, `suites()`, `suiteSettings()`, `modules()`, directories | 1,816 public `codeception.yml` / `*.suite.yml` (GitHub), params filled with awkward values | no difference that isn't in the changelog. v5 rejects 228 of them (`paths: output` missing), 6.0 accepts all of these |
| `coverage: include/exclude` | patterns of 394 public configurations, on generated trees | 1 bug (idea 2); hidden files and `.txt` as announced |
| Gherkin loader: names, groups, steps, errors | 923 public `.feature` files | **no file that only 6.0 rejects**; 32 that only v5 rejects (`Rule:` ...); 9 with better groups; 32 with a shorter title |
| removed members, used by subclasses and by calls | 225 packages of Packagist that depend on Codeception, 790 more PHP files of public projects (106 extensions) | see "Removed" in the table below |
| events, order, hooks of modules, options that extensions get | one project with Cest, Cept, Unit, skip, incomplete, `canSee`, `tryTo`, `Depends`, examples | the same order; options are a superset |
| CLI commands and options | `list --format=json` | nothing is missing, `--override`, `--colors`, `--no-colors` are new for all |
| extensions of v5 copied into a project (DotReporter, SimpleReporter, RunFailed, Logger) and actions generated by v5 with `--no-rebuild` | | work |
| signatures that got stricter (parameters, return types, `final`), against overrides in subclasses | 816 subclasses in the packages and projects above | only `skip()` and `incomplete()` of a subclass of `Scenario` in spryker/testify (`never`) |

Scripts and data: `ideas/copies/upgrade-work` (`sig.php`, `apidiff.php`, `scan.php`, `calls.php`, `dumpcfg.php`, `covf.php`, `feat.php`, `cmp` runs one project with both versions). All changes marked "tried out" are in `part01-upgrade.patch`; with it the Cests Extensions, Inspect, Configuration, Results pass, and in Coverage, ConfigurationTest and GroupManagerTest exactly the tests fail that assert the break.

**The short answer:** the rewrite is far more compatible than the length of the changelog suggests. What really stops 5.x projects is outside of the core (idea 1), one bug (idea 2), and messages that don't say where to look (idea 3). Aliases for the removed classes aren't worth it: nobody uses them.

---

#### 1.1 Release the modules with `"codeception/codeception": "^5.0 || ^6.0"` before 6.0.0
* **kind**: soften-break   where: repositories of the modules, `lib-innerbrowser` first
* **safety**: A   value: high   effort: M (one line and a release each)
* **now**: 20 of 26 released packages only accept Codeception 5 (Packagist, today): lib-innerbrowser, webdriver, rest, laravel, yii2, doctrine, soap, redis, mongodb, amqp, ftp, queue, sequence, memcache, laminas, mezzio, phalcon5, datafactory, apc, playwright. lib-innerbrowser also blocks phpbrowser and symfony. Only asserts, db, filesystem and cli are free. So nearly every project meets a wall of text of Composer first, and has to pin the exact version `6.0.0 as 5.4.0`. The pin is worse than it looks: Composer allows no range in front of `as`, so the project gets no 6.0.1 until somebody edits it, and with the alias Composer also installs any old third-party package that really is incompatible.
* **change**: widen the constraint; the code doesn't need to change (36 of 37 targets of `tools/ecosystem.php` pass). Then the alias disappears from the changelog and from `InitTemplate::addModulesToComposer()`, except for third-party packages.
* **evidence**: `composer update --dry-run` with a path repository of 6.0: "codeception/module-webdriver[4.0.0, ..., 4.0.5] require codeception/codeception ^5.0.8 ...". 65 of the 95 third-party packages that accept 5.4 don't accept 6.0. Worth a message to the maintainers before the release: lucatume/wp-browser (in 28 of 1,030 public configurations, and it's blocked by `phpunit <12`, so WordPress projects can't upgrade at all), allure-framework/allure-codeception, qase/codeception-reporter, webproject-xyz/codeception-module-ai-reporter, mcustiel/phiremock-*, punktde/*, contributte/codeception. Reading their code against the API diff showed no use of something that is gone (only digital-peak/dpception, spryker/testify, magento MFTF, fkupper/module-dynamic-snapshots and adt/codeception-playwright do).
* **safe because**: only the range gets wider.

#### 1.2 Accept a trailing slash in `coverage: include: [src/]`
* **kind**: bug (regression)   where: src/Codeception/Coverage/Filter.php:57
* **safety**: A   value: medium   effort: S
* **now**: `include: [src/]` finds nothing: `find("src//*")` builds a pattern with two slashes. The run then ends before the first test: "Code coverage needs to know what to cover, set `coverage: include:`", exit 1, although it is set. v5.4 covers the directory.
* **change**: `self::find(rtrim($pattern, '/\\') . '/*')`. Tried out: yes. A test for `src/` next to the one for `src` is missing.
* **evidence**: found by the comparison above, 1 of 394 public configurations (delboy1978uk/booty) has it; reproduced with `run Unit --coverage`: v5 OK, 6.0 exit 1, with the change OK and the same classes in the report.
* **safe because**: patterns without a slash at the end stay as they are; exclude already strips it.

#### 1.3 Say where an exception comes from, and point to the changelog if PHP misses something of Codeception
* **kind**: dx   where: src/Codeception/Application.php:174 (`doRenderThrowable`), src/Codeception/Command/Run.php:175, src/Codeception/Internal/Report/ConsoleReport.php:202
* **safety**: C   value: high   effort: S
* **now**: any error in an extension, bootstrap file or `_initialize()` ends with one line without a place: `[Error] Call to undefined method Tests\Support\Ext::typo()`. v5 printed file, line and trace. For somebody who has just upgraded that's the most frequent kind of error, e.g. `[Error] Call to undefined method Codeception\Subscriber\Console::beforeSuite()`: neither which extension nor what to do.
* **change**: (1) for everything but expected exceptions print `in <file>:<line>` when the file isn't one of the framework; (2) one method `Internal\Upgrade::printHint($message, $output)`: if the message has "undefined|not found|abstract method|must be compatible|cannot access" and a name `Codeception\` (not `Codeception\Module\`), add "Did this work with Codeception 5? What to use instead: <link to CHANGELOG-6.x.md>". Used in the three places, about 20 lines in all. Tried out: yes:

    [Error] Call to undefined method Codeception\Lib\Console\Output::exception()
    in /…/tests/Support/Ext.php:3
    Did this work with Codeception 5? What to use instead: https://github.com/Codeception/Codeception/blob/main/CHANGELOG-6.x.md

* **evidence**: projects e1–e4, s2 in `upgrade-work/p`. (1) is also 2.8. This one hint covers all lines of "Removed", so no class needs an alias.
* **safe because**: only text for people, exit codes and reports are the same.

#### 1.4 Give the changelog a way through: "what you have to do" first
* **kind**: docs   where: CHANGELOG-6.x.md, website, readme
* **safety**: A   value: high   effort: S
* **now**: 75 lines of equal weight. By the numbers above, most projects are concerned by none of them. The step that breaks most tests isn't mentioned: from PHPUnit 9–11 to 12/13 (`withConsecutive`, `getMockForAbstractClass`, `setMethods`, `at()`, ...), because 5.4 allowed them all. On GitHub, more public projects require Codeception ^4 (4,368 composer.json) than ^5 (3,832), so many will jump over a major.
* **change**: put this in front of the lists (every statement checked):

    **How to upgrade**
    1. Stay on Codeception 5.4 and update everything else first: PHP 8.4, PHPUnit 12.5, Symfony 7.4. Version 5.4 supports all of them, so what fails now has nothing to do with version 6.
    2. Run the tests once more, then require `codeception/codeception:^6.0`. Generated actor classes are rebuilt by the first run.
    3. `codecept config:validate` lists settings that have no effect any more.
    4. Look through the list below if you have: extensions or reporters of your own, code coverage, sharding, tests that extend `PHPUnit\Framework\TestCase` with `#[BeforeClass]`, or scripts that read `_output/failed` or names of tests.

* **evidence**: `composer.json` of v5 (`php ^8.2`, `phpunit ^9.5.20 | … | ^13.0`, `symfony/* <9.0`).
* **safe because**: text.

#### 1.5 Don't end the run if no code is covered, warn
* **kind**: soften-break   where: src/Codeception/Internal/Coverage.php:60
* **safety**: C   value: medium   effort: S
* **now**: `run --coverage` without `coverage: include:`, or with patterns that match no file, stops with exit 1 before the first test. v5 runs the tests, prints 0/0 and exits with 0. 14 of 401 public configurations with `coverage: enabled: true` have no `include`. If `include` exists but matches nothing, the message is wrong ("set `coverage: include:`").
* **change**: replace the exception by `Notification::warning()`, set `$this->current = null` and return; two texts: "set `coverage: include:`" and "no file matches `coverage: include:`". Tried out: yes, reports are written, empty, exit code 0. `coverage.md` proposes a default for a missing `include` instead; then this remains for patterns without a match.
* **evidence**: projects c1, c1b.
* **safe because**: it's what 5.4 does, plus a message. `CoverageCest: Needs to know what to cover` has to be adapted.

#### 1.6 Complete the changelog: differences found by reflection that it doesn't mention
* **kind**: docs   where: CHANGELOG-6.x.md
* **safety**: A   value: medium   effort: S
Worth a line, as code can notice them:
* `_initialize()` of an extension from `codeception.yml` is called once; v5 created the extension again for each suite (3 calls for 2 suites) and threw it away.
* `Step::getName()` returns the name of the class (`Action`, `Comment`), v5 always `Step`.
* `Codeception\Codecept`, `Test\Descriptor` and `Attribute\Incomplete` are final.
* `Example` is an `ArrayObject`: `json_encode()` and `(array)` give the data (v5: `{}`), `foreach` by reference changes it. `Util\Maybe` is an `IteratorAggregate`, without `current()`, `next()`...
* `coverage: exclude: src/Foo*` leaves out directories that match, too.
* Names of parameters have changed in many public methods, which concerns named arguments.
* Overriding is a fatal error where signatures got stricter: `Scenario::skip()` and `incomplete()` return `never`, `Actor::execute()` takes a `callable`, `Test\Unit::getScenario()` returns no null, `Lib\Friend::does()` has a return type. No project in the data is concerned except for spryker/testify.
Worth one collecting line, as nobody uses them (0 hits in the data unless named): the traits `Subscriber\Shared\StaticEventsTrait`, `Command\Shared\ActorTrait`, `Template\Shared\TemplateHelpersTrait`; protected members of the commands, e.g. `Run::$options`, `Run::runSuites()` (spryker); `Suite::reportUselessTests()`, `collectCodeCoverage()`, `reorderDependencies()` (spryker), `initPHPUnitConfiguration()`; `Test::STATUS_SKIPPED/INCOMPLETE/USELESS/PENDING`, `realRun()`, `setEventDispatcher()`, `numberOfAssertionsPerformed()`, `$hooks`; `Cest::getSpecFromMethod()`, `executeHook()`, `invoke()`; `Metadata::get/setBefore/AfterClassMethods()`; `Lib\Parser::prepareToRun()`; `ModuleContainer::throwMissingModuleExceptionWithSuggestion()`; the 4th parameter of `Util\Template`.
And name the two replacements that people will look for: a module fails a test by throwing in `_after` (v5 ended the run), or without stopping it by `$test->getMetadata()->addSoftFailure($exception)` while it runs. Both tried out.

#### 1.7 Print one line when a project of version 5 is run for the first time
* **kind**: dx   where: src/Codeception/Internal/ActorGenerator.php:118
* **safety**: C   value: medium   effort: S
* **now**: nothing tells that the major version has changed; `composer update` with a wide constraint does it silently.
* **change**: code generated by v5 starts with `//[STAMP]` and 32 hex digits, that of 6.0 has 40. If the file that is about to be replaced has the short one: `Notification::warning('This project has been run with Codeception 5 before, what has changed since:', <link>)`. No state file is needed, and as the file is replaced it's printed exactly once (static flag for several suites). 8 lines, tried out: yes, first run prints it, second doesn't.
* **safe because**: `_generated` isn't committed by default, so CI doesn't see it; where it's committed, it's printed until the new files are committed.

#### 1.8 Let `Subscriber\Console` be the standard reporter again
* **kind**: soften-break   where: src/Codeception/Subscriber/Console.php
* **safety**: B   value: medium   effort: S
* **now**: the one class of "Removed" that public projects really use. Two ways: `class Rep extends Console` gives "COMMAND DID NOT FINISH PROPERLY. Class Rep contains 1 abstract method ... getSubscribedEvents" (or, without `ConsolePrinter`, an overridden method that is never called); an extension that calls `$this->standardReporter->testSuccess($event)` gives "Call to undefined method". The DotReporter of v5 recommended itself "as an example for building custom reporters" and does the latter.
* **change**: implement `EventSubscriberInterface` and hand each event to `ConsoleReport`, which has all the parts: `beforeSuite`, `afterSuite`, `startTest`, `beforeStep`, `testSuccess/Fail/Error/Incomplete/Skipped/Useless`, `afterResult`, and `protected Output $output`. About 80 lines more, no logic. Tried out: yes, both kinds of reporters print the same as with v5.
* **evidence**: digital-peak/dpception (^5.2.2), likesistemas/codeception-github-reporter, fr05t1k/codeception-progress-reporter (works already), MFTF. Reporters which use `$messageFactory`, `isDetailed()` or `$chars` still need changes, and get the hint of idea 3.
* **safe because**: additional methods on a class that hardly anybody extends since they don't exist in 6.0 yet.
Without it, at least `Internal\Extensions` could say "extend Codeception\Extension and implement ConsolePrinter" instead of "is not an EventListener".

#### 1.9 Let options of `run` keep their defaults below `settings`
* **kind**: soften-break   where: src/Codeception/Command/Run.php:165
* **safety**: A   value: low   effort: S
* **now**: `settings: {fail-fast: 1, steps: true, debug: true}` worked, and is ignored without a word: the run goes on after the first failure.
* **change**: after `loadConfig()`:

    foreach (array_diff_key(array_intersect_key($config['settings'], $input->getOptions()), ['bootstrap' => 1, 'colors' => 1, 'silent' => 1]) as $name => $value) {
        $default = $this->getDefinition()->getOption($name)->getDefault();
        $input->getOption($name) === $default && $input->setOption($name, is_array($default) ? (array) $value : $value);
    }

and set the verbosity for `debug` afterwards (keep the existing two lines in front, so that `--debug` also works in the bootstrap file). Tried out: yes. Then the line of the changelog goes. If you don't want it back: warn, as for `reporters`.
* **evidence**: project c3. 4 of 1,030 public configurations have such a setting (`debug`, `coverage`, `verbose`), hence "low".
* **safe because**: options that are given win, and in 6.0 these settings have no meaning otherwise.

#### 1.10 Name settings without effect in `config:validate`
* **kind**: dx   where: src/Codeception/Command/ConfigValidate.php:47
* **safety**: C   value: medium   effort: S
* **now**: "Configuration is valid" for settings that are dead: of 1,030 public configurations 123 have `log`, 110 `suite_class`, 88 `lint`, 11 `disallow_test_output`, 11 `log_incomplete_skipped`.
* **change**: two lines: `array_diff_key($config['settings'], Configuration::$defaultConfig['settings'], ['silent' => 1, 'editor_url' => 1])` → "Without effect below `settings`, unless an extension uses them: lint, suite_class". Tried out: yes. Also in `config.md`; the number of dead settings is the argument for it.
* **safe because**: exit code and the dump stay.

#### 1.11 Read feature files that start with a byte order mark
* **kind**: bug   where: src/Codeception/Test/Loader/Gherkin.php:61
* **safety**: A   value: medium   effort: S
* **now**: "Expected Feature, but got text: "﻿Feature: ..."" with an invisible character, in v5 as well. 17 of 923 public feature files have one (editors on Windows).
* **change**: `preg_replace('~^\xEF\xBB\xBF~', '', Files::read($filename))`. Tried out: yes, 13 of the 17 load, the other 4 have real mistakes.
* **safe because**: such files can't be loaded today.

#### 1.12 Keep the former names of groups for patterns such as `part_*.txt`
* **kind**: soften-break   where: src/Codeception/Lib/GroupManager.php:44
* **safety**: A   value: low   effort: S
* **now**: with `x_*: groups/part_*.txt` CI calls `run -g x_part_a.txt`. In 6.0 the group is `x_a.txt`, the run says "No tests executed!" and **exits with 0**: green without tests, on every machine.
* **change**: register the file under both names when they differ (v5: `rtrim($group, '*') . str_replace(str_replace('*', '', basename($source)), '', basename($file))`). Three lines, tried out: yes, both names work.
* **evidence**: project g1. No public configuration has such a pattern (those of the documentation end with `*` and are the same in both), hence "low".
* **safe because**: tests get one more group that nobody else asks for.

#### 1.13 Explain that methods with `#[BeforeClass]` have to be static
* **kind**: dx   where: src/Codeception/Internal/ClassFixtures.php:84
* **safety**: C   value: low   effort: S
* **now**: v5 called them on the object of the first test. 6.0 makes every test of the class an error: "[ReflectionException] Trying to invoke non static method DepTest::nonStatic() without an object".
* **change**: `$reflection->isStatic() || throw new InvalidTestException("$class->name::$reflection->name() has to be static, as it's executed before the tests of its class")`. Tried out: yes.
* **safe because**: an error stays an error.

#### 1.14 Return the suites by name again
* **kind**: soften-break   where: src/Codeception/Configuration.php:227
* **safety**: A   value: low   effort: S
* **now**: v5 returned `['unit' => 'unit']`, 6.0 a list, so `isset(Configuration::suites()['unit'])` is silently false.
* **change**: `$names = array_unique([...]); return array_combine($names, $names);`. Tried out: yes; callers in `src` only iterate. Then the line of the changelog goes. Three assertions of `ConfigurationTest` have to be adapted.
* **evidence**: used by spryker/testify and 2 old projects, which iterate.
* **safe because**: `foreach`, `in_array`, `implode` don't notice. Code written for the list with `[0]` can only come from the 6.0 betas.

#### 1.15 Suggest a helper by the last part of its name
* **kind**: dx   where: src/Codeception/Lib/ModuleContainer.php:230
* **safety**: C   value: low   effort: S
* **now**: `getModule('Hooks')` for `\Tests\Support\Helper\Hooks`: "Module Hooks couldn't be connected, is it enabled in the suite config?" It is.
* **change**: `levenshtein(...) <= 5 || str_ends_with($known, '\\' . ltrim($name, '\\'))`. Tried out: "(did you mean 'Tests\Support\Helper\Hooks'?)".
* **safe because**: text.

#### 1.16 Announce now what goes in 7.0, in the changelog only
* **kind**: docs   where: CHANGELOG-6.x.md
* **safety**: A   value: medium   effort: S
A section "Deprecated" costs nothing and makes the next major shorter. Candidates that 6.0 only keeps for callers, with their use in 1,030 configurations or 1,000 PHP files: `coverage: whitelist` (77), `paths: helpers` (168), `class_name` instead of `actor` (2 here, but 6,232 hits on GitHub, so keep it for long), `settings: silent` of reporters instead of `ConsolePrinter`, `codecept_log_dir()` (9), `Events::TEST_WARNING` (8 projects) and `TEST_FAIL_PRINT` (5), which are never sent, neither was the latter in v5, `ResultAggregator::warningCount()`, `wasSuccessfulIgnoringWarnings()`, `Coverage\Filter::blackList()`, `Lib\Console\ReplHistory`, `Lib\Notification` as a public class, constructing `SuiteManager`.
Don't use `#[\Deprecated]` or `Notification::deprecate()` for them: allure-like reporters read `Events::TEST_WARNING` when their class is loaded, so all their users would see the notice, and 9 of 1,030 projects turn deprecations into exceptions (`convert_deprecations_to_exceptions`), for which it would be a break.

#### 1.17 Keep `getResultAggregator()` of tests for modules that add failures
* **kind**: soften-break   where: src/Codeception/Test/Test.php, src/Codeception/Internal/TestRunner.php:37
* **safety**: A   value: low   effort: S
* **now**: `$test->getResultAggregator()->addFailure(new FailEvent(...))` in `_after` was the only way in v5 to fail a finished test, since an exception there ended the run. In 6.0 the test gets "Call to undefined method Codeception\Test\Cest::getResultAggregator()".
* **change**: `Test` gets a private property, `getResultAggregator()` and `setResultAggregator()`, and `TestRunner::run()` calls the latter first, about ten lines. Tried out: yes, a failure added in `_after` gives the same summary, exit code, `_output/failed` and JUnit report as with 5.4 (which both leave the failure out). It's two more public methods on `Test`, which only custom formats extend. `ResultAggregator::addFailure()` is still there and has no other use from outside.
* **evidence**: adt/codeception-playwright 1.1.0 (^5.0) does it on purpose, MFTF as well. With idea 3 and the line in idea 6 they get a hint, which may be enough.

#### 1.18 Remove `lint` from two published examples
* **kind**: docs (published docs)   where: src/Codeception/Command/Run.php:48, src/Codeception/Command/ConfigValidate.php:29
* **safety**: A   value: low   effort: S
`-o "settings: lint: false"`: disable linting. The setting is gone. Use `-o "settings: memory_limit: 2G"` or drop the line. (Also 5.12.)

#### 1.19 Update the guides of the website together with 6.0
* **kind**: docs   where: repository codeception.github.com, docs/
* **safety**: A   value: medium   effort: S
Statements that are wrong for 6.0: `Customization.md:517` recommends `Codeception\Lib\Generator` for templates (gone), `Customization.md` "Codeception internal event listeners" links to `src/Codeception/Subscriber` (two files left), `reference/Configuration.md:95-99` (`backup_globals: true` as default, `be_strict_about_changes_to_global_state`, `disallow_test_output`), `reference/ShellAutocomplete.md` (stecman), `coverage: include` isn't called required, step decorators and templates link to tag 5.0.0.

#### 1.20 Say that remote coverage needs PHPUnit 12.5 when it fails
* **kind**: dx   where: src/Codeception/Internal/RemoteCoverage.php:208
* **safety**: C   value: low   effort: S
* **now**: with `remote: true`, PHPUnit 13 and c3 2.9 the tests pass, then the run ends with "Remote coverage is not available at http://.../c3/report/clover. The server answered: HTTP/1.0 500 Internal Server Error", without the summary. The reason is only in the log of the server: "TypeError: Clover::process(): Argument #1 must be of type Node\Directory".
* **change**: for the actions that create reports, if `SebastianBergmann\CodeCoverage\Report\Facade` exists, add "If c3 doesn't support php-code-coverage 14 yet, use PHPUnit 12.5 for remote coverage". Tried out: yes. It goes when c3 supports version 14.
* **evidence**: project rc with `php -S`. Local coverage through c3 (`remote: false`) works with PHPUnit 13.
* **safe because**: text of an error.

---

### Every line of the changelog

(a) intended, nothing to do; (b) could be softened; (c) unhelpful today. Numbers are ideas.

**Requirements.** PHP, PHPUnit, Symfony: (a), Composer explains them; say to update them first (4). Alias: (b) 1. Packages that extend the core: (a), `conflict` has the right ones. wp-browser is blocked by `phpunit <12` whatever the core does.

**Choosing and running.** `run Unit,Typo`: (a), clear message. `*Test` without parent: (a), v5 died with a TypeError from `TestCaseWrapper::__construct()` and a trace (exit 255), 6.0 says what the class has to extend. Attributes of PHPUnit: (a). Test with arguments and no data: (a). Static methods of Cests: silent, but (a): no hit in the search of GitHub for static methods with a tester in Cests, and a warning would hit static data providers that take an actor. Missing dependency: (a). Shards: (a). `setUpBeforeClass`: (a); not static: (c) 13. Suites without tests, failures of hooks, interrupted runs, exit 125: (a). Snapshots: (a). Gherkin, 5 lines: (a), 923 files prove it; the message for an unknown language names file and language. `@group a b`, `-g a,b`: (a). Exception at the top of a file: (a), names the file. Missing class of an actor: (a).

**Configuration, reports, commands.** `extends`: (a), 1 of 1,816 files uses it. Suite in both files: (a). Options below `settings`: (b)(c) 9, 10. `--override`, placeholders, params in PHP: (a), the comparison with awkward values found nothing else. `include` with `{a,b}`: (a), failed in v5, too. `backup_globals`: (a), 12 projects set it. `x_*`: (b)(c) 12. Coverage needs `include`: (b)(c) 2, 5; the rest of the line (a). c3: (a). Remote coverage: (c) 20, 6 of 1,030 have `remote: true`. JUnit, full names with data sets, spaces, `✔`, assertions, width: (a). `config:validate`, `gherkin:steps`, exit 1: (a). `bootstrap`/`init`: (a). `packages/a/tests`, `clean`, `generate:scenarios`, RunProcess, `dry-run`: (a). `_completion`: (a).

**Modules and extensions.** `_inject()`: (a). Helpers by namespace: (a), `getModule()` finds everything that v5 found and more; 15 for the message. Reporters and `Console`: (b)(c) 8. Same name: (a), clear message. Names without backslash: (a), only `getModules()['\Foo']` notices. `_reconfigure()`: (a). `$I->execute()`, `Step\Assertion`: (a). Original exception, order after the summary, step of a feature: (a). Methods of `ext`: (a), no subclass found. `getParam()` in lower case: (a), the 3 projects that use it pass a name. `suites()`: (b) 14. `getBaseName()`: (a), the extensions that compare it (phiremock, chromiuman, docker-chrome, reportportal) document the plain name; wp-browser uses `getName()`, which is the same as in v5.

**Removed.** Uses found in 225 packages and 790 files, without spryker/testify, MFTF and a wp-codeception of 2015, which need their own release anyway:
`new Codecept($options)`: 0. Subscribers: only `Console` (8). Generators: cakephp-codeception (Codeception 2) and fkupper/module-dynamic-snapshots (its command). `getResultAggregator()`: 1 (17). Methods of `ResultAggregator`: 0. `suite.start`: 0. `Scenario`, `Configuration`, `Suite`, `Step`, `Codecept`, `Metadata` methods: 0. `animate_slides`: harmless if set. `init Dependencies`: clear message. The three settings: harmless (10). `$storage`, `$globalConfig` (was always empty), `$executed`, `Meta::*`, `applyOverrides()`, `Annotation::raw()/attribute()`: 0. `Output`/`Message`: dpception. Traits, interfaces, `Filter`, reporters, `Skip`, `Incomplete`, `RemoteException`, `PauseShell`, `MessageFactory`, `StackTraceFilter`: 0. `isTry`: 0; no public step decorator exists besides AsJson. `symfony/finder`: 5 extensions import it (`Class "Symfony\Component\Finder\Finder" not found` says enough).
So all of it is (a) with the hint of idea 3.

### Looked at and not worth it
* A Rector set for 5 → 6: there is nothing frequent to rewrite. It would pay off for 7.0, if annotations in comments were dropped (GitHub: 2,632 files with `@group`, 3,016 with `@example` next to a tester, against 2,784 with `Codeception\Attribute`), which is a reason to keep annotations.
* Class aliases for removed classes: see the counts.
* More `conflict` entries: the 30 packages with an open constraint (`*`, `>=2.2`) that Composer would install with 6.0 use nothing that is gone, or have been broken since Codeception 4 or 5 (`Codeception\Platform\Extension`). `digital-peak/dpception: <=0.16.1` would be the only candidate, and it requires ^5.
* A release 5.5 that announces the changes: they concern too few projects.
* A package can't provide itself in an older version (`replace: codeception/codeception 5.4.0`): Composer compares a package of that name only by its own version.

### Only with a break
* `run -g unknown` or a filter that matches nothing exits with 0. Failing there would have made idea 12 harmless, but breaks CI scripts that pass a group to all suites.

### Files read completely
(`use` lines were filtered out while reading.)
CHANGELOG-6.x.md, CONTRIBUTING.md, composer.json, app.php, codecept, autoload.php, src/functions.php; in src/Codeception: Actor, Application, Configuration, Extension, GroupObject, InitTemplate, Module, ResultAggregator, Scenario, Snapshot, Step, Suite, SuiteManager, Events, Event/*, Step/*, Subscriber/*, Coverage/**, Template/*, Test/*, Test/Loader/*, Lib/Console/*, Lib/Di, GroupManager, ModuleContainer, Notification, ParamsLoader, SelfUpdate/*, Reporter/ReportPrinter, Command/Run, ConfigValidate, SelfUpdate; Internal: ActorGenerator, ClassFixtures, Command, Config/*, Coverage, Extensions, Files, Filter, Generator, Inspector, ModuleHooks, Options, Outcome, Report/ConsoleReport, Runner, Status, TestOrder, TestRunner; ext/*. Of v5: Configuration, Codecept, Events, app.php, ext/DotReporter, SimpleReporter, GithubReleaseStrategy, Subscriber/BeforeAfterTest and Bootstrap, and parts of Suite, SuiteManager, Subscriber/Console, Lib/Generator/Actions.

### Checked and fine
Merging of configuration, params, directories, suites and modules (1,816 files). Gherkin (923 files). Order of events and hooks, including groups. Options of extensions (v6 only adds). `Configuration::append()` in bootstrap files as HumHub does it. Code generated by v5 with `--no-rebuild`, including `retry*` and `tryTo*`. Extensions of v5 copied into projects. `Example`, `Fixtures`, `Annotation`, `Template`, texts of steps. `self-update` stays within the major version in both. `class_name`, `paths: helpers`, `whitelist` still work.

<a id="part-2"></a>

## 2. Runner

All prototypes together: `part02-runner.patch` (+150 lines, against c40e401). With all but the last line of them (idea 8), `tests/Cli` RunCest, ResultsCest, LifecycleCest, SelectionCest, ExtensionsCest, TestFormatsCest and ReportsCest pass, except for one test that asserts the present behaviour (idea 2). They were tried with PHPUnit 13.5 only, not 12.5. Sample projects: `copies/runner/_p/*`.

#### 2.1 Name the test that ended the process, and still write the reports
* **kind**: dx | robustness   where: src/Codeception/Command/Run.php:172-186, src/Codeception/Internal/Runner.php:53-95
* **safety**: C   value: high   effort: S-M
* **now**: if a test calls `exit`/`die`, runs out of memory or hits another fatal error, all one sees is "COMMAND DID NOT FINISH PROPERLY.", for `exit` without any hint which test it was. Failures found until then are never shown, `report.xml`, `report.html` and `_output/failed` aren't written. 5.4 is the same.
* **change**: remember the running test (listener of `test.start`, cleared when its outcome is reported). The shutdown function adds an error for it, then calls the usual end of the run (summary, reports, `result.print.after`). Set `memory_limit` to -1 first, and check the process id (idea 4). About 35 lines, tried out: yes.
* **evidence**: `_p/fatal`: with `exit`, exhausted memory, exceeded time limit and compile error the output now has `E BTest: Bad`, "The process ended during this test: exit() or die() was called", the earlier failure, all three files, and still exit code 125. PHPUnit has the same since it has `Runner/ShutdownHandler.php` ("Premature end of PHP process when running %s"). A segmentation fault can't be helped.
* **safe because**: exit code and the known line stay. One sees more text, and reports exist where there were none. Listeners of `result.print.after` get called in this case, which is new; leave the event out if that is unwanted, then `_output/failed` isn't written.

#### 2.2 Let a broken data provider fail its own test instead of ending the run
* **kind**: soften-break   where: src/Codeception/Test/Loader/Unit.php:43, src/Codeception/Test/Loader/Cest.php:41
* **safety**: C   value: high   effort: S
* **now**: an exception in a data provider of a unit test ends the whole run: no test of any suite is executed, no report. Even `run Unit DpTest:testOne` fails when the provider of another test in the file is broken. In 5.4 the other unit tests ran, the broken one was an error, and `report.xml` was written. The changelog only says that the exception "tells which it was".
* **change**: catch `InvalidTestException` in the loader and add a test whose `test()` throws it (small subclass of `TestCaseWrapper`; the same for Cests, where 5.4 ended the run, too). Tried out: yes for unit tests, no for Cests.
* **evidence**: `_p/dp`: 5.4 "Tests: 4, Assertions: 3, Errors: 1"; 6.0 only prints "DataProvider 'dp' for ... has failed: no database"; with the change "Tests: 4, Assertions: 3, Errors: 1" with the good message of 6.0 and "Caused by: [RuntimeException] no database at DpTest.php:7".
* **safe because**: the run still exits with 1, closer to 5.4. Mind: `ResultsCest::stopsWhenADataProviderBreaks` asserts the present behaviour, so it was a decision. Please reconsider it.

#### 2.3 Free test cases of PHPUnit after they have passed
* **kind**: perf (memory)   where: src/Codeception/SuiteManager.php:215-233, src/Codeception/Test/TestCaseWrapper.php
* **safety**: A (see the exception below)   value: high   effort: S
* **now**: the suite keeps every instance with all its properties (fixtures, kernels, connections) until the suite ends. Users have to set properties to null in `tearDown`. PHPUnit itself drops tests once they have run.
* **change**: after a success has been reported, replace the instance in the wrapper with a new one of the same name and data set, replace the `Di` of the test (it holds the actor and through it the test case), and `gc_collect_cycles()` every 100 tests, because `Test\Unit` and its scenario refer to each other. About 20 lines, tried out: yes. `TestCaseWrapper` gets a new public method; nobody in the ecosystem extends it.
* **evidence**: 300 tests with 1 MB in a property (`_p/mem`): `PHPUnit\Framework\TestCase` 314 MB -> 16 MB (5.4: 316, PHPUnit: 24), `Codeception\Test\Unit` 314 -> 114 MB. 4000 small tests: 54 -> 42 MB. The time of the 4000 tests was within the noise of a shared machine; with 20000 data sets in a single class user time rose from 5.1-6.0 s to 5.8-7.0 s because of the explicit collection.
* **safe because**: failed tests keep everything for the summary; all events of the test are over. Only a listener that keeps passed test cases and reads their properties at the end of the suite would notice; none in the ecosystem does. Destructors run earlier, as in PHPUnit. The steps of scenarios are deliberately kept, as custom reporters may print them at the end.

#### 2.4 Leave forked child processes alone
* **kind**: bug   where: src/Codeception/Command/Run.php:172
* **safety**: A   value: medium   effort: S
* **now**: when a test forks and the child calls `exit(0)`, our shutdown function runs in the child, prints "COMMAND DID NOT FINISH PROPERLY" and turns its exit code into 125. 5.4 has the same bug.
* **change**: `$pid = getmypid()` before, and `getmypid() === $pid` in the condition. Tried out: yes.
* **evidence**: `_p/fork`: "Failed asserting that 125 is identical to 0" in 5.4 and 6.0; passes with PHPUnit and with the change.
* **safe because**: only processes that aren't the runner are affected. Required for idea 1.

#### 2.5 Don't lower the memory limit of PHP
* **kind**: bug   where: src/Codeception/Internal/Runner.php:59, src/Codeception/Internal/Inspector.php:46
* **safety**: C   value: medium   effort: S
* **now**: the default setting `memory_limit: 1024M` is also applied if PHP allows more: `php -d memory_limit=-1 vendor/bin/codecept run` dies at 1 GB, typically with coverage. Our own docs (ContinuousIntegration.md:110) recommend `ini-values: memory_limit=-1`, which has no effect.
* **change**: treat the default value as a minimum: set it only if the present limit is lower. Any other configured value is applied as it is. 4 lines, tried out for `run`: yes.
* **evidence**: limit at the end of a run started with -1 / 4G / 128M: 5.4 and 6.0 1024M each; with the change -1 / 4G / 1024M.
* **safe because**: nothing gets less memory. Who writes `1024M` himself, which can't be told from the default, isn't stopped at 1 GB any more if php.ini allows more.

#### 2.6 Show what a unit test prints
* **kind**: dx   where: src/Codeception/Internal/Report/ConsoleReport.php:122,210
* **safety**: C   value: medium   effort: S
* **now**: `echo` and `var_dump()` in a unit test vanish, even with `-vvv` (PHPUnit buffers them, and only the JUnit report asks for them). 5.4 is the same. Outside of unit tests the output is visible.
* **change**: print `TestCaseWrapper::getOutput()` below the test with `--debug`, and below the trace of a failed test. 6 lines, tried out: yes.
* **evidence**: `_p/pu`: `testOutput` printed "hello output", nothing on the screen with `-vvv`; shown with the change.
* **safe because**: without `--debug` nothing changes for tests that pass. Output that a test expects (`expectOutputString`) stays hidden.

#### 2.7 Warn if no suite knows an environment given with `--env`
* **kind**: dx   where: src/Codeception/Internal/Runner.php:257-263
* **safety**: C   value: medium   effort: S
* **now**: `run --env chrme` leaves out each suite that has environments, without a word, and exits with 0. A typo makes the build green. 5.4 is the same.
* **change**: collect the environments that no suite has, and add "WARNING: Environment chrme isn't configured for any of the suites" to the notifications. 8 lines, tried out: yes. The same would do for suites in `--skip` (`-s Unitt` is ignored silently; not tried).
* **evidence**: `_p/env`: 6.0 "OK (2 tests, 2 assertions)" where 4 were meant. The opposite case, a test that asks for an unknown environment, already has such a warning (SuiteManager:178).
* **safe because**: a line in the notifications, the exit code stays.

#### 2.8 Tell where an exception that ends the run comes from
* **kind**: soften-break | dx   where: src/Codeception/Application.php:171-183
* **safety**: C   value: medium   effort: S
* **now**: if e.g. `_beforeSuite` of a helper throws, 6.0 prints "[RuntimeException] no browser" and nothing else, and nothing hints at `-v`. 5.4 printed "In Fun.php line 4:".
* **change**: add "in file:line, add -v to see how it came there", not for errors of the configuration or the console. 1 line, tried out: yes (the tests were not repeated after it).
* **evidence**: `_p/bs`
* **safe because**: text for people on a run that has failed anyway.

#### 2.9 Add `--fail-on` for runs without tests, skipped, incomplete and useless ones
* **kind**: feature   where: src/Codeception/Command/Run.php:118,192
* **safety**: B   value: medium   effort: S
* **now**: "No tests executed!" exits with 0, so a typo in `-g` or `--filter` passes CI. There is no way to be stricter, although PHPUnit has `--fail-on-empty-test-suite`, `--fail-on-skipped`, `--fail-on-incomplete` and `--fail-on-risky`.
* **change**: `--fail-on empty,skipped,incomplete,useless`, evaluated next to `wasSuccessful()`. 8 lines, tried out: yes; an unknown value still needs a proper message. `warning` and `deprecation` could follow, but `Notification` only counts per message.
* **evidence**: `run -g typo` exits with 0 in 5.4 and 6.0; with `--fail-on empty` 1.
* **safe because**: opt-in. An option of the same name in a custom command isn't concerned.

#### 2.10 Repeat failing tests with `--retry N` and `#[Retry]`
* **kind**: feature   where: src/Codeception/SuiteManager.php:222, src/Codeception/Internal/Options.php
* **safety**: B for the option, C for the attribute   value: medium   effort: M
* **now**: flaky browser tests need a second `run -g failed` in CI, whose result is in another report. The step decorator `Retry` only repeats single actions. PHPUnit 13.5 has `--retry` and `#[Retry]`, the latter is ignored by us (listed in the changelog).
* **change**: a loop around `TestRunner::run()` with a fresh clone of the test and a fresh `Di`; only the last attempt counts, each failed one becomes a notification. About 15 lines, tried out: yes for unit tests with both forms, not for Cests or with a browser.
* **evidence**: `_p/pu`: `testFlaky` with `--retry 1` and `#[Retry(3)]` pass, with warnings that they had failed before.
* **safe because**: opt-in; a test that already carries `#[Retry]` for PHPUnit gets a second chance with ours, too. To decide: all events, including `test.fail` and `_failed` of modules, are sent for each attempt, so that screenshots and rollbacks work, but reporters that count events themselves count each attempt. An instance of a Cest is shared by its methods, so its properties aren't reset. Note that PHPUnit's number is the attempts in total; the prototype counts further ones, which has to be aligned.

#### 2.11 Print the selected tests with `--list-tests`
* **kind**: feature   where: src/Codeception/Internal/Runner.php:284
* **safety**: B   value: medium   effort: S
* **now**: there is no way to see what `-g`, `-x`, `--filter`, `--env` or `--shard` select without running it; `dry-run` only knows scenarios. robo-paracept loads the tests on its own to split them.
* **change**: after `loadTests()` print `Descriptor::getTestFullName()` of each test and return. The names are accepted by `run` and in files of groups. 10 lines, tried out: yes; the banner and "No tests executed!" should be left out then, which the prototype doesn't do yet.
* **evidence**: `run --list-tests --filter One` prints `tests/Fun/ACest.php:one`. PHPUnit has `--list-tests`.
* **safe because**: opt-in. Modules are still created and initialized, as groups and bootstrap files depend on it.

#### 2.12 Accept several files or directories
* **kind**: feature   where: src/Codeception/Command/Run.php:116, src/Codeception/Internal/Runner.php:97,177,281
* **safety**: B   value: medium   effort: M
* **now**: `run tests/Unit/ATest.php tests/Unit/BTest.php` is an error ("can only be given after the name of a suite"), more arguments are "Too many arguments". Running the changed tests of a branch needs a file for a group.
* **change**: a third, variadic argument. If the first one is a path, all of them are; behind the name of a suite they are tests of it. Collect the paths by suite, and load them all before ordering, sharding and running, so that `_beforeSuite` is called once. Tried out: no.
* **evidence**: both errors reproduced. PHPUnit accepts several paths (`phpunit [options] <directory|file> ...`).
* **safe because**: only command lines that are errors today change.

#### 2.13 Pass on deprecations and warnings of PHPUnit itself
* **kind**: dx   where: src/Codeception/Internal/PhpUnit.php:25-36
* **safety**: C   value: medium   effort: S
* **now**: the silent emitter drops them, so nobody learns that e.g. `$this->any()`, `atLeast(0)` or `with()` without `expects()` go away with PHPUnit 14. 5.4 doesn't show them either.
* **change**: in the generated class, let the methods `*TriggeredPhpunitDeprecation`, `*Warning` and `*Error` call `Notification::deprecate()` with their message. 3 lines, tried out: yes. Notices, such as mocks without expectations, are left out as too noisy.
* **evidence**: `_p/pu`: "DEPRECATION: PHPUnit: The any() invoked count expectation is deprecated and will be removed in PHPUnit 14. ..."
* **safe because**: notifications only, no results change. Projects with many such calls see many lines, unless the name of the test is dropped so that equal messages are counted together ("120x ..."). I'd do that.

#### 2.14 Accept `--filter Class::method`
* **kind**: dx   where: src/Codeception/Internal/Filter.php:69
* **safety**: A   value: low   effort: S
* **now**: `--filter "QTest::testOne"`, the spelling of PHPUnit and of the text in our JUnit reports, finds nothing.
* **change**: also match the pattern against the signature with `::`. Tried out: yes.
* **evidence**: "No tests executed!" before, 1 test afterwards.
* **safe because**: patterns without `::` match the same tests; the ones with it found nothing until now. Patterns that exclude something are handled before.

#### 2.15 Accept `--fail-fast=0` again, or mention it in the changelog
* **kind**: soften-break   where: src/Codeception/Internal/Options.php:80
* **safety**: A   value: low   effort: S
* **now**: 5.4 treated 0 and texts like 1. 6.0 stops with "--fail-fast takes the number of failures to stop after, got 0", which breaks a script that passes a variable. It's not in the changelog.
* **change**: treat 0 like 5.4 did, or add a line to the changelog. Tried out: no.
* **evidence**: `run --fail-fast=0 Unit`: 5.4 exits with 0, 6.0 with 1.
* **safe because**: it's the behaviour of 5.4.

#### 2.16 Correct the comment of `run`
* **kind**: docs (published docs)   where: src/Codeception/Command/Run.php:48,89
* **safety**: A   value: low   effort: S
* **now**: it advertises `-o "settings: lint: false"`, a setting that 6.0 has removed, and names `coverage-cobertura` as default file, but it's `cobertura.xml`. The comment of `config:validate` has the `lint` example as well (docs/reference/Commands.md:67).
* **change**: remove the example, correct the name. Tried out: no.
* **evidence**: CHANGELOG-6.x.md "Removed", Options.php:25
* **safe because**: comments.

#### 2.17 Balance shards by duration
* **kind**: feature   where: src/Codeception/Internal/TestOrder.php:33
* **safety**: B   value: low-medium   effort: M
* **now**: shards have equal numbers of tests, so slow browser tests may all be in one.
* **change**: if a file with times is given, fill the shards by time. Tried out: no. UNVERIFIED demand: the only evidence is that robo-paracept has a `TimeReporter` and `SplitTestsByTimeTask` for it.
* **safe because**: opt-in; without the file the split stays. All machines need the same file.

### Only with a break
* An exit code of its own for interrupted runs (130, like PHPUnit) and for configurations that don't work, instead of 1.
* Exit with 1 if no test was executed.
* Go on with the other suites if `_beforeSuite` of one fails: today nothing after it runs, as in 5.4.

### Files read completely:
app.php, autoload.php, codecept, src/functions.php, src/Codeception/{Application,Codecept,Events,Suite,SuiteManager,ResultAggregator}.php, src/Codeception/Event/*, src/Codeception/PHPUnit/TestCase.php, src/Codeception/Command/Run.php, src/Codeception/Internal/{Runner,TestRunner,TestOrder,Filter,PhpUnit,Options,OptionMode,Status,Outcome,Terminated,Shell}.php. `src/PHPUnit*` doesn't exist in 6.0.
Also read for context: Internal/{ModuleHooks,ClassFixtures,Extensions,Coverage,Inspector,Attributes,Command}.php, Report/{ConsoleReport,JUnitReport}.php, Config/Projects.php, Subscriber/ErrorHandler.php, Test/{Test,TestCaseWrapper,Unit,Cest,ScenarioTest,Metadata,Descriptor,DataProvider,Loader}.php, Loader/{Unit,Cest}.php, Scenario.php, GroupManager, Notification, Output. Of 5.4: Codecept, SuiteManager, Suite, ResultAggregator, Command/Run (without the first 130 lines), Application, and Subscriber/* except for Console.

### Checked and fine:
* 42 selections (`run Suite Test:method`, `#1-3`, `@name`, paths, `--filter`) compared with 5.4: the same tests, or tests where 5.4 found none or stopped with an error.
* Speed: 4000 unit tests need 1.1-2.0 s of user time (5.4: 2.2-3.3, PHPUnit: 2.7), 4000 Cests about the same as or less than 5.4, 20000 data sets are no problem. In a sampled profile the biggest parts are the output (24%) and PHPUnit's own lifecycle (46%); nothing worth changing.
* SIGTERM: summary, reports and exit code 1, even if the test catches the exception. Not tried on Windows, where there is no handler.
* Working with PHPUnit 13.5: `#[WithEnvironmentVariable]`, `#[TestWith]`, `#[RequiresPhpExtension]`, `#[DoesNotPerformAssertions]`, `expectUserDeprecationMessage()`, `expectErrorLog()`.
* `unset($GLOBALS['app'])` before a suite is gone in 6.0; nobody in the ecosystem refers to it.

<a id="part-3"></a>

## 3. Test formats, attributes, data providers, Gherkin

Everything marked "tried out" works in `copies/formats` (diff of all of it: `part03-formats.patch` there, 22 files, +270/-54; single parts beside it). Sample projects: `play/a` (behaviour), `play/big` (2000 `*Test.php` and 2000 `*Cest.php` with 10 tests each, 520 features with 10 scenarios each), `play/mem*`. `play/cmp.sh SUITE TEST` runs a test with 6.0 and 5.4.
With all changes applied, tests/Unit is green except for one expected text (Rule, see there), and so are GherkinCest, FormatsCest, LifecycleCest, HooksCest, SelectionCest and InspectCest; StepsCest, ResultsCest and TestFormatsCest have one test each that pins an old text or behaviour, named at the ideas.
GitHub's API for Codeception/Codeception is refused in this session, so only a few titles of issues from its search are cited; I did not go around that.

#### 3.1 Report a data provider that fails as an error of its test, instead of ending the run
* **kind**: robustness
* **where**: src/Codeception/Test/Loader/Cest.php:41, src/Codeception/Test/Loader/Unit.php:43, src/Codeception/Internal/TestRunner.php (`run`)
* **safety**: C   value: high   effort: S
* **now**: one provider that throws (database or API down) or whose name has a typo ends the whole run while loading: no other test runs, and no JUnit or HTML report is written, so CI shows nothing. That happens as well if the test isn't even selected (`-g`, `file:method`). 5.4 is the same, PHPUnit reports an error and goes on.
* **change**: catch `InvalidTestException` in the loaders, keep it as `Metadata::$problem` of the test (loaded without data), and let `TestRunner::run()` begin with `$failure ??= $test->getMetadata()->problem ?? $this->unmetDependency($test)`. Check for skipped tests first, so that a test with `#[Skip]` stays skipped. Tried out: yes, for Cests; the unit loader needs the same three lines.
* **evidence**: `ProviderDownCest` (a: provider throws, b: fine). Now: `[InvalidTestException] DataProvider 'rows' ... has failed: connection refused`, exit 1, no report.xml. After: `E ProviderDownCest: A`, `✔ ProviderDownCest: B`, exit 1, with the original exception as "Caused by".
* **safe because**: the exit code stays 1; one sees the other tests and an error in the list instead of a single line. tests/Cli/ResultsCest.php:329-334 pins that no summary is printed and would change.

#### 3.2 Honour `#[Retry]` of PHPUnit, for Cests as well
* **kind**: feature
* **where**: src/Codeception/SuiteManager.php:222 (`runTests`), src/Codeception/Test/TestCaseWrapper.php (`__clone`)
* **safety**: B   value: high   effort: M
* **now**: flaky browser tests are the usual complaint about acceptance suites (issue #3514 "Allow --retries parameter for tests": 7 reactions, 17 comments). `$I->retry*()` repeats single steps, RunFailed and paracept need a second run. PHPUnit has `#[Retry(n)]` now, Codeception ignores it (CHANGELOG says so).
* **change**: in `runTests()` run `clone $test` with a fresh `di` until an attempt has no defect or `retry` attempts are used up, report only the last outcome, and print "Attempt 3 of 3 passed: file:test" as a warning. `TestCaseWrapper::__clone()` makes a new test case with the same data. About 20 lines. Tried out: yes, for Cest and Unit. Left to do: `ResultAggregator::remember()` must only be called for the last attempt (my `forget()` also forgets other data sets of that test), and a decision that listeners get `test.fail` of each attempt (I'd say yes: screenshots). `#[Repeat]` could use the same loop. An attribute of our own is needed for PHPUnit 12.5, where the class doesn't exist (names are read as texts, so it only matters to IDEs).
* **evidence**: test that passes at the third attempt: `before failed after before failed after before after ✔ RetryCest: Flaky`, a hopeless one stays a failure, one without attribute runs once.
* **safe because**: only tests with the attribute, which has no effect today.

#### 3.3 Let Cests take the values of an example as typed parameters
* **kind**: feature
* **where**: src/Codeception/Test/Cest.php:95 (`call`)
* **safety**: B   value: high   effort: S
* **now**: `#[ExampleRow(url: '/', code: 200)]` can only be read as `$example['url']`: no types, no completion, typos show up at run time. `function open(Tester $I, string $url, int $code)` is what everybody knows from unit tests, and fails in 5.4 and 6.0: `Argument #2 ($url) must be of type string, Codeception\Scenario given`.
* **change**: a required parameter whose type is a builtin one (not mixed, object, iterable) or an enumeration takes the value of the example with its name, or the next one if the example is a list. 13 lines, tried out: yes (`play/patches/cest-typed-examples.diff`), also mixed with `Scenario` and `Example`, for providers, and in `_before`/`_after`.
* **evidence**: `Typed2Cest`: named, by position, `int|float`, array, enum, `Scenario $s, Example $e, string $user, ?int $age` pass; `($I, $scenario, $example)` is unchanged.
* **safe because**: such parameters always were a TypeError or InjectionException. Untyped and optional ones stay as they are.

#### 3.4 Free what passed tests keep in memory
* **kind**: perf
* **where**: src/Codeception/SuiteManager.php:222-233, src/Codeception/Test/TestCaseWrapper.php, src/Codeception/Test/ScenarioTest.php
* **safety**: C   value: medium   effort: S
* **now**: every test stays in the suite until its end, with all steps and their arguments, page objects (its `di`), and for unit tests everything they keep in properties. "Allowed memory size exhausted" is an old complaint (issue #6840). PHPUnit drops test cases after they have run.
* **change**: after the outcome is reported, for successful tests: `ScenarioTest` forgets its scenario, `setServices([])`, and `TestCaseWrapper` calls `ReflectionClass::resetAsLazyGhost()` on its test case (PHP 8.4), which is created anew if somebody touches it later. Test cases with a destructor are left alone. Tried out: yes (`play/patches/free-memory.diff`). Resetting costs about 30 µs per unit test, so do it only for classes that declare properties.
* **evidence**: 1000 Cest tests with 200 steps: 110 MB -> 14 MB (5.4: 118 MB). 300 unit tests that keep 1 MB in a property: 314 MB -> 16 MB (PHPUnit: 24 MB). HTML and JUnit reports are identical.
* **safe because**: all events of the test and the reports are over by then. What changes: a listener of its own that collects passed tests and asks them for steps or properties after the suite gets a fresh object (nothing in ext or the cloned repositories does), and objects in properties are destructed after their test, not at the end. If that is too much, take only the part for test cases, or leave it.

#### 3.5 Load test files faster (test cases in half the time)
* **kind**: perf
* **where**: src/Codeception/Lib/Parser.php:129 (`getClassesFromFile`), src/Codeception/Test/Loader/Unit.php:38, src/Codeception/Test/Loader/Cest.php:41, src/Codeception/Internal/ClassFixtures.php:64
* **safety**: A   value: medium   effort: S
* **now**: (1) a closure is called for each token of each file, (2) `isTest()` for all 334 public methods of each test case, 304 of which are PHPUnit's, (3) attributes of a Cest's methods are read twice, also without data, (4) `ClassFixtures::call()` looks through 390 methods with a closure, twice per class.
* **change**: (1) `array_column($tokens, 'id')`, then `array_keys($ids, T_CLASS, true)` and the same for T_NAMESPACE; (2) `array_diff(get_class_methods($class), get_class_methods(TestCase::class))`; (3) only call `DataProvider` if `example` or `dataprovider` is set; (4) `array_diff_key` with the names of PHPUnit's methods first. +20 lines, tried out: yes (`play/patches/faster-loading.diff`).
* **evidence**: user time, least of 7 runs. 2000 unit test files loaded: 1.41 s -> 0.75 s, 2000 Cests: 0.86 s -> 0.70 s (0.95 -> 0.56 on a quieter machine); (4) 0.90 s -> 0.44 s for 2000 classes; complete run of 20000 unit tests 6.7 s -> 5.6 s. The new `getClassesFromFile()` returns the same as the old one for 4755 files (vendor, module-doctrine, old core tests).
* **safe because**: same classes, methods and order; only static public `setUpBeforeClass`, `tearDownAfterClass` and `toString` of TestCase can be overridden at all.

#### 3.6 Match each text of a step only once
* **kind**: perf
* **where**: src/Codeception/Test/Gherkin.php:118 (`match`), src/Codeception/Test/Loader/Gherkin.php:73
* **safety**: A   value: medium   effort: S
* **now**: each step of each scenario is matched against all definitions, although the texts repeat (backgrounds, "I am logged in"). The loader does it before tests are filtered, so a run of one group is slower than in 5.4 (520 features, `-g none`: 5.4 1.1 s, 6.0 1.5 s).
* **change**: keep the matches by text in a static array, emptied when `$this->steps` is another array (`!==` is a comparison of pointers if it's the same). Tried out: yes (in faster-loading.diff).
* **evidence**: 5200 scenarios, 200 definitions: loading 1.44 s -> 0.52 s, complete run 2.54 s -> 1.34 s, memory 124 -> 106 MB. My features repeat 31 texts; with unique texts nothing is gained and nothing lost.
* **safe because**: the result only depends on text and definitions.

#### 3.7 Let definitions of Gherkin leave out the text block below a step, as the guide shows it
* **kind**: bug | feature
* **where**: src/Codeception/Test/Gherkin.php:118; published docs: guide BDD, "Long Strings"
* **safety**: B   value: medium   effort: S
* **now**: `When I send` + `"""` block only matches `#[When('I send :body')]`. The guide defines `#[Then('i see in file :filename')] function seeInFile($fileName, $fileContents)`, as in Cucumber and Behat, which is reported as undefined and "incomplete" with exit code 0, in 5.4 and 6.0.
* **change**: if nothing matches the text with `""`, match the plain text and append the block to the arguments. 4 lines, tried out: yes (`play/patches/gherkin-textblock.diff`).
* **evidence**: the example of the guide: now `I d: doc ... Step definition for `i see in file "codeception.yml" ""` not found`; after: passes.
* **safe because**: only steps that are undefined today. The snippets keep their placeholder.

#### 3.8 Run `#[BeforeClass]` and `#[AfterClass]` of Cests
* **kind**: feature | soften-break
* **where**: src/Codeception/Internal/ClassFixtures.php
* **safety**: B   value: medium   effort: S
* **now**: our own attributes do nothing in a Cest, and nothing says so (issue #6056 asks for it). In 5.4 a `public static` method with them was at least executed as a test, usually the first one. In 6.0 it isn't called at all, because static methods are no tests, so a preparation written that way disappears silently.
* **change**: `ClassFixtures` takes the class of `Cest::getTestInstance()` as well, and calls static methods with one of the attributes that need no arguments. Around 15 lines, tried out: yes (`play/patches/cest-class-hooks-and-faster-fixtures.diff`). A method that needs arguments (`$I` isn't there yet) should cause a warning.
* **evidence**: `ClassHooksCest`: 5.4 `UP ✔ Up, DOWN ✔ Down, ✔ A`; 6.0: not called, `Failed asserting that 0 is identical to 1`; after: `UP ✔ A, DOWN ✔ B`. An exception fails all tests of the class.
* **safe because**: static methods with these attributes; non-static ones stay tests.

#### 3.9 Name the file and the exception when a test file can't be loaded
* **kind**: bug
* **where**: src/Codeception/Test/Loader.php:51 (`loadFile`), src/Codeception/Lib/Parser.php:117 (`load`), src/Codeception/Exception/TestParseException.php
* **safety**: C   value: medium   effort: S
* **now**: (1) a mistake in the JSON of `#[TestWithJson]` ends the run with `[JsonException] Syntax error`: no file, no class, exit code 4 (the code of the exception). In 5.4 it's an error of that test only. (2) `@example [1, 2` says `Invalid JSON in annotation: [1, 2`, without a file. (3) If the code of a test file calls something that throws, the message blames the wrong file: `Couldn't parse test '.../tests/Support/Conn.php' on line 3`, and names neither the test nor the type of the exception, not even with -v.
* **change**: in `loadFile()` turn every other exception into `TestParseException($file, "[class] message", previous: $e)`; in `load()` pass `$file`, and add "in FILE:LINE" if it was thrown elsewhere; an optional fourth parameter `?Throwable $previous`. Tried out: yes.
* **evidence**: after: `Couldn't parse test '.../tests/Unit/JsonTest.php' [JsonException] Syntax error`, exit 1; `Couldn't parse test '.../Bad/Throw3Test.php' [PDOException] db down in .../Support/Conn.php:3`.
* **safe because**: the run ended in all these cases before. TestFormatsCest.php:387 pins the text without `[Error]`.

#### 3.10 Keep `addToAssertionCount()` and `numberOfAssertionsPerformed()` of tests
* **kind**: soften-break
* **where**: src/Codeception/Test/Test.php:48
* **safety**: A   value: medium   effort: S
* **now**: 5.4 has them for modules and extensions ("nice to have for extensions" in its source), e.g. for expectations of Mockery. In 6.0 a helper with `$test->addToAssertionCount(2)` in `_after` turns every test into `[Error] Call to undefined method Codeception\Test\Cest::addToAssertionCount()`. The CHANGELOG only lists the method of `ResultAggregator`.
* **change**: a private counter that `getNumAssertions()` adds, and the two methods. Tried out: yes. `Cest::getSpecFromMethod()` is missing in the same way: `return self::humanize($this->testMethod)`.
* **evidence**: suite `Cnt` of `play/a`: 5.4 OK, 6.0 error in each test, after: OK.
* **safe because**: same signatures as in 5.4.

#### 3.11 Find annotations with hyphens again, and rows of `#[Examples]`
* **kind**: bug | soften-break
* **where**: src/Codeception/Util/Annotation.php:41 and :57
* **safety**: A   value: medium   effort: S
* **now**: `Annotation::forMethod($class, $method)->fetch('tr-case')` returns null in 6.0 and `77` in 5.4, since names are read with `\w+`. Reporters use such names: bookit/codeception-testrail (`tr-case`, `tr-suite`; 37,137 downloads) and oneko/codeception-testlink (`tl-case`, ...) do exactly this call, and forks and in-house reporters copy it; results are then silently not sent. `fetchAll('example')` for `#[Examples('a', 1)]` returns `["a", 1]` instead of `[["a", 1]]`.
* **change**: search for the given name (`preg_quote`) instead of picking it from all annotations, and don't merge the arguments of `Examples`. Tried out: yes, AnnotationTest passes. (The published versions of the two packages are for older versions of Codeception, so they're evidence for the use, not for a break of theirs.)
* **evidence**: `play/ann.php` run with both versions, `diff play/ann5 play/ann6`.
* **safe because**: restores 5.4; `author` still doesn't match `@authors`.

#### 3.12 Warn about annotations that PHPUnit 12 dropped
* **kind**: soften-break
* **where**: src/Codeception/Internal/ClassFixtures.php:64; CHANGELOG-6.x.md
* **safety**: C   value: medium   effort: S
* **now**: 5.4 allows PHPUnit 9 to 11, where `@before`, `@after`, `@requires` and others work in test cases. With 6.0 they're silently ignored: preparation and clean-up aren't called, and tests run that used to be skipped. The CHANGELOG doesn't mention it, and as `@test`, `@dataProvider`, `@group`, `@depends` and `@beforeClass` do work, nobody will suspect it.
* **change**: when the fixtures of a class are looked up, print a warning for each method with `@before|@after|@preCondition|@postCondition|@requires|@testWith` that has no such attribute as well (traits of Symfony and Doctrine have both). 6 lines, tried out: yes. Plus a line in the CHANGELOG.
* **evidence**: `OldTest`: `WARNING: PHPUnit ignores the annotation @before since version 12, use the attribute instead: Tests\Unit\OldTest::up`.
* **safe because**: only lines below the results.

#### 3.13 Warn about Cests and test cases without tests
* **kind**: dx
* **where**: src/Codeception/Test/Loader/Cest.php:26, src/Codeception/Test/Loader/Unit.php:25
* **safety**: C   value: medium   effort: S
* **now**: a class in `*Cest.php` whose name doesn't end with Cest, a Cest with only private methods, or a test case with `protected function testX` or `itWorks()` is left out silently, in a whole suite as well as alone (`No tests executed!`, exit 0). PHPUnit warns "No tests found in class".
* **change**: `Notification::warning()` if a file added no test, but declares an instantiable class (for `*Test.php`: a test case). Tried out: yes, for Cests.
* **evidence**: `WARNING: No tests found, as they have to be public methods of a class whose name ends with Cest: tests/Accept/MisnamedCest.php`.
* **safe because**: a line below the results, the exit code stays. Abstract classes and traits don't cause it.

#### 3.14 Tell apart why a dependency isn't met
* **kind**: dx
* **where**: src/Codeception/Internal/TestRunner.php (`unmetDependency`), src/Codeception/ResultAggregator.php
* **safety**: C   value: medium   effort: S
* **now**: a typo in `#[Depends('logn')]` of a Cest, a dependency that `-g` left out, and tests that depend on each other all say `This test depends on logn to pass`, and only with -v. The run says OK, so such a test may never have run for years.
* **change**: `ResultAggregator::hasRun()`, and append ", which hasn't run: it doesn't exist, isn't part of this run, or depends on this test itself". Tried out: yes. In addition a `Notification::warning()` if the class exists, but not the method (for test cases that's an error already).
* **evidence**: `BadDependsCest`, `CycleCest` in `play/a`.
* **safe because**: such tests stay skipped. StepsCest.php:42 pins the end of the text (LifecycleCest passes).

#### 3.15 Honour `#[Requires*]` and `#[DoesNotPerformAssertions]` of PHPUnit in Cests
* **kind**: feature
* **where**: src/Codeception/Internal/TestRunner.php (`run`, `status`)
* **safety**: C   value: medium   effort: S
* **now**: `#[RequiresPhpExtension('imagick')]`, `#[RequiresOperatingSystemFamily]`, `#[RequiresEnvironmentVariable]` on a Cest are ignored without a word, while `#[Group]`, `#[DataProvider]`, `#[TestWith]` and `#[Depends]` of the same namespace work.
* **change**: before `test.before`, if the metadata has a key `requires*`, call `PhpUnit::skipUnlessRequirementsAreMet()`, which works for any class; for `report_useless_tests` look at `doesnotperformassertions`. 5 lines, tried out: yes (`play/patches/cest-requirements.diff`). Don't call a Cest useless that has the attribute, but asserts something.
* **evidence**: `ReqCest`: 4 skipped with "PHP extension nope is required, but it is not loaded.", no browser is started for them.
* **safe because**: one sees "skipped" for a Cest whose requirement isn't met, which ran before in spite of it. That is what the attribute says, but it's a different result: leave it out if that is too much.

#### 3.16 Find contexts at any depth
* **kind**: bug
* **where**: src/Codeception/Test/Loader/Gherkin.php:42
* **safety**: A   value: low   effort: S
* **now**: the CHANGELOG says that the `path` of contexts includes classes at any depth, but the patterns are `*.php`, `*/*.php`, `*/*/*.php`: a class in `Steps/A/B/C` isn't found, and its steps are "not found in contexts".
* **change**: a `RecursiveDirectoryIterator` (with `is_dir()` before it, as a path that doesn't exist is silently ignored today). Tried out: yes.
* **evidence**: suite `Ctx` of `play/a`: `I d: four`; after: `OK (4 tests`.
* **safe because**: does what is announced.

#### 3.17 Pass enumerations, dates and rows of tables to step definitions
* **kind**: feature
* **where**: src/Codeception/Test/Gherkin.php:62
* **safety**: B   value: medium   effort: S
* **now**: values reach a definition as texts (int and float work since 6.0), a table as `TableNode`. `function size(Size $size)`, `(\DateTimeImmutable $on)` and `(array $rows)` are TypeErrors, so definitions begin with conversions; the guide needs 7 lines for the rows of a table.
* **change**: convert by the type of the parameter: `BackedEnum::from()`, `new DateTimeImmutable($value)`, `TableNode::getHash()` for `array`. 12 lines, tried out: yes (`play/patches/gherkin-textblock-and-types.diff`).
* **evidence**: `a.feature`: 3 TypeErrors before, 3 passed tests after.
* **safe because**: only what is a TypeError today.

#### 3.18 Honour `#[IgnoreDeprecations]`
* **kind**: feature
* **where**: src/Codeception/Subscriber/ErrorHandler.php:63, src/Codeception/Internal/TestRunner.php, src/Codeception/Internal/PhpUnit.php
* **safety**: C   value: medium   effort: S
* **now**: a test for code that is deprecated on purpose fails with `convert_deprecations_to_exceptions: true`, and prints its deprecations otherwise. The CHANGELOG lists the attribute among those without effect.
* **change**: set the patterns of the running test in `PhpUnit`, and ignore matching deprecations in the handler, after `addDeprecation()`, so that `expectUserDeprecationMessage()` goes on working. 10 lines, tried out: yes, for all formats.
* **evidence**: `Depr2Test`: with the setting `✔ All, E Some (another message), E None`; 5.4: 3 errors.
* **safe because**: only for tests with the attribute, whose messages disappear.

#### 3.19 Give `_failed()` of a Cest the exception
* **kind**: feature
* **where**: src/Codeception/Test/Cest.php:44 and :95
* **safety**: B   value: low   effort: S
* **now**: `_failed(Tester $I)` can't know what went wrong. `\Throwable $e` as a parameter is `Failed to resolve dependency 'Throwable'`, and with `\Exception $e` one gets a new, empty exception from the container.
* **change**: a parameter whose type the failure is an instance of gets it. 5 lines, tried out: yes.
* **evidence**: `FailedCest`: 5.4 InjectionException; after: `GOT PHPUnit\Framework\ExpectationFailedException`.
* **safe because**: such parameters are of no use today.

#### 3.20 Use `#[TestDox]` as the title of a test
* **kind**: feature
* **where**: src/Codeception/Test/Cest.php:25, src/Codeception/Test/TestCaseWrapper.php:26, src/Codeception/Internal/Attributes.php:42
* **safety**: C   value: low   effort: S
* **now**: names in the output are made of the name of the method; a Cest can only have another title with `$I->wantTo()` in its code.
* **change**: `setFeature($params['testdox'][0] ?? ...)`, without the one of the class, and without titles that contain `$` (placeholders would be printed as they are; this last part I didn't try). Tried out: yes.
* **evidence**: `✖ FailedCest: A visitor can buy a hat`.
* **safe because**: signatures, filters, `_output/failed` and `name` in JUnit stay. One sees the title where the attribute or `@testdox` is used; for Cests it's also `feature` in JUnit, so better leave `@testdox` out.

#### 3.21 Don't call data providers of tests that the filter excludes
* **kind**: perf
* **where**: src/Codeception/Test/Loader.php, src/Codeception/SuiteManager.php:119
* **safety**: A   value: low   effort: M
* **now**: `run Accept UserCest:login` and `run -g smoke` call all providers of the file or the suite, however slow they are (databases, APIs). PHPUnit asks `filterExcludesMethod()` first (vendor/phpunit/phpunit/src/Framework/TestBuilder.php).
* **change**: give the loaders a predicate for name and groups without data set. Groups from `groups:` in the configuration may name a single data set, so it may only exclude what can't match. Tried out: no.
* **evidence**: reading of both loaders; UNVERIFIED how much time projects would save.
* **safe because**: the tests were dropped afterwards anyway. Providers with side effects wouldn't run.

#### 3.22 Show the rule that a scenario belongs to
* **kind**: feature
* **where**: src/Codeception/Test/Loader/Gherkin.php:65
* **safety**: C   value: low   effort: S
* **now**: `Rule:` works since 6.0, but its title and description appear nowhere, as `getScenarios()` of the parser (deprecated since Gherkin 4.18 in favour of `getExecutableChildren()`) strips them. Scenarios of the same name in two rules can't be told apart in the output.
* **change**: put `Rule: title` and its description in front of the description of the scenario, which is printed as comments. 7 lines, tried out: yes. GherkinTest.php:125 needs one more line.
* **evidence**: `--steps`: `Scenario --\n Rule: first\n Given step background`.
* **safe because**: 5.4 didn't know rules, names and signatures stay.

#### 3.23 Explain mistakes in Cests
* **kind**: dx
* **where**: src/Codeception/Test/Cest.php:77 and :97, src/Codeception/Example.php:16, src/Codeception/Test/Loader/Cest.php:33
* **safety**: C   value: low   effort: S
* **now**: `#[Before('logn')]`: `[ReflectionException] Method BadBeforeCest::logn() does not exist` at `Internal/Attributes.php:37`, without the attribute it's about (5.4: "Method logn defined in annotation but does not exist"). `$example['name']`: `Example name doesn't exist`. A Cest whose constructor needs arguments: `Too few arguments to function ...::__construct()`.
* **change**: throw `InvalidTestException("Method logn() that BadBeforeCest:a wants to be called before or after it does not exist")`; append ", only: user, age"; mention `_inject()` for the constructor. One line each, the first two tried out: yes.
* **evidence**: `BadBeforeCest`, `BadKeyCest`, `CtorCest` in `play/a`.
* **safe because**: texts only.

#### 3.24 Keep umlauts in the names of proposed step definitions
* **kind**: bug
* **where**: src/Codeception/Internal/Inspector.php:181
* **safety**: A   value: low   effort: S
* **now**: `ich öffne die Übersicht` becomes `ichFfneDieBersicht()`, `ich habe 3 für` becomes `ichHabeFR()`.
* **change**: `~[\p{Latin}\d_]+~u`, `mb_ucfirst`, `mb_lcfirst`. Tried out: yes: `ichÖffneDieÜbersicht()`. Other scripts keep `step_62e20dc62` (InspectCest pins it and passes).
* **evidence**: `gherkin:snippets Snip` in `play/a`.
* **safe because**: printed proposals only.

#### 3.25 Accept the parameter types of Cucumber: {int}, {float}, {word}, {string}
* **kind**: feature
* **where**: src/Codeception/Test/Loader/Gherkin.php:137 (`makePlaceholderPattern`)
* **safety**: B   value: low   effort: S
* **now**: `:name` only matches numbers and quoted texts, so `I log in as admin` needs a regular expression, and definitions or habits from Cucumber don't work.
* **change**: one `strtr()` with four entries, tried out: yes. UNVERIFIED that users ask for it: I know of no request, so take it only if you like it.
* **evidence**: `{word} pays {float} for {string}` matches `Bob pays 3.5 for "a \" b"`.
* **safe because**: braces only match themselves today; no definition in the cloned repositories has them.

#### 3.26 Describe our attributes in the code
* **kind**: docs
* **where**: src/Codeception/Attribute/*.php
* **safety**: A   value: low   effort: S
* **now**: none of the 16 classes says what it does, so IDEs show nothing. At least these have traps: `Examples` (a single one with only arrays is a list of examples, `ExampleRow` isn't), `Prepare` (called before `_before` of modules, to change their configuration), `Before`/`After` (names of methods of the same Cest, no effect in test cases), `BeforeClass` (static), `Env('a,b')` (both) against `Env('a', 'b')` (one of them).
* **change**: one line for each. Tried out: no.
* **evidence**: the files.
* **safe because**: comments.

### Only with a break
- Replace `<a>` in titles of outlines, as Cucumber does (`many 1` instead of `many <a> | 1`): changes names in reports and `_output/failed`.
- Print the key of a data set of a Cest (`admin`) instead of its values: changes `feature` in JUnit.
- Inherit `#[Group]`, `#[Env]` and others from parent classes: more tests would be in a group.
- Let names of scenarios contain their rule: possible without a break only before 6.0 is released, as 5.4 had no rules.
- Make an undefined or ambiguous step fail the run (exit code) by default.

Files read completely:
src/Codeception/Test/{Cept,Cest,DataProvider,Descriptor,Gherkin,Loader,Metadata,ScenarioTest,Test,TestCaseWrapper,Unit}.php, src/Codeception/Test/Loader/{Cept,Cest,Gherkin,LoaderInterface,Unit}.php, src/Codeception/Test/Interfaces/{Descriptive,Reported,ScenarioDriven}.php, all 16 of src/Codeception/Attribute, src/Codeception/Lib/{Parser,Di,GroupManager,Notification}.php, src/Codeception/Util/{Annotation,ReflectionHelper}.php, src/Codeception/{Example,TestInterface,GroupObject,Scenario,SuiteManager}.php, src/Codeception/Internal/{Attributes,ClassFixtures,Filter,Inspector,ModuleHooks,Outcome,PhpUnit,TestOrder,TestRunner}.php, src/Codeception/Subscriber/ErrorHandler.php, src/Codeception/PHPUnit/TestCase.php. Of 5.4: Test/{DataProvider,Cest,TestCaseWrapper,Unit,Gherkin,Metadata,Test}.php, Test/Loader/*, Util/Annotation.php, Lib/Parser.php, most of Test/Loader.php, and Subscriber/{BeforeAfterTest,PrepareTest}.php; the rest of its public API by reflection (`play/api5.txt`, `play/api6.txt`).

Checked and fine:
- Rules with background, tags of rules, scenarios and Examples tables, `*` as a keyword, translated features; named groups in regular expressions (5.4 failed), int and float parameters.
- Texts for syntax errors, missing parents and traits, incompatible signatures, classes declared twice, broken features: file and line are named (5.4 printed stack traces).
- Cyclic dependencies end (issue #5318); `#[WithEnvironmentVariable]`, `#[RequiresPhp]`, pre- and postconditions, `#[TestWith]` with named and surplus arguments in unit tests.
- Loading and running are twice as fast as 5.4 otherwise (20000 unit tests: 7.3 s against 18.2 s), with half the memory.
- The rest of the growth in memory of unit tests is the cache of metadata in PHPUnit.

<a id="part-4"></a>

## 4. Actors, steps, snapshots, console, dry run

All ideas marked "tried out: yes" are applied together in `copies/steps` (diff: `part04-steps.patch`, 12 files, +104/-18; the extension is `part04-PauseOnFail.php`).
Test files run there with all changes: Unit StepTest and SnapshotTest; Cli StepsCest, SnapshotCest, GenerateCest, ConfigurationCest and InspectCest. They pass, except for one assertion of InspectCest that expects a dry run to stop (see the entry about intersection types).
What IDEs show wasn't tried, only PHPStan was.
Not run: the complete suites.

#### 4.1 Write names of classes in the docs of generated actors with their namespace
* **kind**: dx (bug, exists in 5.4 as well)
* **where**: src/Codeception/Internal/ActorGenerator.php:167 (`template()`)
* **safety**: A   value: high   effort: S
* **now**: the doc comment of a module method is copied word for word, but the names in it depend on the imports of the module's file. In the actor, `@param string|array|WebDriverBy $element` means `Tests\Support\_generated\WebDriverBy`. PHPStan (from level 5 on) therefore complains about correct tests, and the types of `grabX()` get lost. It concerns WebDriver (28 parameters), Symfony, Yii2, Laminas, Phalcon, SOAP, Doctrine, and every helper that uses imports in its docs.
* **change**: a private `qualify($comment, $file)` in the generator: read `namespace` and `use` of the file the doc comes from (a trait or a parent has its own), and write imported or existing names in `@param`, `@return`, `@throws`, `@template`, `@phpstan-*`, `@psalm-*` with a leading backslash. 24 lines with two regular expressions; unknown words stay as they are. Tried out: yes, with 22 modules of the ecosystem, all generated files pass `php -l`. Grouped imports (`use A\{B, C}`) aren't covered by the attempt.
* **evidence**: `$I->waitForElement(WebDriverBy::id('x'))` in a test:
  before: `Parameter #1 $element of method WebDriverTester::waitForElement() expects array|string|Tests\Support\_generated\WebDriverBy, Facebook\WebDriver\WebDriverBy given. [argument.type]`; after: no error.
  References to `Tests\Support\_generated\<class that doesn't exist>` in actors of WebDriver, Symfony and Yii2: 72 before, 0 after.
* **safe because**: only comments of generated code change. The stamp contains the hash of the generator, so actors are rebuilt by themselves at the next run.

#### 4.2 Keep the tags of the docs for `tryTo*` and `retry*`
* **kind**: dx, partly soften-break
* **where**: src/Codeception/Step/TryTo.php:28, src/Codeception/Step/Retry.php:36
* **safety**: A   value: medium   effort: S
* **now**: 5.4 copied the whole documentation to `tryToClick()`. 6.0 only writes one sentence, so the types of parameters, `@deprecated` and generics are gone. `$I->retryGrabService(Foo::class)` is an `object` for PHPStan, `$I->grabService(Foo::class)` is a `Foo`.
* **change**: append everything from the first tag of the module's doc on (not the long text and examples, `@see` leads there). `tryTo` leaves out `@return` and `@phpstan-assert`, as it returns a bool and guarantees nothing. One expression in each class. Tried out: yes.
* **evidence**: PHPStan `dumpType($I->retryGrabService(\ArrayObject::class))`: `object` before, `ArrayObject` after. The file for WebDriver grows from 179 to 186 KB (5.4: 221 KB).
* **safe because**: comments only.

#### 4.3 Let the generated actors pass static analysis: `$this->retryNum` without `??`, `canSee*` with `: void`
* **kind**: simplify / dx
* **where**: src/Codeception/Step/Retry.php:38, src/Codeception/Step/ConditionalAssertion.php:38, src/Codeception/Internal/ActorGenerator.php:145
* **safety**: A   value: medium   effort: S
* **now**: (1) `$this->retryNum ?? 1, $this->retryInterval ?? 200` is dead code, as the generated trait uses `Shared\Retry`, whose properties are integers. PHPStan reports each line, 1068 times in 4 actors. The trait is only added for the class `Step\Retry` itself, not for a decorator extending it. (2) `canSee*` has no return type, 5.4 had `: void`.
* **change**: `, $this->retryNum, $this->retryInterval`, and `array_any($decorators, fn($name) => is_a($name, Step\Retry::class, true))` for adding the trait; `->place('return_type', $template->getVar('return_type') === ': void' ? ': void' : '')`. Tried out: yes. StepsCest and GenerateCest pass.
* **evidence**: PHPStan level 5 on the actors of WebDriver, Symfony, Asserts and REST: 1235 errors now, 121 with this and the two ideas above. About 100 of those are only there because the packages of Symfony aren't installed in the sandbox.
* **safe because**: 5.4 projects had `: void` already. A project that has `use \Codeception\Lib\Actor\Shared\Retry` in its own actor, as docs/AcceptanceTests.md says (not needed any more in 6.0), works: tried, PHP accepts the same trait twice.

#### 4.4 Drop the `@method void` block from new actor classes
* **kind**: simplify / dx
* **where**: src/Codeception/Internal/ActorGenerator.php:34-48
* **safety**: A   value: medium   effort: S
* **now**: each new actor class starts with ten lines such as `@method void comment($description)` and `@method void execute($callable)`. These methods are inherited, public and typed, so the block adds nothing, and it's wrong: `comment()`, `execute()`, `am()`, `expect()` and others return the actor. Tools believe the block instead of the code.
* **change**: delete the lines, keep the class and "Define custom actions here". Tried out: no (deleting lines).
* **evidence**: PHPStan with the block: `$I->comment('x')->comment('y')` -> `Cannot call method comment() on null`, `Result of method ATester::comment() (void) is used`.
* **safe because**: only for actors that are created from now on. Existing files aren't touched.

#### 4.5 Hide arguments that a module declares as `#[\SensitiveParameter]`
* **kind**: security / feature
* **where**: src/Codeception/Internal/ActorGenerator.php:17-27 and `template()`, src/Codeception/Step.php:38 and :198 (`simplify()`)
* **safety**: B   value: medium   effort: S
* **now**: `function login(string $user, #[\SensitiveParameter] string $password)` in a helper: PHP hides the value in stack traces, and the actor even copies the attribute, but Codeception prints `I login "me","topsecret"` to the console, the logs of CI and report.html. For page objects it prints `login "me","SensitiveParameterValue"`. The existing `PasswordArgument` doesn't help for parameters with the type `string`: it's converted to the password when the actor is called.
* **change**: the generator writes `array_replace($arguments = func_get_args(), array_intersect_key([1 => new \SensitiveParameterValue($password)], $arguments))` for such methods, `Step::run()` unwraps the values, and `simplify()` has one more line: `$value instanceof \SensitiveParameterValue => '******'`. No new class or setting. Tried out: yes, with optional, omitted and named arguments.
  output: `LoginPage: login "me","******"` / `  I login "me","******"`, no trace of the value in report.html.
* **evidence**: reproduction in `copies/steps-proj/sec` (before: 2 x the password in report.html).
* **safe because**: no module of the ecosystem uses the attribute (grep), so nothing changes until someone adds it. Then `getArguments()` returns the wrapper to listeners for that argument, and step classes which override `run()` without calling the parent get it, too; worth a line in the docs. Afterwards modules can add the attribute, e.g. to `amHttpAuthenticated()` and `amBearerAuthenticated()`. The line in `simplify()` alone is an improvement for page objects.

#### 4.6 Compare snapshots the way they are saved
* **kind**: bug / soften-break
* **where**: src/Codeception/Snapshot.php:43 (`assert()`)
* **safety**: C   value: medium   effort: S
* **now**: the data is saved as JSON and read as arrays, but compared with the original data. A snapshot of objects, dates, enums or anything `JsonSerializable` can never match: green on the first run, red on the second. And a project that overrides `assertData()` with `assertEquals()` for a list of objects works with 5.4 and fails with 6.0 ("Snapshots are decoded to arrays" in the changelog).
* **change**: if the assertion fails and `saveAsJson` is set, repeat it once with `json_decode(json_encode($data), true)`, provided that this differs from the data. (Use the flag JSON_PRESERVE_ZERO_FRACTION as in `save()`.) Tried out: yes, 4 lines.
* **evidence**: `[(object) ['id' => 1]]` with `assertEquals()` in `assertData()`: 5.4 passes each time, 6.0 fails from the second run on, with the change it passes. `[(object) [...]]` with the default assertion: fails in 5.4 and 6.0, passes with the change. SnapshotTest and SnapshotCest pass.
visible: tests that were red on every second run are green. A changed value is still found, also by custom assertions, as they are called again instead of being skipped.
* **safe because**: what passes today isn't touched, the second attempt only happens after a failure.

#### 4.7 Tell how to update a snapshot, and when one was created
* **kind**: dx
* **where**: src/Codeception/Snapshot.php:33-52
* **safety**: C   value: medium   effort: S
* **now**: a failure says "Snapshot doesn't match real data. Failed asserting that two arrays are identical." and repeats this as "Caused by", because the original failure is passed on as the previous one. It names neither the file, nor `--debug`, nor `shouldShowDiffOnFail()`. A missing snapshot is created silently: if nobody commits the file, the test is green on CI forever and checks nothing.
* **change**: add the file and the way to update it to the message, don't pass the previous failure when the difference is hidden on purpose, and `Notification::warning("Snapshot tests/_data/x.json didn't exist, this run has created it", '')` when saving the first one. Tried out: yes.
* **evidence**: output before/after in `copies/steps-proj/snap`.
visible: another text of the failure, and one line `WARNING: ...` below the result. The exit code stays.

#### 4.8 Show `tryTo` and `retry` in the texts of steps
* **kind**: dx (same in 5.4)
* **where**: src/Codeception/Step/TryTo.php, src/Codeception/Step/Retry.php
* **safety**: C   value: medium   effort: S
* **now**: `$I->tryToClick('#cookies')` is printed as `I click "#cookies"`, also when it failed and was ignored. In the "Scenario Steps" of a failure stands `$I->assertTrue(false)` although the test went on. Conditional assertions are shown properly (`canSee`).
* **change**: override `getHumanizedAction()` (`'try to ' . parent::...`) and `getPhpCode()` in both classes. Tried out: yes: `I try to assert true false`, `I retry assert true false`, `1. $I->tryToAssertTrue(false) at ...`.
* **safe because**: `getAction()` and `getHumanizedActionWithoutArguments()`, which extensions use to recognize steps, stay as they are. The text in the console and in report.html changes.

#### 4.9 Say what is missing when an action doesn't exist
* **kind**: dx
* **where**: src/Codeception/Actor.php:41 (`__call`)
* **safety**: C   value: medium   effort: S
* **now**: always "Call to undefined method X::y, run `codecept build` after changing modules", although `run` builds actors by itself. In most cases it's a typing error, a missing decorator or the missing trait for friends.
* **change**: tried out: yes, 8 lines. Messages:
  `...::assertSme, did you mean assertSame?` (levenshtein < 3 over the methods of the actor)
  `...::tryToClick, add `Codeception\Step\TryTo` to `step_decorators` of the suite` (also for `retry*`, `canSee*`)
  `...::haveFriend, add `use \Codeception\Lib\Actor\Shared\Friend;` to the actor`
  otherwise `which none of the enabled modules has`; keep the hint about `build` if `run --no-rebuild` is used.
* **safe because**: only the message of a RuntimeException. The trait for friends shouldn't be added automatically: a step object with a method `haveFriend()` of its own would be a fatal error.

#### 4.10 Print floats, dates and secrets readably in steps
* **kind**: dx (same in 5.4)
* **where**: src/Codeception/Step.php:189 (`export()`), :206 (`simplify()`)
* **safety**: C   value: medium   effort: S
* **now**: `$I->assertSame(1.0, 1)` fails with the step `I assert same 1,1`, which hides the reason. A `DateTimeImmutable` is printed as `"DateTimeImmutable"`, while Carbon shows its date.
* **change**: `JSON_PRESERVE_ZERO_FRACTION`, and `$value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s')` before the default. Tried out: yes: `I assert same 1.0,1`, `when "2024-01-01 00:00:00"`. StepTest passes.
visible: these texts in the console and in HTML reports.

#### 4.11 Accept the name of a test in `dry-run`, as `run` does
* **kind**: feature
* **where**: src/Codeception/Internal/Inspector.php:40 and :127, src/Codeception/Internal/Runner.php:223 (`splitFilter()` becomes public, the class is internal)
* **safety**: B   value: medium   effort: S
* **now**: `codecept dry-run Unit MyCest:myTest` -> `File or path not found: MyCest:myTest`, same in 5.4. Issue #6126 of Codeception/Codeception ("Should dry-run support same test selection logic as run?") is open.
* **change**: split the argument with the function of `run` and pass a filter to the SuiteManager. 5 lines. Tried out: yes: `Unit TwoCest:one`, `Unit TwoCest.php:two#1`, `tests/Unit/TwoCest.php:two`, `Unit :one`. `gherkin:snippets` and `gherkin:steps` use the same class. Add the example to the class doc (published docs).
* **safe because**: a path with a colon behind it was an error so far.

#### 4.12 Let `--override` reach the first reading of the configuration
* **kind**: bug
* **where**: src/Codeception/Application.php:68 (`registerCustomCommands()`) and :101
* **safety**: C   value: medium   effort: S
* **now**: `codecept build -o "bootstrap: false"` runs the bootstrap file nevertheless, because the application reads the configuration for custom commands before the command has parsed its options. For the same reason other overrides that act while reading come too late. Issue #6749 ("Run build command without bootstrap", open: the generated actors are needed for PHPStan in CI, where the bootstrap file has no database) would be solved by this.
* **change**: collect `-o`/`--override` from `ArgvInput::getRawTokens()` and pass them to `Configuration::config()`. 8 lines, one new optional parameter of `registerCustomCommands()`. Tried out: yes, with `-o x`, `-ox`, `--override=x`, `--override x`; ConfigurationCest passes.
* **evidence**: `build -o "bootstrap: false"` prints `BOOT RAN` before, nothing after the change.
visible: someone who overrides `bootstrap` gets what he asked for. Belongs to the area of the config/CLI agents, please compare.

#### 4.13 Generate `tryToWaitFor*`
* **kind**: feature
* **where**: src/Codeception/Step/TryTo.php:27
* **safety**: B   value: medium   effort: S
* **now**: actions with `wait` are left out for `tryTo`, which makes sense for `wait(3)`, but not for `waitForElementVisible()`. "If the popup appears within 5 seconds, close it" needs try/catch around a module. Issue #5678 asks for it, open since 2019.
* **change**: `wait(?!For)` in the pattern. Tried out: yes, 7 new methods for WebDriver, such as `tryToWaitForElementVisible($element, int $timeout = 10): bool`.
* **safe because**: a method of the same name in the actor class wins over the trait. Only a step object (subclass of the actor) with a method `tryToWaitFor...` whose signature doesn't fit would fail; I found none in the ecosystem.

#### 4.14 Add an extension that pauses at a failed step
* **kind**: feature
* **where**: new file ext/PauseOnFail.php
* **safety**: B   value: medium   effort: S
* **now**: to look at the page where a test fails, one has to add `$I->pause()` in front of the failing step and run it again.
* **change**: 25 lines: listen to `Events::STEP_FAIL`, print the message and call `Debug::pause(['I' => $test->createActor()], $testInstance)`. Use: `codecept run Acceptance --debug --ext PauseOnFail`. Without `--debug` it does nothing. Tried out: yes, `$I->...` and `$this` work in the shell, and the run goes on afterwards.
* **safe because**: a new class that has to be enabled. Its name could be taken by an extension of a project only if that lived in `Codeception\Extension`.

#### 4.15 Print one deprecation instead of two for actions with `#[\Deprecated]`
* **kind**: bug (new in 6.0)
* **where**: src/Codeception/Subscriber/ErrorHandler.php:57
* **safety**: A   value: low   effort: S
* **now**: the actor has the attribute of the module method, so PHP reports the call in the test, which is good (5.4 wrote the attribute without a leading backslash, so it had no effect there, by reading its generator). Then it reports the call of the module, too: `Method Tests\Support\Helper\Odd::oldWay() is deprecated ... src/Codeception/Step.php:38`, for `retry*` once per attempt.
* **change**: ignore E_USER_DEPRECATED if `$file` is `Step.php`. 3 lines. Tried out: yes.
* **safe because**: only calls through a step are concerned, which the actor has reported. Exception: code that runs `new Step\Action(...)` without a generated actor loses the message.

#### 4.16 Support intersection types in a dry run
* **kind**: soften-break
* **where**: src/Codeception/Internal/DryModules.php:50 (`valueOf()`)
* **safety**: A   value: low   effort: S
* **now**: an action with `: Foo&MockObject` or `: \SplObserver&\Countable` ends the dry run of the test ("Behaviour changes" in the changelog; 5.4 built a double, but failed for MockObject).
* **change**: make a double for one part after the other and take the first that satisfies all parts, otherwise `Maybe` as today. 9 lines. Tried out: yes, for `Foo&MockObject` and `MockObject&Foo`. `tests/Cli/InspectCest.php:197` relies on `\ArrayObject&\Countable` stopping the run and needs another example. The changelog entry can be shortened.
* **safe because**: it only replaces a TypeError.

#### 4.17 Accept overridden `Actor::execute(\Closure)` and `Friend::does()` again
* **kind**: soften-break
* **where**: src/Codeception/Actor.php:35, src/Codeception/Lib/Friend.php:52
* **safety**: A   value: low   effort: S
* **now**: `Actor::execute(\Closure $callable)` became `callable`, and `Friend::does()` got the return type `mixed`. An actor or a friend of a project that overrides them with the signature of 5.4 is a fatal error; the changelog doesn't mention it.
* **change**: `\Closure $callable` and no return type, as in 5.4. Tried out: no (undoing two words).
* **evidence**: `class MyTester extends Actor { public function execute(\Closure $callable): self ...}`: fine with 5.4, with 6.0 `Fatal error: Declaration of MyTester::execute(Closure $callable) must be compatible with Codeception\Actor::execute(callable $callable)`. Same for `does(callable $closure)`.
* **safe because**: compared with 5.4 nothing is taken away. Whoever passes an array or a string to `execute()` since 6.0-dev would have to write `f(...)`.

#### 4.18 Declare the character set in HTML files of `generate:scenarios`
* **kind**: bug
* **where**: src/Codeception/Command/GenerateScenarios.php:41
* **safety**: C   value: low   effort: S
* **now**: the files start with `<html><body>`, without doctype and character set, so served by a web server names with umlauts or in Cyrillic may be garbled. Same in 5.4.
* **change**: `<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>`. Tried out: no. UNVERIFIED in a browser.

### Needs a decision of the maintainer

* `ActionSequence` lost the 28 `@method` lines of 5.4. They were no annotations for the core but its only description of the available actions for users: `ActionSequence::build()->click('x')` has no completion any more, and PHPStan, silent with 5.4, reports `Call to an undefined method Codeception\Util\ActionSequence::click()` in projects (verified with both versions, level 5). Restoring them would be A/medium/S, but it's close to "no annotations", so I only mention it.

### Only with a break

* Forget the steps of a test that has passed, when it's done: their arguments (responses, entities with their entity manager, closures) stay in memory until the end of the suite. 100 tests with 3 MB each: 298 MB now and in 5.4, 15 MB if `Scenario::$steps` is emptied after the outcome was reported (tried out: one line in `SuiteManager::runTests()`). An extension that reads the steps of passed tests as late as in `suite.after` would find none; nothing in the ecosystem does. Issue #6840 (memory exhausted in long runs) is open. By far the largest effect in my part.
* `comment()`, `am()`, `expect()`, `execute()` ... of an actor should return `static` instead of `self`, so that `$I->comment('x')->click('y')` is known to the IDE. Overrides with `: self` would be fatal errors.

### Good to know

* `retry*` methods have the return type of the action since 6.0, those of 5.4 had none. A step object (subclass) that overrides e.g. `retryClick()` without `: void` is a fatal error. Rare, and the types are worth it; perhaps a line in the changelog.

Files read completely: src/Codeception/{Actor,Scenario,Step,Snapshot}.php, src/Codeception/Step/** (12 files), src/Codeception/Lib/Friend.php, src/Codeception/Lib/Actor/Shared/{Comment,Friend,Pause,Retry}.php, src/Codeception/Lib/Generator/Shared/Classname.php, src/Codeception/Internal/{ActorGenerator,DryModules,Shell,Inspector,Generator,TestRunner,Terminated,Command}.php, src/Codeception/Util/{ActionSequence,Maybe,Debug,Fixtures,Template,ReflectionHelper}.php, src/Codeception/Lib/{ModuleContainer,Notification}.php, src/Codeception/Subscriber/ErrorHandler.php, src/Codeception/Command/{Build,DryRun,Console,GenerateScenarios,GenerateSnapshot,GenerateStepObject}.php. Of 5.4: Actor, Scenario, Step, Snapshot, Step/**, Lib/Friend, Lib/Actor/**, Lib/PauseShell, Lib/Generator/{Actor,Snapshot,StepObject}, Util/{Debug,ActionSequence,Fixtures}, the commands except for the end of GenerateStepObject. Lib/Generator/Actions without its first and last lines, Maybe without its last methods.

Checked and fine:
* Generated code for 22 modules of the ecosystem is valid PHP; enums, private constants, `static`, objects as defaults, `#[\NoDiscard]` (PHP 8.5: the actor warns in the test) and `#[\Deprecated]` are passed on. A helper with an attribute that has a named argument is a parse error in 5.4 and works in 6.0.
* Stale actors: the stamp notices changed signatures, decorators and generator. It takes 0.2 to 0.9 ms per suite, building 40 to 120 ms.
* Time per step: 12 to 18 microseconds (5.4: 8 to 33). Caching the files in `Scenario::locate()` brought nothing measurable.
* Texts of recursive arrays and objects, resources, invalid UTF-8, enums, mocks, closures and long strings. Meta steps with the same arguments aren't compared deeply any more (issue #4527 can't happen).
* `$I->tryTo...()` in a loop such as `while ($I->tryToClick('More'))` never ends in a dry run; same in 5.4.
* References (`array &$x`) and unknown named arguments of variadic actions get lost between actor and module, as in 5.4. No action in the ecosystem has references; `pressKey()` is the only variadic one.
* Console: failing actions and history (tried), env and bootstrap (read). Friends: nesting, dry run, wrong class of an actor (read).

<a id="part-5"></a>

## 5. Configuration, params, modules

All "tried out" ideas are together in the working copy `copies/config`
(diff: `part05-config.patch`, new file `part05-Mistakes.php`; sample projects `../config-p/v-*`, `run.sh` runs 5.4 and 6.0).
With all of them applied: ConfigurationCest, InspectCest, IncludeCest (85 tests) and tests/Unit/Lib (152) are green.
Two data sets of unit tests pin the present behaviour and would have to change: ParamsTest `yaml@unknown` (idea 2) and ConfigurationTest `mistakes@parent` (idea 4).

#### 5.1 Tell people about configuration that is ignored: wrong types, misspelled keys, wrong indentation
* **kind**: dx   
* **where**: src/Codeception/Configuration.php:159-178 (parse), src/Codeception/Internal/Config/Merge.php:16-21 (where wrong types vanish), Command/ConfigValidate.php:39, Application.php:171, Internal/Runner.php:79-81
* **safety**: C   value: high   effort: M
* **now**: `Merge::deep` returns the base when a list/map meets a scalar, so `include: packages/a`, `modules: enabled: Asserts` and `extensions: enabled: X` are dropped without a word, like in 5.4. `module:` instead of `modules:` is dropped, too. The most confusing one is settings which aren't indented further than the name of the module:

    - PhpBrowser:
      url: http://localhost     # parsed as {PhpBrowser: null, url: ...}

ends with "PhpBrowser module is not configured! Options: url are required", though the url is there. `enabled: {Asserts: , \Helper: {foo: 2}}` (no dashes) ends with "Module foo could not be found".
* **change**: an internal class of 54 lines (`Internal\Config\Mistakes`) compares each file, before it is merged, with `$defaultConfig`/`$defaultSuiteSettings` plus the few optional keys. The result is shown (a) by `config:validate`, (b) below the message of an exception in `Application::doRenderThrowable`, (c) by `run` as a notification at the end, there only wrong types, wrong indentation and keys that are similar to a known one, as extensions may have keys of their own. Tried out: yes.
* **evidence**: `run` in the project `v-indent` now adds "tests/Unit.suite.yml: `modules: enabled: PhpBrowser`: indent its settings further than the name: url"; `v-typo-key`: "WARNING: `module` is unknown, did you mean `modules`?".
A similar standalone script (`config-p/check.php`) over the 72 configuration files of the cloned repositories found real mistakes nobody had noticed: `step_decorators` below `modules:` in module-phalcon5/tests/{unit,…}.suite.yml, and `modules: [Asserts]` in module-yii2/codeception.yml. Besides these it only named unknown keys without a suggestion (`steps`, `settings: log`, `settings: coolstuff`), which `run` wouldn't print. The one misleading suggestion was in the old tests of the core: `paths` in a suite file -> `path`.
* **safe because**: nothing is rejected and exit codes stay. What one sees: a line at the end of `run`, or below an error that was there before.

#### 5.2 Refuse unquoted placeholders of params that aren't defined, as 5.4 does
* **kind**: bug
* **where**: src/Codeception/Internal/Config/Params.php:23-27, src/Codeception/Configuration.php:183
* **safety**: A   value: medium   effort: S
* **now**: `dsn: %DB_DSN%` with a missing variable stops 5.4 with the file and the line (`%` can't start a YAML scalar). 6.0 marks every unquoted placeholder, so it hands the text "%DB_DSN%" to the module. A CI job without its variable now fails somewhere later, or runs against nonsense.
* **change**: mark only placeholders that have a param; the others reach the YAML parser, which complains as before. During the first pass, when params aren't loaded yet, all are marked.

    preg_replace_callback('~(?<![^\s\[{,])%([\w.:-]+)%~', static fn(array $match) => ($params === null || self::find($match[1], $params, $match) !== $match ? self::UNQUOTED : '') . $match[0], $yaml)

`Configuration` passes `self::$params` instead of `self::$params ?? []`, and adds "Is the param defined?" to this message. Tried out: yes.
Limit of the trial: `codeception.yml` itself is only read a second time if there are params or `extends`, so an unquoted placeholder in it stays unnoticed if the project has no params at all.
* **evidence**: project `v-p1b` (`c: %NOPE%`, `params: [env]`): 5.4 exit 1 "The reserved indicator "%" cannot start a plain scalar … at line 7 (near "c: %NOPE%")"; 6.0 exit 0 with `"c":"%NOPE%"`; copy: exit 1 with the message of 5.4.
* **safe because**: such a file never worked in 5.4. Quoted placeholders, block texts and comments behave as before. 8 projects with about 45 kinds of placeholders (`config-p/cases.py`) give the same settings in 5.4 and in the copy, except for one that 5.4 can't parse.

#### 5.3 Let config:validate find modules that are missing, not configured or in conflict
* **kind**: dx
* **where**: src/Codeception/Command/ConfigValidate.php:44-50
* **safety**: C   value: medium   effort: S
* **now**: it says "Configuration is valid" for a suite whose module doesn't exist or lacks required options, and for a missing extension class. 5.4 says "Ok" as well.
* **change**: per suite `new SuiteManager(new EventDispatcher(), $name, $settings)->createModules()` in a try block, the message as a comment "Suite Unit won't run: …". It's what `build` does, without `_initialize`. The exit code stays 0. Checking extension classes with `class_exists` belongs here, too. Tried out: yes for modules, no for extensions.
Possible addition, tried as a script (`config-p/modopt.php`): compare `_getConfig()` with the default `$config` and `$requiredFields` of the module, and only mention options similar to a known one: "PhpBrowser has no option `heders`, did you mean `headers`?". Unknown options without a similar one have to stay silent: Laravel, Symfony and Queue don't declare theirs.
* **evidence**: `v-typo`: before "Configuration is valid", now also "Suite Unit won't run: Module Aserts could not be found and loaded…".
* **safe because**: only additional lines; the format of this command has changed in 6.0 anyway. The constructors of modules run, as with `build`.

#### 5.4 Go on when the file in `extends:` of codeception.yml is missing, with a warning
* **kind**: soften-break
* **where**: src/Codeception/Configuration.php:171
* **safety**: A   value: medium   effort: S
* **now**: 5.4 ignores a missing parent of `codeception.yml` and runs the tests. 6.0 exits with 1, and CHANGELOG-6.x.md doesn't mention it. It concerns whoever extends an optional local file that isn't committed. (For suites 5.4 fails as well.)
* **change**: for the global file `Notification::warning(...)` and `return $config`, for suites the exception as it is. Tried out: yes. The file is parsed twice, so the trial prints "2x WARNING"; warn in one of the passes only. If you prefer the error, add it to the changelog.
* **evidence**: `v-extends-missing`: 5.4 "OK (1 test, 1 assertion)" exit 0; 6.0 "Configuration file missing.yml does not exist, which … extends" exit 1; copy: OK, exit 0, with the warning.
* **safe because**: it restores 5.4.

#### 5.5 Warn when an environment of --env isn't known to any suite
* **kind**: robustness
* **where**: src/Codeception/Internal/Runner.php:257-263
* **safety**: C   value: medium   effort: S
* **now**: `run --env chrme` prints "No tests executed!" and exits with 0 if the suite has other environments, and runs without any environment if it has none. The same in 5.4. A typo in a CI job is green for ever.
* **change**: collect the keys of `env` that `environmentsOf()` sees, and at the end a notification for given names that none has: "WARNING: Environment chrme isn't defined for any of the suites but chrome". About 6 lines. Tried out: yes.
* **evidence**: `v-env1 --env chrme`, `v-env3 --env chrome,chrme`, `v-env2 --env x`: warning; `--env chrome`: none. Exit codes unchanged.
* **safe because**: one more line, only for names that no executed suite knows. `--env chrome` for acceptance tests next to unit tests without environments stays quiet if both run.

#### 5.6 Ship a JSON schema for codeception.yml and suite files
* **kind**: feature
* **where**: new file, e.g. `schema.json`; afterwards an entry in SchemaStore
* **safety**: B   value: medium   effort: M
* **now**: editors know nothing about these files. SchemaStore lists 1689 schemas, `behat.yml` among them, but none for Codeception (its catalog.json, read today).
* **change**: a schema with the options and their descriptions, for completion and for marking mistakes while typing. With the entry in SchemaStore (`codeception.yml`, `codeception.dist.yml`, `*.suite.yml`, `*.suite.dist.yml`) editors that use that catalog find it by the file name. A unit test should compare its keys with `$defaultConfig` and `$defaultSuiteSettings`, so that they don't drift apart. Options of modules can stay open. Tried out: a prototype, `config-p/schema.py` writes `config-p/schema.json` (10 KB). Not tried in an editor.
* **evidence**: validated against 488 configuration files of the ecosystem and of the tests of both versions (some occur in several clones). It objects to the two mistakes of the first idea, and to `env: {dev: []}`, which it still has to allow. It finds five of the six wrong samples I gave it at the exact place, the sixth (wrong indentation) with a vague message.
* **safe because**: a file that the framework doesn't read.

#### 5.7 Say what to do when a module can't be found
* **kind**: dx
* **where**: src/Codeception/Lib/ModuleContainer.php:77-83
* **safety**: C   value: medium   effort: S
* **now**: "Module Webdriver could not be found and loaded. Check that the class is autoloadable" for wrong case, typos, names of earlier versions, and for helpers whose file is there but has another namespace. An empty name causes "Uninitialized string offset 0" in addition, an empty entry (`- `) a TypeError.
* **change**: two more hints: if `Autoload::load($name)` finds a file, "<file> doesn't contain it, check its namespace and the name of the class"; otherwise the first name in `$packages` with `levenshtein(lower, lower) * 3 < strlen($name)`: "Did you mean WebDriver?". `str_starts_with($name, '\\')` instead of `$name[0]`, and `Configuration::modules()` skips empty entries. Tried out: yes.
`Playwright` (codeception/module-playwright) could join `$packages` once it is released; whether it is, is UNVERIFIED.
* **evidence**: Aserts, Phpbrowser, Rest, WebDrvier, FileSystem, Doctrine2, Laravel5, Phalcon4, Symfony2, DB get the right name; API, Mail, SQL, MyHelper get none. Helper with `namespace Helper;` instead of `Tests\Support\Helper`: names the file.
* **safe because**: only the text of an exception that is thrown anyway, and two crashes less. `require_once` doesn't load a file twice.

#### 5.8 Accept modules and extensions without the dash
* **kind**: feature
* **where**: src/Codeception/Configuration.php:273, src/Codeception/Lib/ModuleContainer.php:144-148, src/Codeception/Internal/Extensions.php:22, Configuration.php:216
* **safety**: B   value: low   effort: S
* **now**: `enabled: {PhpBrowser: {url: x}}` fails with "Module url could not be found" (5.4: "Module url…" or a TypeError). `modules()` already accepts string keys, but only for entries without settings.
* **change**: the key wins if it's a string; the same in the other three places. An alternative to the hint of the first idea, not needed next to it. Tried out: no.
* **evidence**: `v-enabled-map`, `v-ext-map`: both versions fail.
* **safe because**: entries with settings in this form always failed. Merging such a map with the list of another file needs a test.

#### 5.9 Document getModule(Db::class), and tell PhpStorm what it returns
* **kind**: dx
* **where**: src/Codeception/Module.php:233-241 (published docs), ext/SuiteInitSubscriberTrait.php:47; new `.phpstorm.meta.php`
* **safety**: B   value: medium   effort: S
* **now**: `getModule()` returns `Module`, so there is no completion for `$this->getModule('WebDriver')->` in helpers. Since 6.0 names of classes work as well, but neither the docs nor the changelog say so.
* **change**: an example with `$this->getModule(WebDriver::class)` in the doc comment, and a file with `override(\Codeception\Module::getModule(0), map(['' => '@']))`, the same for `Extension::getModule`.
* **evidence**: `v-gm`: `getModule(Asserts::class)` and `getModule(self::class)` work in 6.0 and throw in 5.4. `override`, `map` and `@` for the given argument are in JetBrains' documentation of advanced metadata; that it works for protected methods and with `::class` is UNVERIFIED (no PhpStorm here).
* **safe because**: comments, and a file that only the IDE reads. Helpers that also support 5.4 have to keep the short names; the docs should say so.

#### 5.10 Allow comments in group files
* **kind**: feature
* **where**: src/Codeception/Lib/GroupManager.php:65-67
* **safety**: B   value: low   effort: S
* **now**: a line `# flaky on CI, see 123` ends the run in both versions: "File or directory # flaky … does not exist".
* **change**: `|| str_starts_with(trim($line), '#')`. Tried out: yes. A line in the docs about groups.
* **evidence**: `v-gc`: exit 1 in 5.4 and 6.0, passes in the copy.
* **safe because**: such a line only worked for a test whose path starts with `#`.

#### 5.11 Don't search for included projects again at the end of a run
* **kind**: perf
* **where**: src/Codeception/Internal/Config/Projects.php:36, Configuration.php:129, 313-320
* **safety**: A   value: low   effort: S
* **now**: `include: [packages/*]` walks through all directories below. `run` and `build` do it twice: at the start, and when `Projects::load` loads the root configuration again after the last project.
* **change**: keep the paths found for a file, or restore the loaded state instead of reading it again. Tried out: no.
* **evidence**: 40 projects with 8741 directories: `findProjects` is called 80 times for 40 directories; loading the root configuration, mostly this search, takes about 117 ms, of 0.66 s for the whole run. Reading YAML twice isn't worth anything: 242 calls take 45 ms there.
* **safe because**: it must only skip the search. A project created during the run wouldn't be noticed at the end, where nothing uses it.

#### 5.12 Remove `settings: lint` from the examples
* **kind**: docs (published docs)
* **where**: src/Codeception/Command/ConfigValidate.php:29, src/Codeception/Command/Run.php:48
* **safety**: A   value: low   effort: S
* **now**: both recommend `-o "settings: lint: false"`: disable linting, but the changelog lists `lint` as removed and without effect.
* **change**: another example, such as `-o "settings: report_useless_tests: true"`. Tried out: no.
* **evidence**: `grep -rn lint src ext` finds only these two lines.
* **safe because**: comments.

#### 5.13 Add ModuleContainer::throwMissingModuleExceptionWithSuggestion() to the changelog
* **kind**: docs
* **where**: CHANGELOG-6.x.md, "Removed"
* **safety**: A   value: low   effort: S
* **now**: the method was public in 5.4 and is gone without a note. `getModule()` throws the same exception.
* **change**: add the name to the list. Tried out: no.
* **evidence**: v5/src/Codeception/Lib/ModuleContainer.php:255; no match in CHANGELOG-6.x.md, and none in the PHP code of the cloned modules, libraries, c3 and robo-paracept.
* **safe because**: text only.

#### 5.14 Document defaults for params
* **kind**: docs
* **where**: website, docs/ModulesAndHelpers.md, "Dynamic Configuration With Parameters"
* **safety**: A   value: low   effort: S
* **now**: nothing says how to give a param a default value, though it works: later sources win, and a source may be a map.

    params:
        - {DB_HOST: localhost}   # defaults
        - env

* **change**: add this example. Tried out: yes, `v-p1`, the same result in 5.4 and 6.0.
* **evidence**: DB_X and DB_Y from the map, DB_X replaced by the variable when it is set.
* **safe because**: text only.

### Only with a break
* Exit with an error for an unknown `--env`, as for an unknown suite.
* `config:validate` exits with 1 if a suite can't run.
* Merge the settings of a module that is enabled in several files (`enabled: - WebDriver: {browser: x}` in an environment drops all other settings of the suite). ConfigurationCest pins that on purpose; `modules: config:` merges.
* Take over settings that aren't indented far enough, instead of only naming them: optional ones are ignored today, so tests could change.

### Files read completely
src/Codeception/{Configuration,Module,Extension}.php, Internal/Config/{Merge,Params,Projects}.php, Internal/{Extensions,Files,ModuleHooks}.php, Lib/{Di,ModuleContainer,ParamsLoader,GroupManager,Notification}.php, Lib/Interfaces/*, Lib/Connector/Shared/PhpSuperGlobalsConverter.php, Exception/*, Util/{PathResolver,Template,Autoload,ReflectionHelper,FileSystem}.php, Util/Shared/Namespaces.php, Command/ConfigValidate.php.
Besides: Application, SuiteManager, Internal/{Command,Options,Runner}.php (Runner from line 50), ConfigTrait, functions.php, ext/{SuiteInitSubscriberTrait,RunFailed}.php.
Of 5.4: Configuration, ParamsLoader, Di, GroupManager, ConfigValidate, Extension, Subscriber/{Module,ExtensionLoader}, ModuleContainer (from line 60), Module (without comments). Not compared: the classes of Exception, Util and Lib/Interfaces of 5.4.

### Checked and fine
* Params: quoted, unquoted, nested, typed, empty, lists, keys, block texts and comments resolve as in 5.4.
* The order of `_before`, `_after`, `_failed`, `_afterStep`, `_afterSuite` of modules is that of 5.4.
* `run` with RunFailed and a deleted test in `_output/failed` goes on, as in 5.4.
* Start-up: a small project 0.15 s in both; 40 included projects about 0.34 s against 1.1 s in 5.4 (warm, other agents were running).
* Reading them, I found nothing worth an entry in Di, Notification, Template, Autoload, ReflectionHelper, FileSystem, PathResolver, the exceptions, the interfaces and PhpSuperGlobalsConverter. I didn't run tests of my own on these.

<a id="part-6"></a>

## 6. Console output, reports, extensions

Everything marked "tried out: yes" is in the working tree of `copies/output` (`git diff` there); sample project in `play/`, its 5.4 twin in `play5/`.
With all of it applied: `tests/Cli` classes Results, Extensions, Reports, Formats, Gherkin, Hooks: 187 tests OK (1 skipped). `tests/Unit/Reporter` + `Lib/ConsoleTest`: OK except `ReportersTest::testListensWithMethodsThatExist`, which can't read the `['method', priority]` form of a listener and needs one line.

#### 6.1 Show artifacts that aren't file paths in the HTML report instead of ending the run or linking to nowhere
* **kind**: bug (regression)
* **where**: src/Codeception/Reporter/HtmlReporter.php:161-168, src/Codeception/Internal/Report/ConsoleReport.php:269-271
* **safety**: A   value: high   effort: S
* **now**: `Metadata::addReport(string $type, mixed $report)` takes anything. module-rest adds the response itself (`addReport('body', $printedResponse)`, REST.php:191), so with `--html` each failed API test gets `<a href="{&quot;error&quot;:...}">body</a>`, a dead link, and the response is never readable. A report that isn't a string (array, null) is a TypeError in the reporter and ends the whole run after that test. 5.4 only looked at `png` and `html`, and ran to the end.
* **change**: absolute or existing paths stay links, everything else is printed: `if (!is_string($path) || !(PathResolver::isPathAbsolute($path) || @file_exists($path))) { "<div>$type:<pre>…escaped…</pre></div>"; continue; }`. In the console, `json_encode()` what isn't a string. Tried out: yes
* **evidence**: a test with `addReport('body', ['a' => 1])` and a second test, `run --html`: 6.0 prints "[TypeError] PathResolver::getRelativeDir(): Argument #1 ($path) must be of type string, array given", "Tests: 1", second test never runs; 5.4: "Tests: 2". With a JSON text: `<a href="{&quot;error&quot;:…}">body</a>`. After the change: `body:<pre>{"error":"no <user>"}</pre>`, all tests run.
* **safe because**: reports that are files are rendered as before; tests/Unit/Reporter/ReportersTest::testShowsStepsAndArtifacts passes unchanged.

#### 6.2 Name the test that was running when PHP exits or dies
* **kind**: dx
* **where**: src/Codeception/Command/Run.php:172-186, src/Codeception/Internal/TestRunner.php:35-96
* **safety**: C (one more line below "COMMAND DID NOT FINISH PROPERLY.")   value: high   effort: S
* **now**: an `exit` in the tested code, or a fatal error, ends with "COMMAND DID NOT FINISH PROPERLY." and exit code 125. Which test it was isn't said: in the output of CI only tests that finished are listed, so one has to look for the first one that is missing. Same in 5.4. After `exit` there is no other hint at all.
* **change**: remember the running test (a static property of an internal class, set before TEST_START, cleared before the outcome is returned) and print `It ended while running tests/Unit/DieTest.php:testRedirect` in the shutdown function. Tried out: yes
* **evidence**: DieTest with `exit;` and one that exceeds memory_limit: both print the line, exit code stays 125.
* **safe because**: only text of a run that crashed anyway.

#### 6.3 Escape each line of a diff on its own
* **kind**: bug (regression)
* **where**: src/Codeception/Lib/Console/Colorizer.php:9-12, src/Codeception/Internal/Report/ConsoleReport.php:205
* **safety**: A   value: medium   effort: S
* **now**: a changed line that ends in a backslash (shell commands, namespaces, Windows paths) escapes the closing tag: the output reads `-  --rm </comment>` instead of `-  --rm \`, and with colours the style is never closed, so the REST of the output including all further failures is green. Also `Colorizer::colorize()` is public API and escaped its input in 5.4; now `<info>` in a text given to it is taken for a tag.
* **change**: let `colorize()` split into lines, `OutputFormatter::escape()` each and wrap it, as in 5.4, and drop the escape() at the caller. Tried out: yes
* **evidence**: `assertSame("docker run \\\n  --rm \\\n php", "docker run \\\n  --it \\\n php")`: 6.0 as described (`cat -v` shows `^[[32m` before every following line), 5.4 correct. `colorize("+see <info>x</info>")`: 5.4 prints it literally, 6.0 drops the tags.
* **safe because**: return value is the same for all other texts (tests/Unit/Lib/ConsoleTest.php passes).

#### 6.4 Collect artifacts for the HTML report when the test has ended, so that recordings, videos and traces appear in it
* **kind**: bug
* **where**: src/Codeception/Reporter/HtmlReporter.php:94-105, 142-186; ext/Recorder.php:256
* **safety**: C (additional links in report.html)   value: medium   effort: S
* **now**: rows are rendered at TEST_FAIL. module-playwright adds its artifacts in `_after` (Playwright.php:98-109) and the Recorder at TEST_END. Both appear below "Artifacts" in the console, never in the HTML report.
* **change**: remember status and time in `addTest()` and render on `Events::TEST_END => ['renderTest', -100]`, and once more in `afterResult()`. It also replaces the `array_pop()` that takes back a row. Tried out: yes
* **evidence**: Recorder with `--html`: `grep -c recorder report.html` is 0 before, afterwards each test links to `record_…/index.html`.
* **safe because**: same elements in the same order. robo-paracept's HtmlReportMerger, which finds elements by position, merges two of the new reports as before.

#### 6.5 Add `message` to failures, errors and skipped tests in JUnit reports
* **kind**: feature
* **where**: src/Codeception/Internal/Report/JUnitReport.php:45-56, 101-106
* **safety**: C (one more attribute)   value: high   effort: S
* **now**: the text is only in the element. Jenkins takes "Error Message" from the attribute (junit-plugin, CaseResult.java:703 `return msg.attributeValue("message")`) and leaves it empty. dorny/test-reporter for GitHub builds `failure.$.type + ': ' + failure.$.message`, which reads "PHPUnit\Framework\ExpectationFailedException: undefined".
* **change**: first line of the message as `message`. Tried out: yes
* **evidence**: source of both consumers (files in `copies/output/dl`); `message` is allowed for all three elements in junit-10.xsd of the xunit-plugin of Jenkins.
* **safe because**: attributes and texts of 5.4 stay, parsers ignore what they don't know.

#### 6.6 Link screenshots from JUnit reports the way GitLab and Jenkins show them
* **kind**: feature
* **where**: src/Codeception/Internal/Report/JUnitReport.php:40
* **safety**: C (a `<system-out>` for tests with artifacts)   value: medium   effort: S
* **now**: screenshots and pages of failed tests are saved, but one has to find them among the artifacts of the job.
* **change**: a line `[[ATTACHMENT|tests/_output/X.fail.png]]` in `<system-out>` for each report that is a file. GitLab shows the first one in the merge request, so the png should come first; Jenkins needs the plugin junit-attachments. Relative to the project, because GitLab wants paths relative to `$CI_PROJECT_DIR` and Jenkins accepts relative to the workspace. In a monorepo the path has to be relative to `getenv('CI_PROJECT_DIR')` if that is set. Tried out: yes, without the part for monorepos
* **evidence**: GitLab's docs "Add screenshots to test reports" and lib/gitlab/ci/parsers/test/junit.rb (`ATTACHMENT_TAG_REGEX`, read for failure, error and success); README of junit-attachments-plugin. Not run inside a GitLab or Jenkins.
* **safe because**: additive, and `system-out` is already written for unit tests that print.

#### 6.7 Add `classname` to test cases in JUnit reports
* **kind**: feature
* **where**: src/Codeception/Internal/Report/JUnitReport.php:33
* **safety**: C (see "safe because")   value: medium   effort: S
* **now**: only `class` is written. Jenkins, GitLab and dorny/test-reporter read `classname`. Without it Jenkins puts all tests of a suite into one class called like the suite (SuiteResult.java:483-486), and GitLab, whose docs call `classname` "displayed as the suite name in UI", has nothing to show.
* **change**: `'classname' => strtr($class, '\\', '.')`, exactly what PHPUnit writes (JunitXmlLogger.php:492). Tried out: yes
* **evidence**: sources named above.
* **safe because**: nothing that exists changes. But visible: Jenkins and GitLab identify a test by it, so the history of each test starts anew once. That belongs in the changelog; 6.0.0 is the moment for it, a minor release isn't.

#### 6.8 Tell when a process of RunProcess has died, even without `sleep`
* **kind**: dx
* **where**: ext/RunProcess.php:80-101 (startProcesses, stopProcesses)
* **safety**: C (a message where there was none)   value: medium   effort: S
* **now**: the state is only looked at right after `sleep`, which is 0 by default. "Address already in use" of `php -S`, or a chromedriver that crashes in the middle of the suite, goes unnoticed: tests run against another server, or fail with connection errors that don't name the cause.
* **change**: run the same check once more at the beginning of `stopProcesses()`, for processes that weren't reported yet. Tried out: yes
* **evidence**: port 18765 occupied, no `sleep`: nothing before, afterwards "[RunProcess] Process terminated: php -S … Failed to listen on 127.0.0.1:18765 (reason: Address already in use)".
* **safe because**: only text, results are the same.

#### 6.9 Make the HTML report usable with the keyboard and on narrow screens, and load screenshots when they're needed
* **kind**: dx (accessibility)
* **where**: src/Codeception/Reporter/HtmlReporter.php:36-74, 165, 175
* **safety**: C (looks the same on a wide screen)   value: medium   effort: S
* **now**: tests are opened by clicking a `<p>`: they can't be reached with Tab, and screen readers don't announce them. At 380 px the page is 513 px too wide (long paths), there is no viewport for phones, and the toolbar breaks its labels. All screenshots are loaded at once.
* **change**: `tabindex="0" role="button"` on the `<p>`, a keydown listener for Enter and space, `<meta name="viewport">`, `overflow-wrap:anywhere`, `flex-wrap:wrap`, `loading="lazy"` on images. `<small>` in #666, as #777 on #f7f7f7 is below a contrast of 4.5. `aria-expanded` would be nice in addition. Tried out: yes, except aria-expanded
* **evidence**: Chromium at 380 px: overflow 513 → 0; Enter on the first test: no effect → opens it.
* **safe because**: `<details>` or `<button>` would be cleaner, but robo-paracept sets `onclick` and `id` on elements by position (HtmlReportMerger::updateButtons), so the elements stay. Merging was tried.

#### 6.10 Escape `#`, `%` and `?` in links of the HTML report
* **kind**: bug
* **where**: src/Codeception/Reporter/HtmlReporter.php:162
* **safety**: A   value: low   effort: S
* **now**: a file `a#1 50%25.log` is linked as `href="a#1 50%25.log"`, which opens `a`. Names of WebDriver and InnerBrowser don't contain these characters, but those of own helpers and directories may.
* **change**: `strtr($file, ['%' => '%25', '#' => '%23', '?' => '%3F'])`, but not for reports that are URLs. Tried out: with rawurlencode() per segment, which works for files but would break `http://` and drive letters, so take the strtr
* **evidence**: `<a href="a#1 50%25.log">` in the report before, `a%231%2050%2525.log` after.
* **safe because**: other names are unchanged.

#### 6.11 Print the message of a failure right below the step in `--steps` and `--debug`
* **kind**: dx
* **where**: src/Codeception/Internal/Report/ConsoleReport.php:136
* **safety**: C (one more text per failed scenario in these two modes)   value: medium   effort: S
* **now**: these modes say " FAIL", the reason follows after the last test. Who watches a browser suite of 20 minutes has to wait or stop it. Skipped and incomplete tests do print their message.
* **change**: remove `!$outcome->status->isDefect() &&`. Tried out: yes
* **evidence**: `run Acceptance PageCest:failsToSee --steps` prints "FAIL" and then "Failed asserting that …"; tests/Cli classes named above pass.
* **safe because**: text for people; the summary stays complete.

#### 6.12 Print hours, and never 60 seconds, in "Time:"
* **kind**: bug
* **where**: src/Codeception/Internal/Report/ConsoleReport.php:328-331
* **safety**: A   value: low   effort: S
* **now**: 75 minutes are "75:12.300" (5.4 and PHPUnit: "01:15:12.300"), and 59.9996 s are "00:60.000".
* **change**: round to milliseconds first, and put `%02d:` for hours in front from 3600 s on. Tried out: yes
* **evidence**: the formula with 59.9996, 4512.3: "00:60.000", "75:12.300" → "01:00.000", "01:15:12.300".
* **safe because**: other times look the same.

#### 6.13 Ship an extension that annotates failures in pull requests on GitHub
* **kind**: feature
* **where**: new file in ext/, next to DotReporter
* **safety**: B   value: medium   effort: S
* **now**: in GitHub Actions one has to read the log. Failures could be marked at the line of the test in the diff.
* **change**: 15 lines on `result.print.after`, only if `GITHUB_ACTIONS` is set: `::error file=…,line=…,title=…::message` for errors() and failures(), with `%`, line breaks, and in properties `:` and `,` escaped, paths relative to `GITHUB_WORKSPACE`. Enabled with `--ext`. Prototype in `play/Annotate.php`: yes, output checked, not run inside GitHub
* **evidence**: format from "Workflow commands" in GitHub's docs. Demand: mheap/phpunit-github-actions-printer has 2.4 million downloads on Packagist, likesistemas/codeception-github-reporter 28 thousand; no issue in our tracker asks for it. GitHub shows 10 annotations per step (UNVERIFIED), so it doesn't replace the log.
* **safe because**: opt-in. Must not be automatic: scripts may read the output.

#### 6.14 Tell which example ran in SimpleReporter
* **kind**: dx
* **where**: ext/SimpleReporter.php:81-84
* **safety**: C   value: low   effort: S
* **now**: `[+] Tests\Acceptance\PageCest:examples (0.00s)` twice for two examples.
* **change**: append `Descriptor::exampleSuffix($event->getTest()->getMetadata())` unless it's a Gherkin test. Tried out: no
* **evidence**: output of `run --ext SimpleReporter`.
* **safe because**: a demonstration for development, as its docs say.

#### 6.15 Lead from a recording to the step that failed
* **kind**: dx
* **where**: ext/Recorder.php:244-251
* **safety**: C   value: low   effort: S
* **now**: the slide show begins with the first step; the one that failed is mostly the last, n clicks away. Images have an empty alt text.
* **change**: a link "Failed step" (`href="#<number>"`) next to "Recorded tests", and the step as `alt`. Tried out: no
* **evidence**: index.html of a failing test in Chromium: slide 1 of 4, failures on 2 and 3.
* **safe because**: additional link.

#### 6.16 Keep the case of steps as they're written in the feature
* **kind**: dx
* **where**: src/Codeception/Internal/Report/ConsoleReport.php:101-106
* **safety**: C   value: low   effort: S
* **now**: `--steps` prints "Given i am on the start page", for "Given I am on the start page". It was taken over from 5.4; the list of failures, the HTML report and Logger print the original.
* **change**: drop `sentenceOf()` and use `getSentence()`. Tried out: no
* **evidence**: `run Acceptance login.feature --steps`, both versions.
* **safe because**: text for people, but tests/Cli/GherkinCest.php:17 and :62, and probably tests of version 5 in the harness, expect the lower case. If those count, leave it.

#### 6.17 Correct two lines in the published docs of `run`
* **kind**: docs (published docs)
* **where**: src/Codeception/Command/Run.php:48, 89
* **safety**: A   value: low   effort: S
* **now**: `-o "settings: lint: false"` ("disable linting") is recommended although the setting was removed, and the default of `--coverage-cobertura` is given as "coverage-cobertura" while it is `cobertura.xml`.
* **change**: remove the first line, correct the second. Tried out: no
* **evidence**: CHANGELOG-6.x.md "Removed", Options::REPORTS and Run.php:133.
* **safe because**: comments.

### Only with a break
- Give each example of a Cest its own `name` in JUnit reports (`examples#0` instead of `examples` for all). GitLab identifies tests by suite, classname and name and keeps one per status (test_suite.rb `add_test_case`, test_case.rb `hash_key`), so of three failed examples it shows one; robo-paracept's XmlReportMerger has the same key when it rewrites. Unit tests with data providers have distinct names already. It changes names that scripts and the history of CI services know, hence not above.
- Drop the attributes `class`, `file`, `assertions` with `strict_xml: true`, which junit-10.xsd of Jenkins' xunit-plugin rejects, as it does the 6 decimals of `time`. Nobody is known to depend on validity: the consumers looked at read reports leniently.

### Noticed, no proposal
- A run that crashes leaves `report.xml` of the previous run in place (as in 5.4), so CI may read an old green report. Deleting it at the start is one line, but projects may merge or append on purpose; exit code 125 already fails the build.
- A diff of thousands of different lines takes seconds (two arrays of 3000 numbers: 4 s per diff), inside sebastian/diff. PHPUnit computes it for its events, which are silenced here, and we do so once more; 5.4 isn't faster.

Files read completely: src/Codeception/Lib/Console/{Colorizer,DiffFactory,Message,Output,ReplHistory}.php, src/Codeception/Internal/Report/{ConsoleReport,JUnitReport}.php, src/Codeception/Subscriber/{Console,ErrorHandler}.php, src/Codeception/Reporter/{HtmlReporter,ReportPrinter}.php (there are no templates any more), src/Codeception/Extension.php, ext/{DotReporter,Logger,Recorder,RunBefore,RunFailed,RunProcess,SimpleReporter,SuiteInitSubscriberTrait}.php; besides Internal/{Runner,TestRunner,Options,Outcome,Status,Extensions,PhpUnit,Terminated}.php, Command/Run.php, ResultAggregator.php, Step.php, Test/{Descriptor,TestCaseWrapper}.php, Lib/Notification.php.
5.4: Subscriber/Console.php, Lib/Console/*, Extension.php, all of ext and the reporters. Not read: 5.4's Subscriber/ErrorHandler.php and other subscribers, and its HTML templates.

Checked and fine: escaping of tags, quotes and trailing backslashes in messages and titles; HTML in names, steps and messages of the HTML report, the recorder and JUnit; both XML reports are well-formed; `--no-colors`, `--no-ansi`, `-q`, `--silent`, `-v`, `-vvv`, `--report`, piped output, a terminal of 40 columns; Logger (without entries for steps of `_before`, not compared further); RunFailed with examples, outlines, named data sets, deleted files and an empty `fail-group`; RunBefore with a failing command; an unwritable report (exit 1 with a reason). 4000 tests: 1.7 s without reports, 0.1 to 0.3 s more with `--html`, `--xml` or `--phpunit-xml`, at most 7 MB more memory. No real run in GitHub Actions or GitLab was possible, their behaviour is taken from docs and source.

<a id="part-7"></a>

## 7. Commands, templates, self-update

Everything marked "tried out: yes" is in `part07-commands.patch` (against c40e401: 12 files, +112 -16, all ideas together). With it CommandsCest, ConfigurationCest, InspectCest, RunCest, SelectionCest, IncludeCest, ShellCest and tests/Unit/Command pass. GenerateCest has 4 failures, all from "constructor promotion" below, because these tests pin the old text. I didn't run the 5.4 suite.

#### 7.1 Add `codecept run --list-tests`, which prints the names of the selected tests instead of running them
* **kind**: feature
* **where**: Command/Run.php:118, Internal/Options.php:44, Internal/Runner.php:54 and runSuite()
* **safety**: B   value: high   effort: S
* **now**: nothing lists tests. `dry-run` executes scenarios, leaves out unit tests and has no `-g`, `-x`, `--filter`, `--shard`, `--env`. Asked for in issue 5753 "List all tests of a group". Also useful to split a build, for IDEs, or to see why a filter matches nothing.
* **change**: an option (not a new command), so that every way to choose tests works. The runner loads the suite and prints `Descriptor::getTestFullName()` for each test. No extensions, no `_initialize()` of modules, no hooks. The banner is left out, so the output can be piped. About 15 lines. tried out: yes
* **evidence**: `codecept run --list-tests -g slow` printed `tests/Acceptance/GroupCest.php:one#0`, `...:one#1`, `...:two`. Each line, given back to `codecept run`, ran exactly 1 test. `--shard 1/3`, `--skip Unit` and `GroupCest:one` work as well.
open: in a project with `include` the lines `[Ns]: tests from ...` are still printed on stdout, and the names are relative to the included project. Decide on the header (stderr or none) and the prefix before adding it. Modules are constructed and the actor is built, as `dry-run` does.
* **safe because**: new option, off by default. A new public property on the `Internal` Options.

#### 7.2 Let the shell complete test files, paths, environments, extensions, groups, templates and formats
* **kind**: dx
* **where**: Internal/Command.php:53-61
* **safety**: B   value: medium   effort: S
* **now**: only the names of commands and suites are completed. Real bash with bash-completion 2.11: `run tests/<TAB>`, `run Acceptance <TAB>`, `run --env <TAB>`, `run -g <TAB>`, `--ext`, `init <TAB>`, `build te<TAB>` all give nothing. Test paths were completed in 5.4 with the package of stecman, says the published page ShellAutocomplete, so this is also a small regression. `-c other` is ignored when completing.
* **change**: one `match ($name)` that returns suggestions for arguments and options; the option `config` that was typed is respected. Paths come from `suggestPaths()`/`suggestDirectories()` of Symfony 8.2. Older versions pass no second argument to the closure, so they just don't complete paths; no version check is needed. About 40 lines. tried out: yes
* **evidence**: same bash session with the patch: `run tests/Ac` -> tests/Acceptance.suite.yml tests/Acceptance; `run Acceptance Fi` -> FirstCest.php; `--env f` -> firefox; `-g f` -> failed; `init A` -> Acceptance Api; `build te` -> tests. With console 7.4.27 the suites and test files still work. 0.07 s per TAB.
limits: groups are `failed` and those of the configuration; groups in attributes would need every test file to be loaded on TAB. Suites of included projects (`a::Acceptance`) aren't suggested either.
* **safe because**: only `_complete` calls the closures.

#### 7.3 Accept `MyCest:myTest` in `dry-run` and `gherkin:snippets`
* **kind**: bug
* **where**: Internal/Inspector.php:36-49, 126
* **safety**: A   value: medium   effort: S
* **now**: `codecept dry-run Acceptance FirstCest:tryToTest` -> "File or path not found: FirstCest:tryToTest"; `codecept dry-run tests/Acceptance/FirstCest.php:tryToTest` -> "Suite 'tests/Acceptance/FirstCest.php:tryToTest' could not be found". `run` accepts both, and `dry-run` itself prints the name in this form ("Test: ...:tryToTest"). Issue 6126 is open since 2021; 5.4 fails as well: "File or path FirstCest:tryToTest not found".
* **change**: make `Runner::splitFilter()` public, split the argument, give `new Options()->withFilter($filter)` to the SuiteManager. 6 lines. tried out: yes, also with `:one#1`
* **safe because**: these arguments were errors.

#### 7.4 Support `~8.4.0` and `8.4.*` in the PHP constraint that self-update checks
* **kind**: robustness
* **where**: Lib/SelfUpdate/GithubReleaseStrategy.php:34-45
* **safety**: A   value: medium   effort: S
* **now**: `satisfies()` knows `^`, comparisons and exact versions. Anything else counts as "doesn't fit", so the phar says "Version 6.0.0 is up to date". As soon as one release writes `~8.4.0 || ~8.5.0`, all phars in the field stop updating, silently, and can't be repaired from outside. 5.4 used composer/semver, which knows these. No release has used them so far (all 4.x and 5.x: `^` or `>= <`), so nobody is affected today; it has to be in the first 6.0 phar to help.
* **change**: two more arms in the `match`. tried out: yes, 13 combinations
* **evidence**: before: `findUpdates([6.1.0 needs '~8.4.0 || ~8.5.0'], '6.0.0', '8.4.1')` -> `[]`, same for `8.4.*`. After: both are found, `8.5.0` with `~8.4.0`, `9.0.0` with `~8.4` and `8.40.0` with `8.4.*` are still refused.
* **safe because**: it only recognizes more.

#### 7.5 Refuse `codecept clean` if the output directory contains the project
* **kind**: robustness
* **where**: Command/Clean.php:33
* **safety**: C   value: medium   effort: S
* **now**: with `paths: output: .` (or `..`), `clean` deletes the whole project, codeception.yml and sources included, and exits with 0. Reproduced in a throwaway project: `ls` was empty afterwards. By reading, 5.4 does the same (`doEmptyDir(Configuration::outputDir())`); UNVERIFIED by a run, which the sandbox didn't permit.
* **change**: throw before anything is deleted if `Files::unify(projectDir())` starts with `Files::unify($directory)`. tried out: yes. One sees "The output directory ... contains the project itself, nothing was deleted", exit 1. The check has to run for all directories before the first is emptied; in my patch it runs per directory.
* **safe because**: only this configuration is concerned, where the command can't have been of use.

#### 7.6 Let `config:validate` warn about modules that can't be created and settings that don't exist
* **kind**: soften-break
* **where**: Command/ConfigValidate.php:47
* **safety**: C   value: medium   effort: S
* **now**: it says "Configuration is valid" for a suite with a module that isn't installed or lacks a required option, and for `settings: {lint: true, fail-fast: true, shuffel: 1}`. `run` fails on the former and ignores the latter. 5.4 printed "Ok" for the modules, too. This matters for the update: 6.0 ignores `lint`, `disallow_test_output`, `be_strict_about_changes_to_global_state` and options of `run` below `settings`, and nothing tells the user.
* **change**: create the modules of each suite as `build` does and print a comment for each failure; compare the keys of `settings` with those in `$defaultConfig['settings']`, `$defaultSuiteSettings`, plus `silent` and `editor_url`. The exit code stays 0. 12 lines. tried out: yes
* **evidence**: "Warning: Codeception knows no settings named lint, fail-fast, shuffel", "Warning: suite A can't be run. Module Nope could not be found...", "Warning: suite B can't be run. PhpBrowser module is not configured!..."
* **safe because**: more lines, same exit code. An extension may read a setting of its own, hence a warning only. Constructors of modules run, which `build` does anyway.

#### 7.7 Register plain Symfony commands with `#[AsCommand]` in `extensions: commands:` (the finished idea)
* **kind**: feature
* **where**: Application.php:73-77
* **safety**: B   value: medium   effort: S
* **now**: a command of a Symfony application has to implement `CustomCommandInterface` just to repeat its name: "must implement the interface".
* **change**: of proposed.patch only this part is still open, the rest is in c40e401 already. Take the name from `getCommandName()` if the interface is implemented, else require the attribute and call `new $class()`. 3 lines. tried out: yes
verdict: do it. Tested with console 8.2.2 and 7.4.27: a class that extends Command, an alias from the attribute, an invokable class without a parent (`__invoke(SymfonyStyle $io, #[Argument] string $who, #[Option] bool $loud = false): int`, exit code 4 passed on), the old interface, and a class with both (the interface wins, as today).
limit: commands whose constructor needs services can't be created, as before.
* **safe because**: only classes that were an error are treated differently.

#### 7.8 Say which suites exist when one isn't found
* **kind**: dx
* **where**: Internal/Runner.php:238; the messages in runSuites() and runPath() are separate, as is Configuration.php:232
* **safety**: C   value: medium   effort: S
* **now**: "Suite 'Nope' could not be found".
* **change**: append ", known suites: Acceptance, Api, Unit". For a project that only has `include`, the names are `a::Acceptance`, or `-c a` for commands that work on one project: `g:cest Acceptance X` at the root of such a project gives no hint at all today. tried out: yes for suiteNamed() (generators, console, `run A,B`), not for the others: `run Nope` still prints the short message
* **safe because**: the beginning of the message stays.

#### 7.9 Add `--format=json|yaml` to `config:validate`
* **kind**: feature
* **where**: Command/ConfigValidate.php:45
* **safety**: B   value: low   effort: S
* **now**: the merged configuration, which is what one wants in a script, is printed in a format of its own (`key => value`) that nothing can parse, followed by other lines.
* **change**: `json_encode` or `Yaml::dump` and nothing else on stdout. The default stays, because 5.4's tests, and maybe scripts, look for `tests => tests`. tried out: yes, parsed by Python
* **safe because**: new option.

#### 7.10 Don't write a method twice in `generate:stepobject`
* **kind**: bug
* **where**: Command/GenerateStepObject.php:51
* **safety**: A   value: low   effort: S
* **now**: entering `login` twice writes `public function login()` twice, which is a fatal error as soon as the class is used. 5.4 does it, too (`php -l`: Cannot redeclare login()).
* **change**: `$actions[strtolower($action)] ??= $action;` tried out: yes

#### 7.11 Use the real name of the suite for generated paths and namespaces
* **kind**: bug
* **where**: Internal/Generator.php:70, Command/GenerateScenarios.php:37,62
* **safety**: A   value: low   effort: S
* **now**: 6.0 finds suites in any case, but these use the text that was typed: `g:scenarios acceptance` writes to `scenarios/acceptance` next to `scenarios/Acceptance`; `g:page ACCEPTANCE Lo` writes to `Page/ACCEPTANCE/Lo.php`.
* **change**: `ucfirst($config['name'])` and `$suite = $settings['name']`. tried out: yes
* **safe because**: same result if the name is typed as it is. On Linux, someone who types `acceptance` for the suite `Acceptance` gets the scenarios in the other directory; 5.4 knew no such spelling.

#### 7.12 Remove `[default: false]` from the help of `run`
* **kind**: dx
* **where**: Internal/Command.php:60, Internal/Options.php:68
* **safety**: C   value: low   effort: S
* **now**: `--html[=HTML]  Generate html with results (default: report.html) [default: false]`, for 11 options: two defaults in a line. 5.4 printed `[default: "report.html"]`.
* **change**: `null` as default, and `$input->hasParameterOption("--$type", true)` to see whether the option was given. `fail-fast` keeps `false`, as its short form can be combined (`-df`). tried out: yes, ReportsCest and RunCest pass
* **safe because**: the options behave the same; extensions get `null` instead of `false` for reports that weren't asked for, and 5.4 didn't pass them at all.
also: "Stop after nth failure" could say that `-f` alone means the first.

#### 7.13 Give the generated page objects and snapshots a promoted constructor property
* **kind**: dx
* **where**: Internal/Generator.php:75-83
* **safety**: C   value: low   effort: S
* **now**: `/** @var \X */ protected $acceptanceTester;` and a constructor that assigns it, 7 lines without a type.
* **change**: `public function __construct(protected \X $acceptanceTester) {}`. tried out: yes, a Cest gets the page object injected, PHPStan level 9 is clean
against it: 4 examples of GenerateCest and one assertion of 5.4 (`protected $dumbGuy;`) pin the old text. Only new files are concerned.

#### 7.14 Write types into the methods of `gherkin:snippets`
* **kind**: dx
* **where**: Internal/Inspector.php:98, 143
* **safety**: C   value: low   effort: S
* **now**: `public function iHaveApples($num1, $arg1)`: PHPStan reports missing types from level 6 on.
* **change**: `(string $num1, string $arg1): void`. All values are strings; docstrings are Stringable and converted. tried out: yes, a feature with numbers, quotes, a docstring and a table passes (not in the patch)
against it: 2 examples of InspectCest and 2 assertions of 5.4 (`iHavePyStringArgument($arg1)`) pin the old text.

#### 7.15 Show `list`, `help` and `self-update` although the configuration can't be loaded
* **kind**: dx
* **where**: Application.php:96
* **safety**: C   value: low   effort: S
* **now**: with a missing params file (`.env` on a fresh checkout), a typo in the YAML, or a custom command that is gone, even `codecept list` and `self-update` print only the error. 5.4 did so, too.
* **change**: print the error, go on with these commands, and keep exit code 1 so that nobody notices in scripts. tried out: a variant with exit code 0, which broke 6 examples of CommandsCest; the one with 1 is UNVERIFIED

#### 7.16 Tell about releases that need a newer PHP or are a new major version
* **kind**: dx
* **where**: Command/SelfUpdate.php:36-43
* **safety**: C   value: low   effort: S
* **now**: "Version 6.0.0 is up to date" even if 6.1 exists but needs PHP 8.5. Verified with `findUpdates()`; 5.4 had the same gap.
* **change**: if nothing fits, look at the releases without the PHP check and name the newest with its constraint. tried out: no

#### 7.17 Refuse actors and namespaces that aren't valid PHP names in `bootstrap` and `init`
* **kind**: robustness
* **where**: Template/Bootstrap.php:25, InitTemplate.php:58
* **safety**: C   value: low   effort: S
* **now**: `bootstrap --actor My-X` and `bootstrap -s '1 bad'` report success and write classes with syntax errors. `g:suite` checks the name.
* **change**: the check of GenerateSuite.php:35 before the first file is written. tried out: no
* **safe because**: these projects can't run.

#### 7.18 Correct the published docs of the commands
* **kind**: docs (published docs)
* **where**: Command/Run.php:48 and ConfigValidate.php:29 (`settings: lint: false`: the setting was removed in 6.0), Run.php:89 (the default of `--coverage-cobertura` is `cobertura.xml`), Init.php (no class comment: the section Init of the reference and `init --help` have no example), SelfUpdate.php:19 (`@author` with an e-mail address is printed by `--help`), Internal/Command.php:30 (`g:page` and `g:snapshot`: the argument `suite` may be the name of the class, 5.4 said "Either suite name or page object name"), and the page ShellAutocomplete on the website, which still requires stecman/symfony-console-completion
* **safety**: C   value: low   effort: S

#### 7.19 Mention that Symfony 8.2 takes `run Unit` for a command named `run:Unit`
* **kind**: docs
* **where**: CHANGELOG-6.x.md, or Customization.md on the website
* **safety**: A   value: low   effort: S
* **now**: symfony/console 8.2 resolves `a b` to `a:b` if such a command is registered. A project with a custom command `run:Unit` gets it for `codecept run Unit`, so the tests aren't run and the exit code is 0. Verified: 8.2.2 runs the custom command, 8.1.15 the suite. `codecept list` also hides `run:*` below `run`. 5.4 allows console 8.2, so it should be concerned as well (UNVERIFIED).
* **change**: a sentence. `codecept run -- Unit` avoids it (verified). The method that decides is private, so there's no clean way to switch it off. The pleasant side: `codecept generate cest Acceptance Login` works.

### Only with a break
- Exit with 1 in `config:validate` if a module can't be created.
- Print errors of the configuration and the generators on stderr. Now they are on stdout, mostly as in 5.4, but unknown suites in generators moved from stderr to stdout.

### Judged and not proposed
- Commands of their own for groups or modules: `-g` with `--list-tests` and `--version` cover it. An upgrade helper: the two warnings of `config:validate` are the cheap part of it.
- Issue 6345, `*.dist.yml` from generators: would change what everybody gets.

Files read completely: src/Codeception/Command/** (all), InitTemplate, CustomCommandInterface, Application, Template/*, Internal/{Command,Generator,ActorGenerator,Options,OptionMode,Inspector,Files,Filter}, Lib/SelfUpdate/GithubReleaseStrategy, SuiteManager, Test/Loader, app.php, codecept, phar/{build.sh,box.json,stub.php}, .github/workflows/phar.yml. In 5.4: Application, app.php, Command/*, Command/Shared/*, Template/*, InitTemplate, Lib/Generator/*, Lib/SelfUpdate/*, skimmed without comments.
Not completely: Internal/Runner.php (all but the head was read), Configuration.php (likewise), the last quarter of 5.4's Run.php.

Checked and fine:
- All commands by hand with normal use, missing and wrong arguments, existing files, without interaction, in an empty project, with included projects. Exit codes are 1 for errors, 0 otherwise.
- `init` for each template without interaction, and Unit and Acceptance with answers; `--path`, `--namespace ''`, `-s`. Generated projects run, or name the package to install.
- Generated files: strict types, PHPStan levels 6, 8 and 10 only complain about the value type of the array in `fetchData()` of snapshots; PSR-12 only about names like `_before`.
- `_completion --generate-hook --program codecept` of old shell profiles still works. A broken configuration gives no completions, but no garbage either.
- An existing phar build: --version, init, bootstrap, self-update (nothing newer), completion. A real update and the interactive console weren't tried.
- Start: 0.07 to 0.1 s for each command.

<a id="part-8"></a>

## 8. Code coverage and security

Drivers: `pcov` 1.0.12 is loaded for php 8.4 and 8.5, `xdebug` 3.5.3 is installed and was enabled per process, so both were really used. `src/Codeception` was tried with PHPUnit 13.5 (php-code-coverage 14.7) and 12.5 (12.5.10).
All prototypes are in `copies/coverage` (`git diff` shows them, 9 files). `tests/Cli/CoverageCest.php` passes there (20 tests) with all prototypes together on 13.5, and with ideas 1, 2, 4, 5, 7 and the one about excluded directories on 12.5. The only unit test that changes is `FilterTest@nothing`, because of idea 7.
Ideas refer to each other by their position in this list. Sample projects: `big` = the source of doctrine/orm (474 files, 60,782 lines) with 3 suites of 60 tests that use the entity manager; `web` = the same behind `php -S` and the released c3 2.9. The machine was busy, so times are CPU seconds where available, each the range of 3 runs unless noted.

#### 8.1 Cache the static analysis of covered files, also for the requests that c3 measures
* **kind**: perf
* **where**: src/Codeception/Coverage/Filter.php:23 (`setup()`, which both `PhpCodeCoverageFactory` and every released c3.php call), src/Codeception/Internal/Coverage.php:102 (`merge()`)
* **safety**: A   value: high   effort: S
* **now**: php-code-coverage parses each covered file with PHP-Parser. PHPUnit keeps the result in a directory for temporary files, Codeception (5.4 as well) never asks for it. Every run parses everything again, PHPUnit 12.5 once more per suite, and with c3 *every HTTP request* parses all files it has executed. This is much of what makes acceptance suites with coverage unbearably slow.
* **change**: tried out: yes, both PHPUnit versions
```php
public static function setup(CodeCoverage $coverage): self
{
    $user = Filesystem::currentUserId();                               // PHPUnit\Util\Filesystem, in all supported versions
    $directory = sys_get_temp_dir() . "/codeception-coverage-$user";   // what others can write must not be read
    $user !== false && Filesystem::createPrivateDirectory($directory, $user) && $coverage->cacheStaticAnalysis($directory);
    return new self($coverage);
}
```
(These two methods exist in the lowest supported versions, 12.5.49 and 13.5.3. On Windows PHPUnit only creates the directory, as the one for temporary files belongs to the user there.) In `Coverage::merge()` call `Filter::setup($this->total)` afterwards: the object that comes from c3 carries the cache directory of the user of the web server, which this side would create with the wrong owner.
* **evidence**:
- `web`, 10 page views in one test, wall time: PHPUnit 13.5 15.2 s -> 0.8-1.1 s, PHPUnit 12.5 11.1-13.8 s -> 0.7-1.7 s (2.6-5.9 s when the cache is empty). Without c3 0.5 s. Same Clover report, compared with diff.
- `big`, local: 13.5 4.9 -> 1.9 s, 12.5 5.5-6.7 -> 2.4-2.5 s. With `show_uncovered: true`: 12.5 6.6-7.7 -> 1.9-2.1 s, 13.5 4.9 -> 2.0-2.3 s. PHPUnit itself needs 1.8 s for the same tests with its cache, 3.7 s without.
- first run fills the cache: 474 files, 3.8 MB
* **safe because**: the key of an entry is the content of the file plus the version of the library, PHPUnit does the same by default. Only thing left behind is a directory in the one for temporary files (nothing removes old entries, as with PHPUnit).

#### 8.2 Tell Xdebug which files to measure
* **kind**: perf
* **where**: src/Codeception/Coverage/PhpCodeCoverageFactory.php:23-26, src/Codeception/Coverage/Filter.php:26
* **safety**: A   value: high (everybody who measures with Xdebug)   effort: M
* **now**: `XdebugDriver::__construct()` calls `xdebug_set_filter()` only if the filter has files, but the factory creates the driver first and adds the files afterwards. So Xdebug records every line of the framework, vendor and Codeception itself, which is thrown away. Same in 5.4.
* **change**: tried out: yes. Split `Filter::whiteList()` into a static `files(array $config): array` and the call that adds them, and give the driver a filter of its own that has its files from the start.
**It must be the union of all suites**: Xdebug decides when a file is *compiled* whether it's measured. With only the files of the current suite, a project whose suites cover different directories loses lines (reproduced: 75 % -> 66.66 %, `lib/two.php` of the second suite was compiled during the first one). The prototype takes the files of all `Configuration::suites()`, and no filter if the project has `include` or a suite has no files; environments with a `coverage` section have to be added.
* **evidence**: `big` with `include: [src/Tools/*]`, 60 tests, both sides with the cache of idea 1: line coverage 1.4-1.6 -> 0.6 s CPU; `path_coverage: true` 48-57 s and 606 MB -> 10-12 s and 392 MB. With `include: [src/*]` 5.4-7.6 -> 4.5-5.5 s. Reports are identical. PHPUnit 12.5: 1.5-2.2 -> 0.6-0.9 s. The project with two suites gives 75 % with the union.
* **safe because**: `CodeCoverage` keeps its exact filter, the one of the driver only limits what is recorded. PCOV is unaffected. `Coverage\Filter` is only used by c3, a new static method on it can't collide.

#### 8.3 Write each report on its own, and save failed tests even if one can't be written
* **kind**: bug
* **where**: src/Codeception/Internal/Runner.php:85-90 and 131, src/Codeception/Internal/Coverage.php:134-148
* **safety**: A   value: medium   effort: S
* **now**: `codecept run --xml=build/junit.xml` without a directory `build` runs all tests, then prints "Can't write the report", and the listeners of `result.print.after` aren't called: `_output/failed` isn't updated, so `run -g failed` runs the wrong tests. In 5.4 `failed` was written in this case. `--coverage-text=new/c.txt` and `--html=new/r.html` fail the same way, while all other coverage reports create their directory. If one coverage report fails, the ones after it (including `coverage.serialized`) are lost.
* **change**: tried out: yes
1. `Runner::absolute()`: `is_dir(dirname($path)) || @mkdir(dirname($path), 0o777, true);`, the same in `Coverage::report()`
2. catch the exception of `writeReports()` into `$problem ??= $e` before `RESULT_PRINT_AFTER` is dispatched; it is thrown at the end as today
3. in `Coverage::report()` remember the first exception and throw it after the loop
* **evidence**: failing test, `--xml=n/c.xml`: `_output` is empty with 6.0, contains `failed` with 5.4 and with the prototype. `--coverage-xml=/proc/x/c.xml --xml --coverage-html`: `coverage.serialized` and `failed` are missing with 6.0, there with the prototype; exit code 1 as before.
* **safe because**: only runs change that end with an error today.

#### 8.4 Say that files covered by the server don't exist here (`work_dir`)
* **kind**: dx
* **where**: src/Codeception/Internal/RemoteCoverage.php:153
* **safety**: C (a warning)   value: medium   effort: S
* **now**: the application runs in a container as `/app`, nobody has set `coverage: work_dir`: php-code-coverage silently drops files it can't find. The run is green and the numbers are wrong.
* **change**: tried out: yes, before `merge()`:
```php
$files = $coverage->getData(true)->coveredFiles();
if ($missing = array_filter($files, static fn(string $file) => !is_file($file))) {
    Notification::warning(count($missing) . ' of ' . count($files) . ' files that the server has covered do not exist here and are left out, such as ' . reset($missing) . '. Set `coverage: work_dir:` to the directory of the project on the server', '');
}
```
* **evidence**: server in a mount namespace at `/mnt/app`: without `work_dir` "Lines 100.00% (1/1)" and no hint, with it "75.00% (3/4)". The prototype prints the warning.
* **safe because**: exit code and reports stay the same.

#### 8.5 Warn when PCOV can't see the files that shall be covered
* **kind**: dx
* **where**: src/Codeception/Internal/Coverage.php:59 (`startSuite()`)
* **safety**: C (a warning)   value: medium   effort: S
* **now**: unless `pcov.directory` is set, PCOV only measures the first of `src`, `lib`, `app` that exists in the current directory. A project that covers `app/*` or `packages/*` and also has a directory `src` or `lib` gets 0 % without any explanation. Same in 5.4 and in PHPUnit. "No coverage" is what most questions in the issue tracker are about.
* **change**: tried out: yes
```php
$directory = realpath(ini_get('pcov.directory') ?: array_find(['src', 'lib', 'app', '.'], static fn(string $name) => is_dir($name))) . DIRECTORY_SEPARATOR;
$unseen = array_filter($this->current->filter()->files(), static fn(string $file) => !str_starts_with($file, $directory));
// if PCOV is the driver (loaded, pcov.enabled, no path_coverage) and $unseen: warn with the number, an example and `-d pcov.directory=<project>`
```
* **evidence**: project with `classes/` (covered) and `lib/`: "Lines: (0/0)", with `-d pcov.directory=.` 66.66 %. `ini_get()` returns '' for the automatic choice, `php --ri pcov` shows it. The warning appears for this project and for `-c other/dir`, not for the usual layout.
* **safe because**: these files are never measured, so the warning is always right. `ini_set()` can't change the setting, so telling is all that's possible.

#### 8.6 Cover console commands and `php -S` without c3 (`coverage: processes: true`)
* **kind**: feature
* **where**: src/Codeception/Internal/Coverage.php (`startSuite()`, `endSuite()`), a new file next to it, src/Codeception/Internal/RemoteCoverage.php:55
* **safety**: B   value: medium (high for those who gave up on c3)   effort: M
* **now**: code that tests run in another process (`bin/console`, module Cli, `exec`) can't be covered at all, and a web application needs c3.php included at its top. `tools/coverage.php` of this repository already shows a simpler way.
* **change**: tried out: yes, about 35 lines. For the time of the suite, `putenv()` adds a directory to `PHP_INI_SCAN_DIR` whose ini file sets `auto_prepend_file` and `pcov.directory`. The prepended file starts PCOV and writes what was executed at shutdown; at the end of the suite `CodeCoverage::append(RawCodeCoverageData::fromLineCoverage(...))` takes it over. With this setting c3 isn't asked.
* **evidence**: suite Unit with `shell_exec('php bin/app.php')` and suite Web with PhpBrowser and `RunProcess: php -S ... index.php`, no c3.php anywhere, nothing changed in the application: both files are covered, 75.00 % (3/4).
* **safe because**: only with the new setting. Limits to document: PCOV only in the prototype (Xdebug would need `XDEBUG_MODE` as well), only processes started during the suite, an `auto_prepend_file` of the project is replaced, killed processes are lost. Collecting after each test instead of each suite would also name the test in the reports.

#### 8.7 Cover the project without vendor and tests when `include` is missing
* **kind**: soften-break
* **where**: src/Codeception/Coverage/Filter.php:28, src/Codeception/Internal/Coverage.php:60
* **safety**: A   value: medium   effort: S
* **now**: `coverage: {enabled: true}`, the first example of the guide ("That's ok for now"), and a config that has only `exclude` worked in 5.4 (the latter meant "everything else"). In 6.0 the run ends with "Code coverage needs to know what to cover" and exit code 1 as soon as `--coverage` is given.
* **change**: tried out: yes. In `whiteList()`: `if (!$coverage['include']) { $coverage['include'] = ['*']; $coverage['exclude'] = $coverage['exclude'] ?: ['vendor', codecept_relative_path(Configuration::testsDir())]; }`. The error stays for patterns that match nothing, but should say that: "`coverage: include:` doesn't match any PHP file: srcs/*" (today it says to set `include`, although it is set; paths starting with `/` are taken relative to the project, which the message would reveal, too).
* **evidence**: `exclude: [src/two.php, tests/*]` and no `include`: 5.4 prints 66.66 %, 6.0 exits with 1, the prototype prints 66.66 %. Without both: 5.4 with PCOV 66.66 %, with Xdebug 4.94 % of 407 files, as it covers vendor and Codeception as well; prototype 66.66 %.
* **safe because**: it replaces an error by a result. c3 with an empty `include` leaves out vendor from then on. Contradicts the line "Coverage needs `include`" of the changelog on purpose.

#### 8.8 Say when nothing was measured, and what is left out
* **kind**: dx
* **where**: src/Codeception/Internal/Coverage.php:112 (`print()`)
* **safety**: C (one more line)   value: medium   effort: S
* **now**: `run --coverage --coverage-html` in a project without `coverage: enabled: true` prints "HTML report generated" and writes an empty report, no word why. And if it's enabled, files that no test has loaded don't count unless `show_uncovered: true` is set, for all formats and percentages, not just for the text as the guide says: `big` reports 26.79 % (2460/9181) instead of 13.74 % (2460/17898), measured with PHPUnit 12.5.
* **change**: tried out: yes. "No code coverage: none of the suites has `coverage: enabled: true`" and "357 files that no test has loaded are left out, `coverage: show_uncovered: true` adds them" (`array_diff($total->filter()->files(), $total->getData(true)->coveredFiles())`).
* **evidence**: output of the prototype for the three cases
* **safe because**: text for people after the report; the reports don't change.

#### 8.9 Let a run fail when too little is covered (`coverage: minimum: 80`)
* **kind**: feature
* **where**: src/Codeception/Internal/Coverage.php:123 (`report()`)
* **safety**: B   value: medium   effort: S
* **now**: needs another tool that parses the Clover file. Asked for in issue #4078 "Fail on low coverage"; PHPUnit doesn't have it either.
* **change**: tried out: yes, after all reports have been written:
```php
$lines = $coverage->getReport()->percentageOfExecutedLines()->asFloat();
$lines < ($this->settings['minimum'] ?? 0) && throw new ConfigurationException(sprintf(...));
```
* **evidence**: "Only 66.67% of the lines are covered, `coverage: minimum:` is 80%", exit code 1, all reports there
* **safe because**: only with the new setting. Doesn't make sense with `--shard` or a single test, but there it can be turned off with `-o "coverage: minimum: 0"`.

#### 8.10 Document how to merge the coverage of shards
* **kind**: docs (published docs)
* **where**: src/Codeception/Command/Run.php:83 and 99, guides ParallelExecution.md:46 and Codecoverage.md
* **safety**: A   value: medium   effort: S
* **now**: the guide says that robo-paracept merges coverage; it doesn't, there is nothing about coverage in its source. Users ask for it (#6217, #5302).
* **change**: `codecept run --shard 1/3 --coverage=1.cov` on each machine, then `phpcov merge --html coverage <directory>`. The suffix has to be `.cov`, the default name `coverage.serialized` isn't found. No command of our own is needed.
* **evidence**: tried with 3 shards and phpcov 13.3.1: merged Clover and text report. Same files named `.serialized`: "No ... *.cov files found".
* **safe because**: text only.

#### 8.11 Pass on the size of tests
* **kind**: bug
* **where**: src/Codeception/Test/Test.php:61
* **safety**: A   value: low   effort: S
* **now**: `#[Small]`, `#[Medium]`, `#[Large]` are read as groups, but `CodeCoverage::start()` doesn't get the size. The HTML report shows each line as covered by large tests, its filter by size (PHPUnit 13.5) can't be used, and `strict_covers_annotation`, which has an effect only since 6.0, checks medium and large tests, which PHPUnit exempts.
* **change**: tried out: yes. Second argument of `start()`: `array_find(['large', 'medium', 'small'], fn(string $size) => in_array($size, $this->getMetadata()->getGroups(), true)) ?? 'unknown'` as a `TestSize`, an enumeration in 14 and a class with factory methods in 12.5, like `TestStatus` below it.
* **evidence**: `size="small"` instead of `unknown` in the PHPUnit report; the filter in the HTML report is enabled. The exemption was only read in the source (`applyCoversAndUsesFilter()`).
* **safe because**: additional information; a strict check that fails today for a large test passes.

#### 8.12 Write the build information into the PHPUnit report
* **kind**: bug
* **where**: src/Codeception/Internal/Coverage.php:142
* **safety**: A   value: low   effort: S
* **now**: with PHPUnit 13 `renderXml($path, true, null, null, $version)` leaves out the element `<build>` with the versions of PHP, PHPUnit and the driver, as php-code-coverage skips it unless all of them are given. PHPUnit 12.5 writes it.
* **change**: `new Runtime(), new \DateTimeImmutable(), $version, Version::id(), ...` plus name and version from `$coverage->driverInformation()`, like `PHPUnit\Runner\CodeCoverage` does. Tried out: no
* **evidence**: index.xml of PHPUnit 13 has `<build ... branchCoverage="false">`, ours starts with `<project>`; `Report/Xml/Facade.php::setBuildInformation()` returns early
* **safe because**: it's what 12.5 writes.

#### 8.13 Offer the reports OpenClover and JSONL
* **kind**: feature
* **where**: src/Codeception/Internal/Options.php:16, src/Codeception/Command/Run.php:134, src/Codeception/Internal/Coverage.php:138
* **safety**: B   value: low   effort: S
* **now**: `--coverage-openclover` and `--coverage-jsonl` of PHPUnit have no counterpart. JSONL has one line per file with the uncovered ranges, which scripts and coding assistants read easily.
* **change**: two entries in each of the three places. Tried out: yes with 13.5; `OpenClover` exists in 12.5, too, JSONL needs PHPUnit 13.
* **evidence**: `{"file":"one.php","executable":3,"executed":2,"uncovered":["7"],...}`
* **safe because**: new options.

#### 8.14 Refuse to clean an output directory that contains the tests
* **kind**: robustness
* **where**: src/Codeception/Command/Clean.php:31
* **safety**: A   value: low (rare, but it deletes everything)   effort: S
* **now**: `paths: output: .` or `output: tests` and `codecept clean` deletes the project or all tests without asking. 5.4 does it as well.
* **change**: tried out: yes. `str_starts_with(Files::unify(Configuration::testsDir()), Files::unify(Configuration::outputDir())) && throw new ConfigurationException('Nothing was deleted: `paths: output:` contains the tests, ...')`
* **evidence**: sample project with `output: .` was empty afterwards, both versions; with the guard nothing is deleted, and `tests/_output` is cleaned as usual
* **safe because**: nobody wants the other result.

#### 8.15 Don't look into excluded directories
* **kind**: perf
* **where**: src/Codeception/Coverage/Filter.php:61
* **safety**: A   value: low   effort: S
* **now**: `include: ['*']` with `exclude: [vendor/*, node_modules/*]` walks through all of them, for each suite and, with c3, for each request.
* **change**: tried out: yes. `RecursiveCallbackFilterIterator` that doesn't enter a directory matching a pattern of `exclude`. Files below it match as well, since the patterns end with `(?:/.*)?$`.
* **evidence**: Laravel skeleton (9,314 files) 30-38 -> 1.4 ms, this repository 16-20 -> 5.4 ms, same list of files (md5). Unit tests of the filter pass.
* **safe because**: same result. Makes idea 7 free of charge.

#### 8.16 Explain what to do when there is no driver, no c3 or wrong limits
* **kind**: dx
* **where**: src/Codeception/Internal/Coverage.php:59, 158 and src/Codeception/Internal/RemoteCoverage.php:149
* **safety**: C   value: low   effort: S
now, and change (not tried out):
- "[SebastianBergmann\CodeCoverage\NoSupportedDriverAvailableException] No code coverage driver available that supports line coverage": add "Install the extension pcov or xdebug", for path coverage "xdebug". (Xdebug without mode `coverage` already has a good message.)
- suites with PhpBrowser or WebDriver whose application has no c3 fail after all tests with "Is c3.php included by the application?": add "or set `coverage: enabled: false` in the suite" (issue #4093)
- `low_limit: 80` with the default `high_limit` of 70 ends a complete run with "$lowUpperBound must not be larger than $highLowerBound" and no report, `35.5` with a TypeError: `$low = (int) ...; Thresholds::from($low, max($low, (int) ...))`
* **evidence**: all four messages reproduced
* **safe because**: wording, and reports instead of an exception.

#### 8.17 Correct options and examples in the reference of commands
* **kind**: docs (published docs)
* **where**: src/Codeception/Command/Run.php:48, 86, 89; src/Codeception/Command/ConfigValidate.php:29
* **safety**: A   value: low   effort: S
* **now**: `-o "settings: lint: false"`: "disable linting" in both, but `lint` was removed in 6.0. `--coverage-cobertura` names the default "coverage-cobertura", it is `cobertura.xml`. `--coverage-xml` doesn't say that it is Clover, which PHPUnit users mix up with `--coverage-phpunit`.
* **change**: another example such as `settings: colors: false`; "cobertura.xml"; "Clover XML"
* **evidence**: `Options::REPORTS`, changelog
* **safe because**: text only.

#### 8.18 Test with Xdebug, and suites that cover different files
* **kind**: tests
* **where**: tests/Cli/CoverageCest.php:215, .github/workflows/build.yml:84
* **safety**: A   value: low   effort: S
* **now**: the workflow only installs PCOV, so nothing runs with Xdebug, and `path_coverage: true` is only tested to fail.
* **change**: one job with `coverage: xdebug` that runs `CoverageCest`, and a test with two suites of different `include`, each loading the files of both. That is the case which breaks if idea 2 is done naively.
* **evidence**: see idea 2
* **safe because**: tests only.

### For a release of c3 (other repository, no change here)
- `Selector` gets an empty filter there as well, so Xdebug on the server measures vendor. `Filter::whiteList()` could call `xdebug_set_filter()` itself for the released versions, but opcache shares compiled files between requests of different suites, which may lose lines as in idea 2 (UNVERIFIED).
- Notes on security for servers that are reachable from the internet: ask the maintainer, who has them.
- Released c3 waits for `block_report` in an endless loop after a request that died; its main branch has a limit.

### Only with a break
- Count files that no test has loaded by default, like PHPUnit does: all percentages would drop.
- `strict_covers_annotation` as "risky" instead of an error.

Dropped: `branch_coverage` without paths (14.x): same time and memory, measured 11 s and 400 MB for both. A command for merging: phpcov does it.

Files read completely: Internal/Coverage.php, Internal/RemoteCoverage.php, Coverage/Filter.php, Coverage/PhpCodeCoverageFactory.php, Coverage/Subscriber/LocalServer.php, Test/Test.php, Test/TestCaseWrapper.php, Internal/TestRunner.php, Internal/Options.php, c3.php (main and the differences to 2.9), c3/Installer.php, tests/Cli/CoverageCest.php, tools/coverage.php, app.php; of 5.4 all of Coverage/ and Test/Test.php; guide Codecoverage.md; php-code-coverage 14.7: CodeCoverage, Report/Facade, Summary, Thresholds, Serialization/Serializer, Driver/Selector, PcovDriver, PathPrefixBuilder, StaticAnalysis/Registry, CachingSourceAnalyser, both ChangeLogs; PHPUnit's Runner/CodeCoverage. For security: Command/SelfUpdate, Lib/SelfUpdate, Subscriber/ErrorHandler, Internal/Files, Util/FileSystem, FileSystemTrait, Lib/ParamsLoader, Internal/Config/Params, Internal/ActorGenerator, Internal/PhpUnit, Command/Clean, HtmlReporter, JUnitReport, Snapshot, ReplHistory, ext/Recorder, RunProcess, RunBefore, RunFailed, Logger. Internal/Runner, SuiteManager, Configuration, InitTemplate, Command/Run and ConfigValidate in large parts. The other files of src/ and ext/ were only searched for the calls listed below, not read.

Checked and fine:
- self-update: HTTPS with certificate check, SHA-256 before anything is replaced, written next to the archive and renamed; the checksum comes from the same release, so it protects against damage, not against a taken over release
- unserialize: once, of the file in `c3tmp`, limited to classes of `SebastianBergmann\`; none of their destructors does harm. The data of the HTTP response isn't used, there is a test for it
- archives of a remote server: entries with `../`, absolute paths and links stay in the target directory (tried with PharData)
- XML params: no external entities (`Dom\XMLDocument` without LIBXML_NOENT). `eval` of `error_level` only gets constants `E_*` and operators
- HTML of HtmlReporter, Recorder, `Step::getHtml()` and `Scenario::getHtml()` is escaped
- shell commands: only from the configuration, process ids and constant package names. Temporary files: `tmpfile()`, or names inside the project
- passwords in `c3_url` are masked in messages. `config:validate` prints passwords of modules in plain text, as in 5.4 and as it is meant for debugging
- coverage starts after `_before` of modules, as in 5.4; the text report and all formats share one analysis; suites with `enabled: false`, included projects, cookies for other hosts and sessions are tested
- Issues were judged by title and state only, their text wasn't accessible from here.

<a id="part-9"></a>

## 9. Performance

Measured with PHP 8.4, PHPUnit 13.5, 4 shared cores. "CPU" is the minimum of user+system time of 3 to 15 alternating runs, "instructions" come from cachegrind (the same in each run). Samples: U = 5000 unit tests in 500 classes, C = 5500 Cest tests in 500 classes with 6 or 7 steps, G = 2500 scenarios in 500 features with 60 step definitions.
All of the changes A below were applied together in a copy. With them, 13 of the Cli Cests (368 tests, one skipped) and the unit tests in `tests/Unit/{Test,Lib,Reporter,Subscriber}` (261 tests, two skipped) pass. Small samples also ran on PHPUnit 12.5.49.

Where 6.0 stands (CPU seconds):

| | 5.4 | 6.0 | PHPUnit itself |
|---|---|---|---|
| U | 4.6, 144 MB | 1.8 to 2.5, 68 MB | 2.4, 64 MB |
| C | 2.1, 58 MB | 2.1, 54 MB | |
| G | 1.6, 76 MB | 1.1, 46 MB | |
| U with `-g failed`, 5000 lines | 12.0 | 1.8 | |
| 100 suites | 0.74 | 0.37 | |
| 1 test | 0.13 | 0.11 (0.05 of it is PHP itself) | 0.17 |

#### 9.1 Let go of unit tests that have passed, as PHPUnit does, so that their fixtures don't fill the memory
* **kind**: perf (memory)
* **where**: src/Codeception/SuiteManager.php:208-238 (runTests), :140 (setServices); src/Codeception/Test/TestCaseWrapper.php:20
* **safety**: A   value: high   effort: M
* **now**: every test case stays in the suite until it ends, with all that `_before()`/`setUp()` has put into its properties. 500 tests with 1 MB of fixtures each need 528 MB, so `memory_limit` (1024M by default) ends big integration suites. The same tests need 26 MB in PHPUnit.
* **change**: tried out: yes. After listeners and reports are done with a test that succeeded, the wrapper replaces its test case with a lazy object of PHP 8.4, which is only constructed if somebody still asks for it, and the metadata gets a fresh `Di`. Actor, scenario and test refer to each other, so the garbage collector has to run when memory has doubled:

    // TestCaseWrapper, whose $testCase is no longer readonly
    public function release(): void
    {
        $arguments = [$this->testCase->name(), $this->testCase->dataName(), $this->testCase->providedData(), $this->metadata];
        $this->testCase = new \ReflectionClass($this->testCase)->newLazyGhost(static function (TestCase $case) use ($arguments): void {
            [$name, $dataName, $data, $metadata] = $arguments;
            $case->__construct($name);
            $data && $case->setData($dataName, $data);
            $case instanceof Unit && $case->setMetadata($metadata);
        });
    }
    // SuiteManager::runTests(), at the end of the loop
    if ($test instanceof TestCaseWrapper && $outcome->status === Status::Success) {
        $test->release();
        $test->getMetadata()->setServices($this->services());
    }
    if (memory_get_usage() > 2 * $memory) {
        gc_collect_cycles();
        $memory = memory_get_usage();
    }

* **evidence**: 500 data sets with 1 MB each: 528 MB before, 26 MB after; 500 methods: 530 and 30 MB; 5.4: 534 MB. CPU of U is unchanged (-2 %).
* **safe because**: tests that didn't succeed are kept, as they're printed at the end. `$suite->getTests()` still returns the same wrappers after the suite. Compared before/after with a listener of `suite.after` that reads signature, name, report fields, index, data and `getTestCase()`: same output. A shutdown function that a test registered still sees its `$this->file`, since the old object itself isn't touched. `#[Depends]` works. Notable: destructors of fixtures run between the tests instead of after the suite, and a listener that keeps state in the test case itself (not in the wrapper) and reads it after the suite wouldn't find it; none is known.
Steps of Cests are kept as well (0.85 kB each), left alone because reporters may print them at the end.

#### 9.2 Let a setting keep the analysis of source files for code coverage, as PHPUnit does
* **kind**: perf
* **where**: src/Codeception/Coverage/PhpCodeCoverageFactory.php:21-28 (create)
* **safety**: B   value: high   effort: S
* **now**: with `--coverage`, php-code-coverage parses each covered file in each run. That's more than half of the time of a run with quick tests. PHPUnit has a cache for it (`cacheDirectory`, `--cache-directory`), Codeception never turned it on, nor did 5.4.
* **change**: tried out: yes. One line and a new setting: `isset($config['coverage']['cache']) && $coverage->cacheStaticAnalysis(codecept_absolute_path($config['coverage']['cache']));`, in codeception.yml `coverage: cache: tests/_output/coverage-cache`. It could be the default later.
* **evidence**: 1000 unit tests that cover 100 files of 166 lines: CPU 1.71 before, 0.82 s with a filled cache (-52 %), 1.76 s in the run that fills it. Three such suites: 2.88 before, 2.01 s after. About 9 ms per file, so 1000 files save 9 s. Entries are found by the content of a file, not by its date; the Clover report is the same with and without the cache (compared without timestamps). `cacheStaticAnalysis()` exists in php-code-coverage 12.5 and 14.
* **safe because**: only used if set. Old entries aren't removed, `codecept clean` removes them if the directory is below `_output`.

#### 9.3 Don't load the 230 classes of PHPUnit's events at the start
* **kind**: perf (start-up)
* **where**: src/Codeception/Internal/PhpUnit.php:25-36
* **safety**: A   value: medium   effort: S
* **now**: `Facade::instance()` builds PHPUnit's dispatcher, which loads the class and subscriber of each event, only for `silence()` to replace the emitter right away. `DeprecationCollector::collector()` would load them later.
* **change**: tried out: yes

    $instance = $facade->getStaticPropertyValue('instance') ?? $facade->newInstanceWithoutConstructor();
    $facade->getProperty('emitter')->setValue($instance, $emitter);
    $facade->setStaticPropertyValue('instance', $instance);
    new \ReflectionProperty(DeprecationCollector::class, 'collector')->setValue(null, new \ReflectionClass(Collector::class)->newInstanceWithoutConstructor());

* **evidence**: run with one test: 508 files loaded before, about 275 after; 422.7 before, 388.6 million instructions after; CPU 0.112 before, 0.102 s after (-8 to -9 %, about -15 % without PHP's own start).
* **safe because**: nothing is dispatched through PHPUnit's events in Codeception. Its dispatcher is still created on demand if somebody registers a subscriber. `expectUserDeprecationMessage()` passes and fails as before, on 12.5.49 and 13.5.

#### 9.4 Try each step of Gherkin only once per text, not once per scenario
* **kind**: perf
* **where**: src/Codeception/Test/Gherkin.php:21, 117-134 (match)
* **safety**: A   value: medium   effort: S
* **now**: every step of every scenario is compared with all definitions, though most scenarios share their steps. The matches are kept per test.
* **change**: tried out: yes. Replace the property `$matches` with `static $steps = [], $known = []` in `match()`: reset both if `$steps !== $this->steps`, keep the matches by text, and add the `PyStringNode`s after the lookup.
* **evidence**: G with this and the changes above: CPU -11 to -26 % depending on the load, memory 46 before, 36 MB after; a tenth of G: 805 before, 720 million instructions after for this change alone. GherkinTest and GherkinCest pass. The gain grows with the number of definitions; browser tests hardly notice.
* **safe because**: a match depends only on the definitions and the text; other contexts empty the cache.

#### 9.5 Read names of classes and `wantTo()` with less tokenizing
* **kind**: perf
* **where**: src/Codeception/Lib/Parser.php:40-47 (findFeature), :129-147 (getClassesFromFile)
* **safety**: A   value: low   effort: S
* **now**: getClassesFromFile() filters all tokens through a closure and then calls `is()` on each. findFeature() tokenizes each Cest method that contains `wantTo` to remove comments, although most have none.
* **change**: tried out: yes. Compare `$token->id` with T_NAMESPACE and T_CLASS and only then look for the next token that isn't ignorable; tokenize in findFeature() only if `preg_match('~#|//|/\*~', $code)`.
* **evidence**: instructions without start-up: getClassesFromFile -4.1 % in C and -2.5 % in U, findFeature -9.4 % in C (where each method has a `wantTo`).
* **safe because**: same tokens, same result; ParserTest and LoaderTest pass.

#### 9.6 Leave `Scenario::locate()` as soon as the step was called in the file of the test
* **kind**: perf
* **where**: src/Codeception/Scenario.php:51-72
* **safety**: A   value: low   effort: S
* **now**: each step creates a ReflectionMethod of the test to compare file names, even if the caller is the file of the test.
* **change**: tried out: yes. After `setLocation()`: `if (($caller['file'] ?? null) === $test) { return; }`, and determine `$previous` after it.
* **evidence**: -2.3 % instructions in C; 2000 tests with 51 steps: CPU 1.48 before, 1.39 s after.
* **safe because**: that case never got a meta step before either; StepsCest and ScenarioTest pass.

#### 9.7 Look for `#[BeforeClass]` and `#[AfterClass]` without a closure per method
* **kind**: perf
* **where**: src/Codeception/Internal/ClassFixtures.php:66-70
* **safety**: A   value: low   effort: S
* **now**: 10 % of U is spent on calling a closure for each of the more than 300 methods of a test case, twice per class.
* **change**: tried out: yes. A `foreach` that checks `$reflection->class !== Assert::class && $reflection->class !== TestCase::class` first.
* **evidence**: -3.5 % instructions in U.
* **safe because**: same condition, other order.

#### 9.8 Look for the exact name first when a group file lists many tests of one file
* **kind**: perf
* **where**: src/Codeception/Lib/GroupManager.php:120
* **safety**: A   value: low   effort: S
* **now**: each test is compared with each line of its file, so the time grows with the square.
* **change**: tried out: yes. `in_array($name, $patterns, true) || array_any($patterns, $matches)`
* **evidence**: `-g failed` with 5000 data sets of one method: CPU 4.46 before, 1.80 s after. Below 1000 lines per file it doesn't matter.
* **safe because**: the exact name matched before as well.

#### 9.9 Check whether a suite exists without listing all suites
* **kind**: perf
* **where**: src/Codeception/Configuration.php:232 (suiteSettings)
* **safety**: A   value: low   effort: S
* **now**: each call reads the directory of the tests twice with `glob()`. `codecept run path/to/Test.php` calls it for each suite.
* **change**: tried out: yes. `array_key_exists($suite, self::config()['suites']) || (self::$hasTests && (is_file("$file.yml") || is_file("$file.dist.yml"))) || throw ...`
* **evidence**: project of 100 suites, together with the changes above: all suites 0.319 before, 0.280 s after; one file 0.150 before, 0.123 s after. In 5.4 one file took 0.139 s, so this makes up for a step back. With 5 suites it's not measurable.
* **safe because**: same rule as `suites()`. On file systems that ignore the case, a name in the wrong case is accepted instead of an error.

#### 9.10 Add `codecept run --parallel N`, made of `--shard` and a merge of the reports
* **kind**: feature
* **where**: src/Codeception/Command/Run.php, a new src/Codeception/Internal/Parallel.php
* **safety**: B   value: high   effort: L (the prototype has 119 lines)
* **now**: users start shards themselves, or need robo-paracept (about 1900 lines), Robo, group files and three commands.
* **change**: tried out: yes, as a prototype. The parent starts N processes with `proc_open()`, each with `--shard i/N`, `--xml`, an output directory of its own (`paths: output: _output/parallel-i`, which gets a copy of `failed`) and `TEST_TOKEN=i` in the environment. ParaTest uses the same variable, documented as "guaranteed to have a value that is different from every other currently running test", so params can name a database for each process: `dbname=test_%TEST_TOKEN%`. The parent prints the results as they come, then the failures of each process, merges `failed`, the JUnit files by suite and the coverage (with `Merger` and `Facade::fromSerializedData()` of php-code-coverage 14), and adds up the numbers. `--shard 2/3 --parallel 4` becomes shards 5 to 8 of 12, so it can be combined with several machines.
* **evidence**: 1000 tests that wait 10 ms: 10.9 s, with 4 processes 3.0 s, with 8 processes 1.9 s. 1000 tests that compute for 13 ms: 13.1 s, with 2 processes 8.0 s, with 4 processes 5.2 s. U: 2.0 before, 1.5 s with 4, as each process loads all tests. The merged report has the same counts as the one of a single run (1100 of 1100 test cases), a failure or a process that dies ends with 1, `-g failed --parallel 2` works, the Clover report of 4 processes is the same as the one of a single run, and SIGTERM ends all processes. For comparison: ParaTest keeps its processes alive and hands them one file after the other, then merges their result, JUnit and coverage files; Pest offers `--parallel` and `--processes=10` with one process per CPU core by default.
* **safe because**: nothing happens without the option. Several processes can already build the actor at the same time, as it's written to a temporary file and renamed.
Open: the HTML report, coverage with PHPUnit 12.5 (which has no `Merger`, there `CodeCoverage::merge()` would do), numbering of failures, details of a process that dies (only its exit code is printed), a summary after an interruption, Windows (`stream_select()` doesn't work on pipes of processes there), extensions such as RunProcess that open the same port in each process, a better split by time than by count, `auto` as number. If it's too much for 6.0: setting `TEST_TOKEN` and merging reports could come first.

#### 9.11 Tell users about opcache's file cache
* **kind**: docs
* **where**: documentation (chapter on parallel execution or CI)
* **safety**: B   value: medium   effort: S
* **now**: PHP compiles about 300 files on each start. PHP doesn't use opcache for the command line by default, and it can't be turned on at run time.
* **change**: recommend `php -d opcache.enable_cli=1 -d opcache.file_cache=/path/to/a/private/directory vendor/bin/codecept run`. tried out: yes
* **evidence**: one test: 0.102 before, 0.071 s after, 0.062 s with `opcache.file_cache_only=1`. U: -17 %. Without the file cache it's slower for one test (0.166 s). The JIT couldn't be measured, as an extension here disables it.
* **safe because**: it's only documentation. The directory must not be writable by others, since PHP runs the code in it.

### Considered and not worth it
Caching parsed features or tests on disk; delaying PHPUnit's configuration with a lazy object (an estimated 5 ms, not tried, and only without unit tests); reusing the configuration of the main project after the included ones (one more scan of the directories, about 45 ms for 40000 files); own formatting of the console output (25 microseconds per test).

Memory that grows from suite to suite (about 6 kB per unit test): a fourth of it is what PHPUnit remembers about classes and passed tests, nearly all of the rest seems to be the compiled code of the tests (UNVERIFIED), and Codeception's own part is 0.1 kB.

Files read completely:
`Internal/`: ActorGenerator, Attributes, ClassFixtures, Command, Config/*, Coverage, Extensions, Files, Filter, ModuleHooks, OptionMode, Options, Outcome, PhpUnit, RemoteCoverage, Report/*, Runner, Shell, Status, Terminated, TestOrder, TestRunner; Actor, Application, Configuration, Extension, ResultAggregator, Scenario, Step, Step/{Comment,ConditionalAssertion,GeneratedStep,Meta,Retry,TryTo}, Suite, SuiteManager, Command/Run, Event/*, Lib/{Di,GroupManager,ModuleContainer,Notification,ParamsLoader,Parser}, Lib/Console/{Colorizer,DiffFactory,Output}, PHPUnit/TestCase, Reporter/*, Subscriber/*, Test/{Cept,Cest,DataProvider,Descriptor,Gherkin,Loader,Metadata,ScenarioTest,Test,TestCaseWrapper,Unit}, Test/Loader/{Cept,Cest,Gherkin,Unit}, Util/{Annotation,Autoload,ReflectionHelper,Template}, functions.php, ext/{DotReporter,Logger,RunFailed,SimpleReporter}. The rest of src and ext was not read, only the part of it that runs was profiled.

Checked and fine:
Group files (5 times as fast as 5.4), shards, shuffle, dependencies on 1000 data sets, XML and HTML reports (0 to 15 % of the time of tests that do nothing), long diffs (as fast as PHPUnit), 5000 failures, 50 included projects, 40 environments, a repository of 40000 files, garbage collection (3 to 5 %), writes to the console (one per test).

<a id="part-10"></a>

## 10. Features of PHPUnit, Symfony, PHP and other test tools

Everything marked "tried out: yes" is a commit in `copies/features` (branch as copied, 12 commits after c40e401, `git show <hash>`); all together as a patch: `part10-features.patch`.
They are prototypes: they work, but have no tests of their own, and wording and names are open.
With the commits up to `completion` applied, `tests/Unit` (544 tests) and the Cests RunCest, ResultsCest, FormatsCest, TestFormatsCest, SelectionCest (199 tests) still pass on PHP 8.4 with PHPUnit 13.5. The sample project was also run with PHPUnit 12.5 (Unit suite; same results for the features below). Not run: the other Cests, the ecosystem.

One limit for all new options of `run`: a class of a project that extends `Codeception\Command\Run` and adds an option of the same name gets a LogicException from Symfony. Nobody in the cloned repositories extends `Run` (grep), but that is the one way in which a new option can collide.

### Main list, best first

#### 10.1 Name the test that ended the process, and report what is known by then
* **kind**: robustness | dx
* **where**: src/Codeception/Command/Run.php:172 (shutdown function), src/Codeception/Internal/Runner.php, src/Codeception/Internal/TestRunner.php:37
* **safety**: C   value: high   effort: S
* **now**: when a test (or the application in a functional test) calls `exit`, runs out of memory or hits a fatal error, the run prints "COMMAND DID NOT FINISH PROPERLY." and nothing else. In CI nobody sees which test it was, the failures before it are lost, and neither report.xml nor `_output/failed` are written. Issue #6840 (12 comments) is about exactly this. 5.4 is the same.
* **change**: remember the running test in a static property of TestRunner; the shutdown function adds an error for it, prints the result and writes the reports. Tried out: yes (4c32ba6b8, 30 lines).
**Needed in addition**: compare `getmypid()` with the pid at the start. A test that forks and whose child calls `exit` would otherwise print a wrong report from the child (tried: it does; today only the line "COMMAND DID NOT FINISH PROPERLY." appears).
* **evidence**: suite of 5 tests, the second fails, the third calls `exit(0)`. Before: `COMMAND DID NOT FINISH PROPERLY.`, exit 125, no report. After: the failure of the second test, "DieTest: Exit [Error] The process ended while this test was running, it has probably called `exit`", report.xml with 3 test cases, `failed` with both, exit 125. Also works after "Allowed memory size exhausted" on 8.4 and 8.5. PHPUnit 13.5 does the same ("Premature end of PHP process", ChangeLog-13.5).
* **safe because**: only concerns runs that are broken today; the exit code stays 125. One sees more output, and CI gets a report.xml where there was none.

#### 10.2 Attempt failing tests again: `run --retry 3` and `#[Retry(3)]`
* **kind**: feature
* **where**: src/Codeception/SuiteManager.php:222 (runTests), Internal/Options.php, Command/Run.php, Test/TestCaseWrapper.php, ResultAggregator.php
* **safety**: B   value: high   effort: M
* **now**: only single steps can be retried (`$I->retryClick`). People asked for retries of tests in #3514 (7 reactions, 17 comments). Playwright (`--retries`), Pest (`flaky()`), ParaTest and PHPUnit 13.3 (`--retry`, `#[Retry]`) have it. `#[Retry]` in a unit test or Cest is silently ignored today.
* **change**: a loop around `$runner->run()` that clones the test (scenario tests can be cloned already, TestCaseWrapper needs a `__clone` with a new test case), until it passes or the attempts are used up. Same meaning as in PHPUnit: N attempts in total; tests with dependencies aren't retried. A test that needed more than one attempt is listed at the end ("Test is flaky, it failed first with: ..."). The same loop gives `--repeat N` and `#[Repeat]` (run until it fails, to find flaky tests) for free. Tried out: yes (2a93c75cd, 31 lines, works for Cests, unit tests and data sets; feature files take the same path but weren't tried).
* **evidence**: Cest whose test passes at the third call: `--retry 3` gives ✔, one test case in report.xml, and the test that depends on it runs. The attribute also works with PHPUnit 12.5, where the class doesn't exist, as attributes are read by name.
open: listeners get the events of each attempt, so DotReporter prints `FF.` and the HTML report lists every attempt. `_failed` of modules runs for each attempt, which is wanted (screenshots). `remember()` moved from TestRunner to `ResultAggregator::add()`. The list must only call tests flaky that passed in the end; the prototype also names those that never do.
* **safe because**: without option and attribute the loop runs once. Tests that have `#[Retry]`/`#[Repeat]` today, without effect, would get what they ask for.

#### 10.3 Run the shards at once on one machine: `run --parallel=4`
* **kind**: feature
* **where**: Command/Run.php
* **safety**: B   value: high   effort: M-L
* **now**: needs robo-paracept and a RoboFile, or a loop in the shell. Started by hand in one directory, shards overwrite each other's files: with 4 shards of 16 tests report.xml contained 4 test cases, and `_output/failed` was gone although 2 tests had failed (RunFailed of a shard that passed deletes it).
* **change**: start N processes of `run --shard i/N` with an output directory each and `TEST_TOKEN=i` in the environment (the name ParaTest uses, for `dbname: test_%TEST_TOKEN%` with `params: [env]`), print the output of each when it's done, merge `failed` and the JUnit reports, exit with the highest code. Tried out: yes (64d609175, 45 lines, no new dependency). `--shard`, which keeps dependent tests together, already does the hard part.
* **evidence**: 16 tests of 0.5 s: 8.2 s → 2.9 s, 16 test cases in the merged report, both failures in `failed`, `-g failed` works with it.
open: the prototype accepts only `--parallel=4`, has no common summary, and doesn't merge coverage and HTML. Databases, ports and browsers are up to the project.
fits the core? It is the difference to Pest and ParaTest that is asked for most. If 45 lines in `Run` are too many: a command class in `ext` which projects list below `extensions: commands`.
* **safe because**: opt-in.

#### 10.4 List tests without running them: `run --list-tests`
* **kind**: feature | dx
* **where**: Internal/Runner.php:284 (runManager, after loadTests)
* **safety**: B   value: high   effort: S
* **now**: there's no way to see what `-g`, `--filter`, `--env` or `--shard` select. `dry-run` takes one suite, only scenarios, and no filters. PHPUnit, Pest, Playwright (`--list`) and pytest (`--collect-only`) have it; scripts, editors and splitting by CI need it.
* **change**: after loading, print `Descriptor::getTestFullName()` of each test and return. The lines are in the format of group files and of `run`'s own argument, so `run -g api --list-tests > tests/_data/part.txt` can be used as a group at once, and JSON isn't needed. Tried out: yes (part of 24be729f4, 8 lines).
open: leave out the version, the time and "No tests executed!" (the prototype still prints them), and don't write `failed` or reports.
* **evidence**: `run Unit,Func --list-tests -g a` prints `tests/Unit/GTest.php:testA` and so on; works with --shard.
* **safe because**: opt-in. Modules are created and actors are built as for a run, but no suite starts.

#### 10.5 Let CI fail for tests that didn't run: `run --fail-on skipped,incomplete,useless,empty`
* **kind**: feature
* **where**: Command/Run.php:192, Internal/Options.php
* **safety**: B   value: high   effort: S
* **now**: `run Unit --filter typo` prints "No tests executed!" and exits with 0, as does a run in which all tests are skipped, or all steps of a feature are undefined. A typo in a CI script stays unnoticed for years. PHPUnit has `--fail-on-*`, Behat `--strict`, and Playwright, pytest, Cypress and Behat fail by themselves if there are no tests.
* **change**: one option with a list instead of ten options. Tried out: yes (part of 24be729f4, 10 lines).
* **evidence**: `--fail-on empty` with a filter that finds nothing: "Failed because of --fail-on empty", exit 1; `--fail-on skipped` likewise; unknown kinds are refused.
Not included: deprecations. `convert_deprecations_to_exceptions: true` and symfony/phpunit-bridge (with its baseline) cover them.
* **safe because**: opt-in.

#### 10.6 Require several groups: `-g api+smoke`, `-x slow+db`
* **kind**: feature
* **where**: src/Codeception/SuiteManager.php:164 (matchesGroups)
* **safety**: B   value: medium   effort: S
* **now**: `-g a -g b` means "or"; "and" isn't possible. PHPUnit 13.4 introduced exactly this syntax (`--group a+b`), Behat has `&&`, pytest `-m "a and b"`.
* **change**: 2 lines: `in_array($wanted, $groups, true) || !array_diff(explode('+', $wanted), $groups)`. Tried out: yes (part of 24be729f4).
* **evidence**: `-g a+b` runs only the test in both groups, `-g a -x a+b` the others, and a group that is named `a+c` is still found.
* **safe because**: a group whose name contains `+` still matches by its name. The only difference: `-g a+c` would also take tests that are in `a` and in `c`.

#### 10.7 Set up a Cest class once: `#[BeforeClass]` and `#[AfterClass]` in Cests
* **kind**: feature
* **where**: src/Codeception/Internal/ClassFixtures.php
* **safety**: B   value: high   effort: S
* **now**: "Setup before the entire Cest" (#5164) is, with 8 reactions, the second most wanted open issue. `Codeception\Attribute\BeforeClass` in a Cest is accepted and ignored.
* **change**: ClassFixtures looks at Cests as well: static public methods with these attributes run before the first and after the last test of the class. Public static methods of Cests are no tests in 6.0 already. They get no `$I`, as modules only work within a test. Tried out: yes (part of 0985380ff, about 12 lines).
* **evidence**: UP, two tests, DOWN; only the attribute's owner is concerned.
* **safe because**: until now such methods were tests in 5.4 (static ones, too) and have no effect in the current 6.0; in the clones no Cest uses these attributes.

#### 10.8 Stop tests that hang: `run --time-limit 60`
* **kind**: feature | robustness
* **where**: Internal/TestRunner.php:57
* **safety**: B   value: medium   effort: S
* **now**: a loop that never ends or a page that never loads blocks the build until the CI kills it. Asked for in #3136. Playwright limits each test to 30 s by default; PHPUnit has `--enforce-time-limit`, `--default-time-limit`.
* **change**: `pcntl_alarm()` before the test, a handler that throws, `pcntl_alarm(0)` after it. It has to throw an `Error`: phpunit/php-invoker throws an exception, which tests that wait in a loop catch (tried: it hangs). Tried out: yes (2cdde1ece, 11 lines). Must refuse the option without the extension pcntl.
* **evidence**: `while (true) { try {...} catch (\Exception) {} }` with `--time-limit 2`: "[Error] The test was stopped after 2 seconds" (2.00 s), the next tests run.
limits: PHP only reacts between its own instructions: a request with curl that got an answer after 6 s was stopped after 6 s, not 2.
A limit for the whole run needs no code: `timeout 600 vendor/bin/codecept run` sends SIGTERM, and Codeception prints the results, including the name of the test that was running (tried). Worth a sentence in the docs.
* **safe because**: opt-in.

#### 10.9 Print the output of a failed unit test
* **kind**: dx
* **where**: Internal/Report/ConsoleReport.php:211 (printFail, after printTrace)
* **safety**: C   value: medium   effort: S
* **now**: PHPUnit catches what a test prints. Codeception puts it only into the `system-out` of JUnit; in the console `echo` and `var_dump` in a unit test or the code below it disappear without a trace, also with `--debug`. 5.4 is the same. pytest prints it below the failure.
* **change**: 2 lines: for a TestCaseWrapper with a defect print `getOutput()` below the trace. Tried out: yes (part of 0985380ff).
* **evidence**: `echo "some debug output"` and a failing assertion now show "Output:\nsome debug output".
* **safe because**: more text below a failure for people; reports for machines don't change.

#### 10.10 Fail below a minimum of code coverage: `coverage: minimum: 80`
* **kind**: feature
* **where**: Internal/Coverage.php, Internal/Runner.php:92
* **safety**: B   value: medium   effort: S
* **now**: needs a script that reads clover.xml. Pest has `--min`, pytest-cov `--cov-fail-under`.
* **change**: compare `getReport()->percentageOfExecutedLines()` with the setting after the reports are written. Tried out: yes (9573027ea, 10 lines; as a setting, so it works with `-o "coverage: minimum: 80"`).
* **evidence**: 2 of 3 lines covered: 50 passes, 90 gives "Only 66.67% of the lines are covered, `coverage: minimum:` is 90%", exit 1.
open: with several shards each one only knows its part.
* **safe because**: unknown settings below `coverage` are ignored today; without it nothing is computed.

#### 10.11 Show failures in the pull request: extension GithubActions
* **kind**: feature
* **where**: new ext/GithubActions.php
* **safety**: B   value: medium   effort: S
* **now**: one has to open the log. Playwright has a reporter `github`; for PHPUnit and pytest packages exist.
* **change**: an extension of 25 lines of code that prints `::error file=...,line=...,title=...::message` for each failure on `result.print.after`, if GITHUB_ACTIONS is set. `run --ext GithubActions`. Tried out: yes (part of f0daa82e9). It fits next to DotReporter, not into the core.
* **evidence**: `::error file=tests/Unit/AttrTest.php,line=19,title=AttrTest%3A Separate::Failed asserting that false is true.` The format follows GitHub's workflow commands; not seen on GitHub itself: UNVERIFIED there.
* **safe because**: a new class that has to be enabled.

#### 10.12 Run changed tests only: extension ChangedTests with the group `changed`
* **kind**: feature
* **where**: new ext/ChangedTests.php
* **safety**: B   value: medium   effort: S
* **now**: Pest has `--dirty`, Playwright `--only-changed`.
* **change**: like RunFailed, 15 lines: put the test files from `git diff --name-only` (`since: HEAD` by default, `main` for a branch) and new ones into the group `changed`: `run -g changed`. Tried out: yes (part of f0daa82e9). An extension, as the core shouldn't know Git.
* **evidence**: in a repository with one modified and one new test file exactly their 8 tests are selected.
open: only sees tests that changed, not tests of code that changed, as with Pest.
* **safe because**: has to be enabled.

#### 10.13 List the slowest tests: extension SlowTests
* **kind**: feature
* **where**: new ext/SlowTests.php
* **safety**: B   value: medium   effort: S
* **now**: times are printed per test, but one has to look for the slow ones. PHPUnit has `--order-by duration-*`, Pest `--profile`, pytest `--durations=10`.
* **change**: 15 lines, `test.end` and `result.print.after`, setting `count: 10`. Tried out: yes (part of f0daa82e9). With `memory_reset_peak_usage()` it could also answer #6628 (memory per test).
* **safe because**: has to be enabled.

#### 10.14 Accept several files: `run tests/Unit/ATest.php,tests/Api/BCest.php:create`
* **kind**: feature
* **where**: Internal/Runner.php:97 (runTarget)
* **safety**: B   value: medium   effort: S
* **now**: 6.0 says "Suite 'tests/Unit/ATest.php' could not be found", 5.4 "File or path ... not found". Suites can be listed with commas, files can't; pre-commit hooks and scripts need it.
* **change**: if the target contains commas and each part is an existing path, call runPath for each. Tried out: yes (fdc5ad78c, 5 lines). Simple version: files of the same suite start it once each.
* **evidence**: a list of three files in two suites with a method each works; `Unit,Func` and `Unit,Nope` behave as before.
* **safe because**: was an error in both versions; names of suites win.

#### 10.15 Give `#[IgnoreDeprecations]` and `#[WithoutErrorHandler]` their effect
* **kind**: feature | soften-break
* **where**: Test/TestCaseWrapper.php:64
* **safety**: C   value: medium   effort: S
* **now**: both are ignored (CHANGELOG says so): the deprecations of tests of deprecated code are listed after every run, and one stops reading them.
* **change**: an error handler around the test that swallows deprecations, or those that match the pattern of the attribute, but still tells `expectUserDeprecationMessage()` about them; for the other attribute the handler of PHP. Tried out: yes (a24211530, 29 lines).
* **evidence**: `#[IgnoreDeprecations('~^tw~')]`: "two" isn't listed, "three" is, and expecting "two" works.
* **safe because**: only tests that have the attributes are concerned. With `convert_deprecations_to_exceptions: true` a test that failed in spite of `#[IgnoreDeprecations]` passes. A test with `#[WithoutErrorHandler]` which passes only because a warning becomes an exception would fail; leave that attribute out if this is too much.

#### 10.16 Print the title of `#[TestDox('...')]`
* **kind**: feature
* **where**: Test/TestCaseWrapper.php:26
* **safety**: C   value: medium   effort: S
* **now**: open issue #6697 (3 reactions). The console prints "AttrTest: Dox data | #0".
* **change**: if there is the attribute, take the title from `PHPUnit\Logging\TestDox\NamePrettifier::prettifyTestCase()`, which also fills in `$placeholders`. Tried out: yes (part of 0985380ff, 5 lines, PHPUnit 12.5 and 13.5). For the annotation `@testdox` use its text (not tried).
* **evidence**: `#[TestDox('Number $n is $word')]` → "AttrTest: Number 1 is one | #0".
* **safe because**: only the title in the console, the HTML report and `getFeature()` changes. Names in JUnit, in `failed`, filters and groups come from the method.

#### 10.17 Let Cests use `#[RequiresPhpExtension]`, `#[RequiresEnvironmentVariable]` and `#[DoesNotPerformAssertions]`
* **kind**: feature
* **where**: Internal/TestRunner.php:46 and 112
* **safety**: C   value: medium   effort: S
* **now**: attributes for groups, data and coverage work in Cests, these don't: a Cest with `#[RequiresPhpExtension('nope')]` runs and fails. With `report_useless_tests: true` a Cest has no way to say that it has no assertions.
* **change**: one line each: call the existing `PhpUnit::skipUnlessRequirementsAreMet()` for Cests; look at the parameter `doesnotperformassertions`. Tried out: yes (part of 0985380ff).
* **evidence**: "S ACest: Ext — PHP extension nope is required, but it is not loaded."
* **safe because**: a Cest that has such an attribute today, without effect, is skipped where its requirement isn't met. None in the clones.

#### 10.18 Say why a dependent test was skipped when its dependency wasn't selected
* **kind**: dx
* **where**: Internal/TestRunner.php:135
* **safety**: C   value: medium   effort: S
* **now**: `run Func ACest:needs` skips the test, says "depends on ACest:none to pass", and exits with 0, although `none` never ran. Issues #5427 (4 reactions) and #4528 (6).
* **change**: add ", which was not run" if the result doesn't know the test. Tried out: yes (part of 0985380ff, 5 lines).
* **safe because**: wording only.

#### 10.19 Say that `#[RunInSeparateProcess]` has no effect
* **kind**: dx
* **where**: Test/Loader/Unit.php:42
* **safety**: C   value: low   effort: S
* **now**: the attribute is ignored without a word, in 5.4 as well; the test fails for reasons nobody understands, or changes the state of others (#5414).
* **change**: one warning per run for `#[RunInSeparateProcess]` and `#[RunTestsInSeparateProcesses]`. Tried out: yes (e1412edd6, 6 lines). `#[Retry]` and `#[Repeat]` belong there, too, if they are not implemented.
* **safe because**: a line below the results; no test in the clones uses it.

#### 10.20 Complete names of tests and environments in the shell
* **kind**: dx
* **where**: Internal/Command.php:57 and 60
* **safety**: B   value: low   effort: S
* **now**: `codecept completion` completes suites, commands and options, but not the second argument of `run`, `dry-run` and others, nor `--env`.
* **change**: `suggestedValues` for both, which get the input since Symfony 6.1. Tried out: yes (ca2abe9cb, 21 lines).
* **evidence**: `run Unit <tab>` → GTest.php AttrTest.php ..., `run Unit --env <tab>` → ci.
* **safe because**: only called by the completion.

#### 10.21 Let the attribute DataProvider take a closure
* **kind**: feature
* **where**: src/Codeception/Attribute/DataProvider.php:10
* **safety**: A   value: low   effort: S
* **now**: since PHP 8.5 closures are allowed in attributes. `#[DataProvider(static function () { yield 'a' => [1]; })]` and `#[DataProvider(self::rows(...))]` already work in Cests (tried with 8.5), but editors report an error, as the constructor asks for a string.
* **change**: `string|\Closure $methodName`, and mention it in the docs. The runner doesn't call the constructor, so nothing else changes.
* **safe because**: the class is final, the type gets wider.

#### 10.22 Take a line number: `run tests/checkout.feature:12`
* **kind**: feature
* **where**: Internal/Filter.php, or Test/Loader/Gherkin
* **safety**: B   value: low   effort: S
* **now**: `x.feature:6` is taken as a filter for names and finds nothing ("No tests executed!", exit 0). Behat and Cucumber use it, and editors offer it. Two scenarios of the same name can't be told apart otherwise.
* **change**: if the filter is a number and no name of a test matches it, take the test that begins at or before this line. Names have to win: `ATest.php:42` runs `testIssue42` today. Tried out: no.

#### 10.23 Mention steps that no feature uses in `gherkin:steps`
* **kind**: dx
* **where**: Internal/Inspector.php:111
* **safety**: C   value: low   effort: S
* **now**: definitions stay when features change. Behat has `--print-unused-definitions`.
* **change**: load the scenarios of the suite and mark definitions that match no step. Tried out: no.

### Documentation (no code)
- `timeout 600 vendor/bin/codecept run` as the limit for a run, see above.
- Real variables win over `.env` with `params: [.env, env]` (tried in 6.0 with symfony/dotenv: 7 instead of 1; this answers #6923). With `[.env]` alone the file wins, as in 5.4 (keep).
- Watching files: `watchexec -e php,feature vendor/bin/codecept run Unit` or `ls | entr`. UNVERIFIED, neither tool is installed here.

### Looked at and not proposed
- **Watch mode, UI mode, trace viewer**: watching needs a process that polls or an extension; external tools do it better. Traces belong into the module of the browser (Recorder exists; Playwright's own trace viewer for module-playwright).
- **`only()`**: `run file:method` and `-g` do it, without the danger of committing it.
- **`--stop-on-*`, `--order-by`, `--covers`, `--uses`, `--exclude-filter`**: `--fail-fast`, `-g failed`, `-x` cover what matters.
- **`--json`, Open Test Reporting, TeamCity, JSONL and OpenClover coverage**: JUnit and Clover are read everywhere. An extension can add a format if somebody asks.
- **Balancing shards by time**: needs a history shared by the machines; robo-paracept has it.
- **Extensions of PHPUnit, its events, baselines, issue triggers, phpunit.xml**: would mean to run PHPUnit's event system, which costs time and ties the core to its internals.
- **`provideAdditionalInformation()`, `--diff-context`, sealed mocks, `--test-index`**: hardly anybody would notice.
- **Symfony 7.4/8.x**: invokable commands, `#[Argument]`, `#[MapInput]` would make `Internal\Command` neither shorter nor clearer; custom commands that are invokable can be registered already. `SignalableCommandInterface` isn't better than `Terminated`. TreeHelper, SymfonyStyle outlines: taste. Yaml: only dump flags and tags are new. VarDumper: only casters, which arrive by themselves. Dotenv: nothing since 7.1.
- **Gherkin 4.19**: Rule and steps with text and table are used. Its filters are deprecated (4.18), so don't use them for tags or lines.
- **PsySH 0.12**: `useSuggestions`, `useExperimentalReadline`, `theme` are settings of the user, whose own configuration `Shell` already respects.
- **PHP 8.4/8.5**: `array_find` and friends, hooks and asymmetric visibility are used where they help. `array_first()`, `get_error_handler()`, `clone` with values and the pipe would save few lines, but need 8.5. `#[\NoDiscard]` and `#[\Deprecated]` on public methods would print warnings in projects.

### Only with a break
- Fail if no test was selected, unless `--fail-on` is changed: what all others do, but CI scripts that run a group in projects without such tests would turn red.
- Run `#[RunInSeparateProcess]` in its own process: PHPUnit's `SeparateProcessTestRunner` works inside `TestCaseWrapper::test()` for plain test cases with 8 lines (tried, then removed; about 80 ms per test, failures and errors arrive, skips and traces need work). But the bootstrap file of the suite isn't loaded there, so tests that pass today would fail.
- Run the dependencies of a selected test as well instead of skipping it (#5427): changes which tests run.

### Files read completely
src/Codeception: Application, Events, Extension, ResultAggregator, Suite, SuiteManager; Command/{Run,DryRun,Console,CompletionFallback}; Internal/{Attributes,ClassFixtures,Command,Coverage,Extensions,Files,Filter,Inspector,ModuleHooks,OptionMode,Options,Outcome,PhpUnit,Runner,Shell,Status,Terminated,TestOrder,TestRunner}, Internal/Config/Params, Internal/Report/{ConsoleReport,JUnitReport}; Lib/{GroupManager,Notification,ParamsLoader}, Lib/Console/Output; PHPUnit/TestCase; Subscriber/ErrorHandler; Test/{Cest,DataProvider,Descriptor,Gherkin,Loader,Metadata,ScenarioTest,Test,TestCaseWrapper,Unit}, Test/Loader/{Gherkin,Unit}; Attribute/*; Coverage/PhpCodeCoverageFactory; Util/Debug; ext/{RunFailed,DotReporter}. CHANGELOG-6.x.md, CONTRIBUTING.md.
Read in part: Scenario, Internal/{ActorGenerator,DryModules}, Test/Loader/Cest, ext/SimpleReporter.
PHPUnit: TextUI/Help (all options), ChangeLog 13.5 completely, 12.0-12.5 and 13.0-13.4 only Added/Changed/Deprecated (some entries cut off), DEPRECATIONS, all names of attributes, Framework/TestRunner/{TestRunner,SeparateProcessTestRunner,ChildProcessResultProcessor} and Runner/ErrorHandler in large parts. The XML schema and the event classes were NOT read one by one; the settings of the schema that matter have CLI options, which were.
Changelogs of symfony/console, yaml, var-dumper, dotenv, event-dispatcher (7.3-8.2) and of Gherkin 4.18-4.19. PsySH has no changelog in the package; only its option names were looked at.
Web: command line references of Pest, Playwright, Behat and Cypress, README of ParaTest, "usage" of pytest, retries of Playwright, all as summaries made by a tool, not the full pages; titles and reactions of issues of Codeception/Codeception.

### Checked and fine
In unit tests these work: `#[WithEnvironmentVariable]`, `#[RequiresEnvironmentVariable]`, `#[RequiresPhp]`, `#[RequiresPhpExtension]`, `#[DoesNotPerformAssertions]`, `#[TestWith]` with names, `#[DataProviderClosure]` (PHP 8.5, also in Cests), `expectUserDeprecationMessage()` (fails in 5.4), `expectErrorLog()`, Ctrl+C and SIGTERM with results. `--shard` at once in one directory doesn't damage generated actors in a small project. Real variables versus `.env`, see above.

<a id="part-11"></a>

## 11. Open issues and user requests

Read on GitHub (through WebFetch, which condenses the pages): the lists of all 115 open issues and all 16 open pull requests, 3 discussions, the closed issues with the most comments (2 pages) and most reactions (4 pages), the ones closed in bulk as "Enhancement" in May 2021, the latest closed ones, merged and rejected pull requests. I opened 93 of the 115 open issues, all 16 pull requests and 17 closed issues one by one; the other 22 open ones are about modules or questions, and I only went by their titles. What is said about behaviour below was tried with sample projects in 5.4 and 6.0, unless noted.

All changes marked "tried out: yes" are in my copy, together in one patch: `part11-issues.patch` (36 files, +391/-103, it's a proof, not a finished change). The files of `tests/Cli` and `tests/Unit` that concern them pass, except for `StepsCest::printsEachStep`, whose expected text idea 31 changes. Links are `https://github.com/Codeception/Codeception/issues/<number>` (pull requests: `/pull/<number>`).

---

### A. Regressions of 6.0 that I met while trying out the issues (first, as they contradict the promise)

#### 11.1 Pass the variables of `.env` params to the processes of RunProcess and RunBefore
* **kind**: bug (regression) | soften-break
* **where**: ext/RunProcess.php:75, ext/RunBefore.php:49
* **safety**: A   value: high   effort: S
* **now**: `params: [.env.test]` puts the values into `$_ENV`. Codeception 5 starts processes with Symfony Process, which hands `$_ENV` on. 6.0 uses `proc_open()` without an environment, and children only inherit the real one. So `php -S`, `bin/console doctrine:migrations:migrate` or a queue worker started by the extensions silently use another database or environment than in 5.4. Not in the changelog.
* **change**: new `Internal\Config\Params::environment()`: `array_map(strval(...), array_filter(array_diff_key($_ENV, ['SYMFONY_DOTENV_VARS' => 1]), is_scalar(...))) + getenv()`, passed as 5th argument of both `proc_open()`. Tried out: yes.
* **evidence**: suite with `params: [test.env]` (DB_NAME=testdb) and `RunProcess: [php -S ...]`, the page prints `getenv("DB_NAME")`: 5.4 `testdb`, 6.0 `false`, patched `testdb`. RunBefore: 5.4 `testdb`, 6.0 empty, patched `testdb`.
Leaving out SYMFONY_DOTENV_VARS also solves issue 6817 (`bin/console --env=test` runs in `dev`): with that variable, a script that calls `Dotenv::bootEnv()` reported "console runs in dev", without it "runs in test".
* **safe because**: it's what 5.4 does; the only difference to 5.4 is the variable that made Symfony ignore the values.

#### 11.2 Don't erase what a test prints with `echo` in a terminal
* **kind**: bug (regression)   issue: 5386
* **where**: src/Codeception/Internal/Report/ConsoleReport.php:87 (printTestStart), :142 (printOutcome)
* **safety**: A   value: high (the first thing people do to debug a Cest)   effort: S
* **now**: in an interactive terminal `- EchoCest: Anas` is printed first, the output of the test follows in the same line, and `\r\e[2K` then erases the whole line. `echo 'php is awesome';` in a Cest is never seen. 5.4 shows it.
* **change**: print the running test as long as its result will be (`- EchoCest: Anas (-.--s) `) and replace it with `\r` alone. Output in the same line stays behind the result. Tried out: yes. Not solved by it: the last line of an output of several lines without a line break at the end is still overwritten; to be complete, one would have to give up the line of the running test.
* **evidence**: `script -qec "codecept run Unit EchoCest"`, rendered by a small terminal emulator: 5.4 `php is awesome✔ EchoCest: Anas (0.00s)`, 6.0 `✔ EchoCest: Anas (0.00s)`, patched `✔ EchoCest: Anas (0.00s) php is awesome`.
* **safe because**: only for terminals; pipes, CI and `--no-ansi` never print that line.

#### 11.3 Apply `steps`, `fail-fast`, `shard`, `report`, `groups` and `excludeGroups` below `settings` again, and reports as well
* **kind**: soften-break | feature   issue: 5643 (coverage reports in the configuration)
* **where**: src/Codeception/Internal/Options.php:63 (fromInput), src/Codeception/Command/Run.php:169
* **safety**: A for the six that 5.4 knows, B for reports   value: medium   effort: S
* **now**: the changelog lists it as a break: "Of the options of run, only colors and silent can be set below settings". A project with `settings: {fail-fast: 1}` or `steps: true` gets no message, its runs just behave differently.
* **change**: `Options::fromInput($input, $config['settings'])`; each of them falls back to the setting if the option isn't given: about 8 changed lines. The same line gives `settings: {xml: true, coverage-html: build/coverage}` (issue 5643), which had no effect in 5.4. Tried out: yes.
* **evidence**: `-o "settings: X"` in 5.4 / 6.0 / patched: `steps: true` prints 3 scenarios / 0 / 3; `fail-fast: 1` runs 1 test / 3 / 1; `shard: 1/3` 1 / 3 / 1; `excludeGroups: [g]` 2 / 3 / 2; `report: true` compact / not / compact; `xml: r.xml` writes nothing / nothing / r.xml. `-f 2` on the command line still wins.
* **safe because**: it's the behaviour of 5.4. Then the line in the changelog can go.

#### 11.4 Take `paths: {tests: /tests}` as relative to the project if only that directory exists
* **kind**: bug (regression) | soften-break   issue: 5642
* **where**: src/Codeception/Configuration.php:367 (path())
* **safety**: A   value: medium   effort: S
* **now**: absolute paths work in 6.0 (good, that's issue 5642, open since 2019). But 5.4 glued `tests`, `data`, `support` and `envs` to the project directory, so `/tests/_data` worked. francislavoie pointed out in the issue that people rely on it. 6.0: "Directory /tests/ of the tests does not exist". Not in the changelog.
* **change**: `if (codecept_is_path_absolute($path) && ($name === 'output' || is_dir($path) || !is_dir(self::$directory . ltrim($path, '/\\'))))`. Tried out: yes, for both kinds.
* **evidence**: the project with `/tests` runs in 5.4 after `build`, fails in 6.0, runs patched; the one with real absolute paths fails in 5.4, runs in 6.0 and patched.
* **safe because**: only reached where 6.0 stops with an error. `output` was already absolute in 5.4.

#### 11.5 Survive arrays that contain themselves as arguments of page objects
* **kind**: bug (regression)   issue: 4527 (open since 2017), PR 6998
* **where**: src/Codeception/Scenario.php:86 (`$call === $this->metaCall`)
* **safety**: A   value: low   effort: S
* **now**: two calls of a page object from the same line with arrays that contain references to each other: "[Error] Nesting level too deep - recursive dependency?", with and without `--steps`. The same test passes in 5.4.
* **change**: `try { $isSame = ...; } catch (\Error) { $isSame = false; }`. Tried out: yes. After that, issue 4527 can be closed.
* **evidence**: BCest with `foreach ([1, 2] as $_) { $a = ['x' => 1]; $b = ['a' => &$a]; $a['b'] = &$b; $page->go($I, $a); unset($a, $b); }`: 5.4 OK, 6.0 error, patched OK.
* **safe because**: an exception becomes a repeated headline.

---

### B. New ideas

#### 11.6 Let `#[BeforeClass]` and `#[AfterClass]` work in a Cest
* **kind**: feature   issue: 5164 (among the most upvoted open ones; the same question on Stack Overflow: 36886683)
* **where**: src/Codeception/Internal/ClassFixtures.php:21-52, :78
* **safety**: B   value: high   effort: S
* **now**: there's no way to prepare something once per Cest. The attributes exist in `Codeception\Attribute`, but in a Cest they are silently ignored (in 5.4, such a public static method ran as a test).
* **change**: `ClassFixtures` takes the class of `Cest::getTestInstance()`, too, and only asks for `setUpBeforeClass()` if it is a TestCase: +15 lines. An exception fails all tests of the class, as with test cases. Tried out: yes.
* **evidence**: `seed` / A / `clean` / B printed as with test cases; with an exception in `seed()`: `E FixCest: A`, `E FixCest: B`.
* **safe because**: only marked static methods are called, which do nothing at present. Worth a sentence in the guide: no `$I`, as there is no test yet.

#### 11.7 Run failed tests again: `--retry 3` and `#[Retry(3)]`
* **kind**: feature   issue: 3514 (17 comments, first page of the most upvoted, closed in bulk without an answer)
* **where**: src/Codeception/SuiteManager.php:222 (runTests), src/Codeception/Internal/Options.php, src/Codeception/Command/Run.php, src/Codeception/Test/TestCaseWrapper.php (`__clone`)
* **safety**: B   value: high (flaky browser tests; Playwright, Cypress, WebdriverIO and PHPUnit 13.5 have it)   effort: M
* **now**: `codecept run || codecept run -g failed` is the recommendation, with two reports. `#[Retry]` of PHPUnit 13.5 is ignored (changelog).
* **change**: a loop around `$runner->run()`: all attempts but the last use a clone of the test, only the last outcome gets into the result and the reports, and each failed attempt is printed as a notification, which is what people asked for in the issue. Names as in PHPUnit: option `--retry`, attribute `PHPUnit\Framework\Attributes\Retry`, whose value `Attributes` already reads. About 25 lines. Tried out: yes, for Cests, test cases with data sets, and a test that depends on a flaky one.
* **evidence**: `WARNING: Attempt 1 of 3 failed (Failed asserting that 1 is identical to 3.): tests/Unit/ACest.php:flaky`, then `+ ACest: Flaky`; one `<testcase>` per test in the XML.
* **safe because**: nothing happens without the option or attribute. To be decided: listeners get the events of each attempt (`test.fail` too), so Recorder keeps each one.

#### 11.8 Run the tests that the selected ones depend on: `--with-dependencies`
* **kind**: feature   issues: 5427, 4528 (12 comments, first page of the most upvoted, "this would be a really nice feature to have" by Naktibalda)
* **where**: src/Codeception/SuiteManager.php:113 (loadTests), src/Codeception/Internal/TestOrder.php, Options, Run
* **safety**: B   value: high   effort: S for the same file and group filters, M if the dependency is in another file than the selected one
* **now**: `codecept run Unit ACest:second` and `-g b` skip a test whose dependency isn't selected. RunFailed of 6.0 writes the dependencies to `failed` already, for other selections there's no help.
* **change**: `loadTests()` keeps the tests that the filter left out, and `TestOrder::withDependencies($tests, $candidates)` adds the needed ones: 25 lines. Tried out: yes with a name, `-g` and `--filter`; for a single path only its own files are loaded, so dependencies elsewhere need the suite to be loaded as a whole.
Goes with it (safety C, tried out): say why a test is skipped: "This test depends on Tests\Unit\ACest:first to pass, which was not run" (`TestRunner::unmetDependency()` and a method `ResultAggregator::wasRun()`). That also explains cycles (issue 5318).
* **safe because**: opt-in; the message is for people.

#### 11.9 Offer to free the arguments of steps after each test (`settings: release_step_arguments`)
* **kind**: perf   issues: 6840 (12 comments), PR 6956 by W0rma, module-yii2 78
* **where**: src/Codeception/SuiteManager.php:229, src/Codeception/Step.php, src/Codeception/Step/Executor.php
* **safety**: B   value: high for big functional suites   effort: S
* **now**: a finished test keeps its steps, and they keep the objects passed to `$I->...` (entities, closures with containers) until the suite ends, as in 5.4. The other half of the issue, telemetry of PHPUnit, is solved in 6.0 by the silent emitter.
* **change**: after the report of a test, replace the arguments by what `simplify()` prints of them (15 lines). Tried out: yes. Put it into a class in `Internal` (closure bound to `Step`), not into a new method of `Step`, which custom steps extend. Use the name of the setting of PR 6956, as projects may get it with a 5.x release first and 6.0 would ignore it silently.
* **evidence**: 2000 tests with one object of 100 KB each: 5.4 224 MB, 6.0 218 MB, patched with the setting 20 MB. PR 6956 measured 583 → 163 MB and 3:51 → 2:51 min in a Symfony project with 800 tests.
* **safe because**: opt-in. Not as the default: an extension may read the arguments after the suite.

#### 11.10 Match names in the group `failed` as a whole, and allow `$` at the end of a name in group files
* **kind**: bug | feature   issues: 6724, 6609, PR 7004
* **where**: src/Codeception/Lib/GroupManager.php:118, ext/RunFailed.php:58
* **safety**: A for `failed`, B for `$`   value: medium   effort: S
* **now**: data sets are exact in 6.0 (`many#1` isn't `many#10`), but methods are matched by their beginning: `-g failed` with `testMenuShows` also runs `testMenuShowsWhenLoggedIn`, and files for parallel runs execute tests twice.
* **change**: `$` at the end of an entry stands for the end of the name, as in `run Unit ACest:name$` already; RunFailed appends it to the names it reads. PR 7004 makes all entries exact, which silently drops tests of people who use the beginning of a name on purpose: that needs a break. Tried out: yes, also with included projects and with a `failed` file of 5.4.
* **evidence**: `-g failed`: 6.0 runs 3 tests for 2 failed ones, patched 2; `-g exact`: 6.0 "No tests executed", patched the one.
* **safe because**: names in `failed` are written by the extension and complete; an entry with `$` matches nothing today.

#### 11.11 Don't close popups by recording: Recorder and `acceptPopup()`
* **kind**: bug   issue: 6819
* **where**: ext/Recorder.php:197 (record)
* **safety**: A   value: medium   effort: S
* **now**: with Recorder, `$I->click('Open'); $I->seeInPopup('Sure?');` fails with "no such alert", since browsers dismiss a popup when a screenshot is requested.
* **change**: if the module has a `webDriver` and `switchTo()->alert()->getText()` answers, show the previous picture for the step instead of taking one: 12 lines. Tried out: yes with Chrome 159 and module-webdriver.
* **evidence**: 6.0 `NoSuchAlertException`, "Unable to capture a screenshot"; patched: all 5 steps pass, slides are complete.
* **safe because**: only changes steps with an open popup. One more small request per step.

#### 11.12 Add `!override` to YAML files, to replace a list instead of merging it
* **kind**: feature   issue: 6433 (also asked for on and off: switch off an extension or a plugin in one environment)
* **where**: src/Codeception/Internal/Config/Merge.php, Params.php:26, Options.php:147, src/Codeception/Configuration.php:111, :242
* **safety**: B   value: medium   effort: S-M
* **now**: lists of environments and files that extend others can only grow: `plugins: [A]` in `env:` gives `[A, B]`.
* **change**: `plugins: !override [A]`, the tag Docker Compose uses for the same. Parse with `PARSE_CUSTOM_TAGS`, let `Merge::deep()` return a tagged value as it is, and take the tags off at the end; other tags are refused as before: 25 lines. Works in suite files, `env`, `_envs`, `extends` and `-o`. Tried out: yes; ConfigurationTest, Unit/Config and ConfigurationCest pass.
* **evidence**: `--env B_OFF` → `["A","param"]` (with `%X%` replaced), `--env MERGED` → merged as before, `-o '...plugins: !override [Z]'` → `["Z"]`.
* **safe because**: today such a tag is a parse error.

#### 11.13 Print `#[TestDox]` and `@testdox`
* **kind**: feature   issues: 6697 (3 upvotes), 5178
* **where**: src/Codeception/Test/TestCaseWrapper.php:26, src/Codeception/Test/Cest.php:25, src/Codeception/Internal/Attributes.php
* **safety**: C (tests that have the attribute get another title in the console and the HTML report; `feature` in the XML changes for Cests with it, names don't)   value: medium   effort: S
* **now**: the attribute is read, but not used: `+ CTest: Some feature`.
* **change**: a method that returns the text of the method itself, not the one of the class, used for `setFeature()`: 8 lines. `$I->wantTo()` still wins. Tried out: yes: `+ CTest: This is some feature test!`. Placeholders such as `$a` of PHPUnit are printed as they are.
* **safe because**: signatures, file names, filters and `name` in the XML stay.

#### 11.14 Select tests in `dry-run` and `gherkin:snippets` the way `run` does
* **kind**: feature   issue: 6126
* **where**: src/Codeception/Internal/Inspector.php:43, :128; Runner::splitFilter()
* **safety**: B   value: medium   effort: S
* **now**: `codecept dry-run Unit ACest:second` → "File or path not found: ACest:second".
* **change**: use `Runner::splitFilter()` and pass the filter to the SuiteManager: 6 lines. Tried out: yes with `ACest:second`, `tests/Unit/ACest.php:second` with and without the suite, and `x.feature:T`.
* **safe because**: these arguments are errors today.

#### 11.15 Print the selected tests: `codecept run --list-tests`
* **kind**: feature   issue: 5753 ("there is no way to do that")
* **where**: src/Codeception/Internal/Runner.php:284 (runManager), Options, Run
* **safety**: B   value: medium   effort: S
* **change**: after `loadTests()`, print `Descriptor::getTestFullName()` of each test instead of running it: 5 lines. All filters apply (`-g`, `--env`, `--shard`), and the output has the format of group files, so scripts can split a suite. The name is the one of PHPUnit. Tried out: yes.
* **safe because**: a new option.

#### 11.16 Fail if the coverage is too low: `coverage: minimum: 80`
* **kind**: feature   issue: 4078 (9 comments)
* **where**: src/Codeception/Internal/Runner.php:128, src/Codeception/Internal/Coverage.php, src/Codeception/Command/Run.php:192
* **safety**: B   value: medium   effort: S
* **now**: people parse reports or use a third-party extension.
* **change**: compare `getReport()->percentageOfExecutedLines()` with the setting, print "50.00% of the lines are covered, but the minimum is 80%", exit with 1: 12 lines. Tried out: yes; without `--coverage` nothing happens.
* **safe because**: a new setting. `low_limit` stays a matter of colours.

#### 11.17 Let CI find undefined steps: `gherkin:snippets --fail-on-undefined`
* **kind**: feature   issue: 6663 (W0rma proposes this name there)
* **where**: src/Codeception/Command/GherkinSnippets.php, src/Codeception/Internal/Inspector.php:78
* **safety**: B   value: medium   effort: S
* **now**: exits with 0, and scripts that searched for "All Gherkin steps are defined", as recommended in the issue, have to look for "All steps are defined" in 6.0.
* **change**: `snippets()` returns whether all are defined. Tried out: yes, exit 1 and 0. To be nice to these scripts, one can also print the old sentence.
* **safe because**: a new option.

#### 11.18 Let `-o "params: [other.env]"` have an effect
* **kind**: feature   issue: 5915
* **where**: src/Codeception/Configuration.php:107, src/Codeception/Internal/Config/Projects.php:20
* **safety**: B   value: medium   effort: S
* **now**: silently ignored in 5.4 and 6.0, as params are read before overrides are merged.
* **change**: `Params::load([...$own['params'], ...$overrides['params'] ?? []])`: the last one wins. `Projects::load()` must not hand it on, as the file is relative to the project that is run. Tried out: yes: `[b.env]`, `b.env` and `[{WHO: c}]`.
* **safe because**: today it does nothing.

#### 11.19 Let `env` win over `.env` with vlucas/phpdotenv if it comes later in `params`
* **kind**: bug   issue: 6923 (labelled Bug, 2026)
* **where**: src/Codeception/Lib/ParamsLoader.php:24, :79
* **safety**: C (another value, only with `params: [.env, env]`, vlucas/phpdotenv, and a variable that exists in both with different values)   value: medium (Laravel, Yii, Craft in CI)   effort: S
* **now**: phpdotenv overwrites `$_SERVER` and `$_ENV`, so `env` returns the values of the file. With symfony/dotenv the order works.
* **change**: remember the values that a file has replaced, and return them first for `env`: 6 lines. The application under test still sees the file's values. W0rma's branch for 5.x makes the repository immutable instead: then an exported `APP_ENV=dev` would reach tests that rely on `.env.testing`, which can hit the wrong database. Tried out: yes with phpdotenv 5.
* **evidence**: all orders of two files and `env`, with and without the real variable: only `[a.env, env]` and `[a.env, b.env, env]` change, to the real value.
* **safe because**: it follows the documented order; if that is still too much for 6.0, drop it.

#### 11.20 Merge local and remote coverage of one suite: `coverage: local: true`
* **kind**: feature   issues: 5105, 5368, PR 6801
* **where**: src/Codeception/Internal/Coverage.php:56
* **safety**: B   value: medium   effort: S
* **now**: a suite with REST, PhpBrowser or WebDriver only counts what c3 collects, although its tests may call classes directly.
* **change**: don't return early if the setting is on; both are merged by the code that is there. PR 6801 does it always, which would need a coverage driver on the side of the tests. Tried out: yes with c3 and pcov: Calculator (server) and OnlyLocal (test) in one report.
* **safe because**: opt-in.

#### 11.21 Accept step definitions without a placeholder for the text below the step
* **kind**: feature   issue: 6432 (closed as "won't fix"; a commenter has dozens of files), comes up when moving from Behat
* **where**: src/Codeception/Test/Gherkin.php:118 (match)
* **safety**: C (a scenario that was incomplete runs)   value: medium   effort: S
* **now**: `#[Then('I should see:')]` with a text below the step isn't found, it has to be `I should see: :text`.
* **change**: if nothing matches the step with ` ""`, try it without and pass the text as the last argument, like a table: 5 lines. Tried out: yes; GherkinCest passes.
* **safe because**: only tried for steps that are undefined today.

#### 11.22 Add `classname` to the test cases of JUnit reports
* **kind**: feature   issue: 6795 (Naktibalda: a pull request is welcome)
* **where**: src/Codeception/Internal/Report/JUnitReport.php:28
* **safety**: C (one more attribute; tools that group by it show other groups, so the history of tests may start anew there)   value: medium   effort: S
* **now**: PHPUnit writes `class` and `classname="Tests.Unit.CTest"`, Codeception only `class`. Jenkins reads `classname` (from memory, not verified).
* **change**: one line. Tried out: yes, compared with `phpunit --log-junit`; ReportsCest passes, robo-paracept doesn't use the attribute.
* **safe because**: nothing is removed or renamed.

#### 11.23 Don't call a test useless that waits for something
* **kind**: bug   issue: 6894
* **where**: src/Codeception/Internal/TestRunner.php:114 (status)
* **safety**: C (fewer useless tests)   value: medium   effort: S
* **now**: with `report_useless_tests: true` a Cest with nothing but `$I->waitForText('Hello')` is useless, although the step can fail. The projects of the framework modules have that setting on.
* **change**: not useless if a step starts with `waitFor`: 4 lines. Tried out: yes. The number of assertions stays.
* **safe because**: useless tests don't fail a run.

#### 11.24 Generate comments that are true: no `@method void`, and full names of classes
* **kind**: dx   issues: PR 6999, PR 6797, 6266
* **where**: src/Codeception/Internal/ActorGenerator.php:34, :169
* **safety**: C (new actors lack the block, generated traits differ)   value: medium   effort: S for the block, M for the names
* **now**: (a) new actors say `@method void comment($description)`, but these methods return the actor. IDEs and analysers believe the comment, so `$I->comment('...')->click()` is a call on void. (b) comments of modules are copied with short names: `@param string|array|WebDriverBy` means `Tests\Support\_generated\WebDriverBy` there. I counted 248 such names in the modules and lib-innerbrowser.
* **change**: (a) delete the block, the inherited signatures are right. (b) resolve names by the `use` statements of the module's file: 18 lines. Tried out: yes, both; the actions of WebDriver get `\Facebook\WebDriver\WebDriverBy` and `\Codeception\Exception\ModuleException`; GenerateCest passes.
* **safe because**: comments only; existing actors aren't touched. The guide ReusingTestCode shows the block, too.

#### 11.25 Let RunBefore run before the modules connect
* **kind**: feature   issue: 6157
* **where**: ext/RunBefore.php:39
* **safety**: B   value: medium   effort: S
* **now**: modules come first at `suite.before` (Doctrine) or connect in `_initialize()` (Db), so `doctrine:database:create` is too late.
* **change**: option `before_modules: true` that listens to `module.init` instead. Commands may have names as keys, so only this key may be left out of them. Tried out: yes: "module connects, RunBefore done: true" instead of false.
* **safe because**: opt-in. Changing the order for all would break those who migrate the dump that Db has loaded.

#### 11.26 Accept `*` in `--env` and `-g`
* **kind**: feature   issues: 4927, 5754
* **where**: src/Codeception/Internal/Runner.php:257 (environmentsOf), src/Codeception/SuiteManager.php:162 (matchesGroups)
* **safety**: B   value: low-medium   effort: S
* **change**: `--env '*'` for all environments, `--env 'firefox-*'`, `-g 'database-*'`: `fnmatch()` for names with an asterisk. Tried out: yes.
* **safe because**: such names match nothing today ("No tests executed").

#### 11.27 Provide a JSON Schema for `codeception.yml` and suite files
* **kind**: dx   issue: 6334 (the author has a draft in a fork), also a wish behind PR 6946
* **where**: new file, e.g. `codeception.schema.json`, a line `# yaml-language-server: $schema=...` in the files of `init` and `bootstrap`, and an entry in SchemaStore
* **safety**: B   value: medium   effort: M
* **now**: no completion and no hint at typing errors in IDEs; SchemaStore has 1689 entries and none for Codeception (downloaded and searched today).
* **change**: describe the keys of `Configuration::$defaultConfig` and `$defaultSuiteSettings`, plus a test that compares both. Tried out: no.
* **safe because**: nothing reads it at runtime.

#### 11.28 Give data providers the environment
* **kind**: feature   issue: 4008
* **where**: src/Codeception/Test/Loader/Cest.php:41, src/Codeception/Test/DataProvider.php:61
* **safety**: B   value: low-medium   effort: S
* **now**: a provider with a parameter `Scenario $scenario` fails: "Failed to resolve dependency 'Codeception\TestInterface'".
* **change**: set `env` of the metadata before the providers are called, and put the scenario into their `Di`: 5 lines. `$scenario->current('env')` works then. Tried out: yes, "for chrome", "for firefox-1,chrome".
* **safe because**: it's an error today.

#### 11.29 Read `-o` before the bootstrap file is loaded
* **kind**: feature   issue: 6749 (build actors for static analysis without a database)
* **where**: src/Codeception/Application.php:102 (loadCustomCommands)
* **safety**: B   value: low-medium   effort: S
* **now**: `codecept build -o "bootstrap: false"` still loads the file, since the configuration is read for custom commands first.
* **change**: read the overrides from the raw arguments, only for commands of the core (12 lines). Don't add a parameter to `registerCustomCommands()`: subclasses would break. Tried out: yes for `build` and `run`; CommandsCest passes. Without the change, the answer for the issue is `if (in_array('build', $_SERVER['argv'])) return;` in the bootstrap file.
* **safe because**: values that are given are only used earlier.

#### 11.30 Accept `.yaml` as well as `.yml`
* **kind**: feature   issues: 5661, 5438, comments in 6535
* **where**: src/Codeception/Configuration.php:92, 94, 145, 224, 235, 282, 299, 309, src/Codeception/InitTemplate.php:184
* **safety**: B   value: low-medium   effort: S
* **change**: a private method that takes `.yaml` if there's no `.yml`. Tried out: yes for the global, suite and environment files; ConfigurationCest, IncludeCest pass.
* **safe because**: `.yml` wins. Someone could have a forgotten `Foo.suite.yaml` that becomes a suite; very unlikely, but it's the reason not to call it A.

#### 11.31 Print the memory of each test with `-v`, and the place of each step with `-vv`
* **kind**: dx   issues: 6628 (4 comments, "good suggestion, pull request welcome"), PR 6931
* **where**: src/Codeception/Internal/Report/ConsoleReport.php:83, :119, :143
* **safety**: C (only with `-v`/`-vv`)   value: low-medium   effort: S
* **change**: `memory_reset_peak_usage()` at the start of a test, and remember the maximum for the summary; `Step::getLocation()` behind the step. `✔ BCest: Big (0.02s, 59.7 MB)`, ` I assert equals 1,1 tests/Unit/BCest.php:4`. Tried out: yes; StepsCest has to be adapted.
* **safe because**: wording for people. Scripts that compare the output of `-vv` would notice, so ask yourself whether that matters.

#### 11.32 Tell when `coverage: include` finds nothing
* **kind**: dx   issue: 6234 (12 comments, partly due to wrong paths that were silently ignored)
* **where**: src/Codeception/Coverage/Filter.php:35
* **safety**: C (a warning)   value: low-medium   effort: S
* **change**: `Notification::warning("Nothing matches the pattern of ...", $pattern)`. Tried out: yes.

#### 11.33 Turn collections and enumerations into data in `scalarizeArray()`
* **kind**: bug   issue: 6668
* **where**: src/Codeception/Module.php:284
* **safety**: A   value: low   effort: S
* **now**: `$I->sendPost('/x', ['tags' => $arrayCollection])` with JSON: "Object of class ArrayObject could not be converted to string"; the same for a backed enumeration.
* **change**: `BackedEnum` → its value, `Traversable` that isn't `Stringable` → its elements. Tried out: yes; ModuleTest passes. Only module-rest uses the method.
* **safe because**: both are fatal errors today.

#### 11.34 Save failed tests if RunFailed is enabled in a suite
* **kind**: robustness   issue: 5923 (second half)
* **where**: ext/RunFailed.php:42
* **safety**: C   value: low   effort: S
* **now**: extensions of a suite are gone when `result.print.after` is sent. RunFailed in a suite file does nothing, without a word (5.4 as well).
* **change**: also save at `suite.after`, only in the project that is run. As a side effect, a crash in the second suite no longer loses the failures of the first. Tried out: yes; ExtensionsCest, IncludeCest pass. Or just say so in its documentation, see 35.

#### 11.35 Correct the documentation
* **kind**: docs (published docs)
* **safety**: A   value: low   effort: S
where and what:
- src/Codeception/Command/Run.php:48 and ConfigValidate.php:29 recommend `-o "settings: lint: false"`, a setting that 6.0 has removed.
- ext/RunFailed.php:30: "This extension is enabled by default." It's enabled in the `codeception.yml` that `codecept bootstrap` creates, and has to be there, not in a suite file (asked for in issue 5923).
- CHANGELOG-6.x.md: `_inject()` and `_before()` of `Codeception\Test\Unit` run before `setUp()`, no matter where `parent::setUp()` is called. That came with PR 6973 after the release of 5.4.0, whose reviewer asked for the note. A test that sets a property in `setUp()` before it calls the parent and uses it in `_before()` breaks.
- the guides: environment variables for code that uses `getenv()` have to be loaded by the bootstrap file with `usePutenv()` (issues 6776, 6394).

#### 11.36 Say what a module depends on if another one is given
* **kind**: dx   issue: 5694
* **where**: src/Codeception/Lib/ModuleContainer.php:136
* **safety**: C (another message)   value: low   effort: S
* **now**: `REST: {depends: Asserts}` gives a TypeError of `_inject()`. It names both classes, so that's tolerable.
* **change**: catch it and throw a `ModuleRequireException` with the text of `_depends()`. Tried out: no.

---

### Only with a break
- 6971: move behat/gherkin from `require` to `suggest`: projects with features would have to add it (`Loader\Gherkin` is only used for .feature files, so the code would allow it).
- PR 7004: match all group entries as a whole. Use `$` (idea 10).
- 3466: send events of groups after the `_before` of modules, so that data of a GroupObject is part of the transaction.
- 4706: change to the directory of the configuration with `-c`.
- 6433: replace lists instead of merging them by default. Use `!override`.
- PR 6999: return type `static` instead of `self` for the comments of actors.
- 6791: execute the application in another process than Codeception.
- 5897, 5678: `retryAmOnPage()`, `tryToWaitForText()`: every actor would get more methods, and a step object that has one with another signature is a fatal error. Possible with a decorator of one's own.
- 4865: respect `#[Env]` and others of a method used by `#[Before]`.

### Issues that 6.0 fixes: can be closed after the release
Tried in 5.4 (fails) and 6.0 (works), unless noted:
- 6872, 6799, PR 6873: `extends` in the global and in suite files, for scalars, params and `.dist.yml`
- 3218: placeholders in module settings of `codeception.yml` that suites inherit
- 5642, 5789: absolute paths (see idea 4 for the other side)
- 6817: environment of Symfony commands in RunBefore (keep it that way with idea 1)
- 6756: data providers overridden in a subclass
- 6699: `float` parameters of Gherkin steps
- 6703: `report.html` and the XML exist when `result.print.after` is sent
- 6648: tests stay in the shard of the tests they depend on
- 6660, PR 6793, most of 6609: data sets in group files and in `failed`
- 6535: `vendor` of included projects is left out
- 5923 (first half), 4764: `failed` and the paths of included projects (5.4 writes it to the last project, with `../A/tests/...`); 6629 (closed): relative groups of included suites
- 5574: `@depends Class::method` of another class (5.4 only knows `Class:method`)
- 5318: circular dependencies; 5.4 dies with a segmentation fault (exit code 139), 6.0 skips the tests
- 5246: RunProcess leaves no server behind
- 5888, PR 7006: `sleep: 0.2`, also as a text
- 6049: `$scenario->getMetadata()->getParam('VersionConstraint')` for annotations of one's own
- 4122 (7 upvotes): included projects share modules and settings with `extends: ../base.yml`; just not a file that has `include`
- 4462 (closed): DotReporter for a single suite
- 6717: `new Codecept()` is gone; run the command as a process
- 6837: the warning "Timeout: Some coverage data..." no longer exists (read, not run)
- 4227: `step.fail` is sent, `suite.start` and `suite.end` are gone (read)
- 4527 after idea 5
Only an answer is missing. Tried in both versions: 6689 (shards of data sets), 5268 (`tests/.`), 5295 (`_inject()` is called once per test), 6234 (local coverage). Tried in 6.0: 5254 and 3290 (`--env a,b`), 5256 (two suites with the same `path` for features), 6304 (`x_*` groups with single tests), 5573 (`function findTest($I, AuthCest $auth)`). Read: 5679 (names of page object methods and wildcards in `ignore_steps`), 5302 (one report for all suites needs `remote: false`), 5157 (full class names in contexts).
Partly: 6840 (see 9), 6776 and 6394 (`$_ENV` and `$_SERVER` are set, `getenv()` isn't: a matter of the bootstrap file).
Not the core: 6830 and 6704 (PhpStorm: version detection, unknown steps), 6824, 6820, 6705, 6682, 6679, 6579, 6276, 6271, 6238, 6209, 6162, 6150, 6149, 5910, 5695, 5900, 4985, 4972, 4941, 4809, 4516, 4477, 4279, 4235, 4137, 4080, 3423 (modules, lib-web, robo-paracept, c3), 6695 (doctrine/annotations), 4325 (a helper has no scenario for a step object), 6766 (order of suites), 6584, 6389 (the Gherkin mode is decided).
No action recommended: 6883 (namespace in titles: `--steps` and failures print the file), 6345 (`.dist.yml` by generators), 6778 (keys for JIRA in the XML: an extension), 5414 (separate processes), 4746 (order of modules), 4093 (`coverage: enabled: false` in the suite), 5985 (`_inject()` from the Symfony container: injection happens before the kernel of the test boots, `grabService()` is right), 3818 (steps of a parent Cest are grouped under `parent::demo1()`: correct, but coarse).
Open pull requests: 6946 (configuration in PHP) is under discussion between you and W0rma; 6957 (types in functions.php) is done in 6.0 except for the deprecation of `codecept_log_dir()`; 6876 is obsolete; 6951 and 7005 concern tools.
Fixes merged after 5.4.0 (6973, 6994-6997, 7001, 7003) are in 6.0: 6973 and 7003 tried, the others read.

Please check by hand before the release: running a test from PhpStorm with 6.0. Its helper is closed source, and I couldn't find out what the one for version 5 and later extends (UNVERIFIED; issue 6830 shows it uses `--report`).

### Files read completely
src/Codeception: Actor, Application, Configuration, Events, Extension, functions, InitTemplate, Module, ResultAggregator, Scenario, Step, Suite, SuiteManager; Command/{Bootstrap,Build,ConfigValidate,Console,DryRun,GenerateSuite,GherkinSnippets,GherkinSteps,Init,Run}; Coverage/Filter; Internal/{ActorGenerator,Attributes,ClassFixtures,Command,Coverage,DryModules,Extensions,Files,Filter,Inspector,ModuleHooks,Options,Outcome,RemoteCoverage,Runner,TestOrder,TestRunner}, Internal/Config/*, Internal/Report/*; Lib/{Di,GroupManager,ModuleContainer,ParamsLoader}, Lib/Actor/Shared/*; PHPUnit/TestCase; Step/*; Subscriber/ErrorHandler; Template/*; Test/{Cest,DataProvider,Descriptor,Gherkin,Loader,Metadata,Test,TestCaseWrapper,Unit}, Test/Loader/*; Util/ReflectionHelper. ext: DotReporter, Recorder, RunBefore, RunFailed, RunProcess, SuiteInitSubscriberTrait. Internal/PhpUnit except for its last method.

### Checked and fine
Order and precedence of `extends`, `.dist.yml`, environments and `-o`; groups with data sets, Windows separators, included projects and `x_*` patterns; shards; dependencies across classes; events and files at the end of a run; coverage with single files; two suites on one directory of features.

<a id="part-12"></a>

## 12. What modules and guides need

All ideas marked "tried out: yes" are implemented together in `copies/ecosystem` (`git diff` there, 8 files, about 50 lines). With them (all but no. 7, which came last) the tests ScenarioTest, StepTest, ModuleContainerTest, ReportersTest and the Cests Extensions, Steps, Reports and Formats pass. Sample projects: `copies/eco-projects`.

#### 12.1 Show texts that modules attach to a failed test in the HTML report, instead of a broken link
* **kind**: bug
* **where**: src/Codeception/Reporter/HtmlReporter.php, `addTest()`, loop over `getReports()`
* **safety**: A   value: high   effort: S
* **now**: `Metadata::addReport()` gets paths from some modules and texts from others: REST attaches the last response as `body` (module-rest REST.php:191), Yii2 its log as `yii-log` (Yii2.php:466). The HTML report of 6.0 takes each unknown type for a file. Each failed API test gets a link whose address is the whole response, however large, and the response can't be read. 5.4 only showed `html` and `png`, so this is new in 6.0. The console prints the text correctly.
* **change**: `if (!is_file($path) && (!codecept_is_path_absolute($path) || str_contains($path, "\n")))` print `<div>body:</div><pre>…</pre>` instead of a link. Tried out: yes.
* **evidence**: project `rest`, `run Api --html`. 6.0: `<div><a href="{&quot;result&quot;:&quot;ok&quot;,…}">body</a></div>`. With the change: `<div>body:</div><pre>{&quot;result&quot;:…}</pre>`; the links to files stay.
* **safe because**: only a link that never worked changes. A relative path to a file that doesn't exist relative to the working directory becomes text; no module in the ecosystem attaches such a path.

#### 12.2 Wait 200 ms before the first retry again
* **kind**: soften-break
* **where**: src/Codeception/Lib/Actor/Shared/Retry.php (`$retryInterval = 100`), src/Codeception/Step/Retry.php (`?? 200`)
* **safety**: A   value: high   effort: S
* **now**: the generated trait of 6.0 uses the trait `Retry` itself, so its default of 100 ms always wins over the 200 ms of the step. Projects that enable the decorator without adding the trait to the actor wait half as long as with 5.4, and flaky steps fail that used to pass. The guide (AcceptanceTests.md, Retry) promises 200 ms, and so does the default of `retry()`.
* **change**: `protected int $retryInterval = 200;`. Tried out: yes.
* **evidence**: project `retry`, a step that succeeds after 150 ms. 5.4: "Retrying #1 in 200ms", OK. 6.0: "Retrying #1 in 100ms", FAILURES. 6.0 with the change: OK.
* **safe because**: waiting longer can't make a retried step fail. Projects with the trait in the actor (100 ms in 5.4, too) wait 100 ms more per failing step that is retried once, as documented.

#### 12.3 Don't pass the verbosity of `codecept` on to the application under test
* **kind**: bug
* **where**: src/Codeception/Application.php, `configureIO()`
* **safety**: A   value: medium   effort: S
* **now**: symfony/console exports `SHELL_VERBOSITY` for `-v`, `-vv`, `-vvv` and `-q`. Console applications that a test runs in the same process or starts as a command read it: tests of commands pass, but fail as soon as somebody adds `-v` to look closer. module-cli works around it with `putenv('SHELL_VERBOSITY')` (Cli.php:47-54), which doesn't help other ways to start commands. The core only has a workaround for `--silent`.
* **change**: remember the three places (`$_ENV`, `$_SERVER`, `getenv()`) before `parent::configureIO()`, restore them afterwards (unset what was missing), and remove the special case for `--silent`. Tried out: yes; my version leaves null instead of unsetting.
* **evidence**: project `shell`, a test that runs a Symfony application with `ArrayInput` and `BufferedOutput`, and one that runs a process. 5.4 and 6.0: OK without option and with `--debug`, 2 failures with `-v`, `-vv` and `--debug -v`. With the change all of them are OK. `SHELL_VERBOSITY=1 codecept run` still reaches the tests.
* **safe because**: tests see the environment they see without `-v`. The own verbosity is already set on the output at that point.

#### 12.4 Name screenshots and pages of failed tests in the JUnit report, so that GitLab and Jenkins show them
* **kind**: feature
* **where**: src/Codeception/Internal/Report/JUnitReport.php, `add()`
* **safety**: C   value: high (for users of WebDriver, PhpBrowser and frameworks on these two)   effort: S
* **now**: modules save a screenshot or page per failed test, but `--xml` doesn't mention them. One has to download the artifacts and find the file by its name.
* **change**: append a line `[[ATTACHMENT|tests/_output/X.fail.png]]` per existing file of `getReports()` to `<system-out>` of the test case. 6 lines. Tried out: yes. `--no-artifacts` should turn it off.
* **evidence**: https://docs.gitlab.com/ci/testing/unit_test_reports/ (`<system-out>[[ATTACHMENT|/path/to/some/file]]</system-out>`, relative to `$CI_PROJECT_DIR`, only read from `testcase`) and https://plugins.jenkins.io/junit-attachments/ (absolute, relative to the workspace or to the report, on a line of its own). Output of my copy: `<system-out>\n[[ATTACHMENT|tests/_output/Tests.Api.ApiCest.failing.fail.json]]</system-out>`. UNVERIFIED: how it looks in a real GitLab, and which one it shows if there are several; WebDriver attaches the screenshot first.
* **safe because**: `system-out` is in the reports of 6.0 already (output of unit tests). One sees an additional element in failed test cases that have files. robo-paracept's merger copies test cases as a whole. In a repository with several projects the path has to be relative to the directory the run was started in; mine is relative to the project.

#### 12.5 Let RunProcess wait until a server answers, not for a fixed time
* **kind**: feature
* **where**: ext/RunProcess.php
* **safety**: B   value: medium   effort: S
* **now**: without `sleep` the first test usually fails, as the server isn't up yet. With it each run waits for the longest time that was ever needed, and still fails on a slow machine. The class docs recommend `sleep: 5`, the readme of module-playwright `sleep: 3`.
* **change**: an option `wait_for: 127.0.0.1:8000` (or a list) that tries to connect each 20 ms, gives up after 30 s with an explanation, and stops waiting when a process has terminated. 15 lines. Tried out: yes. Mention it in the published docs of the class.
* **evidence**: project `rest`, suite `Serve` with `php -S`: no option: cURL error 7. `sleep: 5`: OK in 5.5 s. `wait_for`: OK in 0.35 s. A process that exits with 3: reported at once.
* **safe because**: only used if set. Commands have numbers as keys, so another named key isn't taken for a command.

#### 12.6 Don't take the methods of the `Stub` trait for tests of a Cest
* **kind**: bug
* **where**: src/Codeception/Test/Loader/Cest.php, `loadTests()`
* **safety**: C   value: medium   effort: S
* **now**: the guide (UnitTests.md, "Scenario Driven Testing") recommends the trait `Codeception\Test\Feature\Stub` in Cests to use mocks. Its public methods `make`, `makeEmpty`, `makeEmptyExcept`, `construct`, `constructEmpty` and `constructEmptyExcept` then run as six tests, four of which end with an error.
* **change**: skip methods whose `getFileName()` is the file of the trait. 2 lines. Tried out: yes.
* **evidence**: project `docs`, a Cest with 2 tests and the trait: "Tests (8)" with 4 errors in 5.4 and in 6.0, "Tests (2)" with the change.
* **safe because**: methods of the test class itself are still tests, whatever their name. One sees six tests less, which no project wrote.

#### 12.7 Skip the work for debug output that nobody sees
* **kind**: perf
* **where**: src/Codeception/Module.php, `debugSection()`
* **safety**: A   value: low   effort: S
* **now**: arrays and objects are encoded as JSON even without `--debug`. Db does that with the parameters of each query, InnerBrowser five times per request and once per call that concerns cookies.
* **change**: `if (!Debug::isEnabled()) { return; }` first. Tried out: yes.
* **evidence**: an array with 1 MB of binary data (a blob for `haveInDatabase`): 39.9 ms per call, 0.002 ms with the change. 20 headers: 0.003 ms, so ordinary requests gain nothing.
* **safe because**: nothing is printed in that case. One exception: a helper that overrides the protected `debug()` to log elsewhere would miss sections without `--debug`. Nobody in the ecosystem does; skip the idea if that is too much risk for a low value.

#### 12.8 Say so when a module doesn't have the part that is configured
* **kind**: dx
* **where**: src/Codeception/Lib/ModuleContainer.php, `create()`
* **safety**: C   value: low   effort: S
* **now**: with `part: Jsno` the module loads without any action. Tests end with "Call to undefined method ApiTester::sendGet, run `codecept build` after changing modules", which leads nowhere. `_parts()` of the interface is never called.
* **change**: a warning in the list of notifications if a configured part isn't in `_parts()`: "Module REST has no part jsno, only: xml, json". Not an exception, as somebody may use a made-up part to hide all actions. Tried out: yes.
* **evidence**: project `rest` with `-o "modules: config: REST: part: Jsno"`; no warning for `Json`. All seven modules with parts list every part that their annotations use. Yii2 lists `init`, which intentionally has no action, so an empty result is no criterion.
* **safe because**: only a line below the results.

#### 12.9 Tell how to install Playwright and Mockery
* **kind**: dx
* **where**: src/Codeception/Lib/ModuleContainer.php, `$packages`
* **safety**: A   value: low   effort: S
* **now**: "Module Playwright could not be found and loaded. Check that the class is autoloadable".
* **change**: add `'Mockery' => 'codeception/mockery-module'` (59,930 downloads a month) and `'Playwright' => 'codeception/module-playwright'` (1,666). Tried out: yes: "Install it with: composer require codeception/module-playwright --dev".
* **evidence**: both are on Packagist (stats.json, requested today) and define `Codeception\Module\<name>`.
* **safe because**: the list is only used for hints and by `InitTemplate::addModulesToComposer()` for modules it is asked for.

#### 12.10 Balance shards by the time the tests took
* **kind**: feature
* **where**: src/Codeception/Internal/TestOrder.php, `shard()`; an option or setting for the file
* **safety**: B   value: medium   effort: M
* **now**: `--shard` splits by the number of tests. The guide (ParallelExecution.md) sends projects with uneven tests to robo-paracept: an extension that records times, a task that loads all tests a second time and writes group files, and Robo. That task ignores dependencies: a test may land in another group than the one it depends on.
* **change**: optionally read a file with times by full name, such as `timeReport.json` of robo-paracept, and give each block of dependent tests to the shard with the least time so far. Blocks are known already (`connected()`). Tried out: no.
* **evidence**: `split:time` in project `paracept` puts tests into groups by time only (SplitTestsByTimeTask.php:72-76, no use of dependencies).
* **safe because**: without the file nothing changes. All machines need the same file, which the docs have to say.

### Only with a break
- Verify `Expected::once()` and others of mocks that a Cest creates with the `Stub` trait. The guide implies it, but unmet expectations pass in 5.4 and 6.0 (project `docs`, `neverCalled`). Tests that pass today would fail. `stubEnd()` of the Stub library can't be used for it: it calls `__phpunit_hasMatchers()`, which PHPUnit 13.5 no longer has.
- Let `_reconfigure()` keep what an earlier `_reconfigure()` of the same test has changed. Today the second call starts from the original configuration.

### For the modules
- module-webdriver: `amOnUrl()` and `amOnSubdomain()` call `_reconfigure(['url' => …])` and thereby drop other changes a test made, such as `browser` from `#[Prepare]`. PhpBrowser passes its whole configuration to avoid that. (From the code, not run.)
- module-rest: `AsJson` ends a dry run, as `json_decode('?')` of the placeholder fails. 6.0 says "The rest depends on real results: Syntax error"; 5.4 stops silently.
- robo-paracept: `taskSplitTestsByGroups` fails for dependencies on tests of other classes with a namespace ("Dependency target test … not found"). With 6.0 this also happens for `#[DependsExternal]` of PHPUnit, which 5.4 didn't see. It has to map class names to files. A `timeReport.json` of 5.4 has no times for data sets under their new names, so record it anew. Merging XML and HTML reports, splitting by files, by time and of failed tests work with 6.0.
- module-db (dump, sqlite), module-mongodb, module-phalcon5, module-laminas, module-datafactory: `projectDir() . $path` doesn't take absolute paths, use `codecept_absolute_path()`.
- module-db: "Connecting To Db" prints the password with `--debug`.
- lib-innerbrowser: `_failed()` attaches the same file twice, as `html` and `response`, and calls JSON an "HTML snapshot".
- robo-paracept, module-phalcon5, module-laravel, module-lumen: `setAccessible()` is deprecated in PHP 8.5.
- Stub: `stubEnd()` calls a method that PHPUnit 13.5 doesn't have.
- mockery-module: `_failed()` turns the verification off for all following tests. With 6.0 an exception of `_after` is an error of the test, so the class `MockeryModule\Test` and its warning are obsolete.

### For the documentation repository
- ModulesAndHelpers.md: `users: "%USERS_ARRAY%"` with quotes stays a text, in 5.4 as well. Only `%USERS_ARRAY%` without quotes becomes an array.
- AcceptanceTests.md: the actor no longer needs the trait `Retry`, and decorators need no `codecept build` before `run`.
- UnitTests.md: the hint about the `Stub` trait in Cests, see above. Specify, DomainAssert and AspectMock can't be installed with PHPUnit 12.5 or later.
- Customization.md: links to `src/Codeception/Subscriber` and `Lib/Generator`, whose classes are gone, and to `tests/data/register_command`, which doesn't exist any more.
- reference/Configuration.md: `be_strict_about_changes_to_global_state` and `disallow_test_output` are gone, and `backup_globals` is off by default.
- AdvancedUsage.md: environments are merged on top of the suite configuration, not before it. "Signature: ModeratorCest:login" contains the namespace.
- Not documented: `Metadata::addReport()` for own artifacts, `FormattedOutput` for own arguments.
- Missing: what is new in 6.0 for users of the guides: `#[BeforeClass]` and `#[AfterClass]`, attributes of PHPUnit with PHPUnit 13, `Rule:` in features.

Files read completely: in the core Module, ModuleContainer, Configuration, Internal/Config/*, ParamsLoader, SuiteManager, Step and Step/*, Actor, Scenario, Lib/Friend, Lib/Actor/Shared/*, Extension, GroupObject, Snapshot, functions.php, Internal/{ModuleHooks,Runner,TestRunner,Extensions,Outcome,Options,Status,RemoteCoverage,Coverage,DryModules,Shell,ActorGenerator,ClassFixtures,Files,PhpUnit,Attributes,Filter,Terminated,Inspector}, Internal/Report/*, HtmlReporter, ResultAggregator, Suite, Test/*, Lib/{Di,Parser,Notification}, Lib/Console/*, Event/*, Exception/*, Lib/Interfaces/*, Coverage/*, Util/*, Application, Command/{Run,Console,DryRun,Build,Clean,ConfigValidate}, all of ext.
In the ecosystem (without comments): lib-innerbrowser, lib-web, module-{phpbrowser,webdriver,cli,filesystem,sequence,datafactory,apc,memcache,amqp,playwright,mezzio,rest,db,yii2}, c3, robo-paracept, Stub, MockeryModule. All 17 guides in docs/*.md, and reference/Configuration.md.
Read in part: module-{symfony,laravel,phalcon5,laminas,doctrine,mongodb,redis,soap,asserts}, lib-asserts. Only searched: module-{queue,ftp,lumen,doctrine2}, VisualCeption. Core not read completely: GroupManager, TestOrder, ErrorHandler users, the remaining commands and templates, Loader/Gherkin.

Checked and fine: no module uses reflection on classes of the core. HTML and XML reports of 6.0 can be merged by robo-paracept with the same counts as before. Params behave like in 5.4 for quoted and unquoted JSON, arrays, booleans and numbers. The filter of files for coverage, which c3 builds on each request, takes about 32 ms for 5,000 files, 5.4 takes 130 to 215 ms. Friends, transactions, path resolving and artifact names need nothing from the core: what modules repeat there is short or belongs to the framework.

<a id="part-13"></a>

## 13. Package, phar, Docker, CI, tests

Tried-out changes are kept as patches against c40e401 in `copies/infra-patches/`:
`phar.patch`, `ecosystem-clones.patch`, `pcov-warning.patch`, `tests-for-gaps.patch`.

### Ideas that users notice

#### 13.1 Release the official modules with `^5.0 || ^6.0`, lib-innerbrowser first
* **kind**: soften-break
* **where**: outside this repository: `composer.json` of 21 packages; here readme.md:51-55, CHANGELOG-6.x.md:10, src/Codeception/InitTemplate.php (hint " as 5.4.0"), Dockerfile:45, phar/build.sh:30
* **safety**: B   value: high   effort: M (one line and one release for each)
* **now**: every project with a browser or framework module needs `"6.0.0 as 5.4.0"`. Composer only accepts an exact version there (`"^5.3 as 5.4.0"` ends in an error of its VersionParser), so these projects get no patch release by `composer update` and have to edit the alias each time.
Latest releases on Packagist, asked today:
- accept version 6 as they are: module-asserts, module-cli, module-db, module-filesystem, module-phpbrowser (`*@dev`), module-symfony, lib-web, lib-xml, lib-asserts, Stub, Verify, Specify
- refuse it (`^5.x`): **lib-innerbrowser**, module-amqp, -apc, -datafactory, -doctrine, -ftp, -laminas, -laravel, -memcache, -mezzio, -mongodb, -phalcon5, -queue, -redis, -rest, -sequence, -soap, -webdriver, -yii2, mockery-module, visualception
* **change**: a release of lib-innerbrowser alone is enough for what `bootstrap` installs. After that rest, webdriver, laravel, yii2, doctrine, redis, the others when convenient.
tried out: yes, as dry runs of Composer. `^6.0` with asserts, db, cli, filesystem resolves without an alias. With phpbrowser it fails only because of lib-innerbrowser; with a local lib-innerbrowser that says `^5.0.8 || ^6.0` it resolves.
* **evidence**: Packagist metadata, dry runs above; their own suites already pass with version 6 in `tools/ecosystem.php`
* **safe because**: a wider constraint changes nothing for projects on version 5.

#### 13.2 Warn when pcov leaves out files that `coverage: include:` asks for
* **kind**: bug
* **where**: src/Codeception/Internal/Coverage.php:59 (`startSuite`); composer.json:53 suggests ext-pcov
* **safety**: C   value: medium   effort: S
* **now**: unless `pcov.directory` is set, pcov measures only the first of `src`, `lib`, `app` that exists in the working directory. A project with `include: [src/*, app/*]` gets a report that silently lacks `app`. 5.4 has the same problem.
* **change**: print a warning, as the setting can't be changed at runtime: "pcov only measures code in src, start PHP with `-d pcov.directory=.` to cover all of `coverage: include:`". 15 lines, `pcov-warning.patch`.
tried out: yes
* **evidence**: project with one function in src/ and one in app/, both executed:
  pcov: `Lines: 100.00% (1/1)`; pcov with `-d pcov.directory=.`: `(2/2)`; Xdebug: `(2/2)`; 5.4 with pcov: `(1/1)`. With the patch the warning appears in the first case only, and not if app is excluded.
* **safe because**: one more line among the notifications, only in runs with coverage that are incomplete. Numbers and files stay the same.

#### 13.3 Let c3.php work with codecept.phar again
* **kind**: bug
* **where**: phar/box.json, phar/build.sh:25; c3.php:58 of codeception/c3
* **safety**: C   value: low (few users, but broken for all of them)   effort: S
* **now**: c3.php loads `phar://…/codecept.phar/autoload.php` if there is a phar next to it. The phar only contains `vendor/`, so the application dies: "Failed opening required 'phar://…/codecept.phar/autoload.php'". The test run then says "No code coverage has been received". The box.json of 5.4 is the same.
* **change**: add a file `autoload.php` to the root of the phar that requires `vendor/autoload.php` (`"files": ["autoload.php"]`), `phar.patch`
tried out: yes, built the phar both ways, with the c3.php of the clone and `php -S`: before `(0/0)` and the fatal error above, afterwards `Lines: 100.00% (1/1)`
* **safe because**: one more file in the phar.

#### 13.4 Bundle symfony/dotenv and monolog into the phar
* **kind**: feature
* **where**: phar/composer.json; the same two lines in Dockerfile:44-59
* **safety**: B   value: low to medium   effort: S
* **now**: with the phar, `params: [.env]` ends with "A library is needed to read …/.env, install it with: composer require --dev symfony/dotenv", and `--ext Logger` with "Logger extension requires Monolog library". Neither hint helps, because the phar doesn't load the vendor directory of the project. The image has the same gap in projects without their own Codeception.
* **change**: `"monolog/monolog": "^3.14", "symfony/dotenv": "^7.4 || ^8.1"`, `phar.patch`
tried out: yes for the phar: both work, 4,373 KB become 4,492 KB. The image wasn't built (no Docker daemon).
* **safe because**: both only failed before. A project that loads its own copies in a bootstrap file is in the same position as with all other bundled packages.

#### 13.5 Tag Docker images with the major version
* **kind**: soften-break
* **where**: .github/workflows/docker.yml:168-171
* **safety**: B   value: medium   effort: S
* **now**: there are only exact versions and `latest`. With 6.0.0 `latest` jumps from 5.4 to 6 (and to PHP 8.4+), and nobody can say "5, with patches". The image has 2.4 million pulls. `latest-php8.2` and `latest-php8.3` will stay at 5.4.0 for good.
* **change**: also push `6`, `6-php8.4`, `6-alpine`, …, if the tag is the highest of its major version; the same in the workflow of the 5.x branch, so that `5` exists before `latest` moves:
```bash
MAJOR=${TAG%%.*}
if [[ "$TAG" == "$(git tag --list "$MAJOR.*" | grep -E '^[0-9]+\.[0-9]+\.[0-9]+$' | sort -V | tail -n 1)" ]]; then VERSIONS+=("$MAJOR"); fi
```
tried out: the selection with a list of tags: 5.4.0 of an older line gets no `5`, 5.10.1 gets `5`, 6.1.0 gets `6 latest`. The workflow itself: no.
* **safe because**: only new tags.

#### 13.6 Make code coverage work in the Docker image
* **kind**: robustness
* **where**: Dockerfile:13-27
* **safety**: C   value: medium   effort: S
* **now**: the image contains Xdebug in its default mode `develop`. `--coverage` fails with "XDEBUG_MODE=coverage … has to be set", and code that keeps the CPU busy runs at half speed (own measurement of a recursive function on PHP 8.4: 119 ms without Xdebug, 248 ms in mode develop, 786 ms in mode coverage).
* **change**: install `pcov-stable` as well and add `pcov.directory=/` to php.ini. The second part is essential, otherwise users who set XDEBUG_MODE=coverage today would get less coverage (see the idea about pcov). Don't set `ENV XDEBUG_MODE`: it would win over an ini file that somebody mounts.
tried out: on this machine with both extensions, not as an image: the default mode with pcov and `pcov.directory=/` covers `(2/2)`, XDEBUG_MODE=coverage too, and path coverage still uses Xdebug
* **safe because**: php-code-coverage picks pcov for lines and Xdebug for paths by itself. UNVERIFIED: speed with `pcov.directory=/` in a big project.

#### 13.7 Build phars and images of release candidates
* **kind**: feature
* **where**: phar/build.sh:13, .github/workflows/docker.yml:51
* **safety**: B   value: medium (once, before 6.0.0)   effort: S
* **now**: both only accept `1.2.3`. A published prerelease `6.0.0-RC1` starts both workflows, and both fail. For a rewritten core a candidate that people can try with phar and Docker would be worth it.
* **change**: `^[0-9]+\.[0-9]+\.[0-9]+(-(alpha|beta|RC)[0-9]+)?$` in both. `latest` isn't moved, as it's compared with final versions only.
tried out: yes for the phar: tag 6.0.0-RC1 builds, `--version` prints it, and `findUpdates()` offers 6.0.0 and 6.0.1 to it but no RC2
* **safe because**: final versions are handled as before; Composer only installs candidates if asked to.

#### 13.8 Tell about the pinned alias and the Docker image in the readme
* **kind**: docs
* **where**: readme.md:51-59
* **safety**: C   value: medium   effort: S
* **now**: the readme recommends `"codeception/codeception:6.0.0 as 5.4.0"` without saying that this stays at 6.0.0; only the changelog does ("Raise the version with each release"). It also doesn't say which modules need no alias. The Docker image isn't mentioned at all, neither here nor on the installation page of the site.
* **change**: "The alias stays at this version, so raise it with each release. asserts, cli, db, filesystem and symfony need none." Plus a section Docker: `docker run --rm -v $PWD:/project codeception/codeception run`, with the tags per PHP version.
* **safe because**: text

### CI, tools and release

#### 13.9 Run CI every week, also against the next minor versions of PHPUnit and Symfony
* **kind**: robustness
* **where**: .github/workflows/build.yml:1-5 and matrix
* **safety**: A   value: high (for all projects, whenever PHPUnit releases)   effort: S
* **now**: CI only runs for pushes and pull requests. composer.json allows every later 12.5.x and 13.x, while the core uses 27 classes of PHPUnit, a good part of them internal (`Metadata\Api\*`, `Event\Facade`, `TextUI\Configuration\Registry`, `DeprecationCollector`). A comment in TestCaseWrapper::test() says that PHPUnit 13.4 renamed a method that it calls. So a minor release can break fresh installations, and users would notice first.
* **change**: `schedule: [{cron: '17 4 * * 1'}]`, and an entry with `continue-on-error` that installs the development versions which the constraints allow (PHPUnit 13, Symfony 8, with `minimum-stability: dev`)
tried out: no
* **safe because**: CI only

#### 13.10 Build the phar in CI, not only after a release has been published
* **kind**: robustness
* **where**: phar/build.sh:12-24, .github/workflows/build.yml, .github/workflows/phar.yml:45
* **safety**: A   value: medium   effort: S
* **now**: build.sh needs a release tag, so neither CI nor a contributor can build the phar of a branch. A broken phar shows up when the tag is on Packagist already. The smoke test of the release only runs PHP 8.4.
* **change**: without an argument take HEAD and the version from `Codecept::VERSION`, as the Dockerfile does (5 lines, `phar.patch`). Move the smoke test into build.sh or a script, and run both in build.yml if `phar/`, `composer.json` or `src/` changes, with PHP 8.4 and the latest.
tried out: yes: `phar/build.sh` builds HEAD in 23 s, and with a tag as before. I ran bootstrap, build, generate:cest and run of the phar with PHP 8.4 and 8.5: fine.

#### 13.11 Run the ecosystem in CI, and let the harness clone what is missing
* **kind**: tests
* **where**: tools/ecosystem.php:39-54, CONTRIBUTING.md:36-52; a new workflow
* **safety**: A   value: medium to high   effort: M (cloning alone: S)
* **now**: "projects and modules of Codeception 5 work as they are" is the main promise of 6.0. What checks it (36 targets, among them the 5.4 suite with 624 tests) only runs by hand, on a machine with about 35 clones that a contributor has to make one by one. install only clones targets that have a `branch`.
* **change**: 1. clone missing repositories, modules of targets included (`ecosystem-clones.patch`, less code in install()). 2. A weekly workflow that can also be started by hand, with the targets that need no services: the libraries, asserts, cli, doctrine, filesystem, phpbrowser, rest, sequence, soap, symfony, laravel, mezzio, yii2, robo-paracept, the reference documentation, and `retrocompatibility` (needs Xdebug).
tried out: part 1 yes: `install module-asserts untested-modules` from an empty directory cloned 5 repositories and took 9 s. Part 2: no. According to the logs of today's local run the slowest of these targets is retrocompatibility with 2:07 min, all others stay below 10 s; webdriver (5 min) and playwright (1.5 min) need browsers.

#### 13.12 Check the public API of pull requests with roave/backward-compatibility-check
* **kind**: tests
* **where**: CONTRIBUTING.md:15; a new job in build.yml
* **safety**: A   value: medium   effort: S to M, once 6.0.0 is tagged
* **now**: "classes, methods and settings that are there have to stay" is checked by nobody. The tests notice a removed method only if one of them calls it.
* **change**: run it against the last tag, with `.roave-backward-compatibility-check.xml` that ignores `#Codeception\\Internal\\#`, and `--install-development-dependencies`, as some signatures name interfaces of lib-web
tried out: yes, version 8.27: I renamed `Suite::getBaseName()` and a method in `Internal`. It reported "[BC] REMOVED: Method Codeception\Suite#getBaseName() was removed" and ignored the other one. One false alarm because of lib-web without the option. It took 96 s here, so rather on demand or weekly than for each push.

#### 13.13 Let failures on Windows fail the build, and add macOS
* **kind**: robustness
* **where**: .github/workflows/build.yml:51
* **safety**: A   value: medium   effort: S
* **now**: the Windows job has `continue-on-error`, so a broken Windows shows a green check. It passes since a7c888abe. macOS isn't covered, although RunProcess has code of its own per system (`pkill`, `/proc/…/children`) and its file system ignores case.
* **change**: remove line 51, add `macos-latest` with PHP 8.5
tried out: no. UNVERIFIED whether macOS passes at once.

#### 13.14 Don't run the smoke test of CI inside of the fixture
* **kind**: bug
* **where**: .github/workflows/build.yml:92-96
* **safety**: A   value: low   effort: S
* **now**: `php codecept run -c tests/_data/project …` leaves `tests/Support/UnitTester.php`, `_generated` and `tests/_output` in the fixture. The Cli suite copies this directory for every test, so in CI the actor of Unit always exists already and the suite tests something else than locally. A contributor who does the same gets untracked files that aren't ignored.
* **change**: run it in a copy: `cp -r tests/_data/project "$RUNNER_TEMP/project"`
* **evidence**: `git status` afterwards lists tests/_data/project/tests/Support/UnitTester.php and tests/_data/project/tests/_output/

#### 13.15 Run the Cli suite in shards at once
* **kind**: perf
* **where**: .github/workflows/build.yml:98, CONTRIBUTING.md:29
* **safety**: A   value: low to medium   effort: S
* **now**: 466 tests start about 523 processes in sequence
* **change**: `php codecept build`, then `for i in 1 2 3 4; do php codecept run Cli --shard $i/4 --no-rebuild & pids+=($!); done; for pid in "${pids[@]}"; do wait "$pid"; done`. Each process has its own project directory and port already, and Codeception's own `--shard` gets used every day.
tried out: yes, for SelectionCest (77 tests) on this busy machine: 14.5 s in one process, 5.4 s in four

#### 13.16 Write down how to release, and notice a forgotten version
* **kind**: docs
* **where**: CONTRIBUTING.md; src/Codeception/Codecept.php:9, readme.md:54, CHANGELOG-6.x.md:1
* **safety**: A   value: medium   effort: S
* **now**: a release needs the same number in the constant VERSION, the changelog, the alias in the readme and the tag. Nothing says so, and build.sh and docker.yml only compare them once the release is public and Packagist has the tag.
* **change**: a short list in CONTRIBUTING, and a unit test that the first heading of the changelog is `#### ` + `Codecept::VERSION` and that the readme contains `VERSION as 5.4.0`
tried out: no

#### 13.17 Small things in the workflows
* **kind**: robustness
* **where**: .github/workflows/build.yml, .github/dependabot.yml, composer.json:83
* **safety**: A   value: low   effort: S
- no job has `timeout-minutes`. The helper reads the output of a process without a limit, so a test that hangs blocks a runner for 6 hours. 15 minutes are plenty.
- phpcs, php-cs-fixer and phpstan are installed in whatever version is the latest, and `@PER-CS3x0` or PHPStan's checks grow with them: a pull request fails because of a release of a tool. Pin `major.minor` (`tools: phpstan:2.1, …`).
- call `composer cs` and `composer stan` instead of repeating what they do
- `phpunit --fail-on-deprecation --display-deprecations` for tests/Unit. Neither suite notices deprecated code in src today: PHPUnit doesn't fail, and `error_level` of the projects in tests/Cli leaves out E_DEPRECATED. Both PHP 8.4 and 8.5 are clean at the moment (tried).
- dependabot for `composer`: without a lock file it only speaks up when a constraint excludes a new version, such as PHPUnit 14, which is due in February

#### 13.18 Add a security policy, and ask for `codecept --version` in issues
* **kind**: docs
* **where**: ISSUE_TEMPLATE.md, no SECURITY.md
* **safety**: A   value: low   effort: S
* **now**: nothing says where to report a vulnerability (UNVERIFIED whether the organisation has a default policy). The template asks for "Codeception version" and `composer show` separately, although `codecept --version` prints the version and all modules at once, and says nothing of PHPUnit, whose version matters now that two are supported.
* **change**: SECURITY.md that points to GitHub's private reports; ask for the first line of `codecept run` (Codeception, PHP and PHPUnit) and the output of `codecept --version`

### Tests

#### 13.19 Test what users rely on and no test notices
* **kind**: tests
* **where**: tests/Cli, tests/Unit
* **safety**: A   value: medium   effort: M (the first four: done in tests-for-gaps.patch, 8 cases, 1.7 s, all pass)
Line coverage is no longer where the gaps are (an earlier run of tools/coverage.php reached 98 %; I didn't repeat the complete run). These behaviours can be broken without a failing test, found by comparing the code with all tests; I tried those marked with * by hand and they work:
1. *Only the last 6 steps of a failed test are printed, all with `-v` (ConsoleReport::printSteps). [in the patch]
2. *Colours: the helper always passes `--no-colors`, so `settings: colors`, `NO_COLOR`, `--ansi` are never tested, only `--colors`. [in the patch; needs one condition in the helper]
3. *`codecept_log()`, `codecept_log_dir()` and `codecept_debug()`, which modules and projects call. [in the patch]
4. *`coverage: ignore_deprecated_code` and `disable_code_coverage_ignore`. [in the patch]
5. *Output in a real terminal: the name of the running test, erased afterwards (`\e[?7l…\r\e[2K`), and that `CI` turns it off. That's what everybody sees who runs tests by hand. `proc_open` with `['pty']` shows it on Linux.
6. *`.env` files read by vlucas/phpdotenv, the branch that all Laravel projects take. Only symfony/dotenv is in require-dev; the ecosystem covers it by accident. Install both in `tools/untested-modules`, or give one unit test in a separate process a fake `Dotenv\Dotenv`.
7. `coverage: cookie_domain`, and the remote reports cobertura and phpunit
8. RunProcess kills a process that ignores SIGTERM after 10 seconds
9. Recorder: `include_microseconds`, `success_color`, `failure_color`, `error_color`, the environment in the name of the suite; Logger: `max_files`
10. *`completion zsh` and `fish`; only the hook for bash is tested
11. memory: nothing would notice if finished tests were no longer freed (JUnitReport keeps "only texts, so that tests can be freed")

#### 13.20 Shorten what most Cli tests repeat
* **kind**: simplify
* **where**: tests/Support/Helper/Codecept.php; tests/Cli
* **safety**: A   value: low   effort: S
* **now**: 37 tests write `bootstrap: ../classes.php` into the configuration and the file separately; 35 write a whole `<?php class X extends PHPUnit\Framework\TestCase { … }` by hand, because `writeTest()` only knows `tests/<suite>` of the project in the root and no namespace
* **change**: `haveClasses(string $code)`, which writes the file and sets `bootstrap`, and `writeTest(…, string $directory)` relative to the project (`part/tests/Unit`)

### Only with a break
- none in this part

### Files read completely
composer.json, readme.md, CONTRIBUTING.md, ISSUE_TEMPLATE.md, CHANGELOG-6.x.md, Dockerfile, .dockerignore, .gitattributes, .gitignore, codeception.yml, phpcs.xml, phpstan.neon, .php-cs-fixer.dist.php, app.php, autoload.php, codecept, phar/* (4), .github/** (5), tools/** without vendor (21), all of tests/ (Cli 20, Unit 36, Support 6, _data 17, 2 suite files).
For the comparison with the tests also: Application, Configuration, SuiteManager, Module, InitTemplate, Template/*, Command/Run, Init, Bootstrap, Console, SelfUpdate, CompletionFallback, Test/Metadata, Cest, TestCaseWrapper, Unit, Internal/Runner, Options, TestRunner, TestOrder, Filter, ClassFixtures, Coverage, RemoteCoverage, Report/*, ModuleHooks, Extensions, Inspector, ActorGenerator, Config/Projects, Merge, all of ext/.

### Checked and fine
- Package: 210 files, 119 KB compressed (5.4: 146 KB), nothing superfluous. All extensions that src and ext use are in PHP's core, required, or guaranteed by PHPUnit, PsySH or Symfony; pcntl, readline and the optional packages are guarded. `composer validate --strict` passes.
- `conflict` with wp-browser `<4.3` looks as if it contradicted the changelog, but later versions require PHPUnit < 12 and can't be installed anyway.
- `suggest: codeception/verify` can be installed with PHPUnit 12 and 13, although a few of its assertions call methods that PHPUnit has removed (its own business).
- Phar: comments of modules survive (`part: Json` of REST selects 75 actions and the generated file is identical to the one of a Composer installation), 4.2 MB, start 93 ms against 75 ms, a clear message on PHP 8.3, `self-update` reaches Packagist. No size worth saving.
- PHP 8.6 images: not possible yet. Xdebug 3.5.3 only allows PHP up to 8.5, and the extension installer lists apcu, memcached and pcov up to 8.5 only.
- Unit tests: 544 in under 2 s, pass in random order with 4 seeds, and without deprecations on PHP 8.4 and 8.5. Of the Cli files I ran (Coverage, Extensions, Generate, Results, Run, Selection, Shell, Steps, Gherkin, Include), the only slow test is CoverageCest:trustsOnlyTheFileOfALocalServer (5.4 s, it waits for RemoteCoverage::SECONDS_TO_WAIT). No failure in any run, even with a load of 8 on 4 cores.
- Workflows: tokens and permissions are minimal, inputs are passed through the environment, box is verified by checksum.

## Appendix: prototypes

Patches against `c40e401`; each applies on its own with `git apply`, but not together with the others, as several change the same places. Unpack them outside of the repository:

```bash
mkdir -p ../prototypes && sed -n '/^BEGIN ARCHIVE$/,/^END ARCHIVE$/p' IDEAS-6.0.md | sed '1d;$d' | base64 -d | tar xJ -C ../prototypes
```

* `part01-upgrade.patch` (414 lines)
* `part02-runner.patch` (414 lines)
* `part03-formats.patch` (813 lines)
* `part04-PauseOnFail.php` (26 lines)
* `part04-steps.patch` (347 lines)
* `part05-Mistakes.php` (54 lines)
* `part05-config.patch` (242 lines)
* `part06-output.patch` (332 lines)
* `part07-commands.patch` (388 lines)
* `part08-coverage.patch` (381 lines)
* `part09-coverage-cache.patch` (281 lines)
* `part09-parallel.patch` (414 lines)
* `part09-perf.patch` (279 lines)
* `part10-features.patch` (758 lines)
* `part11-issues.patch` (1353 lines)
* `part12-ecosystem.patch` (185 lines)
* `part13-ecosystem-clones.patch` (34 lines)
* `part13-pcov-warning.patch` (39 lines)
* `part13-phar.patch` (70 lines)
* `part13-tests-for-gaps.patch` (85 lines)

SHA-256 of the archive (`tar.xz`): `4305825f793ad6d8baa6882795279a0ab27676df8381631dad97d5041b0b777b`

<details><summary>Archive</summary>

```text
BEGIN ARCHIVE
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
END ARCHIVE
```

</details>
