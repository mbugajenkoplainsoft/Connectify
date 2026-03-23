<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Class User
 * 
 * @property int $id
 * @property string $fname
 * @property string|null $lname
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Carbon|null $last_active_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|Matching[] $matchings
 * @property Collection|Profile[] $profiles
 * @property SettingsUser|null $settings
 *
 * @package App\Models
 */
class User extends Authenticatable implements MustVerifyEmail
{
	use HasFactory, Notifiable;
	protected $table = 'users';

	protected $casts = [
		'email_verified_at'  => 'datetime',
		'last_active_at'     => 'datetime',
		'deactivated_at'     => 'datetime',
		'restricted_until'   => 'datetime',
		'is_admin'           => 'int',
	];

	protected $hidden = [
		'password',
		'remember_token'
	];

	protected $fillable = [
		'fname',
		'lname',
		'email',
		'email_verified_at',
		'password',
		'last_active_at',
		'remember_token',
		'deactivated_at',
		'is_admin',
		'restricted_until',
	];

	public function matchings()
	{
		return $this->hasMany(Matching::class, 'user_id_2');
	}

	public function profiles()
	{
		return $this->hasMany(Profile::class);
	}

	public function profile()
	{
		return $this->hasOne(Profile::class);
	}

	public function settings()
	{
		return $this->hasOne(SettingsUser::class);
	}

	public function settings_users()
	{
		return $this->hasMany(SettingsUser::class);
	}

	public function isAdmin(): bool
	{
		return (bool) $this->is_admin;
	}

	public function isRestricted(): bool
	{
		return $this->restricted_until !== null && $this->restricted_until->isFuture();
	}
}
