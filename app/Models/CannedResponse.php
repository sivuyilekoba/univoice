<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Database\Factories\CannedResponseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['account_id', 'short_code', 'content'])]
class CannedResponse extends Model
{
    /** @use HasFactory<CannedResponseFactory> */
    use BelongsToAccount, HasFactory;
}
