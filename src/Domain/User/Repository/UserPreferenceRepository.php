<?php

/*
 * This file is part of Reader.
 *
 * (c) Sven Eisenschmidt <sven.eisenschmidt@gmail.com>
 *
 * SPDX-License-Identifier: MIT
 */

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\UserPreference;
use App\Enum\PreferenceKey;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use PhpStaticAnalysis\Attributes\Returns;
use PhpStaticAnalysis\Attributes\Template;
use Symfony\Contracts\Service\ResetInterface;

#[Template('T', UserPreference::class)]
class UserPreferenceRepository extends ServiceEntityRepository implements ResetInterface
{
    /**
     * The stored values of each user that a read has asked for, by user id and key.
     * A page reads about seven keys, and this array answers them from one query.
     *
     * @var array<int, array<string, string>>
     */
    private array $values = [];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserPreference::class);
    }

    public function isEnabled(
        int $userId,
        PreferenceKey $preferenceKey,
        bool $default = false,
    ): bool {
        $value = $this->valuesOf($userId)[$preferenceKey->value] ?? null;

        return $value === null ? $default : $value === '1';
    }

    public function setEnabled(
        int $userId,
        PreferenceKey $preferenceKey,
        bool $isEnabled,
    ): void {
        $preference = $this->findOneBy([
            'userId' => $userId,
            'preferenceKey' => $preferenceKey->value,
        ]);

        if ($preference === null) {
            $preference = new UserPreference(
                $userId,
                $preferenceKey->value,
                $isEnabled ? '1' : '0',
            );
            $this->getEntityManager()->persist($preference);
        } else {
            $preference->setEnabled($isEnabled);
        }

        $this->getEntityManager()->flush();
        unset($this->values[$userId]);
    }

    #[Returns('array<string, bool>')]
    public function getAllForUser(int $userId): array
    {
        $preferences = $this->findBy(['userId' => $userId]);

        $result = [];
        foreach ($preferences as $preference) {
            $result[$preference->getPreferenceKey()] = $preference->isEnabled();
        }

        return $result;
    }

    public function getValue(
        int $userId,
        PreferenceKey $preferenceKey,
        string $default = '',
    ): string {
        return $this->valuesOf($userId)[$preferenceKey->value] ?? $default;
    }

    public function setValue(
        int $userId,
        PreferenceKey $preferenceKey,
        string $value,
    ): void {
        $preference = $this->findOneBy([
            'userId' => $userId,
            'preferenceKey' => $preferenceKey->value,
        ]);

        if ($preference === null) {
            $preference = new UserPreference(
                $userId,
                $preferenceKey->value,
                $value,
            );
            $this->getEntityManager()->persist($preference);
        } else {
            $preference->setValue($value);
        }

        $this->getEntityManager()->flush();
        unset($this->values[$userId]);
    }

    public function reset(): void
    {
        $this->values = [];
    }

    #[Returns('array<string, string>')]
    private function valuesOf(int $userId): array
    {
        if (!isset($this->values[$userId])) {
            $this->values[$userId] = [];
            foreach ($this->findBy(['userId' => $userId]) as $preference) {
                $this->values[$userId][$preference->getPreferenceKey()] =
                    $preference->getValue();
            }
        }

        return $this->values[$userId];
    }
}
