<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Mbti
 * 
 * @property int $id
 * @property string $type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|Profile[] $profiles
 *
 * @package App\Models
 */
class Mbti extends Model
{
	protected $table = 'mbti';

	protected $fillable = [
		'type'
	];

	public function profiles()
	{
		return $this->hasMany(Profile::class);
	}
}
