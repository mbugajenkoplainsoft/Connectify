<?php

namespace App\Http\Controllers;

use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\HoroscopeType;
use App\Models\Profile;
use App\Models\SettingsUser;
use App\Support\ZodiacSignResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(): View
    {
        return view('onboarding.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $intention = $request->input('connectify_intention');

        $validated = $request->validate([
            'username'              => ['required', 'string', 'min:3', 'max:20', 'alpha_dash', 'unique:profiles,username'],
            'display_name'          => ['required', 'string', 'max:25'],
            'gender'                => ['required', 'integer', 'between:0,4'],
            'pronouns'              => ['nullable', 'string', 'max:100'],
            'birthdate'             => ['required', 'date', 'before:-18 years'],
            'location'              => ['nullable', 'string', 'max:100'],

            'connectify_intention'  => ['required', Rule::in(['relationship', 'friendship', 'both'])],
            'is_monogamous'         => [
                Rule::when(in_array($intention, ['relationship', 'both']), ['required', 'boolean']),
            ],
            'relationship_style'    => [
                Rule::when(in_array($intention, ['relationship', 'both']), ['required', 'array', 'min:1']),
                Rule::when(!in_array($intention, ['relationship', 'both']), ['nullable', 'array']),
            ],
            'relationship_style.*'  => [Rule::in(['long_term', 'short_term', 'based_on_vibes', 'open_to_anything'])],
            'friendship_style'      => [
                Rule::when(in_array($intention, ['friendship', 'both']), ['required', 'array', 'min:1']),
                Rule::when(!in_array($intention, ['friendship', 'both']), ['nullable', 'array']),
            ],
            'friendship_style.*'    => [Rule::in(['long_friendship', 'activity_partners', 'language_exchange', 'online_friends'])],

            'preferred_genders'     => ['required', 'array', 'min:1'],
            'preferred_genders.*'   => [Rule::in(['woman', 'man', 'non_binary', 'any'])],

            'match_weight_zodiac'   => ['required', 'integer', 'min:0', 'max:100'],
            'match_weight_mbti'     => ['required', 'integer', 'min:0', 'max:100'],
            'match_weight_interests'=> ['required', 'integer', 'min:0', 'max:100'],
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $signName = ZodiacSignResolver::fromBirthdate($validated['birthdate']);
        $sunType = HoroscopeType::firstOrCreate(['name' => 'Sun']);
        $sunSign = HoroscopeSign::firstOrCreate(['name' => $signName]);
        $horoscope = Horoscope::firstOrCreate([
            'hs_id' => $sunSign->id,
            'ht_id' => $sunType->id,
            'parent_id' => null,
            'is_full_chart' => false,
        ]);

        Profile::create([
            'user_id'               => $user->id,
            'username'              => $validated['username'],
            'display_name'          => $validated['display_name'],
            'gender'                => $validated['gender'],
            'pronouns'              => $validated['pronouns'] ?? null,
            'birthdate'             => $validated['birthdate'],
            'location'              => $validated['location'] ?? null,
            'connectify_intention'  => $validated['connectify_intention'],
            'is_monogamous'         => $validated['is_monogamous'] ?? null,
            'relationship_style'    => $validated['relationship_style'] ?? null,
            'friendship_style'      => $validated['friendship_style'] ?? null,
            'horoscope_id'          => $horoscope->id,
            'interests_user_id'     => $user->id,
            'match_weight_zodiac'   => $validated['match_weight_zodiac'],
            'match_weight_mbti'     => $validated['match_weight_mbti'],
            'match_weight_interests'=> $validated['match_weight_interests'],
        ]);

        $connectionType = match($validated['connectify_intention']) {
            'relationship' => 'romantic',
            'friendship'   => 'platonic',
            default        => 'both',
        };

        SettingsUser::updateOrCreate(
            ['user_id' => $user->id],
            [
                'preferred_genders' => $validated['preferred_genders'],
                'connection_type'   => $connectionType,
            ]
        );

        return redirect()->route('hub');
    }
}
