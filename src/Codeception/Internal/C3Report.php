<?php

declare(strict_types=1);

namespace Codeception\Internal;

use SebastianBergmann\CodeCoverage\CodeCoverage;
use SebastianBergmann\CodeCoverage\Report\Facade;

/** Writes the reports of c3 2.9, which expects those of php-code-coverage 12. */
abstract class C3Report
{
    /** c3 leaves classes of these names alone if they exist. */
    public static function replaceAll(): void
    {
        class_alias(CodeCoverage::class, 'PHP_CodeCoverage');
        // c3 creates the writer of this report by its own name, so it has to ask for another one
        $uri = preg_replace('~c3/report/cobertura/?$~', 'c3/report/clover', $_SERVER['REQUEST_URI'] ?? '', count: $isCobertura);
        $isCobertura && $_SERVER['REQUEST_URI'] = $uri;
        $reports = [
            'Clover' => $isCobertura ? new class extends C3Report {
                public function process(CodeCoverage $coverage, string $target): void
                {
                    Facade::fromObject($coverage)->renderCobertura($target);
                }
            } : new class extends C3Report {
                public function process(CodeCoverage $coverage, string $target): void
                {
                    Facade::fromObject($coverage)->renderClover($target);
                }
            },
            'Crap4j' => new class extends C3Report {
                public function process(CodeCoverage $coverage, string $target): void
                {
                    Facade::fromObject($coverage)->renderCrap4j($target);
                }
            },
            'HTML' => new class extends C3Report {
                public function process(CodeCoverage $coverage, string $target): void
                {
                    Facade::fromObject($coverage)->renderHtml($target);
                }
            },
            'XML' => new class extends C3Report {
                public function process(CodeCoverage $coverage, string $target): void
                {
                    Coverage::renderXml($coverage, $target);
                }
            },
        ];
        foreach ($reports as $name => $report) {
            class_alias($report::class, "PHP_CodeCoverage_Report_$name");
        }
    }

    /** @param non-empty-string $target */
    abstract public function process(CodeCoverage $coverage, string $target): void;
}
