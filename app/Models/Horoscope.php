<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Horoscope
 * 
 * @property int $id
 * @property int $hs_id
 * @property int $ht_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property HoroscopeSign $horoscope_sign
 * @property HoroscopeType $horoscope_type
 * @property Collection|Profile[] $profiles
 *
 * @package App\Models
 */
class Horoscope extends Model
{
	protected $table = 'horoscope';

	protected $casts = [
		'hs_id' => 'int',
		'ht_id' => 'int'
	];

	protected $fillable = [
		'hs_id',
		'ht_id'
	];

	public function horoscope_sign()
	{
		return $this->belongsTo(HoroscopeSign::class, 'hs_id');
	}

	public function horoscope_type()
	{
		return $this->belongsTo(HoroscopeType::class, 'ht_id');
	}

	public function profiles()
	{
		return $this->hasMany(Profile::class);
	}
}
