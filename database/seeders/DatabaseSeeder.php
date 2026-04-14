<?php

namespace Database\Seeders;

use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\HoroscopeType;
use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\Mbti;
use App\Support\DemoAccountProvisioner;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ($this->mbtiTypes() as $type) {
            Mbti::query()->firstOrCreate(['type' => $type]);
        }

        foreach ($this->horoscopeSigns() as $sign) {
            HoroscopeSign::query()->firstOrCreate(['name' => $sign]);
        }

        foreach ($this->horoscopeTypes() as $type) {
            HoroscopeType::query()->firstOrCreate(['name' => $type]);
        }

        foreach (HoroscopeSign::query()->get(['id']) as $sign) {
            foreach (HoroscopeType::query()->get(['id']) as $type) {
                Horoscope::query()->firstOrCreate([
                    'hs_id' => $sign->id,
                    'ht_id' => $type->id,
                ]);
            }
        }

        foreach ($this->interestCatalogue() as $categoryName => $categoryData) {
            $category = InterestCategory::query()->firstOrCreate(
                ['name' => $categoryName],
                ['definition' => $categoryData['definition']]
            );

            $category->forceFill(['definition' => $categoryData['definition']])->save();

            foreach ($categoryData['tags'] as $tagName) {
                InterestTag::query()->updateOrCreate(
                    [
                        'name' => $tagName,
                        'category_id' => $category->id,
                    ],
                    [
                        'definition' => null,
                        'approval_status' => InterestTag::STATUS_APPROVED,
                    ]
                );
            }
        }

        app(DemoAccountProvisioner::class)->provision('Kennwort1', true);
    }

    /**
     * @return array<int, string>
     */
    private function mbtiTypes(): array
    {
        return [
            'INTJ', 'INTP', 'ENTJ', 'ENTP',
            'INFJ', 'INFP', 'ENFJ', 'ENFP',
            'ISTJ', 'ISFJ', 'ESTJ', 'ESFJ',
            'ISTP', 'ISFP', 'ESTP', 'ESFP',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function horoscopeSigns(): array
    {
        return ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
    }

    /**
     * @return array<int, string>
     */
    private function horoscopeTypes(): array
    {
        return ['Sun', 'Moon', 'Rising'];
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
}
