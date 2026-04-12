<?php

namespace Database\Seeders;

use App\Helpers\BirthChartMapper;
use App\Models\Matching;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // ---------- reference / lookup data ----------

        // MBTI types (just sample list)
        $mbti = ['INTJ','INTP','ENTJ','ENTP','INFJ','INFP','ENFJ','ENFP','ISTJ','ISFJ','ESTJ','ESFJ','ISTP','ISFP','ESTP','ESFP'];
        foreach ($mbti as $type) {
            \App\Models\Mbti::create(['type' => $type]);
        }

        // Horoscope signs and types
        $signs = ['Aries','Taurus','Gemini','Cancer','Leo','Virgo','Libra','Scorpio','Sagittarius','Capricorn','Aquarius','Pisces'];
        foreach ($signs as $sign) {
            \App\Models\HoroscopeSign::create(['name' => $sign]);
        }
        $types = ['Sun','Moon','Rising'];
        foreach ($types as $t) {
            \App\Models\HoroscopeType::create(['name' => $t]);
        }
        // create catalogue of horoscope entries (every sign x type)
        foreach (\App\Models\HoroscopeSign::all() as $sign) {
            foreach (\App\Models\HoroscopeType::all() as $ht) {
                \App\Models\Horoscope::create([
                    'hs_id' => $sign->id,
                    'ht_id' => $ht->id,
                ]);
            }
        }

        // interest categories & tags
        $catalogue = $this->interestCatalogue();
        foreach ($catalogue as $categoryName => $categoryData) {
            $category = \App\Models\InterestCategory::query()->firstOrCreate(
                ['name' => $categoryName],
                ['definition' => $categoryData['definition']]
            );

            foreach ($categoryData['tags'] as $tagName) {
                \App\Models\InterestTag::query()->updateOrCreate(
                    [
                        'name' => $tagName,
                        'category_id' => $category->id,
                    ],
                    [
                        'definition' => null,
                        'approval_status' => \App\Models\InterestTag::STATUS_APPROVED,
                    ]
                );
            }
        }

        // ---------- users and related records ----------

        // create a bunch of non‑admin users
        $demoUsers = collect();
        foreach (range(1, 9) as $index) {
            $demoUsers->push(\Database\Factories\UserFactory::new()->create([
                'email' => "user{$index}@test.com",
                'password' => bcrypt('Kennwort1'),
            ]));
        }

        // one admin account; password in plain text is "Kennwort1"
        \Database\Factories\UserFactory::new()->create([
            'fname' => 'Admin',
            'lname' => 'User',
            'email' => 'admin@example.com',
            'is_admin' => 1,
            'password' => bcrypt('Kennwort1'),
        ]);

        $demoCoreTagNames = ['Hiking', 'Coffee Brewing', 'Live Music'];
        $demoExtraTagNames = [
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

        $requiredDemoTagNames = array_values(array_unique(array_merge($demoCoreTagNames, $demoExtraTagNames)));
        $demoTagIdsByName = \App\Models\InterestTag::query()
            ->whereIn('name', $requiredDemoTagNames)
            ->pluck('id', 'name')
            ->all();

        $missingDemoTags = array_values(array_diff($requiredDemoTagNames, array_keys($demoTagIdsByName)));
        if (!empty($missingDemoTags)) {
            throw new \RuntimeException('Missing seeded demo interest tags: ' . implode(', ', $missingDemoTags));
        }

        $demoCoreTagIds = array_map(
            static fn (string $name): int => (int) $demoTagIdsByName[$name],
            $demoCoreTagNames
        );
        $demoExtraTagIds = array_map(
            static fn (string $name): int => (int) $demoTagIdsByName[$name],
            $demoExtraTagNames
        );
        $demoUserIndexById = [];
        foreach ($demoUsers->pluck('id')->values()->all() as $index => $id) {
            $demoUserIndexById[(int) $id] = $index;
        }

        // create profiles and attach interests, settings
        foreach (User::query()->orderBy('id')->get() as $user) {
            $uname = strtolower(str_replace(' ', '_', $user->fname));
            $uname = substr($uname, 0, 20); // profile.username column max 20
            $display = substr($user->fname, 0, 25); // display_name column max 25

            $profile = \Database\Factories\ProfileFactory::new()->create([
                'user_id' => $user->id,
                'username' => $uname,
                'display_name' => $display,
                'gender' => rand(0,2),
                'mbti_id' => \App\Models\Mbti::inRandomOrder()->first()->id,
                'horoscope_id' => null,
                'interests_user_id' => $user->id,
                'match_weight_interests' => 70,
                'match_weight_mbti' => 20,
                'match_weight_zodiac' => 10,
                'connectify_intention' => 'both',
                'is_monogamous' => false,
                'relationship_style' => ['open_to_anything'],
                'friendship_style' => ['activity_partners'],
            ]);

            $chartInput = $this->fakeBirthChartInput($user->id);
            $anchor = BirthChartMapper::save(
                $profile,
                $this->fakeBirthChartData($user->id),
                $chartInput,
            );

            $profile->update([
                'horoscope_id' => $anchor->id,
                'birthdate' => $chartInput['birthdate'] . ' ' . $chartInput['birthtime'],
                'location' => $chartInput['birthplace'],
            ]);

            if (array_key_exists($user->id, $demoUserIndexById)) {
                $demoIndex = $demoUserIndexById[$user->id];
                $firstExtra = $demoExtraTagIds[$demoIndex % count($demoExtraTagIds)];
                $secondExtra = $demoExtraTagIds[($demoIndex + 5) % count($demoExtraTagIds)];

                $interestTagIds = array_values(array_unique([
                    ...$demoCoreTagIds,
                    $firstExtra,
                    $secondExtra,
                ]));
            } else {
                $interestTagIds = \App\Models\InterestTag::query()
                    ->approved()
                    ->inRandomOrder()
                    ->limit(5)
                    ->pluck('id')
                    ->toArray();
            }

            $profile->interest_tags()->attach($interestTagIds);

            \App\Models\SettingsUser::create([
                'user_id' => $user->id,
                'dark_mode' => false,
                'high_contrast' => false,
                'reduce_motion' => false,
                'font_size' => collect(['sm', 'md', 'lg', 'xl'])->random(),
                'profile_visibility' => 'public',
                'allow_data_export' => true,
                'allow_profile_deactivation' => true,
                'allow_profile_deletion' => true,
                'connection_type' => 'both',
                'connection_filter' => null,
            ]);
        }

        // ---------- matching records ----------
        $this->createGuaranteedDemoMatches($demoUsers);
    }

    /**
     * @return array<string, array{definition:string,tags:array<int,string>}>
     */
    private function interestCatalogue(): array
    {
        return [
            'Outdoor & Adventure' => [
                'definition' => 'Outdoor activities and adventure pursuits.',
                'tags' => ['Hiking', 'Camping', 'Bouldering', 'Trail Running', 'Mountain Biking', 'Kayaking', 'Climbing', 'Backpacking'],
            ],
            'Fitness & Movement' => [
                'definition' => 'Physical training, movement, and exercise habits.',
                'tags' => ['Strength Training', 'Pilates', 'CrossFit', 'Running', 'Swimming', 'Calisthenics', 'Dance Fitness', 'Mobility Work'],
            ],
            'Arts & Creativity' => [
                'definition' => 'Creative expression across visual and written arts.',
                'tags' => ['Painting', 'Illustration', 'Pottery', 'Creative Writing', 'Photography', 'Digital Art', 'Filmmaking', 'Graphic Design'],
            ],
            'Music & Audio' => [
                'definition' => 'Music listening, performance, and audio creation.',
                'tags' => ['Live Music', 'Singing', 'DJing', 'Songwriting', 'Vinyl Collecting', 'Music Production', 'Piano', 'Guitar'],
            ],
            'Film & Series' => [
                'definition' => 'Movies, series, and storytelling on screen.',
                'tags' => ['Cinema', 'Documentaries', 'Indie Films', 'Sci-Fi Series', 'Anime', 'Short Films', 'Film Analysis', 'Screenwriting'],
            ],
            'Gaming & Play' => [
                'definition' => 'Digital and tabletop games for play and strategy.',
                'tags' => ['PC Gaming', 'Console Gaming', 'Board Games', 'Tabletop RPG', 'Strategy Games', 'Co-op Games', 'Esports', 'Game Development'],
            ],
            'Food & Culinary' => [
                'definition' => 'Cooking, drinks, and food discovery interests.',
                'tags' => ['Cooking', 'Baking', 'Coffee Brewing', 'Brunch Spots', 'Vegan Recipes', 'Street Food', 'Mixology', 'Wine Tasting'],
            ],
            'Tech & Innovation' => [
                'definition' => 'Technology trends, tools, and product building.',
                'tags' => ['Coding', 'AI Tools', 'Startups', 'Cybersecurity', 'Robotics', 'Open Source', 'UX Design', 'Product Building'],
            ],
            'Learning & Knowledge' => [
                'definition' => 'Continuous learning and knowledge exploration.',
                'tags' => ['Reading', 'Podcasts', 'Language Learning', 'Psychology', 'Philosophy', 'History', 'Science News', 'Book Clubs'],
            ],
            'Travel & Culture' => [
                'definition' => 'Travel experiences and cultural exploration.',
                'tags' => ['City Trips', 'Backpack Travel', 'Road Trips', 'Museums', 'Cultural Festivals', 'Architecture', 'Local Food Tours', 'Travel Photography'],
            ],
            'Community & Social' => [
                'definition' => 'Social engagement, events, and community work.',
                'tags' => ['Volunteering', 'Networking Events', 'Meetups', 'Community Projects', 'Mentoring', 'Debate Clubs', 'Public Speaking', 'Charity Runs'],
            ],
            'Mindfulness & Wellbeing' => [
                'definition' => 'Mental wellness, reflection, and mindful routines.',
                'tags' => ['Meditation', 'Yoga', 'Breathwork', 'Journaling', 'Therapy Awareness', 'Nature Walks', 'Sound Baths', 'Healthy Habits'],
            ],
            'Pets & Animals' => [
                'definition' => 'Pet care and interests around animals.',
                'tags' => ['Dog Lover', 'Cat Lover', 'Horse Riding', 'Animal Welfare', 'Birdwatching', 'Aquarium Keeping', 'Pet Training', 'Wildlife Conservation'],
            ],
            'Sustainability & Nature' => [
                'definition' => 'Sustainable habits and environmental interests.',
                'tags' => ['Zero Waste', 'Thrifting', 'Urban Gardening', 'Recycling', 'Climate Action', 'Plant Care', 'Eco Travel', 'Sustainable Fashion'],
            ],
            'Lifestyle & Home' => [
                'definition' => 'Daily lifestyle preferences and home interests.',
                'tags' => ['Fashion Styling', 'Interior Design', 'DIY Projects', 'Collecting', 'Astrology', 'Tarot', 'Home Improvement', 'Minimalism'],
            ],
        ];
    }

    private function createGuaranteedDemoMatches(Collection $demoUsers): void
    {
        $count = $demoUsers->count();

        if ($count < 3) {
            return;
        }

        // A closed loop gives every demo account two accepted chat partners.
        for ($index = 0; $index < $count; $index++) {
            $requester = $demoUsers->get($index);
            $recipient = $demoUsers->get(($index + 1) % $count);

            Matching::create([
                'user_id_1' => $requester->id,
                'user_id_2' => $recipient->id,
                'status' => Matching::STATUS_ACCEPTED,
                'matched_at' => now()->subMinutes($count - $index),
                'initiated_at' => now()->subMinutes($count - $index + 10),
                'match_points' => 82 + ($index % 8),
            ]);
        }
    }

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

        return [
            'birthdate' => now()->subYears(20 + ($seed % 12))->subDays($seed * 17)->format('Y-m-d'),
            'birthtime' => sprintf('%02d:%02d', 6 + ($seed % 12), ($seed * 7) % 60),
            'birthplace' => $cities[$seed % count($cities)],
            'timezone' => 'Europe/Vienna',
        ];
    }

    private function fakeBirthChartData(int $seed): array
    {
        $signs = ['Aries','Taurus','Gemini','Cancer','Leo','Virgo','Libra','Scorpio','Sagittarius','Capricorn','Aquarius','Pisces'];
        $planetNames = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Uranus', 'Neptune', 'Pluto'];
        $extendedNames = ['N Node', 'Lilith', 'Chiron'];
        $aspectTypes = ['trine', 'sextile', 'conjunction', 'square', 'opposition', 'quincunx'];

        $planets = [];
        foreach ($planetNames as $index => $name) {
            $longitude = fmod(($seed * 23.7) + ($index * 29.4), 360);
            $signIndex = (int) floor($longitude / 30);

            $planets[] = [
                'name' => $name,
                'sign' => $signs[$signIndex],
                'degree' => round(fmod($longitude, 30), 2),
                'house' => ($index % 12) + 1,
                'retrograde' => in_array($name, ['Mercury', 'Saturn', 'Uranus'], true) && (($seed + $index) % 3 === 0),
                'longitude' => round($longitude, 2),
            ];
        }

        $extendedPoints = [];
        foreach ($extendedNames as $index => $name) {
            $longitude = fmod(($seed * 31.1) + ($index * 47.5) + 13, 360);
            $signIndex = (int) floor($longitude / 30);

            $extendedPoints[] = [
                'name' => $name,
                'sign' => $signs[$signIndex],
                'degree' => round(fmod($longitude, 30), 2),
                'house' => (($index + 9) % 12) + 1,
                'retrograde' => false,
                'longitude' => round($longitude, 2),
            ];
        }

        $houses = [];
        for ($house = 1; $house <= 12; $house++) {
            $cusp = fmod(($seed * 19.5) + (($house - 1) * 30), 360);
            $houses[$house] = [
                'sign' => $signs[(int) floor($cusp / 30)],
                'degree' => round(fmod($cusp, 30), 2),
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

        return [
            'planets' => $planets,
            'extended_points' => $extendedPoints,
            'houses' => $houses,
            'aspects' => $aspects,
            'chart_info' => [
                'location' => null,
                'timezone' => 'Europe/Vienna',
                'datetime_utc' => now()->subYears(20 + ($seed % 12))->subDays($seed * 17)->setTime(12, 0)->utc()->toIso8601String(),
                'julian_day' => 2450000 + ($seed * 13.37),
                'sidereal_time' => sprintf('%02d:%02d', (8 + $seed) % 24, ($seed * 9) % 60),
            ],
            '_raw' => [
                'angles' => [
                    'ASC' => round(fmod(($seed * 18.2) + 90, 360), 2),
                    'MC' => round(fmod(($seed * 21.4) + 180, 360), 2),
                ],
                'moon_phase' => [
                    'name' => ['New Moon', 'Waxing Crescent', 'First Quarter', 'Waxing Gibbous', 'Full Moon', 'Waning Gibbous', 'Last Quarter', 'Waning Crescent'][$seed % 8],
                    'angle' => round(fmod($seed * 41.5, 360), 2),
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
