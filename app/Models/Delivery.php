<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One email of a submission, to the team or to the visitor (BUILD-PLAN.md, architecture 6). It is saved with the
 * submission, so an enquiry is never lost because an email failed, and tried until it is sent or a day has passed
 * (App\Forms\Deliveries).
 *
 * @property int $id
 * @property string $submission_id
 * @property string $recipient
 * @property string $to_address
 * @property string $state
 * @property int $tries
 * @property Carbon|null $next_try_at
 * @property Carbon|null $locked_until
 * @property string|null $last_error
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Submission|null $submission
 */
class Delivery extends Model
{
    public const string WAITING = 'waiting';

    public const string SENT = 'sent';

    public const string FAILED = 'failed';

    /** Not sent because the words of the visitor's email were emptied before it went. */
    public const string SKIPPED = 'skipped';

    /** @var array<string, mixed> */
    protected $attributes = [
        'state' => self::WAITING,
        'tries' => 0,
    ];

    /** @var list<string> */
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tries' => 'integer',
            'next_try_at' => 'datetime',
            'locked_until' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
