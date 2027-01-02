<?php

declare(strict_types=1);

namespace Tests\Unit\Lib;

use Codeception\Internal\SuiteLinks;
use Codeception\Test\Interfaces\Descriptive;
use Codeception\Test\Metadata;
use Codeception\TestInterface;
use Codeception\Util\FileSystem;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UnitTestCase;

final class SuiteLinksTest extends UnitTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = codecept_output_dir('links-' . getmypid());
        mkdir("$this->directory/First", 0o777, true);
        mkdir("$this->directory/Second/deep", 0o777, true);
    }

    protected function tearDown(): void
    {
        FileSystem::deleteDir($this->directory);
    }

    private static function test(string $signature): TestInterface
    {
        return new readonly class ($signature) implements TestInterface, Descriptive {
            public function __construct(private string $signature)
            {
            }

            public function getSignature(): string
            {
                return $this->signature;
            }

            public function getFileName(): string
            {
                return '';
            }

            public function getMetadata(): Metadata
            {
                return new Metadata();
            }

            public function toString(): string
            {
                return $this->signature;
            }
        };
    }

    #[DataProvider('codes')]
    public function testLinksWhatOneTestNeeds(string $code, bool $isLinked, string $other = ''): void
    {
        file_put_contents("$this->directory/Second/deep/CTest.php", "<?php $code");
        file_put_contents("$this->directory/Second/DTest.php", "<?php\n$other");
        $links = new SuiteLinks(["$this->directory/First", "$this->directory/Second"]);
        $a = $links->of(self::test('Shop\ATest:testA'));
        $b = $links->of(self::test('Shop\BTest:testB'));
        self::assertSame($isLinked, $a !== null && $a === $b);
        self::assertNull($links->of(self::test('Shop\OtherTest:testA')));
    }

    public static function codes(): iterable
    {
        yield 'attribute' => ['class CTest { #[Depends("Shop\ATest:testA", \'Shop\BTest::testB\')] function testC() {} }', true];
        yield 'attributes' => ['class CTest { #[DependsExternal(ATest::class, "testA"), Codeception\Attribute\Depends(["Shop\BTest:testB"])] function testC() {} }', true];
        yield 'annotations' => ["class CTest { /**\n * @depends Shop\\ATest:testA\n * @depends clone Shop\\BTest::testB\n */ function testC() {} }", true];
        yield 'classes' => ['final class CTest { #[DependsOnClass(\Shop\ATest::class)] #[Depends("Shop\BTest::class")] function testC() {} }', true];
        yield 'class and test' => ['class CTest { #[DependsOnClass(ATest::class)] #[Depends("Shop\ATest:testZ", "BTest:testB")] function testC() {} }', true];
        yield 'through another test' => ['class CTest { #[Depends("Shop\ATest:testA")] function testC() {} }', true, 'class DTest { #[Depends("CTest:testC", "Shop\BTest:testB")] function testD() {} }'];
        yield 'one test' => ['class CTest { #[Depends("Shop\ATest:testA")] function testC() {} }', false];
        yield 'different tests' => ['class CTest { #[Depends("Shop\ATest:testA")] function testC() {} }', false, 'class DTest { #[Depends("Shop\BTest:testB")] function testD() {} }'];
        yield 'tests of one file' => ['class CTest { #[Depends("Shop\ATest:testA")] function testC() {} #[Depends("Shop\BTest:testB")] function testD() {} }', false];
        yield 'tests of one file that depend on each other' => ['class CTest { #[Depends("Shop\ATest:testA")] function testC() {} #[Depends("Shop\BTest:testB"), Depends("testC")] function testD() {} }', true];
        yield 'same names of methods' => ['class CTest { function test() {} #[Depends("test", "ATest:testA")] function testC() {} }', false, 'class DTest { function test() {} #[Depends("test", "BTest:testB")] function testD() {} }'];
        yield 'classes in code' => ['class CTest { function test() { new class extends Foo { function x() {} }; return Foo::class; } #[Depends("Shop\ATest:testA", "Shop\BTest:testB")] function testC() {} }', true];
        yield 'nothing' => ['class CTest { function testC() {} }', false];
    }
}
