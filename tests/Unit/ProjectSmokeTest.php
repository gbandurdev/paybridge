<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit;

use PayBridge\PayBridge;
use PHPUnit\Framework\TestCase;

final class ProjectSmokeTest extends TestCase
{
    public function test_autoloads_library_class(): void
    {
        self::assertTrue(class_exists(PayBridge::class));
        self::assertNotSame('', PayBridge::VERSION);
    }
}
