<?php

/*
 * This file is part of Reader.
 *
 * (c) Sven Eisenschmidt <sven.eisenschmidt@gmail.com>
 *
 * SPDX-License-Identifier: MIT
 */

namespace App\Scheduler;

use App\Enum\MessageSource;
use App\Message\CleanupContentMessage;
use App\Message\HeartbeatMessage;
use App\Message\RefreshFeedsMessage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule('default')]
class FeedScheduleProvider implements ScheduleProviderInterface
{
    public function __construct(
        #[
            Autowire(env: 'WORKER_REFRESH_INTERVAL'),
        ]
        private string $refreshInterval,
        #[
            Autowire(env: 'WORKER_CLEANUP_INTERVAL'),
        ]
        private string $cleanupInterval,
        #[
            Autowire(service: 'cache.scheduler_state'),
        ]
        private CacheInterface $state,
    ) {
    }

    public function getSchedule(): Schedule
    {
        // The schedule stores its start time and its last run in the cache. A worker
        // that starts again continues the intervals of the worker before it. Without
        // the stored state each start begins every interval anew, and an interval
        // longer than the life of one worker never ends.
        return new Schedule()
            ->stateful($this->state)
            // After a pause the worker runs each message once, not once per missed
            // interval.
            ->processOnlyLastMissedRun(true)
            ->add(RecurringMessage::every('10 seconds', new HeartbeatMessage()))
            ->add(
                RecurringMessage::every(
                    $this->refreshInterval,
                    new RefreshFeedsMessage(MessageSource::Worker),
                ),
            )
            ->add(
                RecurringMessage::every(
                    $this->cleanupInterval,
                    new CleanupContentMessage(source: MessageSource::Worker),
                ),
            );
    }
}
