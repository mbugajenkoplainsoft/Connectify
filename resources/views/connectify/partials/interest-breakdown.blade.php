@php
    $breakdown = $breakdown ?? null;
@endphp

@if (is_array($breakdown))
    @once
        @push('head')
            <style>
                .interest-breakdown summary::-webkit-details-marker { display: none; }
                .interest-breakdown .interest-breakdown-chevron { transition: transform 0.2s ease; }
                .interest-breakdown[open] .interest-breakdown-chevron { transform: rotate(180deg); }
            </style>
        @endpush
    @endonce

    @php
        $displayLimit = 6;
        $minimumRequiredInterests = 5;

        $scorePercent = (int) round((float) ($breakdown['interest_score'] ?? 0) * 100);
        $tagJaccardPercent = (int) round((float) ($breakdown['tag_jaccard'] ?? 0) * 100);
        $categoryJaccardPercent = (int) round((float) ($breakdown['category_jaccard'] ?? 0) * 100);
        $completenessPercent = (int) round((float) ($breakdown['completeness_factor'] ?? 0) * 100);
        $penaltyApplied = (bool) ($breakdown['penalty_applied'] ?? false);

        $sharedTags = array_values($breakdown['shared_tags'] ?? []);
        $onlyMineTags = array_values($breakdown['only_mine_tags'] ?? []);
        $onlyTheirsTags = array_values($breakdown['only_theirs_tags'] ?? []);

        $sharedVisible = array_slice($sharedTags, 0, $displayLimit);
        $onlyMineVisible = array_slice($onlyMineTags, 0, $displayLimit);
        $onlyTheirsVisible = array_slice($onlyTheirsTags, 0, $displayLimit);

        $sharedMore = max(0, count($sharedTags) - $displayLimit);
        $onlyMineMore = max(0, count($onlyMineTags) - $displayLimit);
        $onlyTheirsMore = max(0, count($onlyTheirsTags) - $displayLimit);

        $sections = [
            [
                'title' => __('ui.connectify.interest_breakdown_shared'),
                'tags' => $sharedVisible,
                'more' => $sharedMore,
            ],
            [
                'title' => __('ui.connectify.interest_breakdown_only_me'),
                'tags' => $onlyMineVisible,
                'more' => $onlyMineMore,
            ],
            [
                'title' => __('ui.connectify.interest_breakdown_only_theirs'),
                'tags' => $onlyTheirsVisible,
                'more' => $onlyTheirsMore,
            ],
        ];
    @endphp

    <details class="interest-breakdown mt-3 rounded-y2k border border-y2k-violet/35 bg-y2k-violet/10 overflow-hidden">
        <summary class="list-none cursor-pointer px-3 py-3 transition hover:bg-y2k-violet/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-y2k-pink/50">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0 flex items-center gap-2">
                    <span class="font-subheader text-y2k-violet text-xs uppercase tracking-wider whitespace-nowrap">
                        {{ __('ui.connectify.interest_breakdown_title') }}
                    </span>
                </div>
                <div class="shrink-0 flex items-center gap-2">
                    <span class="font-sans text-y2k text-xs whitespace-nowrap">
                        {{ __('ui.connectify.interest_breakdown_score', ['percent' => $scorePercent]) }}
                    </span>
                    <svg class="interest-breakdown-chevron w-4 h-4 text-y2k-pink" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                    </svg>
                </div>
            </div>
        </summary>

        <div class="border-t border-white/10 px-3 py-3 space-y-3">
            <div class="flex flex-wrap gap-2">
                <span class="px-2 py-1 rounded-y2k border border-y2k-violet/25 bg-y2k-violet/10 font-sans text-[11px] text-y2k-violet">
                    {{ __('ui.connectify.interest_breakdown_tag_overlap', ['percent' => $tagJaccardPercent]) }}
                </span>
                <span class="px-2 py-1 rounded-y2k border border-y2k/25 bg-y2k/10 font-sans text-[11px] text-y2k">
                    {{ __('ui.connectify.interest_breakdown_category_overlap', ['percent' => $categoryJaccardPercent]) }}
                </span>
                @if ($penaltyApplied)
                    <span class="px-2 py-1 rounded-y2k border border-y2k-pink/25 bg-y2k-pink/10 font-sans text-[11px] text-y2k-pink">
                        {{ __('ui.connectify.interest_breakdown_completeness', ['percent' => $completenessPercent]) }}
                    </span>
                @endif
            </div>

            @if ($penaltyApplied)
                <p class="font-sans text-y2k-pink/80 text-xs">
                    {{ __('ui.connectify.interest_breakdown_penalty', ['percent' => $completenessPercent, 'required' => $minimumRequiredInterests]) }}
                </p>
            @endif

            <div class="grid gap-3 md:grid-cols-3">
                @foreach ($sections as $section)
                    <div class="rounded-y2k border border-white/10 bg-white/10 px-3 py-2">
                        <p class="font-subheader text-y2k text-[11px] uppercase tracking-wider mb-2">
                            {{ $section['title'] }}
                        </p>

                        @if (!empty($section['tags']))
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($section['tags'] as $tagName)
                                    <span class="px-2 py-0.5 rounded-full border border-white/10 bg-white/5 font-sans text-xs text-y2k-violet/85">
                                        {{ $tagName }}
                                    </span>
                                @endforeach
                                @if ($section['more'] > 0)
                                    <span class="px-2 py-0.5 rounded-full border border-y2k/25 bg-y2k/10 font-sans text-xs text-y2k">
                                        {{ __('ui.connectify.interest_breakdown_more', ['count' => $section['more']]) }}
                                    </span>
                                @endif
                            </div>
                        @else
                            <p class="font-sans text-y2k-violet/40 text-xs">
                                {{ __('ui.connectify.interest_breakdown_none') }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </details>
@endif
