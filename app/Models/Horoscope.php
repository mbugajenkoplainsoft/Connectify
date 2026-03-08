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
 * @property int|null $parent_id
 * @property int $hs_id
 * @property int $ht_id
 * @property float|null $degree
 * @property float|null $longitude
 * @property int|null $house_number
 * @property bool $is_retrograde
 * @property bool $is_full_chart
 * @property array|null $aspects
 * @property array|null $house_cusps
 * @property string|null $moon_phase_name
 * @property float|null $moon_phase_angle
 * @property string|null $sect
 * @property string|null $house_system
 * @property Carbon|null $birth_datetime_utc
 * @property string|null $birth_timezone
 * @property string|null $birth_location
 * @property float|null $birth_latitude
 * @property float|null $birth_geo_longitude
 * @property float|null $asc_longitude
 * @property float|null $mc_longitude
 * @property float|null $julian_day
 * @property string|null $sidereal_time
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property Horoscope|null $parent
 * @property Collection|Horoscope[] $placements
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
		'parent_id'           => 'int',
		'hs_id'               => 'int',
		'ht_id'               => 'int',
		'degree'              => 'float',
		'longitude'           => 'float',
		'house_number'        => 'int',
		'is_retrograde'       => 'boolean',
		'is_full_chart'       => 'boolean',
		'aspects'             => 'array',
		'house_cusps'         => 'array',
		'moon_phase_angle'    => 'float',
		'birth_datetime_utc'  => 'datetime',
		'birth_latitude'      => 'float',
		'birth_geo_longitude' => 'float',
		'asc_longitude'       => 'float',
		'mc_longitude'        => 'float',
		'julian_day'          => 'float',
	];

	protected $fillable = [
		'parent_id',
		'hs_id',
		'ht_id',
		'degree',
		'longitude',
		'house_number',
		'is_retrograde',
		'is_full_chart',
		'aspects',
		'house_cusps',
		'moon_phase_name',
		'moon_phase_angle',
		'sect',
		'house_system',
		'birth_datetime_utc',
		'birth_timezone',
		'birth_location',
		'birth_latitude',
		'birth_geo_longitude',
		'asc_longitude',
		'mc_longitude',
		'julian_day',
		'sidereal_time',
	];

	// ── Relationships ──────────────────────────────────────────────────────────

	/** The anchor row this placement belongs to (null on anchor rows themselves). */
	public function parent()
	{
		return $this->belongsTo(Horoscope::class, 'parent_id');
	}

	/** All child placement rows grouped under this anchor. */
	public function placements()
	{
		return $this->hasMany(Horoscope::class, 'parent_id');
	}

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
