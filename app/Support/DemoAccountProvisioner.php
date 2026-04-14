<?php

namespace App\Support;

use App\Helpers\BirthChartMapper;
use App\Models\InterestTag;
use App\Models\Matching;
use App\Models\Mbti;
use App\Models\Profile;
use App\Models\SettingsUser;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoAccountProvisioner
{
    private const DEMO_USER_COUNT = 25;

    /**
     * Gender codes in profiles:
     * 0 = prefer not to say, 1 = man, 2 = woman, 3 = non-binary.
     *
     * @var array<int, array{fname:string,lname:string,gender:int}>
     */
    private const DEMO_IDENTITIES = [
        1 => ['fname' => 'Helene', 'lname' => 'Fischer', 'gender' => 2],
        2 => ['fname' => 'Andrea', 'lname' => 'Berg', 'gender' => 2],
        3 => ['fname' => 'Vanessa', 'lname' => 'Mai', 'gender' => 2],
        4 => ['fname' => 'Melissa', 'lname' => 'Naschenweng', 'gender' => 2],
        5 => ['fname' => 'Andreas', 'lname' => 'Gabalier', 'gender' => 1],
        6 => ['fname' => 'Florian', 'lname' => 'Silbereisen', 'gender' => 1],
        7 => ['fname' => 'Roland', 'lname' => 'Kaiser', 'gender' => 1],
        8 => ['fname' => 'Matthias', 'lname' => 'Reim', 'gender' => 1],
        9 => ['fname' => 'Kerstin', 'lname' => 'Ott', 'gender' => 2],
        10 => ['fname' => 'Beatrice', 'lname' => 'Egli', 'gender' => 2],
        11 => ['fname' => 'Maite', 'lname' => 'Kelly', 'gender' => 2],
        12 => ['fname' => 'Marianne', 'lname' => 'Rosenberg', 'gender' => 2],
        13 => ['fname' => 'Udo', 'lname' => 'Juergens', 'gender' => 1],
        14 => ['fname' => 'Howard', 'lname' => 'Carpendale', 'gender' => 1],
        15 => ['fname' => 'Nino', 'lname' => 'DeAngelo', 'gender' => 1],
        16 => ['fname' => 'Semino', 'lname' => 'Rossi', 'gender' => 1],
        17 => ['fname' => 'Christina', 'lname' => 'Stuermer', 'gender' => 2],
        18 => ['fname' => 'Rainhard', 'lname' => 'Fendrich', 'gender' => 1],
        19 => ['fname' => 'Wolfgang', 'lname' => 'Ambros', 'gender' => 1],
        20 => ['fname' => 'Vicky', 'lname' => 'Leandros', 'gender' => 2],
        21 => ['fname' => 'Francine', 'lname' => 'Jordi', 'gender' => 2],
        22 => ['fname' => 'Michelle', 'lname' => 'Singt', 'gender' => 2],
        23 => ['fname' => 'Ramon', 'lname' => 'Roselly', 'gender' => 1],
        24 => ['fname' => 'Ben', 'lname' => 'Zucker', 'gender' => 1],
        25 => ['fname' => 'DJ', 'lname' => 'Oetzi', 'gender' => 1],
    ];

    /**
     * @var array<int, string>
     */
    private const DEMO_CORE_TAG_NAMES = ['Hiking', 'Coffee Brewing', 'Live Music'];

    /**
     * @var array<int, string>
     */
    private const DEMO_EXTRA_TAG_NAMES = [
        'Coding',
        'City Trips',
        'Yoga',
        'Photography',
        'Board Games',
        'Reading',
        'Dog Lover',
        'Urban Gardening',
        'Cinema',
        'Volunteering',
        'Meditation',
        'Language Learning',
    ];

    public function provision(string $plainPassword, bool $includeAdmin = true): void
    {
        DB::transaction(function () use ($plainPassword, $includeAdmin): void {
            $demoUsers = $this->provisionDemoUsers($plainPassword);
            $managedUsers = $demoUsers->values();

            if ($includeAdmin) {
                $managedUsers->push($this->provisionAdminUser($plainPassword));
            }

            $this->provisionProfilesAndSettings($demoUsers, $managedUsers);
            $this->syncDemoMatches($demoUsers);
        });
    }

    /**
     * @return Collection<int, User>
     */
    private function provisionDemoUsers(string $plainPassword): Collection
    {
        $users = collect();
        $verifiedAt = now();

        foreach (range(1, self::DEMO_USER_COUNT) as $index) {
            $identity = $this->demoIdentityForIndex($index);

            $users->push(
                User::query()->updateOrCreate(
                    ['email' => "user{$index}@test.com"],
                    [
                        'fname' => $identity['fname'],
                        'lname' => $identity['lname'],
                        'password' => Hash::make($plainPassword),
                        'email_verified_at' => $verifiedAt,
                        'is_admin' => 0,
                        'deactivated_at' => null,
                        'restricted_until' => null,
                    ]
                )
            );
        }

        return $users->values();
    }

    private function provisionAdminUser(string $plainPassword): User
    {
        return User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'fname' => 'Admin',
                'lname' => 'User',
                'password' => Hash::make($plainPassword),
                'email_verified_at' => now(),
                'is_admin' => 1,
                'deactivated_at' => null,
                'restricted_until' => null,
            ]
        );
    }

    /**
     * @param  Collection<int, User>  $demoUsers
     * @param  Collection<int, User>  $managedUsers
     */
    private function provisionProfilesAndSettings(Collection $demoUsers, Collection $managedUsers): void
    {
        $requiredTagNames = array_values(array_unique(array_merge(self::DEMO_CORE_TAG_NAMES, self::DEMO_EXTRA_TAG_NAMES)));
        $tagIdsByName = InterestTag::query()
            ->whereIn('name', $requiredTagNames)
            ->pluck('id', 'name')
            ->all();

        $missingTags = array_values(array_diff($requiredTagNames, array_keys($tagIdsByName)));
        if (!empty($missingTags)) {
            throw new RuntimeException('Missing required demo interest tags: ' . implode(', ', $missingTags));
        }

        $coreTagIds = array_map(static fn (string $name): int => (int) $tagIdsByName[$name], self::DEMO_CORE_TAG_NAMES);
        $extraTagIds = array_map(static fn (string $name): int => (int) $tagIdsByName[$name], self::DEMO_EXTRA_TAG_NAMES);

        $approvedTagIds = InterestTag::query()
            ->approved()
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (count($approvedTagIds) < 5) {
            throw new RuntimeException('At least 5 approved interest tags are required to provision demo users.');
        }

        $mbtiIds = Mbti::query()
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (empty($mbtiIds)) {
            throw new RuntimeException('No MBTI entries found. Provisioning demo users requires seeded MBTI data.');
        }

        $demoUserIndexById = [];
        foreach ($demoUsers->values() as $index => $demoUser) {
            $demoUserIndexById[(int) $demoUser->id] = (int) $index;
        }

        foreach ($managedUsers->values() as $fallbackIndex => $user) {
            $seed = $demoUserIndexById[(int) $user->id] ?? (100 + (int) $fallbackIndex);
            $birthInput = $this->fakeBirthChartInput($seed);

            $profile = Profile::query()->firstOrNew(['user_id' => $user->id]);
            $profile->fill([
                'username' => $this->usernameFor($user, $seed),
                'display_name' => $this->displayNameFor($user, $seed),
                'biography' => 'Mein Beruf ist Musiker und außerdem bin ich ein Demo-Benutzerprofil, das automatisch erstellt wurde.',
                'birthdate' => $birthInput['birthdate'] . ' ' . $birthInput['birthtime'],
                'gender' => $this->genderForUser($user, $seed),
                'pronouns' => null,
                'location' => $birthInput['birthplace'],
                'mbti_id' => $mbtiIds[$seed % count($mbtiIds)],
                'horoscope_id' => $profile->horoscope_id,
                'interests_user_id' => $user->id,
                'match_weight_interests' => 70,
                'match_weight_mbti' => 20,
                'match_weight_zodiac' => 10,
                'connectify_intention' => 'both',
                'is_monogamous' => false,
                'relationship_style' => ['open_to_anything'],
                'friendship_style' => ['activity_partners'],
            ]);
            $profile->save();

            $anchor = BirthChartMapper::save($profile, $this->fakeBirthChartData($seed), $birthInput);
            $profile->forceFill([
                'horoscope_id' => $anchor->id,
                'birthdate' => $birthInput['birthdate'] . ' ' . $birthInput['birthtime'],
                'location' => $birthInput['birthplace'],
            ])->save();

            if (array_key_exists((int) $user->id, $demoUserIndexById)) {
                $demoIndex = $demoUserIndexById[(int) $user->id];
                $interestTagIds = $this->demoInterestTagIdsForIndex($demoIndex, $coreTagIds, $extraTagIds);
            } else {
                $interestTagIds = array_slice($approvedTagIds, 0, 5);
            }

            $profile->interest_tags()->sync($interestTagIds);

            SettingsUser::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'dark_mode' => false,
                    'high_contrast' => false,
                    'reduce_motion' => false,
                    'font_size' => 'md',
                    'profile_visibility' => 'public',
                    'allow_data_export' => true,
                    'allow_profile_deactivation' => true,
                    'allow_profile_deletion' => true,
                    'preferred_genders' => null,
                    'connection_type' => 'both',
                    'connection_filter' => null,
                    'locale' => 'de',
                ]
            );
        }
    }

    /**
     * @param  Collection<int, User>  $demoUsers
     */
    private function syncDemoMatches(Collection $demoUsers): void
    {
        $demoUserIds = $demoUsers->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
        $count = count($demoUserIds);

        if ($count < 2) {
            return;
        }

        Matching::query()
            ->where(function ($query) use ($demoUserIds): void {
                $query->whereIn('user_id_1', $demoUserIds)
                    ->orWhereIn('user_id_2', $demoUserIds);
            })
            ->delete();

        $baseMatchedAt = CarbonImmutable::create(2026, 1, 15, 12, 0, 0, 'UTC');

        for ($index = 0; $index < $count; $index++) {
            $matchedAt = $baseMatchedAt->addMinutes($index);

            Matching::query()->create([
                'user_id_1' => $demoUserIds[$index],
                'user_id_2' => $demoUserIds[($index + 1) % $count],
                'status' => Matching::STATUS_ACCEPTED,
                'matched_at' => $matchedAt,
                'initiated_at' => $matchedAt->subMinutes(10),
                'match_points' => 82 + ($index % 8),
            ]);
        }
    }

    private function usernameFor(User $user, int $seed): string
    {
        if (str_starts_with($user->email, 'user') && str_ends_with($user->email, '@test.com')) {
            $name = strstr($user->email, '@', true) ?: ('demo' . $seed);
        } elseif ($user->is_admin) {
            $name = 'admin_user';
        } else {
            $name = 'demo_profile_' . $seed;
        }

        return substr($name, 0, 20);
    }

    private function displayNameFor(User $user, int $seed): string
    {
        $identity = $this->demoIdentityForUser($user);
        if ($identity !== null) {
            return substr(trim($identity['fname'] . ' ' . $identity['lname']), 0, 25);
        }

        if ($user->is_admin) {
            return 'Admin User';
        }

        return substr(trim($user->fname . ' ' . ($user->lname ?? '')), 0, 25);
    }

    /**
     * @return array{fname:string,lname:string,gender:int}
     */
    private function demoIdentityForIndex(int $index): array
    {
        if (array_key_exists($index, self::DEMO_IDENTITIES)) {
            return self::DEMO_IDENTITIES[$index];
        }

        return [
            'fname' => "Demo{$index}",
            'lname' => 'User',
            'gender' => 0,
        ];
    }

    /**
     * @return array{fname:string,lname:string,gender:int}|null
     */
    private function demoIdentityForUser(User $user): ?array
    {
        if (preg_match('/^user([1-9][0-9]*)@test\\.com$/', $user->email, $matches) !== 1) {
            return null;
        }

        $index = (int) $matches[1];

        return $this->demoIdentityForIndex($index);
    }

    /**
     * @param  array<int, int>  $coreTagIds
     * @param  array<int, int>  $extraTagIds
     * @return array<int, int>
     */
    private function demoInterestTagIdsForIndex(int $demoIndex, array $coreTagIds, array $extraTagIds): array
    {
        $pairs = [];
        $extraCount = count($extraTagIds);

        for ($i = 0; $i < $extraCount; $i++) {
            for ($j = $i + 1; $j < $extraCount; $j++) {
                $pairs[] = [$extraTagIds[$i], $extraTagIds[$j]];
            }
        }

        if (empty($pairs)) {
            throw new RuntimeException('Unable to build demo interest pairs: not enough extra tags.');
        }

        $pair = $pairs[$demoIndex % count($pairs)];

        return array_values(array_unique([
            ...$coreTagIds,
            (int) $pair[0],
            (int) $pair[1],
        ]));
    }

    private function genderForUser(User $user, int $seed): int
    {
        $identity = $this->demoIdentityForUser($user);
        if ($identity !== null) {
            return $identity['gender'];
        }

        if ($user->is_admin) {
            return 1;
        }

        return $seed % 3;
    }

    /**
     * @return array{birthdate:string,birthtime:string,birthplace:string,timezone:string}
     */
    private function fakeBirthChartInput(int $seed): array
    {
        $cities = [
            'Vienna, Austria',
            'Berlin, Germany',
            'Paris, France',
            'Madrid, Spain',
            'Rome, Italy',
            'Prague, Czechia',
        ];

        $birthMoment = CarbonImmutable::create(1995, 1, 1, 12, 0, 0, 'UTC')->addDays($seed * 37);

        return [
            'birthdate' => $birthMoment->setTimezone('Europe/Vienna')->format('Y-m-d'),
            'birthtime' => $birthMoment->setTimezone('Europe/Vienna')->format('H:i'),
            'birthplace' => $cities[$seed % count($cities)],
            'timezone' => 'Europe/Vienna',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fakeBirthChartData(int $seed): array
    {
        $signs = ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
        $planetNames = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Uranus', 'Neptune', 'Pluto'];
        $extendedNames = ['N Node', 'Lilith', 'Chiron'];
        $aspectTypes = ['trine', 'sextile', 'conjunction', 'square', 'opposition', 'quincunx'];

        $planets = [];
        foreach ($planetNames as $index => $name) {
            $longitude = fmod(($seed * 23.7) + ($index * 29.4), 360.0);
            $signIndex = (int) floor($longitude / 30);

            $planets[] = [
                'name' => $name,
                'sign' => $signs[$signIndex],
                'degree' => round(fmod($longitude, 30.0), 2),
                'house' => ($index % 12) + 1,
                'retrograde' => in_array($name, ['Mercury', 'Saturn', 'Uranus'], true) && (($seed + $index) % 3 === 0),
                'longitude' => round($longitude, 2),
            ];
        }

        $extendedPoints = [];
        foreach ($extendedNames as $index => $name) {
            $longitude = fmod(($seed * 31.1) + ($index * 47.5) + 13.0, 360.0);
            $signIndex = (int) floor($longitude / 30);

            $extendedPoints[] = [
                'name' => $name,
                'sign' => $signs[$signIndex],
                'degree' => round(fmod($longitude, 30.0), 2),
                'house' => (($index + 9) % 12) + 1,
                'retrograde' => false,
                'longitude' => round($longitude, 2),
            ];
        }

        $houses = [];
        for ($house = 1; $house <= 12; $house++) {
            $cusp = fmod(($seed * 19.5) + (($house - 1) * 30), 360.0);
            $houses[$house] = [
                'sign' => $signs[(int) floor($cusp / 30)],
                'degree' => round(fmod($cusp, 30.0), 2),
                'cusp' => round($cusp, 2),
            ];
        }

        $aspects = [];
        $aspectPairs = [
            ['Sun', 'Moon'],
            ['Sun', 'Venus'],
            ['Moon', 'Mars'],
            ['Mercury', 'Mercury'],
            ['Venus', 'Mars'],
            ['Sun', 'Jupiter'],
        ];

        foreach ($aspectPairs as $index => [$planet1, $planet2]) {
            $aspects[] = [
                'planet1' => $planet1,
                'planet2' => $planet2,
                'type' => $aspectTypes[($seed + $index) % count($aspectTypes)],
                'glyph' => '',
                'orb' => round((($seed + $index) % 8) + 0.35, 2),
                'applying' => (bool) (($seed + $index) % 2),
            ];
        }

        $baseDate = CarbonImmutable::create(1995, 1, 1, 12, 0, 0, 'UTC')->addDays($seed * 37);

        return [
            'planets' => $planets,
            'extended_points' => $extendedPoints,
            'houses' => $houses,
            'aspects' => $aspects,
            'chart_info' => [
                'location' => null,
                'timezone' => 'Europe/Vienna',
                'datetime_utc' => $baseDate->toIso8601String(),
                'julian_day' => 2450000 + ($seed * 13.37),
                'sidereal_time' => sprintf('%02d:%02d', (8 + $seed) % 24, ($seed * 9) % 60),
            ],
            '_raw' => [
                'angles' => [
                    'ASC' => round(fmod(($seed * 18.2) + 90.0, 360.0), 2),
                    'MC' => round(fmod(($seed * 21.4) + 180.0, 360.0), 2),
                ],
                'moon_phase' => [
                    'name' => ['New Moon', 'Waxing Crescent', 'First Quarter', 'Waxing Gibbous', 'Full Moon', 'Waning Gibbous', 'Last Quarter', 'Waning Crescent'][$seed % 8],
                    'angle' => round(fmod($seed * 41.5, 360.0), 2),
                ],
                'sect' => $seed % 2 === 0 ? 'day' : 'night',
                'house_system' => 'PLACIDUS',
                'location' => [
                    'lat' => 48.2082 + ($seed * 0.11),
                    'lon' => 16.3738 + ($seed * 0.07),
                ],
            ],
        ];
    }
}
