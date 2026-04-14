<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Horoscope;
use App\Models\HoroscopeSign;
use App\Models\HoroscopeType;
use App\Models\InterestCategory;
use App\Models\InterestTag;
use App\Models\Mbti;
use App\Models\Matching;
use App\Models\Message;
use App\Models\Profile;
use App\Models\SettingsUser;
use App\Support\ZodiacSignResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HubProfileController extends Controller
{
    private function resolveDefaultSunHoroscopeId(string $birthdate): int
    {
        $signName = ZodiacSignResolver::fromBirthdate($birthdate);
        $sunType = HoroscopeType::firstOrCreate(['name' => 'Sun']);
        $sunSign = HoroscopeSign::firstOrCreate(['name' => $signName]);

        $horoscope = Horoscope::firstOrCreate([
            'hs_id' => $sunSign->id,
            'ht_id' => $sunType->id,
            'parent_id' => null,
            'is_full_chart' => false,
        ]);

        return $horoscope->id;
    }

    private function getOrCreateProfile(): Profile
    {
        $user = Auth::user();

        return Profile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'username'          => strtolower(preg_replace('/\s+/', '_', $user->fname)),
                'display_name'      => $user->fname,
                'biography'         => null,
                'birthdate'         => now()->subYears(18)->startOfDay(),
                'gender'            => 0,
                'pronouns'          => null,
                'location'          => null,
                'interests_user_id' => $user->id,
            ]
        );
    }

    private function getOrCreateSettings(): SettingsUser
    {
        return SettingsUser::firstOrCreate(
            [
                'user_id' => Auth::id(),
            ],
            [
                'dark_mode' => false,
                'high_contrast' => false,
                'reduce_motion' => false,
                'font_size' => 'md',
                'profile_visibility' => 'public',
                'allow_data_export' => true,
                'allow_profile_deactivation' => true,
                'allow_profile_deletion' => true,
            ]
        );
    }

    public function index(): View
    {
        $profile = $this->getOrCreateProfile();
        $profile->load(['mbti', 'horoscope.horoscope_sign', 'interest_tags']);
        $settings = $this->getOrCreateSettings();

        return view('hub.profile.index', compact('profile', 'settings'));
    }

    public function show(): View
    {
        $profile = $this->getOrCreateProfile();
        $profile->load(['mbti', 'horoscope.horoscope_sign', 'horoscope.horoscope_type', 'interest_tags']);

        return view('hub.profile.show', compact('profile'));
    }

    public function editProfile(): View
    {
        $profile        = $this->getOrCreateProfile();
        $profile->load(['mbti', 'horoscope.horoscope_sign']);
        $mbtiTypes      = Mbti::orderBy('type')->get();
        $horoscopeSigns = HoroscopeSign::orderBy('id')->get();

        return view('hub.profile.edit', compact('profile', 'mbtiTypes', 'horoscopeSigns'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $profile  = $this->getOrCreateProfile();
        $intention = $profile->connectify_intention;

        $validated = $request->validate([
            'username'             => 'required|string|max:20|alpha_dash',
            'display_name'         => 'required|string|max:25',
            'biography'            => 'nullable|string|max:100',
            'pronouns'             => 'nullable|string|max:100',
            'location'             => 'nullable|string|max:100',
            'prompts'              => 'nullable|array',
            'prompts.*'            => 'nullable|string|max:200',
            'mbti_id'              => 'nullable|integer|exists:mbti,id',
            'horoscope_sign_id'    => 'nullable|integer|exists:horoscope_signs,id',
            'is_monogamous'        => ['nullable', 'boolean'],
            'relationship_style'   => ['nullable', 'array'],
            'relationship_style.*' => ['in:long_term,short_term,based_on_vibes,open_to_anything'],
            'friendship_style'     => ['nullable', 'array'],
            'friendship_style.*'   => ['in:long_friendship,activity_partners,language_exchange,online_friends'],
        ]);

        // Resolve horoscope (default to Sun sign type)
        $horoscopeId = null;
        if (!empty($validated['horoscope_sign_id'])) {
            $sunType     = HoroscopeType::first();
            $horoscope   = Horoscope::firstOrCreate([
                'hs_id' => (int) $validated['horoscope_sign_id'],
                'ht_id' => $sunType ? $sunType->id : 1,
            ]);
            $horoscopeId = $horoscope->id;
        }

        $profile->update([
            'username'             => $validated['username'],
            'display_name'         => $validated['display_name'],
            'biography'            => $validated['biography'],
            'pronouns'             => $validated['pronouns'],
            'location'             => $validated['location'],
            'prompts'              => array_filter($validated['prompts'] ?? [], fn($v) => $v !== null && $v !== ''),
            'mbti_id'              => $validated['mbti_id'] ?? $profile->mbti_id,
            'horoscope_id'         => $horoscopeId ?? $profile->horoscope_id,
            'is_monogamous'        => in_array($intention, ['relationship', 'both'])
                                        ? ($validated['is_monogamous'] ?? $profile->is_monogamous)
                                        : $profile->is_monogamous,
            'relationship_style'   => in_array($intention, ['relationship', 'both'])
                                        ? ($validated['relationship_style'] ?? $profile->relationship_style)
                                        : $profile->relationship_style,
            'friendship_style'     => in_array($intention, ['friendship', 'both'])
                                        ? ($validated['friendship_style'] ?? $profile->friendship_style)
                                        : $profile->friendship_style,
        ]);

        return redirect()->route('hub.profile.edit')->with('status', 'profile-updated');
    }

    public function editInformation(): View
    {
        $user    = Auth::user();
        $profile = $this->getOrCreateProfile();

        return view('hub.profile.information', compact('user', 'profile'));
    }

    public function editSettings(): View
    {
        $profile  = $this->getOrCreateProfile();
        $settings = $this->getOrCreateSettings();

        return view('hub.profile.settings', compact('profile', 'settings'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'font_size'          => 'required|string|in:sm,md,lg,xl',
            'profile_visibility' => 'required|string|in:public,matches_only,private',
            'locale'             => 'required|string|in:en,de',
        ]);

        $settings = $this->getOrCreateSettings();
        $settings->update([
            'dark_mode'                  => $request->boolean('dark_mode'),
            'high_contrast'              => $request->boolean('high_contrast'),
            'reduce_motion'              => $request->boolean('reduce_motion'),
            'font_size'                  => $validated['font_size'],
            'profile_visibility'         => $validated['profile_visibility'],
            'allow_data_export'          => $request->boolean('allow_data_export'),
            'allow_profile_deactivation' => $request->boolean('allow_profile_deactivation'),
            'allow_profile_deletion'     => $request->boolean('allow_profile_deletion'),
            'locale'                     => $validated['locale'],
        ]);

        $request->session()->put('locale', $validated['locale']);
        app()->setLocale($validated['locale']);

        return redirect()->route('hub.profile.settings')->with('status', 'settings-updated');
    }

    public function editPreferences(): View
    {
        $settings = $this->getOrCreateSettings();
        $profile  = $this->getOrCreateProfile();

        return view('hub.profile.preferences', compact('settings', 'profile'));
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $intention = $request->input('connectify_intention');

        $validated = $request->validate([
            'preferred_genders'    => ['required', 'array', 'min:1'],
            'preferred_genders.*'  => [Rule::in(['woman', 'man', 'non_binary', 'any'])],
            'connection_filter'    => ['nullable', 'string', 'in:exclusive,relationship_only,friendship_only,both_only'],
            'connectify_intention' => ['required', Rule::in(['relationship', 'friendship', 'both'])],
            'is_monogamous'        => [
                Rule::when(in_array($intention, ['relationship', 'both']), ['required', 'boolean']),
                Rule::when(! in_array($intention, ['relationship', 'both']), ['nullable', 'boolean']),
            ],
            'relationship_style'   => [
                Rule::when(in_array($intention, ['relationship', 'both']), ['required', 'array', 'min:1']),
                Rule::when(! in_array($intention, ['relationship', 'both']), ['nullable', 'array']),
            ],
            'relationship_style.*' => [Rule::in(['long_term', 'short_term', 'based_on_vibes', 'open_to_anything'])],
            'friendship_style'     => [
                Rule::when(in_array($intention, ['friendship', 'both']), ['required', 'array', 'min:1']),
                Rule::when(! in_array($intention, ['friendship', 'both']), ['nullable', 'array']),
            ],
            'friendship_style.*'   => [Rule::in(['long_friendship', 'activity_partners', 'language_exchange', 'online_friends'])],
            'match_weight_zodiac'  => ['required', 'integer', 'min:0', 'max:100'],
            'match_weight_mbti'    => ['required', 'integer', 'min:0', 'max:100'],
            'match_weight_interests' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $connectionType = match ($validated['connectify_intention']) {
            'relationship' => 'romantic',
            'friendship' => 'platonic',
            default => 'both',
        };

        $settings = $this->getOrCreateSettings();
        $settings->update([
            'preferred_genders' => $validated['preferred_genders'],
            'connection_filter' => $validated['connection_filter'] ?? null,
            'connection_type' => $connectionType,
        ]);

        $profile = $this->getOrCreateProfile();
        $profile->update([
            'connectify_intention' => $validated['connectify_intention'],
            'is_monogamous' => in_array($validated['connectify_intention'], ['relationship', 'both'])
                ? $validated['is_monogamous']
                : null,
            'relationship_style' => in_array($validated['connectify_intention'], ['relationship', 'both'])
                ? array_values($validated['relationship_style'] ?? [])
                : null,
            'friendship_style' => in_array($validated['connectify_intention'], ['friendship', 'both'])
                ? array_values($validated['friendship_style'] ?? [])
                : null,
            'match_weight_zodiac' => $validated['match_weight_zodiac'],
            'match_weight_mbti' => $validated['match_weight_mbti'],
            'match_weight_interests' => $validated['match_weight_interests'],
        ]);

        return redirect()->route('hub.profile.preferences')->with('status', 'preferences-updated');
    }

    public function exportData(Request $request): StreamedResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $settings = $this->getOrCreateSettings();

        abort_unless($settings->allow_data_export, 403, 'Data export is disabled for this account.');

        $profile = $this->getOrCreateProfile();
        $profile->load(['mbti', 'horoscope.horoscope_sign', 'horoscope.horoscope_type', 'interest_tags']);

        $matchings = Matching::where('user_id_1', $user->id)
            ->orWhere('user_id_2', $user->id)
            ->orderBy('id')
            ->get();

        $matchingIds = $matchings->pluck('id');
        $conversations = Conversation::whereIn('matching_id', $matchingIds)->get();
        $conversationIds = $conversations->pluck('id');
        $messages = Message::whereIn('conversation_id', $conversationIds)
            ->orderBy('id')
            ->get();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'fname' => $user->fname,
                'lname' => $user->lname,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'last_active_at' => $user->last_active_at,
                'deactivated_at' => $user->deactivated_at,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
            'profile' => $profile->toArray(),
            'settings' => $settings->toArray(),
            'matchings' => $matchings->toArray(),
            'conversations' => $conversations->toArray(),
            'messages' => $messages->toArray(),
        ];

        $filename = 'connectify-export-user-' . $user->id . '-' . now()->format('Ymd-His') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function deactivateAccount(Request $request): RedirectResponse
    {
        $settings = $this->getOrCreateSettings();
        abort_unless($settings->allow_profile_deactivation, 403, 'Profile deactivation is disabled for this account.');

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->forceFill([
            'deactivated_at' => now(),
        ])->save();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('status', 'account-deactivated');
    }

    public function updateInformation(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'email'     => 'required|email|unique:users,email,' . $user->id,
            'birthdate' => 'required|date|before:today',
            'gender'    => 'required|integer|in:0,1,2,3',
        ]);

        if ($validated['email'] !== $user->email) {
            $user->email_verified_at = null;
        }
        $user->email = $validated['email'];
        $user->save();

        $profile = $this->getOrCreateProfile();
        $birthdateChanged = $profile->birthdate?->format('Y-m-d') !== $validated['birthdate'];
        $nextHoroscopeId = $profile->horoscope_id;

        if ($birthdateChanged) {
            $hasFullChart = (bool) $profile->horoscope?->is_full_chart;

            if (! $hasFullChart) {
                $nextHoroscopeId = $this->resolveDefaultSunHoroscopeId($validated['birthdate']);
            }
        }

        $profile->update([
            'birthdate' => $validated['birthdate'],
            'gender'    => (int) $validated['gender'],
            'horoscope_id' => $nextHoroscopeId,
        ]);

        return redirect()->route('hub.profile.information')->with('status', 'information-updated');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('hub.profile.information')->with('status', 'password-updated');
    }

    public function mbtiTest(): View
    {
        $profile   = $this->getOrCreateProfile();
        $questions = self::mbtiQuestions();

        return view('hub.profile.mbti', compact('profile', 'questions'));
    }

    public function saveMbti(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mbti_type' => 'required|string|size:4',
        ]);

        $mbtiType = strtoupper(trim((string) $validated['mbti_type']));

        if (!in_array($mbtiType, self::mbtiTypeCatalogue(), true)) {
            return redirect()->route('hub.profile.mbti')->withErrors(['mbti_type' => 'Invalid MBTI type.']);
        }

        $mbti = Mbti::query()
            ->whereRaw('UPPER(TRIM(type)) = ?', [$mbtiType])
            ->orderBy('id')
            ->first();

        if (!$mbti) {
            $mbti = Mbti::create(['type' => $mbtiType]);
        }

        $profile = $this->getOrCreateProfile();
        $profile->update(['mbti_id' => $mbti->id]);

        return redirect()->route('hub.profile.mbti')->with('status', 'mbti-saved');
    }

    /**
     * @return array<int, string>
     */
    private static function mbtiTypeCatalogue(): array
    {
        return [
            'INTJ', 'INTP', 'ENTJ', 'ENTP',
            'INFJ', 'INFP', 'ENFJ', 'ENFP',
            'ISTJ', 'ISFJ', 'ESTJ', 'ESFJ',
            'ISTP', 'ISFP', 'ESTP', 'ESFP',
        ];
    }

    private static function mbtiQuestions(): array
    {
        $questions = trans('ui.mbti.questions');

        return is_array($questions) ? $questions : [];
    }

    public function horoscope(): View
    {
        $profile = $this->getOrCreateProfile();
        $profile->load([
            'horoscope.horoscope_sign',
            'horoscope.horoscope_type',
            'horoscope.placements.horoscope_sign',
            'horoscope.placements.horoscope_type',
        ]);

        $hasFullChart = (bool) $profile->horoscope?->is_full_chart;
        $signs        = HoroscopeSign::orderBy('id')->get();

        return view('hub.profile.horoscope', compact('profile', 'hasFullChart', 'signs'));
    }

    public function saveHoroscope(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sign_id' => 'required|integer|exists:horoscope_signs,id',
        ]);

        $sunType   = HoroscopeType::first();
        $horoscope = Horoscope::firstOrCreate([
            'hs_id' => (int) $validated['sign_id'],
            'ht_id' => $sunType ? $sunType->id : 1,
        ]);

        $profile = $this->getOrCreateProfile();
        $profile->update(['horoscope_id' => $horoscope->id]);

        return redirect()->route('hub.profile.horoscope')->with('status', 'horoscope-saved');
    }

    public function interests(): View
    {
        $profile    = $this->getOrCreateProfile();
        $profile->load('interest_tags');
        $categories = InterestCategory::with(['interest_tags' => function ($q) {
            $q->approved()->orderBy('name');
        }])->get();

        return view('hub.profile.interests', compact('profile', 'categories'));
    }

    public function saveInterests(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'interests'   => 'nullable|array|max:15',
            'interests.*' => [
                Rule::exists('interest_tags', 'id')->where(
                    fn ($query) => $query->where('approval_status', InterestTag::STATUS_APPROVED)
                ),
            ],
        ]);

        $profile = $this->getOrCreateProfile();
        $profile->interest_tags()->sync($validated['interests'] ?? []);

        return redirect()->route('hub.profile.interests')->with('status', 'interests-saved');
    }

    public function suggestTag(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:100',
            'definition'  => 'nullable|string|max:100',
            'category_id' => 'required|integer|exists:interest_categories,id',
        ]);

        InterestTag::create([
            'name'            => $validated['name'],
            'definition'      => $validated['definition'] ?? null,
            'category_id'     => $validated['category_id'],
            'approval_status' => 0, // Pending admin approval
            'created_by'      => Auth::id(),
        ]);

        return redirect()->route('hub.profile.interests')->with('status', 'tag-suggested');
    }
}
