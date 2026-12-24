<?php

namespace Solidarity\EmailList\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Skeletor\Core\Entity\Timestampable;

/**
 * An address that must not receive announcement mails.
 *
 * Keyed by address, not by account: one person can be a donor, a delegate and a newsletter
 * subscriber at once, and most donors have no email_list row. Kept apart from
 * EmailList::$isActive because the public signup form sets that back to true for anyone who
 * types the address in, and from Donor::$status/$isActive because those drive allocation.
 *
 * Login, registration and payment-instruction mails ignore this table on purpose.
 */
#[ORM\Entity]
#[ORM\Table(name: 'email_opt_out')]
class EmailOptOut
{
    use Timestampable;

    public const SOURCE_LINK = 'link';
    /** The mail program's own unsubscribe button (RFC 8058 one-click POST). */
    public const SOURCE_ONE_CLICK = 'one-click';
    /** The checkbox on the donor's profile page. */
    public const SOURCE_PROFILE = 'profile';

    /** Lower-cased and trimmed, see EmailOptOutRepository::normalize(). */
    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    public string $email;

    /** How it got here: one of the constants, or e.g. "manual" for a row added by hand. */
    #[ORM\Column(type: Types::STRING, length: 32)]
    public string $source;
}
