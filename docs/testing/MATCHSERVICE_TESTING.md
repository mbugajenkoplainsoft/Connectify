# MatchService testen (Anleitung)

Diese Anleitung beschreibt, wie du den `MatchService` automatisiert testest.

## 1. Voraussetzungen

- Laravel-Projekt ist lauffähig.
- Migrationen sind aktuell.
- Testdatenbank kann verwendet werden.

## 2. Datenbank vorbereiten

Falls nötig, Datenbank frisch aufsetzen:

```bash
php artisan migrate:fresh --seed
```

Oder nur Migrationen ausführen:

```bash
php artisan migrate
```

## 3. MatchService-Tests ausführen

Nur die MatchService-Tests starten:

```bash
php artisan test tests/Feature/MatchServiceTest.php
```

Alle Tests starten:

```bash
php artisan test
```

## 4. Was wird getestet?

Datei: `tests/Feature/MatchServiceTest.php`

Die Tests prüfen:

1. Vollständiges Match mit allen Daten (`final_score = 100`).
2. Fehlendes MBTI -> MBTI wird nicht berücksichtigt, Gewichte werden umverteilt.
3. Fehlendes Sternzeichen -> Zodiac wird nicht berücksichtigt, Gewichte werden umverteilt.
4. Weniger als 5 Interessen -> Interessen-Score wird reduziert (Penalty).

## 5. Erwartetes Ergebnis

Bei erfolgreichem Lauf:

- `PASS  Tests\\Feature\\MatchServiceTest`
- `4 passed`

## 6. Typische Fehlerquellen

- Migration für Match-Gewichte fehlt:
  - `database/migrations/2026_03_06_120000_add_match_weights_to_profiles_table.php`
- Falsche oder fehlende Beziehungen im `Profile`-Model:
  - `interest_tags`
  - `mbti`
  - `horoscope.horoscope_sign`
- Testdatenbank ist nicht erreichbar oder `.env.testing` ist falsch konfiguriert.
