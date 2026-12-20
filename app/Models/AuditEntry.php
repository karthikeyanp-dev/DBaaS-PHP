<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * One line of the audit log: who did what to which record, and when. It keeps ids and numbers, never names, email
 * addresses, the words of notes or what was searched for (docs/decisions.md, "Forms and enquiries"), so that it can be
 * kept after what it names has gone.
 *
 * @property int $id
 * @property string $action
 * @property int|null $user_id
 * @property string|null $target
 * @property array<string, int|string>|null $details
 * @property Carbon|null $created_at
 */
class AuditEntry extends Model
{
    public const string ENQUIRY_FILE = 'enquiry.file.downloaded';

    public const ?string UPDATED_AT = null;

    protected $table = 'audit_log';

    /** @var list<string> */
    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    /** @param  array<string, int|string>  $details  ids and numbers only */
    public static function record(string $action, ?string $target, array $details = []): self
    {
        $id = Auth::id();

        return self::query()->create([
            'action' => $action,
            'user_id' => is_int($id) ? $id : null,
            'target' => $target,
            'details' => $details === [] ? null : $details,
        ]);
    }
}
