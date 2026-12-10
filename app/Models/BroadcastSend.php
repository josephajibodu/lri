<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One event email (see App\Mail\Broadcasts) going to one address. There's one per email and address, so the same
 * person never gets it twice. Test sends to an organiser aren't recorded.
 */
#[Fillable(['broadcast', 'email', 'sent_by'])]
class BroadcastSend extends Model
{
    /**
     * The organiser who pressed send.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
