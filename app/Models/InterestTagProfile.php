<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InterestTagProfile
 * 
 * @property int $id
 * @property int $profile_id
 * @property int $interest_tag_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property InterestTag $interest_tag
 * @property Profile $profile
 *
 * @package App\Models
 */
class InterestTagProfile extends Model
{
	protected $table = 'interest_tag_profile';

	protected $casts = [
		'profile_id' => 'int',
		'interest_tag_id' => 'int'
	];

	protected $fillable = [
		'profile_id',
		'interest_tag_id'
	];

	public function interest_tag()
	{
		return $this->belongsTo(InterestTag::class);
	}

	public function profile()
	{
		return $this->belongsTo(Profile::class);
	}
}
