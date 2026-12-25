<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class LicensesTest extends TestCase
{
    /**
     * Pacote com alternativa permissiva, como a BSD-3-Clause do nette/utils, passa.
     */
    public function test_no_package_is_available_only_under_gpl_or_agpl(): void
    {
        $lock = json_decode((string) file_get_contents(__DIR__.'/../../composer.lock'), true, 512, JSON_THROW_ON_ERROR);
        $packages = [...$lock['packages'], ...$lock['packages-dev']];
        $this->assertNotEmpty($lock['packages-dev']);

        $refused = [];
        foreach ($packages as $package) {
            $licenses = $package['license'] ?? [];
            if (count(preg_grep('/^A?GPL/i', $licenses)) === count($licenses)) {
                $refused[] = $package['name'];
            }
        }

        $this->assertSame([], $refused);
    }
}
