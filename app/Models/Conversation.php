<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $table = 'conversations';

    protected $fillable = ['matching_id'];

    public function matching(): BelongsTo
    {
        return $this->belongsTo(Matching::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function otherUser(int $myUserId): ?User
    {
        $matching = $this->matching;
        if (!$matching) return null;

        $otherId = $matching->user_id_1 === $myUserId
            ? $matching->user_id_2
            : $matching->user_id_1;

        return User::find($otherId);
    }
}
