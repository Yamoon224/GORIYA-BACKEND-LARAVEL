<?php

namespace App\Models;

use App\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Décision d'entrée d'un membre dans une réunion : en attente, admis ou refusé. */
class CallAdmission extends Model
{
    use HasUuid;

    public const WAITING = 'waiting';

    public const ADMITTED = 'admitted';

    public const DENIED = 'denied';

    protected $fillable = ['call_session_id', 'user_id', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
