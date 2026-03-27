@extends('layouts.app')

@section('title', __('ui.preferences.title') . ' - ' . config('app.name'))
@push('head')
    <meta name="description" content="Manage your connection preferences and what you're looking for on Connectify.">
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

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
@php
    $currentIntention = old('connectify_intention', $profile->connectify_intention ?? 'both');
    $currentFilter = old('connection_filter', $settings->connection_filter ?? '');
    $currentMonogamy = old('is_monogamous', $profile->is_monogamous === null ? '' : ($profile->is_monogamous ? '1' : '0'));
    $selectedRelationshipStyles = array_values((array) old('relationship_style', $profile->relationship_style ?? []));
    $selectedFriendshipStyles = array_values((array) old('friendship_style', $profile->friendship_style ?? []));
    $selectedPreferredGenders = array_values((array) old('preferred_genders', $settings->preferred_genders ?? []));
@endphp

<main class="max-w-3xl mx-auto relative z-10" aria-labelledby="prefs-title">

    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_profile') }}
    </a>

    <header class="text-center mb-10 animate-fade-in">
        <h1 id="prefs-title" class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.preferences.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.preferences.subtitle') }}</p>
    </header>

    @if(session('status') === 'preferences-updated')
        <div class="mb-6 p-4 card-y2k border-green-400/50" role="status" aria-live="polite">
            <p class="font-subheader text-green-700">{{ __('ui.preferences.saved') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 card-y2k border-red-400/50" role="alert">
            <p class="font-subheader text-red-700">{{ __('ui.common.error_review') }}</p>
            @foreach ($errors->all() as $error)
                <p class="mt-1 text-sm text-red-600 font-sans">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('hub.profile.preferences.update') }}" method="POST"
          class="space-y-6 animate-fade-in"
          style="animation-delay: 80ms"
          x-data="{
              intention: @js($currentIntention),
              filter: @js($currentFilter),
              monogamy: @js((string) $currentMonogamy),
              interests: {{ (int) old('match_weight_interests', $profile->match_weight_interests ?? 50) }},
              mbti: {{ (int) old('match_weight_mbti', $profile->match_weight_mbti ?? 30) }},
              zodiac: {{ (int) old('match_weight_zodiac', $profile->match_weight_zodiac ?? 20) }},
              normalizeWeight(value) {
                  const parsed = parseInt(value, 10);

                  if (Number.isNaN(parsed)) {
                      return 0;
                  }

                  return Math.min(100, Math.max(0, parsed));
              },
              setWeight(changed, rawValue) {
                  this[changed] = this.normalizeWeight(rawValue);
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
              }
          }">
        @csrf
        @method('PATCH')

        <div class="card-y2k space-y-5">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 class="font-subheader text-y2k text-base">{{ __('ui.preferences.intention_title') }}</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.preferences.subtitle') }}</p>
            </div>

            <fieldset class="space-y-2">
                <legend class="sr-only">Connectify intention</legend>
                @foreach ([
                    'relationship' => ['label' => __('ui.preferences.intention_relationship'), 'hint' => __('ui.preferences.connection_type')],
                    'friendship' => ['label' => __('ui.preferences.intention_friendship'), 'hint' => __('ui.preferences.connection_type')],
                    'both' => ['label' => __('ui.preferences.intention_both'), 'hint' => __('ui.preferences.connection_type')],
                ] as $val => $meta)
                    <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30"
                           :class="intention === '{{ $val }}' ? 'border-y2k/60 bg-y2k/10' : ''">
                        <input type="radio" name="connectify_intention" value="{{ $val }}"
                               x-model="intention"
                               {{ $currentIntention === $val ? 'checked' : '' }}
                               class="mt-1 accent-y2k">
                        <span>
                            <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                            <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                        </span>
                    </label>
                @endforeach
                @error('connectify_intention')
                    <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>

            <fieldset class="space-y-2">
                <legend class="block text-sm font-subheader text-y2k-violet mb-1">{{ __('ui.preferences.connection_filter') }}</legend>
                <p class="font-sans text-y2k-violet/60 text-xs -mt-1 mb-2">{{ __('ui.preferences.connection_filter_hint') }}</p>

                <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30"
                       :class="filter === '' ? 'border-y2k/60 bg-y2k/10' : ''">
                    <input type="radio" name="connection_filter" value=""
                           x-model="filter"
                           {{ $currentFilter === '' ? 'checked' : '' }}
                           class="mt-1 accent-y2k">
                    <span>
                        <span class="block font-subheader text-y2k text-sm">{{ __('ui.preferences.connection_interchangeable') }}</span>
                        <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ __('ui.preferences.connection_interchangeable_hint') }}</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30"
                       :class="filter === 'exclusive' ? 'border-y2k/60 bg-y2k/10' : ''">
                    <input type="radio" name="connection_filter" value="exclusive"
                           x-model="filter"
                           {{ $currentFilter === 'exclusive' ? 'checked' : '' }}
                           class="mt-1 accent-y2k">
                    <span>
                        <span class="block font-subheader text-y2k text-sm">{{ __('ui.preferences.connection_exclusive') }}</span>
                        <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ __('ui.preferences.connection_exclusive_hint') }}</span>
                    </span>
                </label>

                @error('connection_filter')
                    <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>

            <div x-show="['relationship', 'both'].includes(intention)" x-cloak class="space-y-5">
                <fieldset class="space-y-2">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        {{ __('ui.profile.rel_structure') }} <span class="text-y2k-pink">*</span>
                    </legend>
                    @foreach ([
                        '1' => ['label' => __('ui.profile.monogamous'), 'hint' => __('ui.profile.monogamous_hint')],
                        '0' => ['label' => __('ui.profile.non_monogamous'), 'hint' => __('ui.profile.non_monogamous_hint')],
                    ] as $val => $meta)
                        <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30"
                               :class="monogamy === '{{ $val }}' ? 'border-y2k/60 bg-y2k/10' : ''">
                            <input type="radio" name="is_monogamous" value="{{ $val }}"
                                   x-model="monogamy"
                                   :disabled="!['relationship', 'both'].includes(intention)"
                                   {{ (string) $currentMonogamy === $val ? 'checked' : '' }}
                                   class="mt-1 accent-y2k">
                            <span>
                                <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                                <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                    @error('is_monogamous')
                        <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="space-y-2">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        {{ __('ui.profile.rel_style') }} <span class="text-y2k-pink">*</span>
                        <span class="font-sans text-y2k-violet/50 font-normal"> - {{ __('ui.profile.rel_style_hint') }}</span>
                    </legend>
                    @foreach ([
                        'long_term' => ['label' => __('ui.profile.long_term'), 'hint' => __('ui.profile.long_term_hint')],
                        'short_term' => ['label' => __('ui.profile.short_term'), 'hint' => __('ui.profile.short_term_hint')],
                        'based_on_vibes' => ['label' => __('ui.profile.based_on_vibes'), 'hint' => __('ui.profile.based_on_vibes_hint')],
                        'open_to_anything' => ['label' => __('ui.profile.open_to_anything'), 'hint' => __('ui.profile.open_to_anything_hint')],
                    ] as $val => $meta)
                        <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30">
                            <input type="checkbox" name="relationship_style[]" value="{{ $val }}"
                                   :disabled="!['relationship', 'both'].includes(intention)"
                                   {{ in_array($val, $selectedRelationshipStyles, true) ? 'checked' : '' }}
                                   class="mt-1 accent-y2k">
                            <span>
                                <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                                <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                    @error('relationship_style')
                        <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </fieldset>
            </div>

            <div x-show="['friendship', 'both'].includes(intention)" x-cloak>
                <fieldset class="space-y-2">
                    <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                        {{ __('ui.profile.friendship_style') }} <span class="text-y2k-pink">*</span>
                        <span class="font-sans text-y2k-violet/50 font-normal"> - {{ __('ui.profile.rel_style_hint') }}</span>
                    </legend>
                    @foreach ([
                        'long_friendship' => ['label' => __('ui.profile.long_friendship'), 'hint' => __('ui.profile.long_friendship_hint')],
                        'activity_partners' => ['label' => __('ui.profile.activity_partners'), 'hint' => __('ui.profile.activity_partners_hint')],
                        'language_exchange' => ['label' => __('ui.profile.language_exchange'), 'hint' => __('ui.profile.language_exchange_hint')],
                        'online_friends' => ['label' => __('ui.profile.online_friends'), 'hint' => __('ui.profile.online_friends_hint')],
                    ] as $val => $meta)
                        <label class="flex items-start gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30">
                            <input type="checkbox" name="friendship_style[]" value="{{ $val }}"
                                   :disabled="!['friendship', 'both'].includes(intention)"
                                   {{ in_array($val, $selectedFriendshipStyles, true) ? 'checked' : '' }}
                                   class="mt-1 accent-y2k">
                            <span>
                                <span class="block font-subheader text-y2k text-sm">{{ $meta['label'] }}</span>
                                <span class="block font-sans text-y2k-violet/70 text-xs mt-0.5">{{ $meta['hint'] }}</span>
                            </span>
                        </label>
                    @endforeach
                    @error('friendship_style')
                        <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                    @enderror
                </fieldset>
            </div>
        </div>

        <div class="card-y2k space-y-5">
            <h2 class="font-subheader text-y2k text-base border-b border-y2k-violet/10 pb-3">{{ __('ui.preferences.preferred_genders') }}</h2>

            <fieldset class="space-y-2">
                <legend class="block text-sm font-subheader text-y2k-violet mb-1">
                    {{ __('ui.preferences.preferred_genders') }} <span class="text-y2k-pink">*</span>
                    <span class="font-sans text-y2k-violet/50 font-normal"> - {{ __('ui.profile.rel_style_hint') }}</span>
                </legend>
                @foreach ([
                    'woman' => ['icon' => '&#x1F469;', 'label' => __('ui.preferences.gender_woman')],
                    'man' => ['icon' => '&#x1F468;', 'label' => __('ui.preferences.gender_man')],
                    'non_binary' => ['icon' => '&#x1F9D1;', 'label' => __('ui.preferences.gender_nonbinary')],
                    'any' => ['icon' => '&#x1F4AB;', 'label' => __('ui.preferences.gender_any')],
                ] as $val => $meta)
                    <label class="flex items-center gap-3 rounded-y2k border border-white/30 bg-white/20 px-4 py-3 cursor-pointer transition hover:bg-white/30">
                        <input type="checkbox" name="preferred_genders[]" value="{{ $val }}"
                               {{ in_array($val, $selectedPreferredGenders, true) ? 'checked' : '' }}
                               class="accent-y2k">
                        <span class="font-subheader text-y2k text-sm">{!! $meta['icon'] !!} {{ $meta['label'] }}</span>
                    </label>
                @endforeach
                @error('preferred_genders')
                    <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
                @enderror
            </fieldset>
        </div>

        <div class="card-y2k space-y-5">
            <div class="border-b border-y2k-violet/10 pb-3">
                <h2 class="font-subheader text-y2k text-base">{{ __('ui.onboarding.weights_section') }}</h2>
                <p class="font-sans text-y2k-violet/70 text-sm mt-1">{{ __('ui.onboarding.weights_section_hint') }}</p>
            </div>

            <p class="font-sans text-y2k-violet/65 text-sm leading-relaxed">
                {{ __('ui.onboarding.weights_scale_hint') }}
            </p>

            <div class="flex flex-col gap-5">
                @foreach ([
                    ['key' => 'interests', 'name' => 'match_weight_interests', 'label' => __('ui.onboarding.weight_interests_label')],
                    ['key' => 'mbti', 'name' => 'match_weight_mbti', 'label' => __('ui.onboarding.weight_mbti_label')],
                    ['key' => 'zodiac', 'name' => 'match_weight_zodiac', 'label' => __('ui.onboarding.weight_zodiac_label')],
                ] as $weight)
                    <div>
                        <div class="flex justify-between items-center mb-2 gap-4">
                            <label for="{{ $weight['name'] }}" class="font-subheader text-y2k-violet text-sm sm:text-base">
                                {{ $weight['label'] }}
                            </label>
                            <span class="font-header text-y2k-pink text-base sm:text-lg text-right"
                                  x-text="label($data.{{ $weight['key'] }})"></span>
                        </div>
                        <input id="{{ $weight['name'] }}"
                               name="{{ $weight['name'] }}"
                               type="range"
                               min="0" max="100" step="5"
                               x-model.number="{{ $weight['key'] }}"
                               @input="setWeight('{{ $weight['key'] }}', $event.target.value)"
                               class="weight-slider w-full"
                               :style="`background: linear-gradient(to right, #4421F5 0%, #9333ea ${$data.{{ $weight['key'] }}/2}%, #D625FA ${$data.{{ $weight['key'] }}}%, rgba(255,255,255,.10) ${$data.{{ $weight['key'] }}}%)`">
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
                <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
            @error('match_weight_mbti')
                <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
            @error('match_weight_zodiac')
                <p class="text-sm text-red-700 font-subheader">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-gradient px-8 py-3 font-subheader text-base">
                {{ __('ui.preferences.save_btn') }}
            </button>
        </div>
    </form>
</main>
@endsection
