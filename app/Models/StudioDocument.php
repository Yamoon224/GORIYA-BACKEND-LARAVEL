<?php

namespace App\Models;

use App\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Brouillon du Studio de création : un par utilisateur et par format. Pas de
 * journal d'audit : l'éditeur enregistre au fil de la frappe.
 */
class StudioDocument extends Model
{
    use HasUuid;

    public const FORMATS = ['portfolio', 'presentation', 'pitch'];

    public const THEMES = ['goriya', 'mint', 'dark'];

    /** Nombre maximal d'éléments par format. Le pitch a ses trois temps fixes. */
    public const MAX_ITEMS = ['portfolio' => 12, 'presentation' => 8, 'pitch' => 3];

    protected $fillable = ['user_id', 'format', 'headline', 'story', 'theme', 'items', 'share_token'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
