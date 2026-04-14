@extends('layouts.app')

@section('title', __('ui.mbti.title') . ' • ' . config('app.name'))
@push('head')
    <meta name="description" content="Discover your MBTI personality type with a quick quiz.">
@endpush

@section('body-classes', 'relative')
@section('wrapper-classes', 'min-h-screen py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden')

@section('content')
<div class="max-w-2xl mx-auto relative z-10"
     x-data="mbtiTest()" x-init="init()">

    {{-- Back --}}
    <a href="{{ route('hub.profile.index') }}"
       class="inline-flex items-center gap-2 font-subheader text-y2k-violet/80 hover:text-y2k text-sm mb-8 transition-colors">
        {{ __('ui.common.back_to_profile') }}
    </a>

    {{-- Header --}}
    <div class="text-center mb-10 animate-fade-in">
        <h1 class="text-4xl font-header text-y2k drop-shadow-lg">{{ __('ui.mbti.title') }}</h1>
        <p class="mt-2 font-subheader text-y2k-pink text-base">{{ __('ui.mbti.subtitle') }}</p>
    </div>

    {{-- Current MBTI badge --}}
    @if($profile->mbti)
        <div class="mb-6 text-center animate-fade-in">
            <p class="font-sans text-y2k-violet/60 text-sm mb-1">Your current type</p>
            <span class="inline-block px-5 py-2 font-header text-white text-xl rounded-y2k-full"
                  style="background: linear-gradient(135deg, #4421F5, #9B42F5)">
                {{ $profile->mbti->type }}
            </span>
        </div>
    @endif

    {{-- Status --}}
    @if(session('status') === 'mbti-saved')
        <div class="mb-6 p-4 card-y2k border-green-400/50 animate-fade-in">
            <p class="font-subheader text-green-700">{{ __('ui.mbti.saved') }}</p>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-4 card-y2k border-red-400/50 animate-shake">
            @foreach($errors->all() as $error)
                <p class="font-subheader text-red-700 text-sm">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- Mode toggle --}}
    <div class="flex justify-center gap-3 mb-8 animate-fade-in">
        <button @click="mode='quiz'; step=0; answers=[]"
                :class="mode==='quiz' ? 'btn-gradient py-2 px-6 text-sm' : 'py-2 px-6 text-sm font-subheader text-y2k-violet border-2 border-y2k-violet/30 rounded-y2k-xl hover:border-y2k-violet/60 transition bg-white/30'">
            {{ __('ui.mbti.mode_quiz') }}
        </button>
        <button @click="mode='pick'"
                :class="mode==='pick' ? 'btn-gradient py-2 px-6 text-sm' : 'py-2 px-6 text-sm font-subheader text-y2k-violet border-2 border-y2k-violet/30 rounded-y2k-xl hover:border-y2k-violet/60 transition bg-white/30'">
            {{ __('ui.mbti.mode_pick') }}
        </button>
    </div>

    {{-- ── QUIZ MODE ─────────────────────────────────────────── --}}
    <div x-show="mode==='quiz'" x-transition>

        {{-- Progress bar --}}
        <div x-show="step < questions.length" class="mb-6">
            <div class="flex justify-between text-xs font-subheader text-y2k-violet/60 mb-2">
                <span x-text="'Question ' + (step+1) + ' of ' + questions.length"></span>
                <span x-text="progressPercent() + '%'" :style="progressTextStyle()"></span>
            </div>
            <div class="h-2 bg-white/30 rounded-y2k-full overflow-hidden"
                 role="progressbar"
                 aria-valuemin="0"
                 aria-valuemax="100"
                 :aria-valuenow="progressPercent()"
                 :aria-valuetext="progressPercent() + '%'">
                <div class="h-full rounded-y2k-full transition-all duration-500"
                     :style="progressBarStyle()"></div>
            </div>
        </div>

        {{-- Question card --}}
        <div x-show="step < questions.length" class="card-y2k animate-fade-in">
            <div class="mb-2">
                <span class="text-xs font-subheader text-y2k-violet/40"
                      x-text="dimLabels[questions[step].dim]"></span>
            </div>
            <p class="font-subheader text-y2k text-lg mb-6 leading-snug"
               x-text="questions[step].text"></p>

            <div class="space-y-3">
                <button @click="answer('A')"
                        class="w-full text-left p-4 rounded-y2k bg-white/40 border-2 border-transparent
                               hover:border-y2k hover:bg-y2k/10 transition font-sans text-sm text-y2k-violet">
                    <span class="font-subheader text-y2k mr-2">A</span>
                    <span x-text="questions[step].a.label"></span>
                </button>
                <button @click="answer('B')"
                        class="w-full text-left p-4 rounded-y2k bg-white/40 border-2 border-transparent
                               hover:border-y2k-pink hover:bg-y2k-pink/10 transition font-sans text-sm text-y2k-violet">
                    <span class="font-subheader text-y2k-pink mr-2">B</span>
                    <span x-text="questions[step].b.label"></span>
                </button>
            </div>
        </div>

        {{-- Result card --}}
        <div x-show="step >= questions.length && result" class="card-y2k animate-fade-in text-center">
            <p class="font-subheader text-y2k-violet/70 text-sm mb-2">Your personality type is</p>
            <div class="text-6xl font-header text-y2k mb-2" x-text="result"></div>
            <p class="font-sans text-y2k-violet/60 text-sm mb-6" x-text="mbtiDesc[result] || ''"></p>

            <form action="{{ route('hub.profile.mbti.save') }}" method="POST">
                @csrf
                <input type="hidden" name="mbti_type" :value="result">
                <button type="submit" class="btn-gradient px-8 py-3 text-base">
                    {{ __('ui.mbti.save_type') }}
                </button>
            </form>
            <button @click="step=0; answers=[]; result=''"
                    class="mt-4 text-xs font-subheader text-y2k-violet/60 hover:text-y2k transition block mx-auto">
                {{ __('ui.mbti.retake') }}
            </button>
        </div>
    </div>

    {{-- ── PICK MODE ─────────────────────────────────────────── --}}
    <div x-show="mode==='pick'" x-transition>
        <form action="{{ route('hub.profile.mbti.save') }}" method="POST">
            @csrf
            <input type="hidden" name="mbti_type" :value="picked">

            <div class="card-y2k mb-6">
                <h2 class="font-subheader text-y2k text-sm mb-4 border-b border-y2k-violet/10 pb-3">
                    {{ __('ui.mbti.pick_title') }}
                </h2>
                <div class="grid grid-cols-4 gap-2">
                    @php
                        $allTypes = ['INTJ','INTP','ENTJ','ENTP','INFJ','INFP','ENFJ','ENFP',
                                     'ISTJ','ISFJ','ESTJ','ESFJ','ISTP','ISFP','ESTP','ESFP'];
                    @endphp
                    @foreach($allTypes as $type)
                        <button type="button"
                                @click="picked = '{{ $type }}'"
                                :class="picked === '{{ $type }}'
                                    ? 'border-y2k bg-y2k/10 text-y2k'
                                    : 'border-y2k-violet/20 text-y2k-violet/70 hover:border-y2k-violet/50'"
                                class="py-2 font-subheader text-sm rounded-y2k border-2 transition bg-white/30">
                            {{ $type }}
                        </button>
                    @endforeach
                </div>
            </div>

            <button type="submit" :disabled="!picked"
                    class="btn-gradient w-full py-4 text-base disabled:opacity-40 disabled:cursor-not-allowed">
                {{ __('ui.mbti.save_type') }}
            </button>
        </form>
    </div>

