<?php

use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\HoroscopeType;
use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\Mbti;
use App\Models\Profile;
use App\Models\User;
use App\Services\MatchService;

function makeProfile(array $overrides = []): Profile
{
    $user = User::factory()->create();

    return Profile::create(array_merge([
        'user_id' => $user->id,
        'username' => 'user_'.$user->id,
        'display_name' => 'User '.$user->id,
        'biography' => null,
        'birthdate' => now()->subYears(20),
        'gender' => 0,
        'pronouns' => null,
        'location' => null,
        'prompts' => null,
        'mbti_id' => null,
        'horoscope_id' => null,
        'interests_user_id' => $user->id,
        'match_weight_interests' => 70,
        'match_weight_mbti' => 20,
        'match_weight_zodiac' => 10,
    ], $overrides));
}

function createTags(int $count, int $categoryId): array
{
    $ids = [];

    for ($i = 1; $i <= $count; $i++) {
        $tag = InterestTag::create([
            'name' => "tag_{$categoryId}_{$i}_".uniqid(),
            'definition' => null,
            'approval_status' => 1,
            'category_id' => $categoryId,
        ]);

        $ids[] = $tag->id;
    }

    return $ids;
}

function createNamedTag(string $name, int $categoryId): InterestTag
{
    return InterestTag::create([
        'name' => $name,
        'definition' => null,
        'approval_status' => 1,
        'category_id' => $categoryId,
    ]);
}

it('calculates a perfect score with complete matching data', function () {
    $category = InterestCategory::create(['name' => 'Sports', 'definition' => null]);
    $sharedTagIds = createTags(5, $category->id);

    $mbtiA = Mbti::create(['type' => 'INFP']);
    $mbtiB = Mbti::create(['type' => 'INFJ']);
    $sign = HoroscopeSign::create(['name' => 'Aries']);
    $type = HoroscopeType::create(['name' => 'Sun']);
    $horoscope = Horoscope::create(['hs_id' => $sign->id, 'ht_id' => $type->id]);

    $a = makeProfile(['mbti_id' => $mbtiA->id, 'horoscope_id' => $horoscope->id]);
    $b = makeProfile(['mbti_id' => $mbtiB->id, 'horoscope_id' => $horoscope->id]);

    $a->interest_tags()->attach($sharedTagIds);
    $b->interest_tags()->attach($sharedTagIds);

    $result = app(MatchService::class)->calculateMatch($a->fresh(), $b->fresh());

    expect($result['final_score'])->toBe(100)
        ->and($result['interest_similarity'])->toBe(1.0)
        ->and($result['mbti_similarity'])->toBe(1.0)
        ->and($result['zodiac_similarity'])->toBe(1.0)
        ->and($result['skipped_factors'])->toBe([]);
});

it('redistributes weights when mbti is missing', function () {
    $category = InterestCategory::create(['name' => 'Music', 'definition' => null]);
    $sharedTagIds = createTags(5, $category->id);

    $mbti = Mbti::create(['type' => 'ENTP']);
    $sign = HoroscopeSign::create(['name' => 'Aries']);
    $type = HoroscopeType::create(['name' => 'Sun']);
    $horoscope = Horoscope::create(['hs_id' => $sign->id, 'ht_id' => $type->id]);

    $a = makeProfile(['mbti_id' => null, 'horoscope_id' => $horoscope->id]);
    $b = makeProfile(['mbti_id' => $mbti->id, 'horoscope_id' => $horoscope->id]);

    $a->interest_tags()->attach($sharedTagIds);
    $b->interest_tags()->attach($sharedTagIds);

    $result = app(MatchService::class)->calculateMatch($a->fresh(), $b->fresh());

    expect($result['mbti_similarity'])->toBeNull()
        ->and($result['skipped_factors'])->toContain('mbti')
        ->and($result['used_weights']['interests'])->toEqualWithDelta(0.875, 0.0001)
        ->and($result['used_weights']['mbti'])->toBe(0.0)
        ->and($result['used_weights']['zodiac'])->toEqualWithDelta(0.125, 0.0001);
});

it('redistributes weights when zodiac is missing', function () {
    $category = InterestCategory::create(['name' => 'Movies', 'definition' => null]);
    $sharedTagIds = createTags(5, $category->id);

    $mbti = Mbti::create(['type' => 'INFJ']);
    $sign = HoroscopeSign::create(['name' => 'Leo']);
    $type = HoroscopeType::create(['name' => 'Sun']);
    $horoscope = Horoscope::create(['hs_id' => $sign->id, 'ht_id' => $type->id]);

    $a = makeProfile(['mbti_id' => $mbti->id, 'horoscope_id' => null]);
    $b = makeProfile(['mbti_id' => $mbti->id, 'horoscope_id' => $horoscope->id]);

    $a->interest_tags()->attach($sharedTagIds);
    $b->interest_tags()->attach($sharedTagIds);

    $result = app(MatchService::class)->calculateMatch($a->fresh(), $b->fresh());

    expect($result['zodiac_similarity'])->toBeNull()
        ->and($result['skipped_factors'])->toContain('zodiac')
        ->and($result['used_weights']['interests'])->toEqualWithDelta(0.777777, 0.0001)
        ->and($result['used_weights']['mbti'])->toEqualWithDelta(0.222222, 0.0001)
        ->and($result['used_weights']['zodiac'])->toBe(0.0);
});

