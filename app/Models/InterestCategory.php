<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InterestCategory
 * 
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|InterestTag[] $interest_tags
 *
 * @package App\Models
 */
class InterestCategory extends Model
{
	protected $table = 'interest_categories';

	protected $fillable = [
		'name',
		'definition'
	];

	public function interest_tags()
	{
		return $this->hasMany(InterestTag::class, 'category_id');
	}
}
