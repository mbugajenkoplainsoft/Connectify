@extends('layouts.app')

@section('title', 'Welcome to Connectify • Set Up Your Profile')

@php
    // If validation failed, resume on the step that has the first error
    $initialStep = 1;
    $step2Fields = ['connectify_intention', 'is_monogamous', 'relationship_style', 'friendship_style'];
    $step3Fields = ['preferred_genders', 'connection_type', 'match_weight_zodiac', 'match_weight_mbti', 'match_weight_interests', 'match_weights'];
    if ($errors->hasAny($step3Fields)) {
        $initialStep = 3;
    } elseif ($errors->hasAny($step2Fields)) {
        $initialStep = 2;
    }
@endphp

@section('content')
<div class="w-full max-w-xl">

    {{-- Header --}}
    <h1 class="text-5xl font-header text-y2k mb-1 text-center">Connectify</h1>
    <p class="font-subheader text-y2k-pink text-center text-lg mb-6">Let's set up your vibe ✨</p>

    <div
        x-data="{
            step: {{ $initialStep }},
            totalSteps: 3,

            /* Step 2 reactive state */
            intention: '{{ old('connectify_intention', '') }}',
            isMonogamous: '{{ old('is_monogamous', '') }}',

            /* Step 3 reactive state */
            zodiac: {{ old('match_weight_zodiac', 20) }},
            mbti: {{ old('match_weight_mbti', 30) }},
            interests: {{ old('match_weight_interests', 50) }},

            get weightsSum() {
                return parseInt(this.zodiac) + parseInt(this.mbti) + parseInt(this.interests);
            },
            get weightsOk() {
                return this.weightsSum === 100;
            },

            adjustWeight(changed, rawVal) {
                const v = Math.min(100, Math.max(0, parseInt(rawVal) || 0));
                this[changed] = v;
                const others = ['zodiac', 'mbti', 'interests'].filter(k => k !== changed);
                const remaining = 100 - v;
                const currentSum = this[others[0]] + this[others[1]];
                if (currentSum === 0) {
                    this[others[0]] = Math.floor(remaining / 2);
                    this[others[1]] = remaining - Math.floor(remaining / 2);
                } else {
                    const first = Math.round(this[others[0]] / currentSum * remaining);
                    this[others[0]] = first;
                    this[others[1]] = remaining - first;
                }
            },

            next() { if (this.step < this.totalSteps) this.step++; },
            back() { if (this.step > 1) this.step--; },
        }"
    >
        {{-- Step progress dots --}}
        <div class="flex justify-center gap-3 mb-6">
            <template x-for="s in totalSteps" :key="s">
                <button
                    type="button"
                    @click="step = s"
                    :class="step === s
                        ? 'w-8 h-3 rounded-full bg-gradient-to-r from-y2k-pink to-y2k-violet shadow-glow-sm transition-all duration-300'
                        : 'w-3 h-3 rounded-full bg-y2k-violet/30 hover:bg-y2k-violet/50 transition-all duration-300'"
                ></button>
            </template>
        </div>

        <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-0">
            @csrf

            {{-- ══════════════════════════════════════════ --}}
            {{-- STEP 1 — Personal Info --}}
            {{-- ══════════════════════════════════════════ --}}
            <div x-show="step === 1" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="card-y2k space-y-4">

                <div class="text-center mb-2">
                    <h2 class="text-xl font-header text-y2k">🌟 Who Are You?</h2>
                    <p class="text-sm font-sans text-y2k-violet/70 mt-1">This is how you'll appear on Connectify</p>
                </div>

                {{-- Username --}}
                <div>
                    <label for="username" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        Username <span class="text-y2k-pink">*</span>
                    </label>
                    <input id="username" name="username" type="text"
                           value="{{ old('username') }}"
                           placeholder="stargazer42"
                           class="input-y2k @error('username') border-red-400 @enderror"
                           required maxlength="20" />
                    <p class="mt-1 text-xs font-sans text-y2k-violet/60">3–20 chars, letters / numbers / _ / -  · shown in your URL</p>
                    @error('username')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Display Name --}}
                <div>
                    <label for="display_name" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        Display Name <span class="text-y2k-pink">*</span>
                    </label>
                    <input id="display_name" name="display_name" type="text"
                           value="{{ old('display_name') }}"
                           placeholder="Luna ✨"
                           class="input-y2k @error('display_name') border-red-400 @enderror"
                           required maxlength="25" />
                    <p class="mt-1 text-xs font-sans text-y2k-violet/60">Up to 25 chars · shown to other users</p>
                    @error('display_name')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Gender --}}
                <div>
                    <label for="gender" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        Gender <span class="text-y2k-pink">*</span>
                    </label>
                    <select id="gender" name="gender"
                            class="input-y2k @error('gender') border-red-400 @enderror"
                            required>
                        <option value="" disabled {{ old('gender') === null ? 'selected' : '' }}>— Select —</option>
                        <option value="1" {{ old('gender') == 1 ? 'selected' : '' }}>Woman</option>
                        <option value="2" {{ old('gender') == 2 ? 'selected' : '' }}>Man</option>
                        <option value="3" {{ old('gender') == 3 ? 'selected' : '' }}>Non-binary</option>
                        <option value="4" {{ old('gender') == 4 ? 'selected' : '' }}>Other</option>
                        <option value="0" {{ old('gender') == 0 ? 'selected' : '' }}>Prefer not to say</option>
                    </select>
                    @error('gender')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Pronouns --}}
                <div>
                    <label for="pronouns" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        Pronouns
                    </label>
                    <input id="pronouns" name="pronouns" type="text"
                           value="{{ old('pronouns') }}"
                           placeholder="she/her, they/them…"
                           class="input-y2k @error('pronouns') border-red-400 @enderror"
                           maxlength="100" />
                    @error('pronouns')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Birthdate --}}
                <div>
                    <label for="birthdate" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        Date of Birth <span class="text-y2k-pink">*</span>
                    </label>
                    <input id="birthdate" name="birthdate" type="date"
                           value="{{ old('birthdate') }}"
                           class="input-y2k @error('birthdate') border-red-400 @enderror"
                           required />
                    <p class="mt-1 text-xs font-sans text-y2k-violet/60">Used to show your age · must be at least 13</p>
                    @error('birthdate')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Location --}}
                <div>
                    <label for="location" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        Location
                    </label>
                    <input id="location" name="location" type="text"
                           value="{{ old('location') }}"
                           placeholder="Tokyo, Japan"
                           class="input-y2k @error('location') border-red-400 @enderror"
                           maxlength="100" />
                    @error('location')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="button" @click="next()"
                            class="btn-gradient !py-2 !px-6 rounded-y2k-xl font-subheader !text-sm">
                        Next →
                    </button>
                </div>
            </div>

            {{-- ══════════════════════════════════════════ --}}
            {{-- STEP 2 — Intentions --}}
            {{-- ══════════════════════════════════════════ --}}
            <div x-show="step === 2" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="card-y2k space-y-5">

                <div class="text-center mb-2">
                    <h2 class="text-xl font-header text-y2k">🔮 What Are You Here For?</h2>
                    <p class="text-sm font-sans text-y2k-violet/70 mt-1">Visible on your profile</p>
                </div>

                {{-- Connectify Intention --}}
                <div>
                    <p class="text-sm font-subheader text-y2k-violet-dark mb-3 font-semibold">
                        I'm looking for… <span class="text-y2k-pink">*</span>
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([
                            ['value' => 'relationship', 'label' => '💞 Relationship', 'sub' => 'Romantic connections'],
                            ['value' => 'friendship',   'label' => '🌸 Friendship',   'sub' => 'Platonic connections'],
                            ['value' => 'both',         'label' => '✨ Both',          'sub' => 'Open to everything'],
                        ] as $opt)
                        <label class="cursor-pointer">
                            <input type="radio" name="connectify_intention" value="{{ $opt['value'] }}"
                                   x-model="intention"
                                   {{ old('connectify_intention') === $opt['value'] ? 'checked' : '' }}
                                   class="sr-only peer" />
                            <div class="rounded-y2k border-2 border-y2k-violet/30 p-3 text-center
                                        peer-checked:border-y2k-pink peer-checked:bg-y2k-pink/10
                                        hover:border-y2k-violet/60 transition-all duration-200 select-none">
                                <p class="font-subheader text-y2k text-sm">{{ $opt['label'] }}</p>
                                <p class="text-xs font-sans text-y2k-violet/60 mt-0.5">{{ $opt['sub'] }}</p>
                            </div>
                        </label>
                        @endforeach
                    </div>
                    @error('connectify_intention')
                        <p class="mt-2 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Relationship options (shown when relationship or both) --}}
                <div x-show="intention === 'relationship' || intention === 'both'"
                     x-transition x-cloak class="space-y-4 border-t border-y2k-violet/20 pt-4">

                    <p class="text-sm font-subheader text-y2k-violet-dark font-semibold">Relationship style</p>

                    {{-- Monogamy toggle --}}
                    <div>
                        <p class="text-xs font-sans text-y2k-violet/70 mb-2">My style is…</p>
                        <div class="flex gap-3">
                            @foreach([['val' => '1', 'label' => '💍 Monogamous'], ['val' => '0', 'label' => '🌈 Non-monogamous']] as $m)
                            <label class="flex-1 cursor-pointer">
                                <input type="radio" name="is_monogamous" value="{{ $m['val'] }}"
                                       x-model="isMonogamous"
                                       {{ old('is_monogamous') === $m['val'] ? 'checked' : '' }}
                                       class="sr-only peer" />
                                <div class="rounded-y2k border-2 border-y2k-violet/30 p-2.5 text-center
                                            peer-checked:border-y2k-pink peer-checked:bg-y2k-pink/10
                                            hover:border-y2k-violet/60 transition-all duration-200 text-sm font-subheader text-y2k select-none">
                                    {{ $m['label'] }}
                                </div>
                            </label>
                            @endforeach
                        </div>
                        @error('is_monogamous')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Relationship style checkboxes --}}
                    <div>
                        <p class="text-xs font-sans text-y2k-violet/70 mb-2">What I'm seeking <span class="text-y2k-pink">*</span></p>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach([
                                ['value' => 'long_term',       'label' => '🌸 Long-term'],
                                ['value' => 'short_term',      'label' => '⚡ Short-term'],
                                ['value' => 'based_on_vibes',  'label' => '🌊 Based on vibes'],
                                ['value' => 'open_to_anything','label' => '✨ Open to anything'],
                            ] as $rs)
                            <label class="cursor-pointer flex items-center gap-2 rounded-y2k border border-y2k-violet/30 p-2.5
                                          has-[:checked]:border-y2k-pink has-[:checked]:bg-y2k-pink/10
                                          hover:border-y2k-violet/60 transition-all duration-200 select-none">
                                <input type="checkbox" name="relationship_style[]" value="{{ $rs['value'] }}"
                                       {{ in_array($rs['value'], (array) old('relationship_style', [])) ? 'checked' : '' }}
                                       class="w-3.5 h-3.5 rounded text-y2k-pink border-y2k-violet/40 focus:ring-y2k-pink/50" />
                                <span class="text-sm font-subheader text-y2k">{{ $rs['label'] }}</span>
                            </label>
                            @endforeach
                        </div>
                        @error('relationship_style')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Friendship options (shown when friendship or both) --}}
                <div x-show="intention === 'friendship' || intention === 'both'"
                     x-transition x-cloak class="space-y-3 border-t border-y2k-violet/20 pt-4">

                    <div>
                        <p class="text-sm font-subheader text-y2k-violet-dark font-semibold mb-1">Friendship style</p>
                        <p class="text-xs font-sans text-y2k-violet/70 mb-2">What I'm looking for <span class="text-y2k-pink">*</span></p>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach([
                                ['value' => 'long_friendship',   'label' => '🌱 Long fruitful friendship'],
                                ['value' => 'activity_partners', 'label' => '🎮 Activity partners'],
                                ['value' => 'language_exchange', 'label' => '🗣️ Language exchange'],
                                ['value' => 'online_friends',    'label' => '💻 Online friends'],
                            ] as $fs)
                            <label class="cursor-pointer flex items-center gap-2 rounded-y2k border border-y2k-violet/30 p-2.5
                                          has-[:checked]:border-y2k-pink has-[:checked]:bg-y2k-pink/10
                                          hover:border-y2k-violet/60 transition-all duration-200 select-none">
                                <input type="checkbox" name="friendship_style[]" value="{{ $fs['value'] }}"
                                       {{ in_array($fs['value'], (array) old('friendship_style', [])) ? 'checked' : '' }}
                                       class="w-3.5 h-3.5 rounded text-y2k-pink border-y2k-violet/40 focus:ring-y2k-pink/50" />
                                <span class="text-sm font-subheader text-y2k">{{ $fs['label'] }}</span>
                            </label>
                            @endforeach
                        </div>
                        @error('friendship_style')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="pt-2 flex justify-between">
                    <button type="button" @click="back()"
                            class="text-sm font-subheader text-y2k-violet/70 hover:text-y2k transition px-2">
                        ← Back
                    </button>
                    <button type="button" @click="next()"
                            class="btn-gradient !py-2 !px-6 rounded-y2k-xl font-subheader !text-sm">
                        Next →
                    </button>
                </div>
            </div>

            {{-- ══════════════════════════════════════════ --}}
            {{-- STEP 3 — Match Preferences --}}
            {{-- ══════════════════════════════════════════ --}}
            <div x-show="step === 3" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="card-y2k space-y-5">

                <div class="text-center mb-2">
                    <h2 class="text-xl font-header text-y2k">💫 Your Preferences</h2>
                    <p class="text-sm font-sans text-y2k-violet/70 mt-1">Help us find your best matches</p>
                </div>

                {{-- Preferred genders --}}
                <div>
                    <p class="text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                        I'm interested in connecting with… <span class="text-y2k-pink">*</span>
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach([
                            ['value' => 'woman',     'label' => '🌸 Women'],
                            ['value' => 'man',       'label' => '🌊 Men'],
                            ['value' => 'non_binary','label' => '🌈 Non-binary people'],
                            ['value' => 'any',       'label' => '✨ Everyone'],
                        ] as $pg)
                        <label class="cursor-pointer flex items-center gap-2 rounded-y2k border border-y2k-violet/30 p-2.5
                                      has-[:checked]:border-y2k-pink has-[:checked]:bg-y2k-pink/10
                                      hover:border-y2k-violet/60 transition-all duration-200 select-none">
                            <input type="checkbox" name="preferred_genders[]" value="{{ $pg['value'] }}"
                                   {{ in_array($pg['value'], (array) old('preferred_genders', [])) ? 'checked' : '' }}
                                   class="w-3.5 h-3.5 rounded text-y2k-pink border-y2k-violet/40 focus:ring-y2k-pink/50" />
                            <span class="text-sm font-subheader text-y2k">{{ $pg['label'] }}</span>
                        </label>
                        @endforeach
                    </div>
                    @error('preferred_genders')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Connection type --}}
                <div class="border-t border-y2k-violet/20 pt-4">
                    <p class="text-sm font-subheader text-y2k-violet-dark mb-3 font-semibold">
                        Types of connections I want <span class="text-y2k-pink">*</span>
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([
                            ['value' => 'romantic', 'label' => '💕 Romantic', 'sub' => 'Romantic only'],
                            ['value' => 'platonic', 'label' => '🤝 Platonic', 'sub' => 'Platonic only'],
                            ['value' => 'both',     'label' => '✨ Both',     'sub' => 'Open to all'],
                        ] as $ct)
                        <label class="cursor-pointer">
                            <input type="radio" name="connection_type" value="{{ $ct['value'] }}"
                                   {{ old('connection_type', 'both') === $ct['value'] ? 'checked' : '' }}
                                   class="sr-only peer" />
                            <div class="rounded-y2k border-2 border-y2k-violet/30 p-2.5 text-center
                                        peer-checked:border-y2k-pink peer-checked:bg-y2k-pink/10
                                        hover:border-y2k-violet/60 transition-all duration-200 select-none">
                                <p class="font-subheader text-y2k text-sm">{{ $ct['label'] }}</p>
                                <p class="text-xs font-sans text-y2k-violet/60 mt-0.5">{{ $ct['sub'] }}</p>
                            </div>
                        </label>
                        @endforeach
                    </div>
                    @error('connection_type')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Match score weights --}}
                <div class="border-t border-y2k-violet/20 pt-4 space-y-4">
                    <div>
                        <p class="text-sm font-subheader text-y2k-violet-dark font-semibold">Matching score weights</p>
                        <p class="text-xs font-sans text-y2k-violet/70 mt-0.5">
                            Decide how much each factor shapes your compatibility score. Must total 100%.
                        </p>
                    </div>

                    {{-- Live total indicator --}}
                    <div class="flex items-center justify-between rounded-y2k p-2.5 border"
                         :class="weightsOk ? 'border-emerald-400/60 bg-emerald-50/30' : 'border-red-400/60 bg-red-50/30'">
                        <span class="text-xs font-subheader"
                              :class="weightsOk ? 'text-emerald-700' : 'text-red-700'">
                            Total: <span x-text="weightsSum"></span>%
                        </span>
                        <span class="text-xs font-sans"
                              :class="weightsOk ? 'text-emerald-600' : 'text-red-600'"
                              x-text="weightsOk ? '✓ Perfect!' : 'Must equal 100%'">
                        </span>
                    </div>

                    @foreach([
                        ['key' => 'zodiac',    'label' => '♈ Horoscope / Astrology', 'color' => 'from-purple-400 to-pink-400'],
                        ['key' => 'mbti',      'label' => '🧠 MBTI Personality',      'color' => 'from-blue-400 to-cyan-400'],
                        ['key' => 'interests', 'label' => '🎯 Shared Interests',       'color' => 'from-emerald-400 to-teal-400'],
                    ] as $w)
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <label class="text-sm font-subheader text-y2k">{{ $w['label'] }}</label>
                            <span class="text-sm font-subheader text-y2k-pink"
                                  x-text="$data.{{ $w['key'] }} + '%'"></span>
                        </div>
                        {{-- Hidden actual input --}}
                        <input type="hidden" name="match_weight_{{ $w['key'] }}"
                               x-bind:value="{{ $w['key'] }}" />
                        <div class="relative">
                            <input type="range" min="0" max="100" step="1"
                                   x-model="{{ $w['key'] }}"
                                   @input="adjustWeight('{{ $w['key'] }}', $event.target.value)"
                                   class="w-full h-2 rounded-full appearance-none cursor-pointer
                                          bg-y2k-violet/20 accent-pink-500" />
                        </div>
                    </div>
                    @endforeach

                    @error('match_weights')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                    @error('match_weight_zodiac')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex justify-between items-center">
                    <button type="button" @click="back()"
                            class="text-sm font-subheader text-y2k-violet/70 hover:text-y2k transition px-2">
                        ← Back
                    </button>
                    <button type="submit"
                            :disabled="!weightsOk"
                            :class="weightsOk
                                ? 'btn-gradient cursor-pointer'
                                : 'bg-y2k-violet/30 text-y2k-violet/50 cursor-not-allowed'"
                            class="!py-2.5 !px-8 rounded-y2k-xl font-subheader transition-all duration-200">
                        🚀 Let's Go!
                    </button>
                </div>
            </div>

        </form>
    </div>

    {{-- Footer note --}}
    <p class="mt-6 text-center text-xs font-sans text-y2k-violet/50 animate-fade-in">
        You can always update this later in your profile settings.
    </p>
</div>
@endsection
