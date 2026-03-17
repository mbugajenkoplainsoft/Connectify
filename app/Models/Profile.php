<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Profile
 *
 * @property int $id
 * @property int $user_id
 * @property string $username
 * @property string $display_name
 * @property string|null $biography
 * @property Carbon $birthdate
 * @property int $gender
 * @property string|null $pronouns
 * @property string|null $location
 * @property array|null $prompts
 * @property int|null $mbti_id
 * @property int|null $horoscope_id
 * @property int $interests_user_id
 * @property int $match_weight_interests
 * @property int $match_weight_mbti
 * @property int $match_weight_zodiac
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property Horoscope|null $horoscope
 * @property Mbti|null $mbti
 * @property User $user
 * @property Collection|InterestTag[] $interest_tags
 *
 * @package App\Models
 */
class Profile extends Model
{
    protected $table = 'profiles';

    protected $casts = [
        'user_id'               => 'int',
        'birthdate'             => 'datetime',
        'gender'                => 'int',
        'mbti_id'               => 'int',
        'horoscope_id'          => 'int',
        'interests_user_id'     => 'int',
        'match_weight_interests'=> 'int',
        'match_weight_mbti'     => 'int',
        'match_weight_zodiac'   => 'int',
        'prompts'               => 'array',
        'is_monogamous'         => 'boolean',
        'relationship_style'    => 'array',
        'friendship_style'      => 'array',
    ];

    protected $fillable = [
        'user_id',
        'username',
        'display_name',
        'biography',
        'birthdate',
        'gender',
        'pronouns',
        'location',
        'prompts',
        'mbti_id',
        'horoscope_id',
        'interests_user_id',
        'match_weight_interests',
        'match_weight_mbti',
        'match_weight_zodiac',
        'connectify_intention',
        'is_monogamous',
        'relationship_style',
        'friendship_style',
    ];

    public function horoscope()
    {
        return $this->belongsTo(Horoscope::class);
    }

    public function mbti()
    {
        return $this->belongsTo(Mbti::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

	public function interest_tags()
	{
		return $this->belongsToMany(InterestTag::class)
					->withPivot('id')
					->withTimestamps();
	}

    public function visibility(): string
    {
        return $this->user?->settings?->profile_visibility ?? 'public';
    }

    public function isVisibleTo(?User $viewer, bool $hasRelationship = false): bool
    {
        if ($viewer && $viewer->id === $this->user_id) {
            return true;
        }

        return match ($this->visibility()) {
            'private' => false,
            'matches_only' => $hasRelationship,
            default => true,
        };
    }
}
