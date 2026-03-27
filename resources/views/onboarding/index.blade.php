@extends('layouts.app')

@section('title', __('ui.onboarding.title') . ' • Set Up Your Profile')

@php
    // If validation failed, resume on the step that has the first error
    $initialStep = 1;
    $step2Fields = ['connectify_intention', 'is_monogamous', 'relationship_style', 'friendship_style'];
    $step3Fields = ['preferred_genders', 'match_weight_zodiac', 'match_weight_mbti', 'match_weight_interests', 'match_weights'];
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
                'weights' => __('ui.onboarding.validation_weights'),
            ]),

            get weightsSum() {
                return parseInt(this.zodiac) + parseInt(this.mbti) + parseInt(this.interests);
            },
            get weightsOk() {
                return this.weightsSum === 100;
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
                    3: ['preferredGenders', 'weights'],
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

                    if (!this.weightsOk) {
                        this.errors.weights = this.messages.weights;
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

            adjustWeight(changed, rawVal) {
                this.clearError('weights');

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

            {{-- ══════════════════════════════════════════ --}}
            {{-- STEP 1 — Personal Info --}}
            {{-- ══════════════════════════════════════════ --}}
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
                           class="input-y2k @error('birthdate') border-red-400 @enderror"
                           required />
                    <p class="mt-1 text-xs font-sans text-y2k-violet/60">{{ __('ui.onboarding.birthdate_hint') }}</p>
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

            {{-- ══════════════════════════════════════════ --}}
            {{-- STEP 2 — Intentions --}}
            {{-- ══════════════════════════════════════════ --}}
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

            {{-- ══════════════════════════════════════════ --}}
            {{-- STEP 3 — Match Preferences --}}
            {{-- ══════════════════════════════════════════ --}}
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
                        ['key' => 'zodiac',    'label' => __('ui.onboarding.weight_zodiac_label'),    'color' => 'from-purple-400 to-pink-400'],
                        ['key' => 'mbti',      'label' => __('ui.onboarding.weight_mbti_label'),       'color' => 'from-blue-400 to-cyan-400'],
                        ['key' => 'interests', 'label' => __('ui.onboarding.weight_interests_label'),  'color' => 'from-emerald-400 to-teal-400'],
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
                    <p x-show="errors.weights" x-text="errors.weights"
                       class="mt-1 text-sm text-red-700 font-subheader"></p>
                </div>

                <div class="pt-2 flex justify-between items-center">
                    <button type="button" @click="back()"
                            class="text-sm font-subheader text-y2k-violet/70 hover:text-y2k transition px-2">
                        {{ __('ui.onboarding.back') }}
                    </button>
                    <button type="submit"
                            :disabled="!weightsOk"
                            :class="weightsOk
                                ? 'btn-gradient cursor-pointer'
                                : 'bg-y2k-violet/30 text-y2k-violet/50 cursor-not-allowed'"
                            class="py-2.5! px-8! rounded-y2k-xl font-subheader transition-all duration-200">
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
