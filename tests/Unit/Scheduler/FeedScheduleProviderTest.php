<?php

/*
 * This file is part of Reader.
 *
 * (c) Sven Eisenschmidt <sven.eisenschmidt@gmail.com>
 *
 * SPDX-License-Identifier: MIT
 */

namespace App\Tests\Unit\Scheduler;

use App\Domain\Feed\Repository\FeedItemRepository;
use App\Message\CleanupContentMessage;
use App\Message\HeartbeatMessage;
use App\Scheduler\FeedScheduleProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Scheduler\Generator\MessageGenerator;

class FeedScheduleProviderTest extends TestCase
{
    #[Test]
    public function cleanupRunsAlthoughEveryWorkerLivesShorterThanItsInterval(): void
    {
        $state = new ArrayAdapter();
        $clock = new MockClock('2026-01-01 00:00:00');
        $cleanups = [];

        // 30 workers in a row, each one lives 59 minutes.
        for ($worker = 0; $worker < 30; ++$worker) {
            $generator = new MessageGenerator(
                new FeedScheduleProvider('5 minutes', '1 day', $state),
                'default',
                $clock,
            );

            for ($minute = 0; $minute < 59; ++$minute) {
                foreach ($generator->getMessages() as $message) {
                    if ($message instanceof CleanupContentMessage) {
                        $cleanups[] = $clock->now()->format('Y-m-d H:i');
                    }
                }
                $clock->sleep(60);
            }
        }

        $this->assertSame(['2026-01-02 00:00'], $cleanups);
    }

    #[Test]
    public function aPausedWorkerDoesNotRunEveryMissedInterval(): void
    {
        $state = new ArrayAdapter();
        $clock = new MockClock('2026-01-01 00:00:00');
        $provider = new FeedScheduleProvider('5 minutes', '1 day', $state);

        iterator_to_array(
            new MessageGenerator($provider, 'default', $clock)->getMessages(),
            false,
        );
        $clock->sleep(3600);

        $messages = iterator_to_array(
            new MessageGenerator($provider, 'default', $clock)->getMessages(),
            false,
        );
        $heartbeats = array_filter(
            $messages,
            fn ($message) => $message instanceof HeartbeatMessage,
        );

        // One hour holds 360 heartbeat intervals. The worker runs the last missed
        // one and the one that is due at its start.
        $this->assertCount(2, $heartbeats);
    }

    #[Test]
    public function cleanupUsesTheItemLimitOfASubscription(): void
    {
        $provider = new FeedScheduleProvider(
            '5 minutes',
            '1 day',
            new ArrayAdapter(),
        );

        $limits = [];
        foreach ($provider->getSchedule()->getRecurringMessages() as $recurring) {
            $context = new \Symfony\Component\Scheduler\Generator\MessageContext(
                'default',
                $recurring->getId(),
                $recurring->getTrigger(),
                new \DateTimeImmutable(),
            );
            foreach ($recurring->getMessages($context) as $message) {
                if ($message instanceof CleanupContentMessage) {
                    $limits[] = $message->maxItemsPerSubscription;
                }
            }
        }

        $this->assertSame([FeedItemRepository::ITEMS_PER_SUBSCRIPTION], $limits);
    }
}
