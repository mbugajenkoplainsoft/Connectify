<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SettingsUser
 * 
 * @property int $id
 * @property int $user_id
 * @property int $profile_transparency_id
 * @property int $accessibility_id
 * @property int $data_privacy_id
 * @property int $preferences_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property SettingsAccessibility $settings_accessibility
 * @property SettingsDataPrivacy $settings_data_privacy
 * @property SettingsPreference $settings_preference
 * @property SettingsProfileTransparency $settings_profile_transparency
 * @property User $user
 *
 * @package App\Models
 */
class SettingsUser extends Model
{
	protected $table = 'settings_user';

	protected $casts = [
		'user_id' => 'int',
		'profile_transparency_id' => 'int',
		'accessibility_id' => 'int',
		'data_privacy_id' => 'int',
		'preferences_id' => 'int'
	];

	protected $fillable = [
		'user_id',
		'profile_transparency_id',
		'accessibility_id',
		'data_privacy_id',
		'preferences_id'
	];

	public function settings_accessibility()
	{
		return $this->belongsTo(SettingsAccessibility::class, 'accessibility_id');
	}

	public function settings_data_privacy()
	{
		return $this->belongsTo(SettingsDataPrivacy::class, 'data_privacy_id');
	}

	public function settings_preference()
	{
		return $this->belongsTo(SettingsPreference::class, 'preferences_id');
	}

	public function settings_profile_transparency()
	{
		return $this->belongsTo(SettingsProfileTransparency::class, 'profile_transparency_id');
	}

	public function user()
	{
		return $this->belongsTo(User::class);
	}
}
