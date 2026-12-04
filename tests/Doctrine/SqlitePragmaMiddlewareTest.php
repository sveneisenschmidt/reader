<?php

/*
 * This file is part of Reader.
 *
 * (c) Sven Eisenschmidt <sven.eisenschmidt@gmail.com>
 *
 * SPDX-License-Identifier: MIT
 */

namespace App\Tests\Doctrine;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SqlitePragmaMiddlewareTest extends KernelTestCase
{
    #[Test]
    public function connectionUsesWalWithNormalSync(): void
    {
        $connection = static::getContainer()->get(Connection::class);

        $this->assertSame(
            'wal',
            $connection->fetchOne('PRAGMA journal_mode'),
        );
        // 1 is NORMAL, 2 is FULL.
        $this->assertSame(1, (int) $connection->fetchOne('PRAGMA synchronous'));
    }
}
