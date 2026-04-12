@extends('layouts.app')

@section('title', __('ui.onboarding.title') . ' - Set Up Your Profile')
@push('head')
<style>
    input[type=range].weight-slider { -webkit-appearance: none; appearance: none; height: 8px; border-radius: 9999px; outline: none; cursor: pointer; }
    input[type=range].weight-slider::-webkit-slider-runnable-track { height: 8px; border-radius: 9999px; }
    input[type=range].weight-slider::-moz-range-track { height: 8px; border-radius: 9999px; background: rgba(255,255,255,.10); }
    input[type=range].weight-slider::-moz-range-progress { height: 8px; border-radius: 9999px; background: linear-gradient(to right, #4421F5, #9333ea, #D625FA); box-shadow: 0 0 6px rgba(214,37,250,.5); }
    input[type=range].weight-slider::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 20px; height: 20px; margin-top: -6px; border-radius: 50%; background: linear-gradient(135deg, #4421F5, #D625FA); border: 2px solid rgba(255,255,255,.40); cursor: pointer; box-shadow: 0 0 10px rgba(214,37,250,.65), 0 2px 4px rgba(0,0,0,.4); transition: transform .15s ease, box-shadow .15s ease; }
    input[type=range].weight-slider::-webkit-slider-thumb:hover { transform: scale(1.2); box-shadow: 0 0 18px rgba(214,37,250,.85), 0 2px 6px rgba(0,0,0,.4); }
    input[type=range].weight-slider::-webkit-slider-thumb:active { transform: scale(1.1); }
    input[type=range].weight-slider::-moz-range-thumb { width: 20px; height: 20px; border-radius: 50%; background: linear-gradient(135deg, #4421F5, #D625FA); border: 2px solid rgba(255,255,255,.40); cursor: pointer; box-shadow: 0 0 10px rgba(214,37,250,.65), 0 2px 4px rgba(0,0,0,.4); transition: transform .15s ease, box-shadow .15s ease; }
</style>
@endpush

@php
    // If validation failed, resume on the step that has the first error
    $initialStep = 1;
    $step2Fields = ['connectify_intention', 'is_monogamous', 'relationship_style', 'friendship_style'];
    $step3Fields = ['preferred_genders', 'match_weight_zodiac', 'match_weight_mbti', 'match_weight_interests'];
    if ($errors->hasAny($step3Fields)) {
        $initialStep = 3;
    } elseif ($errors->hasAny($step2Fields)) {
        $initialStep = 2;
    }
@endphp

@section('content')
<div class="w-full max-w-xl">

    {{-- Header --}}
    <h1 class="text-5xl font-header text-y2k mb-1 text-center">{{ config('app.name') }}</h1>
    <p class="font-subheader text-y2k-pink text-center text-lg mb-6">{{ __('ui.onboarding.subtitle') }}</p>

    <div
        x-data="{
            step: {{ $initialStep }},
            totalSteps: 3,

            /* Step 2 reactive state */
            intention: @js(old('connectify_intention', '')),
            isMonogamous: @js(old('is_monogamous', '')),
            relationshipStyles: @js(array_values((array) old('relationship_style', []))),
            friendshipStyles: @js(array_values((array) old('friendship_style', []))),
            preferredGenders: @js(array_values((array) old('preferred_genders', []))),
            birthdate: @js(old('birthdate', '')),

            /* Step 3 reactive state */
            zodiac: {{ old('match_weight_zodiac', 20) }},
            mbti: {{ old('match_weight_mbti', 30) }},
            interests: {{ old('match_weight_interests', 50) }},
            errors: {},
            messages: @js([
                'required' => __('ui.onboarding.validation_required'),
                'intention' => __('ui.onboarding.validation_intention'),
                'monogamy' => __('ui.onboarding.validation_monogamy'),
                'relationshipStyle' => __('ui.onboarding.validation_relationship_style'),
                'friendshipStyle' => __('ui.onboarding.validation_friendship_style'),
                'preferredGenders' => __('ui.onboarding.validation_preferred_genders'),
            ]),

            normalizeWeight(value) {
                const parsed = parseInt(value, 10);

                if (Number.isNaN(parsed)) {
                    return 0;
                }

                return Math.min(100, Math.max(0, parsed));
            },
            label(value) {
                if (value === 0) return @js(__('ui.onboarding.weight_level_off'));
                if (value <= 25) return @js(__('ui.onboarding.weight_level_low'));
                if (value <= 60) return @js(__('ui.onboarding.weight_level_medium'));
                if (value <= 85) return @js(__('ui.onboarding.weight_level_high'));
                return @js(__('ui.onboarding.weight_level_dominant'));
            },
            get activeWeightTotal() {
                return this.normalizeWeight(this.interests)
                    + this.normalizeWeight(this.mbti)
                    + this.normalizeWeight(this.zodiac);
            },
            resolveSunSignFromBirthdate(value) {
                if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
                    return null;
                }

                const month = Number.parseInt(value.slice(5, 7), 10);
                const day = Number.parseInt(value.slice(8, 10), 10);

                if (!Number.isInteger(month) || !Number.isInteger(day)) {
                    return null;
                }

                const monthDay = (month * 100) + day;

                if (monthDay >= 1222 || monthDay <= 119) return 'Capricorn';
                if (monthDay <= 218) return 'Aquarius';
                if (monthDay <= 320) return 'Pisces';
                if (monthDay <= 419) return 'Aries';
                if (monthDay <= 520) return 'Taurus';
                if (monthDay <= 620) return 'Gemini';
                if (monthDay <= 722) return 'Cancer';
                if (monthDay <= 822) return 'Leo';
                if (monthDay <= 922) return 'Virgo';
                if (monthDay <= 1022) return 'Libra';
                if (monthDay <= 1121) return 'Scorpio';
                if (monthDay <= 1221) return 'Sagittarius';

                return null;
            },
            get resolvedSunSign() {
                return this.resolveSunSignFromBirthdate(this.birthdate);
            },
            sunSignEmoji(signName) {
                const map = {
                    Aries: '♈',
                    Taurus: '♉',
                    Gemini: '♊',
                    Cancer: '♋',
                    Leo: '♌',
                    Virgo: '♍',
                    Libra: '♎',
                    Scorpio: '♏',
                    Sagittarius: '♐',
                    Capricorn: '♑',
                    Aquarius: '♒',
                    Pisces: '♓',
                };

                return map[signName] ?? '✶';
            },

            isRelationshipIntent() {
                return this.intention === 'relationship' || this.intention === 'both';
            },
            isFriendshipIntent() {
                return this.intention === 'friendship' || this.intention === 'both';
            },

            clearError(key) {
                delete this.errors[key];
            },

            resetStepErrors(step) {
                const stepErrors = {
                    2: ['intention', 'monogamy', 'relationshipStyle', 'friendshipStyle'],
                    3: ['preferredGenders'],
                };

                (stepErrors[step] || []).forEach((key) => this.clearError(key));
            },

            syncIntentionErrors() {
                this.clearError('intention');

                if (!this.isRelationshipIntent()) {
                    this.clearError('monogamy');
                    this.clearError('relationshipStyle');
                }

                if (!this.isFriendshipIntent()) {
                    this.clearError('friendshipStyle');
                }
            },

            validateField(selector, report = true) {
                const field = this.$root.querySelector(selector);

                if (!field) {
                    return true;
                }

                const value = typeof field.value === 'string'
                    ? field.value.trim()
                    : field.value;

                field.setCustomValidity(value === '' ? this.messages.required : '');

                if (field.checkValidity()) {
                    field.setCustomValidity('');
                    return true;
                }

                if (report) {
                    field.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    field.reportValidity();
                    field.focus();
                }

                return false;
            },

            validateStep(step, report = true) {
                if (step === 1) {
                    return ['#username', '#display_name', '#gender', '#birthdate']
                        .every((selector) => this.validateField(selector, report));
                }

                if (step === 2) {
                    this.resetStepErrors(2);

                    let isValid = true;

                    if (!this.intention) {
                        this.errors.intention = this.messages.intention;
                        isValid = false;
                    }

                    if (this.isRelationshipIntent() && this.isMonogamous === '') {
                        this.errors.monogamy = this.messages.monogamy;
                        isValid = false;
                    }

                    if (this.isRelationshipIntent() && this.relationshipStyles.length === 0) {
                        this.errors.relationshipStyle = this.messages.relationshipStyle;
                        isValid = false;
                    }

                    if (this.isFriendshipIntent() && this.friendshipStyles.length === 0) {
                        this.errors.friendshipStyle = this.messages.friendshipStyle;
                        isValid = false;
                    }

                    return isValid;
                }

                if (step === 3) {
                    this.resetStepErrors(3);

                    let isValid = true;

                    if (this.preferredGenders.length === 0) {
                        this.errors.preferredGenders = this.messages.preferredGenders;
                        isValid = false;
                    }

                    return isValid;
                }

                return true;
            },

            firstInvalidStep() {
                for (let current = 1; current <= this.totalSteps; current++) {
                    if (!this.validateStep(current, false)) {
                        return current;
                    }
                }

                return null;
            },

            setWeight(changed, rawVal) {
                this[changed] = this.normalizeWeight(rawVal);
            },

            goToStep(target) {
                if (target <= this.step) {
                    this.step = target;
                    return;
                }

                for (let current = this.step; current < target; current++) {
                    if (!this.validateStep(current)) {
                        this.step = current;
                        return;
                    }

                    this.step = current + 1;
                }
            },
            next() {
                if (this.step < this.totalSteps && this.validateStep(this.step)) {
                    this.step++;
                }
            },
            back() { if (this.step > 1) this.step--; },
            submitForm(event) {
                const invalidStep = this.firstInvalidStep();

                if (invalidStep === null) {
                    return;
                }

                event.preventDefault();
                this.step = invalidStep;
                this.$nextTick(() => this.validateStep(invalidStep));
            },
        }"
    >
        {{-- Step progress dots --}}
        <div class="flex justify-center gap-3 mb-6">
            <template x-for="s in totalSteps" :key="s">
                <button
                    type="button"
                    @click="goToStep(s)"
                    :class="step === s
                        ? 'w-8 h-3 rounded-full bg-linear-to-r from-y2k-pink to-y2k-violet shadow-glow-sm transition-all duration-300'
                        : 'w-3 h-3 rounded-full bg-y2k-violet/30 hover:bg-y2k-violet/50 transition-all duration-300'"
                ></button>
            </template>
        </div>

        <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-0" novalidate @submit="submitForm($event)">
            @csrf

            {{-- STEP 1: Personal Info --}}
            <div x-show="step === 1" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="card-y2k space-y-4">

                <div class="text-center mb-2">
                    <h2 class="text-xl font-header text-y2k">{{ __('ui.onboarding.step1_title') }}</h2>
                    <p class="text-sm font-sans text-y2k-violet/70 mt-1">{{ __('ui.onboarding.step1_subtitle') }}</p>
                </div>

                {{-- Username --}}
                <div>
                    <label for="username" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        {{ __('ui.profile.username') }} <span class="text-y2k-pink">*</span>
                    </label>
                    <input id="username" name="username" type="text"
                           value="{{ old('username') }}"
                           placeholder="stargazer42"
                           class="input-y2k @error('username') border-red-400 @enderror"
                           required maxlength="20" />
                    <p class="mt-1 text-xs font-sans text-y2k-violet/60">{{ __('ui.onboarding.username_hint') }}</p>
                    @error('username')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Display Name --}}
                <div>
                    <label for="display_name" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        {{ __('ui.profile.display_name') }} <span class="text-y2k-pink">*</span>
                    </label>
                    <input id="display_name" name="display_name" type="text"
                           value="{{ old('display_name') }}"
                           placeholder="Luna ✨"
                           class="input-y2k @error('display_name') border-red-400 @enderror"
                           required maxlength="25" />
                    <p class="mt-1 text-xs font-sans text-y2k-violet/60">{{ __('ui.onboarding.display_name_hint') }}</p>
                    @error('display_name')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Gender --}}
                <div>
                    <label for="gender" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        {{ __('ui.profile.gender') }} <span class="text-y2k-pink">*</span>
                    </label>
                    <select id="gender" name="gender"
                            class="input-y2k @error('gender') border-red-400 @enderror"
                            required>
                        <option value="" disabled {{ old('gender') === null ? 'selected' : '' }}>{{ __('ui.common.select') }}</option>
                        <option value="1" {{ old('gender') == 1 ? 'selected' : '' }}>{{ __('ui.profile.gender_woman') }}</option>
                        <option value="2" {{ old('gender') == 2 ? 'selected' : '' }}>{{ __('ui.profile.gender_man') }}</option>
                        <option value="3" {{ old('gender') == 3 ? 'selected' : '' }}>{{ __('ui.profile.gender_nonbinary') }}</option>
                        <option value="4" {{ old('gender') == 4 ? 'selected' : '' }}>{{ __('ui.profile.gender_other') }}</option>
                        <option value="0" {{ old('gender') == 0 ? 'selected' : '' }}>{{ __('ui.profile.gender_no_say') }}</option>
                    </select>
                    @error('gender')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Pronouns --}}
                <div>
                    <label for="pronouns" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        {{ __('ui.profile.pronouns') }}
                    </label>
                    <input id="pronouns" name="pronouns" type="text"
                           value="{{ old('pronouns') }}"
                           placeholder="{{ __('ui.profile.pronouns_ph') }}"
                           class="input-y2k @error('pronouns') border-red-400 @enderror"
                           maxlength="100" />
                    @error('pronouns')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Birthdate --}}
                <div>
                    <label for="birthdate" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        {{ __('ui.profile.date_of_birth') }} <span class="text-y2k-pink">*</span>
                    </label>
                    <input id="birthdate" name="birthdate" type="date"
                           value="{{ old('birthdate') }}"
                           x-model="birthdate"
                           class="input-y2k @error('birthdate') border-red-400 @enderror"
                           required />
                    <p class="mt-1 text-xs font-sans text-y2k-violet/60">{{ __('ui.onboarding.birthdate_hint') }}</p>
                    <div x-show="resolvedSunSign" x-cloak class="mt-2 rounded-y2k border border-y2k-violet/20 bg-y2k-violet/5 p-3">
                        <p class="text-xs font-sans text-y2k-violet/65">{{ __('ui.onboarding.birth_sign_preview_label') }}</p>
                        <p class="mt-1 flex items-center gap-2 text-sm font-subheader text-y2k">
                            <span x-text="sunSignEmoji(resolvedSunSign)"></span>
                            <span x-text="resolvedSunSign"></span>
                        </p>
                        <p class="mt-1 text-xs font-sans text-y2k-violet/60">{{ __('ui.onboarding.birth_sign_preview_hint') }}</p>
                    </div>
                    @error('birthdate')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Location --}}
                <div>
                    <label for="location" class="block text-sm font-subheader text-y2k-violet-dark mb-1 font-semibold">
                        {{ __('ui.profile.location') }}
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
                            class="btn-gradient py-2! px-6! rounded-y2k-xl font-subheader text-sm!">
                        {{ __('ui.onboarding.next') }}
                    </button>
                </div>
            </div>

            {{-- STEP 2: Intentions --}}
            <div x-show="step === 2" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="card-y2k space-y-5">

                <div class="text-center mb-2">
                    <h2 class="text-xl font-header text-y2k">{{ __('ui.onboarding.step2_title') }}</h2>
                    <p class="text-sm font-sans text-y2k-violet/70 mt-1">{{ __('ui.onboarding.step2_subtitle') }}</p>
                </div>

                {{-- Connectify Intention --}}
                <div>
                    <p class="text-sm font-subheader text-y2k-violet-dark mb-3 font-semibold">
                        {{ __('ui.onboarding.looking_for') }} <span class="text-y2k-pink">*</span>
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([
                            ['value' => 'relationship', 'label' => __('ui.onboarding.intention_relationship'), 'sub' => __('ui.onboarding.intention_relationship_sub')],
                            ['value' => 'friendship',   'label' => __('ui.onboarding.intention_friendship'),   'sub' => __('ui.onboarding.intention_friendship_sub')],
                            ['value' => 'both',         'label' => __('ui.onboarding.intention_both'),         'sub' => __('ui.onboarding.intention_both_sub')],
                        ] as $opt)
                        <label class="cursor-pointer">
                            <input type="radio" name="connectify_intention" value="{{ $opt['value'] }}"
                                   x-model="intention"
                                   @change="syncIntentionErrors()"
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
                    <p x-show="errors.intention" x-text="errors.intention"
                       class="mt-2 text-sm text-red-700 font-subheader"></p>
                </div>

                {{-- Relationship options (shown when relationship or both) --}}
                <div x-show="intention === 'relationship' || intention === 'both'"
                     x-transition x-cloak class="space-y-4 border-t border-y2k-violet/20 pt-4">

                    <p class="text-sm font-subheader text-y2k-violet-dark font-semibold">{{ __('ui.onboarding.rel_style_label') }}</p>

                    {{-- Monogamy toggle --}}
                    <div>
                        <p class="text-xs font-sans text-y2k-violet/70 mb-2">{{ __('ui.onboarding.my_style') }}</p>
                        <div class="flex gap-3">
                            @foreach([['val' => '1', 'label' => __('ui.onboarding.monogamous')], ['val' => '0', 'label' => __('ui.onboarding.non_monogamous')]] as $m)
                            <label class="flex-1 cursor-pointer">
                                <input type="radio" name="is_monogamous" value="{{ $m['val'] }}"
                                       x-model="isMonogamous"
                                       @change="clearError('monogamy')"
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
                        <p x-show="errors.monogamy" x-text="errors.monogamy"
                           class="mt-1 text-sm text-red-700 font-subheader"></p>
                    </div>

                    {{-- Relationship style checkboxes --}}
                    <div>
                        <p class="text-xs font-sans text-y2k-violet/70 mb-2">{{ __('ui.onboarding.what_seeking') }} <span class="text-y2k-pink">*</span></p>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach([
                                ['value' => 'long_term',       'label' => __('ui.onboarding.long_term')],
                                ['value' => 'short_term',      'label' => __('ui.onboarding.short_term')],
                                ['value' => 'based_on_vibes',  'label' => __('ui.onboarding.based_on_vibes')],
                                ['value' => 'open_to_anything','label' => __('ui.onboarding.open_to_anything')],
                            ] as $rs)
                            <label class="cursor-pointer flex items-center gap-2 rounded-y2k border border-y2k-violet/30 p-2.5
                                          has-checked:border-y2k-pink has-checked:bg-y2k-pink/10
                                          hover:border-y2k-violet/60 transition-all duration-200 select-none">
                                <input type="checkbox" name="relationship_style[]" value="{{ $rs['value'] }}"
                                       x-model="relationshipStyles"
                                       @change="clearError('relationshipStyle')"
                                       {{ in_array($rs['value'], (array) old('relationship_style', [])) ? 'checked' : '' }}
                                       class="w-3.5 h-3.5 rounded text-y2k-pink border-y2k-violet/40 focus:ring-y2k-pink/50" />
                                <span class="text-sm font-subheader text-y2k">{{ $rs['label'] }}</span>
                            </label>
                            @endforeach
                        </div>
                        @error('relationship_style')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                        <p x-show="errors.relationshipStyle" x-text="errors.relationshipStyle"
                           class="mt-1 text-sm text-red-700 font-subheader"></p>
                    </div>
                </div>

                {{-- Friendship options (shown when friendship or both) --}}
                <div x-show="intention === 'friendship' || intention === 'both'"
                     x-transition x-cloak class="space-y-3 border-t border-y2k-violet/20 pt-4">

                    <div>
                        <p class="text-sm font-subheader text-y2k-violet-dark font-semibold mb-1">{{ __('ui.onboarding.friendship_style') }}</p>
                        <p class="text-xs font-sans text-y2k-violet/70 mb-2">{{ __('ui.onboarding.looking_for') }} <span class="text-y2k-pink">*</span></p>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach([
                                ['value' => 'long_friendship',   'label' => __('ui.onboarding.long_friendship')],
                                ['value' => 'activity_partners', 'label' => __('ui.onboarding.activity_partners')],
                                ['value' => 'language_exchange', 'label' => __('ui.onboarding.language_exchange')],
                                ['value' => 'online_friends',    'label' => __('ui.onboarding.online_friends')],
                            ] as $fs)
                            <label class="cursor-pointer flex items-center gap-2 rounded-y2k border border-y2k-violet/30 p-2.5
                                          has-checked:border-y2k-pink has-checked:bg-y2k-pink/10
                                          hover:border-y2k-violet/60 transition-all duration-200 select-none">
                                <input type="checkbox" name="friendship_style[]" value="{{ $fs['value'] }}"
                                       x-model="friendshipStyles"
                                       @change="clearError('friendshipStyle')"
                                       {{ in_array($fs['value'], (array) old('friendship_style', [])) ? 'checked' : '' }}
                                       class="w-3.5 h-3.5 rounded text-y2k-pink border-y2k-violet/40 focus:ring-y2k-pink/50" />
                                <span class="text-sm font-subheader text-y2k">{{ $fs['label'] }}</span>
                            </label>
                            @endforeach
                        </div>
                        @error('friendship_style')
                            <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                        @enderror
                        <p x-show="errors.friendshipStyle" x-text="errors.friendshipStyle"
                           class="mt-1 text-sm text-red-700 font-subheader"></p>
                    </div>
                </div>

                <div class="pt-2 flex justify-between">
                    <button type="button" @click="back()"
                            class="text-sm font-subheader text-y2k-violet/70 hover:text-y2k transition px-2">
                        {{ __('ui.onboarding.back') }}
                    </button>
                    <button type="button" @click="next()"
                            class="btn-gradient py-2! px-6! rounded-y2k-xl font-subheader text-sm!">
                        {{ __('ui.onboarding.next') }}
                    </button>
                </div>
            </div>

            {{-- STEP 3: Match Preferences --}}
            <div x-show="step === 3" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="card-y2k space-y-5">

                <div class="text-center mb-2">
                    <h2 class="text-xl font-header text-y2k">{{ __('ui.onboarding.step3_title') }}</h2>
                    <p class="text-sm font-sans text-y2k-violet/70 mt-1">{{ __('ui.onboarding.step3_subtitle') }}</p>
                </div>

                {{-- Preferred genders --}}
                <div>
                    <p class="text-sm font-subheader text-y2k-violet-dark mb-2 font-semibold">
                        {{ __('ui.onboarding.connect_with') }} <span class="text-y2k-pink">*</span>
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach([
                            ['value' => 'woman',     'label' => '🌸 ' . __('ui.onboarding.gender_woman')],
                            ['value' => 'man',       'label' => '🌊 ' . __('ui.onboarding.gender_man')],
                            ['value' => 'non_binary','label' => '🌈 ' . __('ui.onboarding.gender_nonbinary')],
                            ['value' => 'any',       'label' => '✨ ' . __('ui.onboarding.gender_any')],
                        ] as $pg)
                        <label class="cursor-pointer flex items-center gap-2 rounded-y2k border border-y2k-violet/30 p-2.5
                                      has-checked:border-y2k-pink has-checked:bg-y2k-pink/10
                                      hover:border-y2k-violet/60 transition-all duration-200 select-none">
                            <input type="checkbox" name="preferred_genders[]" value="{{ $pg['value'] }}"
                                   x-model="preferredGenders"
                                   @change="clearError('preferredGenders')"
                                   {{ in_array($pg['value'], (array) old('preferred_genders', [])) ? 'checked' : '' }}
                                   class="w-3.5 h-3.5 rounded text-y2k-pink border-y2k-violet/40 focus:ring-y2k-pink/50" />
                            <span class="text-sm font-subheader text-y2k">{{ $pg['label'] }}</span>
                        </label>
                        @endforeach
                    </div>
                    @error('preferred_genders')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                    <p x-show="errors.preferredGenders" x-text="errors.preferredGenders"
                       class="mt-1 text-sm text-red-700 font-subheader"></p>
                </div>

                {{-- Match score weights --}}
                <div class="border-t border-y2k-violet/20 pt-4 space-y-4">
                    <div>
                        <p class="text-sm font-subheader text-y2k-violet-dark font-semibold">{{ __('ui.onboarding.weights_section') }}</p>
                        <p class="text-xs font-sans text-y2k-violet/70 mt-0.5">{{ __('ui.onboarding.weights_section_hint') }}</p>
                    </div>

                    <p class="font-sans text-y2k-violet/65 text-sm leading-relaxed">
                        {{ __('ui.onboarding.weights_scale_hint') }}
                    </p>

                    <div class="flex flex-col gap-5">
                        @foreach([
                            ['key' => 'interests', 'name' => 'match_weight_interests', 'label' => __('ui.onboarding.weight_interests_label')],
                            ['key' => 'mbti', 'name' => 'match_weight_mbti', 'label' => __('ui.onboarding.weight_mbti_label')],
                            ['key' => 'zodiac', 'name' => 'match_weight_zodiac', 'label' => __('ui.onboarding.weight_zodiac_label')],
                        ] as $w)
                        <div>
                            <div class="flex justify-between items-center mb-2 gap-4">
                                <label for="{{ $w['name'] }}" class="font-subheader text-y2k-violet text-sm sm:text-base">
                                    {{ $w['label'] }}
                                </label>
                                <span class="font-header text-y2k-pink text-base sm:text-lg text-right"
                                      x-text="label($data.{{ $w['key'] }})"></span>
                            </div>
                            <input
                                id="{{ $w['name'] }}"
                                name="{{ $w['name'] }}"
                                type="range"
                                min="0" max="100" step="5"
                                x-model.number="{{ $w['key'] }}"
                                @input="setWeight('{{ $w['key'] }}', $event.target.value)"
                                class="weight-slider w-full"
                                :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${$data.{{ $w['key'] }}/2}%, #D625FA ${$data.{{ $w['key'] }}}%, rgba(255,255,255,.10) ${$data.{{ $w['key'] }}}%)`"
                            >
                            <div class="flex justify-between font-sans text-y2k-violet/40 text-xs mt-1">
                                <span>{{ __('ui.onboarding.weight_level_off') }}</span>
                                <span>{{ __('ui.onboarding.weight_level_low_short') }}</span>
                                <span>{{ __('ui.onboarding.weight_level_medium_short') }}</span>
                                <span>{{ __('ui.onboarding.weight_level_high_short') }}</span>
                                <span>{{ __('ui.onboarding.weight_level_max') }}</span>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="mt-4 font-sans text-sm text-y2k-violet/55 leading-relaxed" x-show="activeWeightTotal > 0">
                        {{ __('ui.onboarding.weights_effective_blend') }}
                        <span class="font-semibold"
                              x-text="[
                                  interests > 0 ? Math.round(interests / activeWeightTotal * 100) + '% {{ __('ui.onboarding.weight_blend_interests') }}' : '',
                                  mbti > 0 ? Math.round(mbti / activeWeightTotal * 100) + '% {{ __('ui.onboarding.weight_blend_mbti') }}' : '',
                                  zodiac > 0 ? Math.round(zodiac / activeWeightTotal * 100) + '% {{ __('ui.onboarding.weight_blend_zodiac') }}' : ''
                              ].filter(Boolean).join(' / ')"></span>
                    </div>
                    <div class="mt-2 font-sans text-sm text-y2k-violet/45 leading-relaxed" x-show="activeWeightTotal === 0">
                        {{ __('ui.onboarding.weights_all_off') }}
                    </div>

                    @error('match_weight_interests')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                    @error('match_weight_zodiac')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                    @error('match_weight_mbti')
                        <p class="mt-1 text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex justify-between items-center">
                    <button type="button" @click="back()"
                            class="text-sm font-subheader text-y2k-violet/70 hover:text-y2k transition px-2">
                        {{ __('ui.onboarding.back') }}
                    </button>
                    <button type="submit"
                            class="btn-gradient py-2.5! px-8! rounded-y2k-xl font-subheader transition-all duration-200">
                        {{ __('ui.onboarding.submit') }}
                    </button>
                </div>
            </div>

        </form>
    </div>

    {{-- Footer note --}}
    <p class="mt-6 text-center text-xs font-sans text-y2k-violet/50 animate-fade-in">
        {{ __('ui.onboarding.footer_note') }}
    </p>
</div>
@endsection
