@extends('layouts.app')

@php
    $isGerman = app()->getLocale() === 'de';
    $legal = array_replace([
        'is_school_project' => false,
        'school_name' => null,
        'project_team' => null,
        'project_supervisor' => null,
        'project_context' => $isGerman ? 'Nicht-kommerzielles Schulprojekt' : 'Non-commercial school project',
        'editorial_policy' => $isGerman ? 'Dokumentation und Präsentation des Connectify-Schulprojekts' : 'Presentation and documentation of the Connectify school project',
        'entity_name' => null,
        'representative' => null,
        'street' => null,
        'postal_code' => null,
        'city' => null,
        'country' => 'Austria',
        'email' => null,
        'phone' => null,
        'business_purpose' => 'Online dating and friendship platform',
        'responsible_for_content' => null,
        'vat_id' => null,
        'trade_register' => null,
        'supervisory_authority' => null,
        'hosting_provider' => 'netcup GmbH',
        'company_form' => null,
    ], (array) config('legal', []));
    $isSchoolProject = (bool) ($legal['is_school_project'] ?? false);
    $addressLine = collect([
        $legal['street'],
        trim(implode(' ', array_filter([$legal['postal_code'], $legal['city']]))),
        $legal['country'],
    ])->filter()->implode(', ');
    $missingCoreDetails = blank($legal['entity_name']) || blank($addressLine) || blank($legal['email']);
@endphp

@section('title', $isGerman ? 'Impressum' : 'Imprint')
@section('wrapper-classes', 'min-h-screen px-4 py-12 relative z-10')

