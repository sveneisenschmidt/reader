<?php

/*
 * This file is part of Reader.
 *
 * (c) Sven Eisenschmidt <sven.eisenschmidt@gmail.com>
 *
 * SPDX-License-Identifier: MIT
 */

namespace App\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;

/**
 * Sets the journal mode and the sync level on every SQLite connection.
 *
 * WAL lets the web requests read while the worker writes. With synchronous=NORMAL
 * a commit in WAL mode does not wait for the disk. A power loss can then drop the
 * last commits, and the database file stays consistent.
 */
#[AsMiddleware]
class SqlitePragmaMiddleware implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new SqlitePragmaDriver($driver);
    }
}
