<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Database\Factories\AccessLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Append-only record of access to patient data (who, what, when, from where).
 */
#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'ip_address'])]
class AccessLog extends Model
{
    /** @use HasFactory<AccessLogFactory> */
    use BelongsToClinic, HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
