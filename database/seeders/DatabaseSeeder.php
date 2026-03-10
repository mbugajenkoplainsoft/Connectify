<?php

namespace Database\Seeders;

use App\Models\User;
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
        $categories = ['Sports','Music','Movies','Art','Technology','Travel'];
        foreach ($categories as $cat) {
            \App\Models\InterestCategory::create(['name' => $cat]);
        }
        $tags = ['Hiking','Gaming','Cooking','Photography','Reading','Dancing','Coding','Yoga','Cycling','Swimming'];
        foreach ($tags as $tag) {
            \App\Models\InterestTag::create([
                'name' => $tag,
                'approval_status' => 1,
                'category_id' => \App\Models\InterestCategory::inRandomOrder()->first()->id,
            ]);
        }

        // ---------- users and related records ----------

        // create a bunch of non‑admin users
        $users = \Database\Factories\UserFactory::new()->count(9)->create();

        // one admin account; password in plain text is "Kennwort1"
        $admin = \Database\Factories\UserFactory::new()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'is_admin' => 1,
            'password' => bcrypt('Kennwort1'),
        ]);

        // create profiles and attach interests, settings
        foreach (User::all() as $user) {
            $uname = strtolower(str_replace(' ', '_', $user->name));
            $uname = substr($uname, 0, 20); // profile.username column max 20
            $display = substr($user->name, 0, 25); // display_name column max 25

            $profile = \Database\Factories\ProfileFactory::new()->create([
                'user_id' => $user->id,
                'username' => $uname,
                'display_name' => $display,
                'gender' => rand(0,2),
                'mbti_id' => \App\Models\Mbti::inRandomOrder()->first()->id,
                'horoscope_id' => \App\Models\Horoscope::inRandomOrder()->first()->id,
                'interests_user_id' => $user->id,
                'match_weight_interests' => 70,
                'match_weight_mbti' => 20,
                'match_weight_zodiac' => 10,
            ]);

            $profile->interest_tags()
                    ->attach(\App\Models\InterestTag::inRandomOrder()->limit(5)->pluck('id')->toArray());

            \App\Models\SettingsUser::create([
                'user_id' => $user->id,
                'dark_mode' => (bool) rand(0, 1),
                'high_contrast' => (bool) rand(0, 1),
                'reduce_motion' => (bool) rand(0, 1),
                'font_size' => collect(['sm', 'md', 'lg', 'xl'])->random(),
                'profile_visibility' => collect(['public', 'matches_only', 'private'])->random(),
                'allow_data_export' => true,
                'allow_profile_deactivation' => true,
                'allow_profile_deletion' => true,
            ]);
        }

        // ---------- matching records ----------
        $users = User::all();
        for ($i = 0; $i < 20; $i++) {
            $u1 = $users->random();
            $u2 = $users->where('id', '!=', $u1->id)->random();
            \App\Models\Matching::create([
                'user_id_1' => $u1->id,
                'user_id_2' => $u2->id,
                'status' => rand(0,2),
                'matched_at' => now(),
                'initiated_at' => now(),
                'match_points' => rand(0,100)/100,
            ]);
        }
    }
}
