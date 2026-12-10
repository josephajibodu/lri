<?php

namespace App\Mail\Broadcasts;

use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * One person an event email goes to.
 */
final readonly class BroadcastRecipient
{
    /**
     * @param  Collection<int, Ticket>  $tickets  The tickets this person holds, or looks after as the buyer. Empty for an email that isn't about tickets.
     */
    public function __construct(
        public string $email,
        public ?string $name = null,
        public Collection $tickets = new Collection,
    ) {}

    /**
     * The address in lower case, so the same person is only counted and emailed once.
     */
    public function key(): string
    {
        return Str::lower($this->email);
    }
}