it('scores category overlap at 0.3 when tags differ but category is the same', function () {
    $category = InterestCategory::create(['name' => 'Wellness', 'definition' => null]);
    $tagIds = createTags(10, $category->id);

    $a = makeProfile();
    $b = makeProfile();

    $a->interest_tags()->attach(array_slice($tagIds, 0, 5));
    $b->interest_tags()->attach(array_slice($tagIds, 5, 5));

    $result = app(MatchService::class)->calculateMatch($a->fresh(), $b->fresh(), [
        'interests' => 100,
        'mbti' => 0,
        'zodiac' => 0,
    ]);

    expect($result['interest_similarity'])->toEqualWithDelta(0.3, 0.0001)
        ->and($result['final_score'])->toBe(30);
});

it('combines tag and category jaccard in weighted interest similarity', function () {
    $categoryA = InterestCategory::create(['name' => 'Books', 'definition' => null]);
    $categoryB = InterestCategory::create(['name' => 'Sports', 'definition' => null]);

    $categoryATagIds = createTags(4, $categoryA->id);
    $categoryBTagIds = createTags(3, $categoryB->id);

    $a = makeProfile();
    $b = makeProfile();

    $a->interest_tags()->attach([
        $categoryATagIds[0],
        $categoryATagIds[1],
        $categoryATagIds[2],
        $categoryBTagIds[0],
        $categoryBTagIds[1],
    ]);
    $b->interest_tags()->attach([
        $categoryATagIds[1],
        $categoryATagIds[2],
        $categoryATagIds[3],
        $categoryBTagIds[0],
        $categoryBTagIds[2],
    ]);

    // tag_jaccard = 3/7, category_jaccard = 1.0 -> 0.7*(3/7) + 0.3*(1.0) = 0.6
    $result = app(MatchService::class)->calculateMatch($a->fresh(), $b->fresh(), [
        'interests' => 100,
        'mbti' => 0,
        'zodiac' => 0,
    ]);

    expect($result['interest_similarity'])->toEqualWithDelta(0.6, 0.0001)
        ->and($result['final_score'])->toBe(60);
});

it('returns interest breakdown payload with sorted shared and exclusive tags', function () {
    $outdoorCategory = InterestCategory::create(['name' => 'Outdoor', 'definition' => null]);
    $techCategory = InterestCategory::create(['name' => 'Tech', 'definition' => null]);
    $cultureCategory = InterestCategory::create(['name' => 'Culture', 'definition' => null]);

    $hiking = createNamedTag('Hiking', $outdoorCategory->id);
    $running = createNamedTag('Running', $outdoorCategory->id);
    $bouldering = createNamedTag('Bouldering', $outdoorCategory->id);
    $coding = createNamedTag('Coding', $techCategory->id);
    $photography = createNamedTag('Photography', $cultureCategory->id);
    $coffee = createNamedTag('Coffee', $cultureCategory->id);
    $cinema = createNamedTag('Cinema', $cultureCategory->id);
    $reading = createNamedTag('Reading', $cultureCategory->id);

    $a = makeProfile();
    $b = makeProfile();

    $a->interest_tags()->attach([
        $hiking->id,
        $running->id,
        $coding->id,
        $photography->id,
        $coffee->id,
    ]);
    $b->interest_tags()->attach([
        $hiking->id,
        $bouldering->id,
        $coding->id,
        $cinema->id,
        $reading->id,
    ]);

    $breakdown = app(MatchService::class)->interestBreakdown($a->fresh(), $b->fresh());

    expect($breakdown['interest_score'])->toEqualWithDelta(0.475, 0.0001)
        ->and($breakdown['tag_jaccard'])->toEqualWithDelta(0.25, 0.0001)
        ->and($breakdown['category_jaccard'])->toEqualWithDelta(1.0, 0.0001)
        ->and($breakdown['penalty_applied'])->toBeFalse()
        ->and($breakdown['completeness_factor'])->toEqualWithDelta(1.0, 0.0001)
        ->and($breakdown['shared_tags'])->toBe(['Coding', 'Hiking'])
        ->and($breakdown['only_mine_tags'])->toBe(['Coffee', 'Photography', 'Running'])
        ->and($breakdown['only_theirs_tags'])->toBe(['Bouldering', 'Cinema', 'Reading']);
});

it('applies interest completeness penalty when fewer than five interests exist', function () {
    $category = InterestCategory::create(['name' => 'Tech', 'definition' => null]);
    $sharedTagIds = createTags(3, $category->id);

    $a = makeProfile();
    $b = makeProfile();

    $a->interest_tags()->attach($sharedTagIds);
    $b->interest_tags()->attach($sharedTagIds);

    $result = app(MatchService::class)->calculateMatch($a->fresh(), $b->fresh(), [
        'interests' => 100,
        'mbti' => 0,
        'zodiac' => 0,
    ]);

    expect($result['interest_similarity'])->toEqualWithDelta(0.6, 0.0001)
        ->and($result['final_score'])->toBe(60)
        ->and(implode(' ', $result['explanation']))->toContain('Insufficient interests');
});

it('returns penalty metadata in interest breakdown when fewer than five interests exist', function () {
    $category = InterestCategory::create(['name' => 'Mindfulness', 'definition' => null]);
    $sharedTagIds = createTags(3, $category->id);

    $a = makeProfile();
    $b = makeProfile();

    $a->interest_tags()->attach($sharedTagIds);
    $b->interest_tags()->attach($sharedTagIds);

    $breakdown = app(MatchService::class)->interestBreakdown($a->fresh(), $b->fresh());

    expect($breakdown['interest_score'])->toEqualWithDelta(0.6, 0.0001)
        ->and($breakdown['penalty_applied'])->toBeTrue()
        ->and($breakdown['completeness_factor'])->toEqualWithDelta(0.6, 0.0001);
});
