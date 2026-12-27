<?php

declare(strict_types=1);

namespace Codeception\Test\Loader;

/**
 * A format that is asked for each file before the built-in ones,
 * so that it can share names of files with them, such as `*Test.php`.
 */
interface ClaimsFiles extends LoaderInterface
{
    public function claims(string $filename): bool;
}
