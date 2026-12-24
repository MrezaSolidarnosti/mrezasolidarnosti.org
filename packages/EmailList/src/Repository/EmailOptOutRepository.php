<?php

namespace Solidarity\EmailList\Repository;

use Doctrine\ORM\EntityManagerInterface;

class EmailOptOutRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Idempotent: INSERT IGNORE, because a double click or the page and the mail program's
     * button arriving together is normal, and a duplicate-key error would close the
     * EntityManager. The first opt-out keeps its date and source.
     */
    public function optOut(string $email, string $source): void
    {
        $this->entityManager->getConnection()->executeStatement(
            'INSERT IGNORE INTO `email_opt_out` (email, source) VALUES (:email, :source)',
            ['email' => self::normalize($email), 'source' => $source]
        );
    }

    /** Only ever on the address owner's own request, e.g. the logged-in donor's checkbox. */
    public function optIn(string $email): void
    {
        $this->entityManager->getConnection()->executeStatement(
            'DELETE FROM `email_opt_out` WHERE email = :email',
            ['email' => self::normalize($email)]
        );
    }

    public function isOptedOut(string $email): bool
    {
        return (bool) $this->entityManager->getConnection()->fetchOne(
            'SELECT 1 FROM `email_opt_out` WHERE email = :email',
            ['email' => self::normalize($email)]
        );
    }

    /**
     * Drop everyone who opted out, keeping order. Every bulk send goes through here.
     *
     * @template T of object
     * @param list<T> $recipients objects with a public $email
     * @return list<T>
     */
    public function withoutOptedOut(array $recipients): array
    {
        $optedOut = array_flip(array_map(
            self::normalize(...),
            $this->entityManager->getConnection()->fetchFirstColumn('SELECT email FROM `email_opt_out`')
        ));

        return array_values(array_filter(
            $recipients,
            static fn (object $recipient): bool => !isset($optedOut[self::normalize((string) $recipient->email)])
        ));
    }

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
