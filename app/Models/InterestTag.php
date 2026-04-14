<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InterestTag
 * 
 * @property int $id
 * @property string $name
 * @property string|null $definition
 * @property int $approval_status
 * @property int|null $category_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property InterestCategory|null $interest_category
 * @property Collection|Profile[] $profiles
 *
 * @package App\Models
 */
class InterestTag extends Model
{
    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;

	protected $table = 'interest_tags';

	protected $casts = [
		'approval_status' => 'int',
		'category_id'     => 'int',
		'created_by'      => 'int',
	];

	protected $fillable = [
		'name',
		'definition',
		'approval_status',
		'category_id',
		'created_by',
	];

	public function interest_category()
	{
		return $this->belongsTo(InterestCategory::class, 'category_id');
	}

	public function creator()
	{
		return $this->belongsTo(User::class, 'created_by');
	}

	public function profiles()
	{
		return $this->belongsToMany(Profile::class)
					->withPivot('id')
					->withTimestamps();
	}

    public function scopeApproved($query)
    {
        return $query->where('approval_status', self::STATUS_APPROVED);
    }

    public function getLocalizedNameAttribute(): string
    {
        return $this->translatedCatalogueValue('tags', $this->name) ?? (string) $this->name;
    }

    public function getLocalizedDefinitionAttribute(): ?string
    {
        return $this->translatedCatalogueValue('tag_definitions', $this->definition);
    }

    private function translatedCatalogueValue(string $section, ?string $source): ?string
    {
        if (!is_string($source) || $source === '') {
            return $source;
        }

        $map = trans("ui.interest_catalogue.$section");
        if (!is_array($map)) {
            return $source;
        }

        $translated = $map[$source] ?? null;

        return is_string($translated) && $translated !== ''
            ? $translated
            : $source;
    }
}
