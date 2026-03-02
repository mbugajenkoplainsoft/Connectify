<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Matching
 * 
 * @property int $id
 * @property int $user_id_1
 * @property int $user_id_2
 * @property int $status
 * @property Carbon|null $matched_at
 * @property Carbon|null $initiated_at
 * @property float $match_points
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User $user
 *
 * @package App\Models
 */
class Matching extends Model
{
	protected $table = 'matching';

	protected $casts = [
		'user_id_1' => 'int',
		'user_id_2' => 'int',
		'status' => 'int',
		'matched_at' => 'datetime',
		'initiated_at' => 'datetime',
		'match_points' => 'float'
	];

	protected $fillable = [
		'user_id_1',
		'user_id_2',
		'status',
		'matched_at',
		'initiated_at',
		'match_points'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'user_id_2');
	}
}