</div>
@endsection

@push('scripts')
<script>
function mbtiTest() {
    return {
        mode: 'quiz',
        justSaved: @json(session('status') === 'mbti-saved'),
        step: 0,
        answers: [],
        result: '',
        picked: '{{ $profile->mbti?->type ?? '' }}',

        questions: @json($questions),

        dimLabels: {
            EI: 'Energy  ·  Extraversion vs Introversion',
            NS: 'Perception  ·  Intuition vs Sensing',
            TF: 'Judgment  ·  Thinking vs Feeling',
            JP: 'Lifestyle  ·  Judging vs Perceiving',
        },

        mbtiDesc: {
            INTJ: 'Architect — Strategic and fiercely independent',
            INTP: 'Logician — Innovative, curious, and analytical',
            ENTJ: 'Commander — Bold, decisive, and natural-born leader',
            ENTP: 'Debater — Smart, curious, loves a good argument',
            INFJ: 'Advocate — Insightful, principled, quietly intense',
            INFP: 'Mediator — Idealistic, empathetic, deeply creative',
            ENFJ: 'Protagonist — Charismatic, inspiring, born connector',
            ENFP: 'Campaigner — Enthusiastic, creative, free-spirited',
            ISTJ: 'Logistician — Reliable, factual, responsible to a fault',
            ISFJ: 'Defender — Devoted, caring, always there for you',
            ESTJ: 'Executive — Organised, direct, gets things done',
            ESFJ: 'Consul — Caring, social, loves to bring people together',
            ISTP: 'Virtuoso — Bold, practical, loves tinkering',
            ISFP: 'Adventurer — Flexible, charming, lives in the moment',
            ESTP: 'Entrepreneur — Bold, perceptive, thrives on action',
            ESFP: 'Entertainer — Spontaneous, energetic, life of the party',
        },

        init() {
            this.mode = this.justSaved ? 'pick' : 'quiz';
        },

        progressPercent() {
            const total = Array.isArray(this.questions) ? this.questions.length : 0;
            if (total <= 0) {
                return 0;
            }

            const clampedStep = Math.min(Math.max(this.step, 0), total);
            return Math.round((clampedStep / total) * 100);
        },

        progressTone(percent = this.progressPercent()) {
            if (percent <= 33) {
                return {
                    text: '#7C3AED',
                    gradient: 'linear-gradient(90deg, #4421F5 0%, #D625FA 100%)',
                };
            }

            if (percent <= 66) {
                return {
                    text: '#DB2777',
                    gradient: 'linear-gradient(90deg, #D625FA 0%, #DB2777 100%)',
                };
            }

            return {
                text: '#06B6D4',
                gradient: 'linear-gradient(90deg, #6D28D9 0%, #06B6D4 100%)',
            };
        },

        progressBarStyle() {
            const percent = this.progressPercent();
            const tone = this.progressTone(percent);

            return {
                width: percent + '%',
                background: tone.gradient,
            };
        },

        progressTextStyle() {
            const tone = this.progressTone();

            return {
                color: tone.text,
            };
        },

        answer(choice) {
            const q = this.questions[this.step];
            const letter = choice === 'A' ? q.a.letter : q.b.letter;
            this.answers.push({ dim: q.dim, letter });
            this.step++;
            if (this.step >= this.questions.length) {
                this.calculate();
            }
        },

        calculate() {
            const dims = ['EI', 'NS', 'TF', 'JP'];
            let type = '';
            for (const dim of dims) {
                const dimAnswers = this.answers.filter(a => a.dim === dim);
                if (!dimAnswers.length) { type += dim[0]; continue; }
                const firstLetter = dim[0];
                const firstCount  = dimAnswers.filter(a => a.letter === firstLetter).length;
                type += firstCount >= Math.ceil(dimAnswers.length / 2) ? firstLetter : dim[1];
            }
            this.result = type;
            this.picked = type;
        },
    };
}
</script>
@endpush
