<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $timestamp = now();

            foreach ($this->interestCatalogue() as $categoryName => $categoryData) {
                $categoryRow = DB::table('interest_categories')
                    ->where('name', $categoryName)
                    ->orderBy('id')
                    ->first();

                if ($categoryRow) {
                    $categoryId = (int) $categoryRow->id;

                    DB::table('interest_categories')
                        ->where('id', $categoryId)
                        ->update([
                            'definition' => $categoryData['definition'],
                            'updated_at' => $timestamp,
                        ]);
                } else {
                    $categoryId = DB::table('interest_categories')->insertGetId([
                        'name' => $categoryName,
                        'definition' => $categoryData['definition'],
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                }

                foreach ($categoryData['tags'] as $tagName) {
                    $tagRow = DB::table('interest_tags')
                        ->where('name', $tagName)
                        ->orderBy('id')
                        ->first();

                    if ($tagRow) {
                        DB::table('interest_tags')
                            ->where('id', (int) $tagRow->id)
                            ->update([
                                'category_id' => $categoryId,
                                'approval_status' => 1,
                                'updated_at' => $timestamp,
                            ]);
                    } else {
                        DB::table('interest_tags')->insert([
                            'name' => $tagName,
                            'definition' => null,
                            'approval_status' => 1,
                            'category_id' => $categoryId,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Keep catalogue data on rollback to avoid accidental data loss in production.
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
};
