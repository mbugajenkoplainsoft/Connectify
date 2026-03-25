<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
    use HasFactory;

    protected $table = 'settings_user';

    protected $casts = [
        'user_id'                   => 'int',
        'dark_mode'                 => 'bool',
        'high_contrast'             => 'bool',
        'reduce_motion'             => 'bool',
        'font_size'                 => 'string',
        'profile_visibility'        => 'string',
        'allow_data_export'         => 'bool',
        'allow_profile_deactivation'=> 'bool',
        'allow_profile_deletion'    => 'bool',
        'preferred_genders'         => 'array',
        'locale'                    => 'string',
    ];

    protected $fillable = [
        'user_id',
        'dark_mode',
        'high_contrast',
        'reduce_motion',
        'font_size',
        'profile_visibility',
        'allow_data_export',
        'allow_profile_deactivation',
        'allow_profile_deletion',
        'preferred_genders',
        'connection_type',
        'connection_filter',
        'locale',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
