<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Database\Factories\LabelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['account_id', 'title', 'color', 'description'])]
class Label extends Model
{
    /** @use HasFactory<LabelFactory> */
    use BelongsToAccount, HasFactory;

    /**
     * @return BelongsToMany<Conversation, $this>
     */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_labels')->withTimestamps();
    }
}