@section('content')
    <div class="max-w-3xl mx-auto">
        @include('partials.back-link', [
            'href' => auth()->check() ? route('hub') : route('landing'),
            'label' => __('ui.common.back'),
        ])

        <div class="card-y2k space-y-8">
            <header class="space-y-2">
            <p class="font-sans text-xs uppercase tracking-[0.3em] text-y2k-violet/50">{{ config('app.name') }}</p>
            <h1 class="font-header text-4xl text-y2k">{{ $isGerman ? 'Impressum' : 'Imprint' }}</h1>
            <p class="font-sans text-sm text-y2k-violet/75">
                {{ $isGerman
                    ? 'Diese Seite ist auf ein österreichisches, nicht-kommerzielles Schulprojekt zugeschnitten und deckt die üblichen Impressums- und Offenlegungsangaben für ein kleines Projektangebot ab. Vor einem echten öffentlichen Launch müssen die realen Verantwortlichkeits- und Kontaktdaten vollständig eingetragen werden.'
                    : 'This page is tailored to an Austrian non-commercial school project and covers the usual imprint and editorial disclosure details for a small project website. Before any real public launch, the actual responsible and contact details must be completed.' }}
            </p>
        </header>

        @if ($missingCoreDetails)
            <section class="rounded-y2k-xl border border-amber-300/40 bg-amber-200/20 px-4 py-4 text-sm font-sans text-amber-100">
                {{ $isGerman
                    ? 'Launch-Hinweis: Bitte ergänzt vor dem Go-live mindestens Name der verantwortlichen Person oder Projektstelle, ladungsfähige Anschrift und Kontaktadresse über die LEGAL_* Variablen.'
                    : 'Launch reminder: add at least the responsible person or project office, a service address, and a contact email via the LEGAL_* variables before going live.' }}
            </section>
        @endif

            <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Medieninhaber / Verantwortliche Stelle' : 'Media owner / responsible party' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-1">
                <p>{{ $legal['entity_name'] ?: ($isGerman ? 'Bitte ergänzen' : 'Please complete') }}</p>
                @if ($isSchoolProject)
                    <p>{{ $isGerman ? 'Projektkontext:' : 'Project context:' }} {{ $legal['project_context'] }}</p>
                @elseif (filled($legal['company_form']))
                    <p>{{ $legal['company_form'] }}</p>
                @endif
                @if (filled($legal['school_name']))
                    <p>{{ $isGerman ? 'Schule / Ausbildungsstätte:' : 'School / educational institution:' }} {{ $legal['school_name'] }}</p>
                @endif
                <p>{{ $addressLine ?: ($isGerman ? 'Bitte ergänzen' : 'Please complete') }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Kontakt' : 'Contact' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-1">
                <p>{{ $legal['email'] ?: ($isGerman ? 'Bitte ergänzen' : 'Please complete') }}</p>
                @if (filled($legal['phone']))
                    <p>{{ $legal['phone'] }}</p>
                @endif
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Projektverantwortung und Inhalt' : 'Project responsibility and content' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-1">
                @if (filled($legal['representative']))
                    <p>{{ $isGerman ? 'Vertreten durch:' : 'Represented by:' }} {{ $legal['representative'] }}</p>
                @endif
                @if (filled($legal['project_team']))
                    <p>{{ $isGerman ? 'Projektteam:' : 'Project team:' }} {{ $legal['project_team'] }}</p>
                @endif
                @if (filled($legal['project_supervisor']))
                    <p>{{ $isGerman ? 'Betreuung / Lehrperson:' : 'Supervisor / teacher:' }} {{ $legal['project_supervisor'] }}</p>
                @endif
                <p>
                    {{ $isGerman ? 'Für den Inhalt verantwortlich:' : 'Responsible for content:' }}
                    {{ $legal['responsible_for_content'] ?: ($legal['representative'] ?: ($isGerman ? 'Bitte ergänzen' : 'Please complete')) }}
                </p>
                <p>{{ $isGerman ? 'Zweck des Projekts:' : 'Project purpose:' }} {{ $legal['business_purpose'] }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Offenlegung gem. § 25 MedienG / Blattlinie' : 'Editorial disclosure / editorial policy' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-1">
                <p>{{ $isGerman ? 'Richtung der Website (Blattlinie):' : 'Editorial policy:' }} {{ $legal['editorial_policy'] }}</p>
                @if ($isSchoolProject)
                    <p>{{ $isGerman ? 'Dieses Angebot ist als nicht-kommerzielles Schulprojekt konzipiert und dient der Dokumentation, Präsentation und praktischen Erprobung des Projekts.' : 'This website is designed as a non-commercial school project for documentation, presentation, and practical project work.' }}</p>
                    <p>{{ $isGerman ? 'Es werden über diese Website keine entgeltlichen Leistungen oder gewerblichen Angebote im eigenen Namen betrieben.' : 'No paid services or commercial offers are operated on this website in its own name.' }}</p>
                @endif
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Weitere Angaben, soweit vorhanden' : 'Additional details, if applicable' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-1">
                @if (filled($legal['trade_register']))
                    <p>{{ $isGerman ? 'Firmenbuch / Register:' : 'Commercial register:' }} {{ $legal['trade_register'] }}</p>
                @endif
                @if (filled($legal['vat_id']))
                    <p>{{ $isGerman ? 'UID / VAT-ID:' : 'VAT ID:' }} {{ $legal['vat_id'] }}</p>
                @endif
                @if (filled($legal['supervisory_authority']))
                    <p>{{ $isGerman ? 'Aufsichtsbehörde:' : 'Supervisory authority:' }} {{ $legal['supervisory_authority'] }}</p>
                @endif
                @if (!filled($legal['trade_register']) && !filled($legal['vat_id']) && !filled($legal['supervisory_authority']))
                    <p>{{ $isGerman ? 'Für dieses nicht-kommerzielle Schulprojekt sind derzeit keine zusätzlichen Register-, UID- oder Behördenangaben hinterlegt.' : 'No additional register, VAT, or supervisory authority details are configured for this non-commercial school project.' }}</p>
                @endif
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">Hosting</h2>
            <p class="font-sans text-sm text-y2k-violet/80">
                {{ $isGerman ? 'Die Anwendung wird auf Infrastruktur von' : 'The application is hosted on infrastructure provided by' }}
                {{ $legal['hosting_provider'] }}.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Haftungshinweis' : 'Disclaimer' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Wir bemühen uns um aktuelle und korrekte Inhalte, übernehmen jedoch keine Gewähr für Vollständigkeit, Richtigkeit und ständige Verfügbarkeit dieser Website.' : 'We strive to keep the content accurate and up to date, but do not guarantee completeness, accuracy, or uninterrupted availability of this website.' }}</p>
                <p>{{ $isGerman ? 'Für Inhalte externer Links sind ausschließlich deren Betreiber verantwortlich.' : 'The operators of external sites are solely responsible for the content behind external links.' }}</p>
            </div>
            </section>
        </div>
    </div>
@endsection
