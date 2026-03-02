<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SettingsProfileTransparency
 * 
 * @property int $id
 * @property string $name
 * @property string $definition
 * @property int $toggle
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|SettingsUser[] $settings_users
 *
 * @package App\Models
 */
class SettingsProfileTransparency extends Model
{
	protected $table = 'settings_profile_transparency';

	protected $casts = [
		'toggle' => 'int'
	];

	protected $fillable = [
		'name',
		'definition',
		'toggle'
	];

	public function settings_users()
	{
		return $this->hasMany(SettingsUser::class, 'profile_transparency_id');
	}
}
