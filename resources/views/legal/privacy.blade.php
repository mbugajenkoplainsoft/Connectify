@extends('layouts.app')

@php
    $isGerman = app()->getLocale() === 'de';
    $legal = array_replace([
        'is_school_project' => false,
        'project_context' => $isGerman ? 'Nicht-kommerzielles Schulprojekt' : 'Non-commercial school project',
        'entity_name' => null,
        'email' => null,
        'privacy_email' => null,
    ], (array) config('legal', []));
    $isSchoolProject = (bool) ($legal['is_school_project'] ?? false);
    $privacyContact = $legal['privacy_email'] ?: $legal['email'];
    $missingPrivacyContact = blank($legal['entity_name']) || blank($privacyContact);
@endphp

@section('title', $isGerman ? 'Datenschutz' : 'Privacy')
@section('wrapper-classes', 'min-h-screen px-4 py-12 relative z-10')

@section('content')
    <div class="max-w-4xl mx-auto">
        @include('partials.back-link', [
            'href' => auth()->check() ? route('hub') : route('landing'),
            'label' => __('ui.common.back'),
        ])

        <div class="card-y2k space-y-8">
            <header class="space-y-2">
            <p class="font-sans text-xs uppercase tracking-[0.3em] text-y2k-violet/50">{{ config('app.name') }}</p>
            <h1 class="font-header text-4xl text-y2k">{{ $isGerman ? 'Datenschutzerklärung' : 'Privacy Notice' }}</h1>
            <p class="font-sans text-sm text-y2k-violet/75">
                {{ $isGerman
                    ? 'Diese Datenschutzerklärung ist auf ein österreichisches, nicht-kommerzielles Schulprojekt zugeschnitten. Vor einem öffentlichen Livebetrieb solltet ihr sie mit euren realen Datenverarbeitungen und Kontaktdaten final abstimmen.'
                    : 'This privacy notice is tailored to an Austrian non-commercial school project. Before operating publicly, align it with your actual processing activities and contact details.' }}
            </p>
        </header>

        @if ($missingPrivacyContact)
            <section class="rounded-y2k-xl border border-amber-300/40 bg-amber-200/20 px-4 py-4 text-sm font-sans text-amber-100">
                {{ $isGerman
                    ? 'Launch-Hinweis: Bitte ergänzt mindestens LEGAL_ENTITY_NAME und eine Kontaktadresse für Datenschutzanfragen.'
                    : 'Launch reminder: add at least LEGAL_ENTITY_NAME and a contact address for privacy requests.' }}
            </section>
        @endif

            <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Verantwortliche Stelle' : 'Controller' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-1">
                <p>{{ $legal['entity_name'] ?: ($isGerman ? 'Bitte ergänzen' : 'Please complete') }}</p>
                <p>{{ $privacyContact ?: ($isGerman ? 'Bitte ergänzen' : 'Please complete') }}</p>
                @if ($isSchoolProject)
                    <p>{{ $isGerman ? 'Projektkontext:' : 'Project context:' }} {{ $legal['project_context'] }}</p>
                    <p>{{ $isGerman ? 'Diese Stelle gilt als Kontakt für Datenschutzanfragen im Rahmen des Schulprojekts.' : 'This contact acts as the privacy point of contact for the school project.' }}</p>
                @endif
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Welche Daten verarbeitet Connectify?' : 'What data does Connectify process?' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Kontodaten: Vorname, Nachname, E-Mail-Adresse, Passwort-Hash, Verifizierungsstatus und technische Sitzungsdaten.' : 'Account data: first name, last name, email address, password hash, verification status, and technical session data.' }}</p>
                <p>{{ $isGerman ? 'Profildaten: Anzeigename, Benutzername, Pronomen, Ort, Biografie, Matching-Präferenzen, Interessen, MBTI- und Horoskopdaten.' : 'Profile data: display name, username, pronouns, location, biography, matching preferences, interests, MBTI, and horoscope data.' }}</p>
                <p>{{ $isGerman ? 'Interaktionsdaten: Match-Anfragen, Matches, Chats, Nachrichten, Lesestatus und Moderationsstatus.' : 'Interaction data: match requests, matches, chats, messages, read status, and moderation status.' }}</p>
                <p>{{ $isGerman ? 'Birthchart-Daten: Geburtsdatum, Geburtszeit, Geburtsort, daraus berechnete Chartdaten und SVG-Darstellungen.' : 'Birth-chart data: birth date, birth time, birth place, generated chart data, and SVG renderings.' }}</p>
                <p>{{ $isGerman ? 'Betriebsdaten: Server-Logs, Rate-Limit-Einträge, Cache-, Queue- und Session-Datenbankeinträge.' : 'Operational data: server logs, rate-limit entries, cache, queue, and session database records.' }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Wofür werden die Daten verwendet?' : 'Why is the data used?' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Zur Bereitstellung des Nutzerkontos, zur Authentifizierung und zur Sicherung des Zugangs.' : 'To provide user accounts, authenticate users, and secure access.' }}</p>
                <p>{{ $isGerman ? 'Zur Anzeige und Verwaltung von Profilen, Matchings, Nachrichten und nutzerseitigen Einstellungen.' : 'To display and manage profiles, matching, messages, and user settings.' }}</p>
                <p>{{ $isGerman ? 'Zur Berechnung von Birthcharts, Synastrie und horoskopbezogenen Funktionen über den internen Starluck-Dienst.' : 'To generate birth charts, synastry, and horoscope-related features via the internal Starluck service.' }}</p>
                <p>{{ $isGerman ? 'Zur Zustellung von Verifizierungs- und Passwort-Reset-Mails.' : 'To deliver verification and password reset emails.' }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Rechtsgrundlagen' : 'Legal bases' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Die Verarbeitung erfolgt je nach Funktion insbesondere zur Bereitstellung und Nutzung der Plattform, auf Basis technisch notwendiger Verarbeitungsschritte, eurer Eingaben innerhalb des Schulprojekts sowie unseres berechtigten Interesses an einem sicheren und stabilen Betrieb.' : 'Depending on the feature, processing takes place to provide and operate the platform, on the basis of technically necessary processing, your inputs within the school project, and our legitimate interest in secure and stable operation.' }}</p>
                <p>{{ $isGerman ? 'Soweit Funktionen freiwillig genutzt werden, erfolgt die Verarbeitung außerdem im Rahmen eurer eigenen Eingaben und Anfragen innerhalb des Projektbetriebs.' : 'Where features are used voluntarily, processing also takes place as part of your own inputs and requests within the project operation.' }}</p>
                <p>{{ $isGerman ? 'Falls ihr das Projekt später außerhalb des Schulkontexts oder kommerziell betreibt, müssen diese Rechtsgrundlagen und Hinweise neu geprüft werden.' : 'If the project is later operated outside the school context or commercially, these legal bases and notices must be reviewed again.' }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Externe Empfänger und Dienstleister' : 'External recipients and providers' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Resend für transaktionale E-Mails wie Verifizierung und Passwort-Reset.' : 'Resend for transactional emails such as verification and password reset.' }}</p>
                <p>{{ $isGerman ? 'GIPHY für die GIF-Suche im Chat, sofern ein eigener API-Schlüssel hinterlegt ist.' : 'GIPHY for GIF search in chat when an API key is configured.' }}</p>
                <p>{{ $isGerman ? 'Konfigurierbarer Geocoding-Dienst, standardmäßig Nominatim, um Geburtsorte in Koordinaten umzuwandeln.' : 'A configurable geocoding provider, defaulting to Nominatim, to translate birth places into coordinates.' }}</p>
                <p>{{ $isGerman ? 'netcup als Infrastruktur- und Hosting-Anbieter.' : 'netcup as infrastructure and hosting provider.' }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Speicherdauer' : 'Retention' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Konten, Profile, Chats und Matchings bleiben grundsätzlich gespeichert, bis sie von Nutzern gelöscht oder administrativ entfernt werden.' : 'Accounts, profiles, chats, and matches remain stored until users delete them or they are removed administratively.' }}</p>
                <p>{{ $isGerman ? 'Backups und Betriebslogs folgen eurer produktiven Backup- und Aufbewahrungsstrategie und müssen vor dem Launch organisatorisch festgelegt werden.' : 'Backups and operational logs follow your production backup and retention strategy and should be defined organisationally before launch.' }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Betroffenenrechte' : 'Your rights' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Connectify enthält bereits Funktionen für Datenexport, Profildeaktivierung und Kontolöschung. Zusätzlich solltet ihr vor dem Go-live einen klaren Support-Prozess für Auskunfts-, Berichtigungs- und Löschanfragen definieren.' : 'Connectify already includes data export, profile deactivation, and account deletion features. Before launch, define a clear support process for access, rectification, and deletion requests.' }}</p>
                <p>{{ $isGerman ? 'Kontakt für Datenschutzanfragen:' : 'Privacy contact:' }} {{ $privacyContact ?: ($isGerman ? 'Bitte ergänzen' : 'Please complete') }}</p>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="font-subheader text-lg text-y2k">{{ $isGerman ? 'Beschwerderecht' : 'Right to complain' }}</h2>
            <div class="font-sans text-sm text-y2k-violet/80 space-y-2">
                <p>{{ $isGerman ? 'Wenn ihr der Ansicht seid, dass die Verarbeitung eurer personenbezogenen Daten gegen Datenschutzrecht verstößt, könnt ihr euch an die österreichische Datenschutzbehörde wenden.' : 'If you believe that the processing of your personal data violates data protection law, you may contact the Austrian Data Protection Authority.' }}</p>
                <p>{{ $isGerman ? 'Österreichische Datenschutzbehörde, Barichgasse 40-42, 1030 Wien, dsb@dsb.gv.at, www.dsb.gv.at' : 'Austrian Data Protection Authority, Barichgasse 40-42, 1030 Vienna, dsb@dsb.gv.at, www.dsb.gv.at' }}</p>
            </div>
            </section>
        </div>
    </div>
@endsection
