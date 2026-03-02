<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class HoroscopeSign
 * 
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|Horoscope[] $horoscopes
 *
 * @package App\Models
 */
class HoroscopeSign extends Model
{
	protected $table = 'horoscope_signs';

	protected $fillable = [
		'name'
	];

	public function horoscopes()
	{
		return $this->hasMany(Horoscope::class, 'hs_id');
	}
}
