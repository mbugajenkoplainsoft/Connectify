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

    public function getLocalizedNameAttribute(): string
    {
        return $this->translatedCatalogueValue('categories', $this->name) ?? (string) $this->name;
    }

    public function getLocalizedDefinitionAttribute(): ?string
    {
        return $this->translatedCatalogueValue('category_definitions', $this->definition);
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

	public function interest_tags()
	{
		return $this->hasMany(InterestTag::class, 'category_id');
	}
}
