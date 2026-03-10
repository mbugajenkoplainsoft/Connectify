# SettingsUser testen (Anleitung)

Diese Anleitung beschreibt, wie du den `SettingsUser`-Bereich automatisiert testest.

## 1. Voraussetzungen

- Laravel-Projekt ist lauffaehig.
- Migrationen sind aktuell.
- Testdatenbank kann verwendet werden.

## 2. Datenbank vorbereiten

Falls noetig, Datenbank frisch aufsetzen:

```bash
php artisan migrate:fresh --seed
```

Oder nur Migrationen ausfuehren:

```bash
php artisan migrate
```

## 3. SettingsUser-Tests ausfuehren

Nur die SettingsUser-Tests starten:

```bash
php artisan test tests/Feature/SettingsUserTest.php
```

Alle Tests starten:

```bash
php artisan test
```

## 4. Was wird getestet?

Datei: `tests/Feature/SettingsUserTest.php`

Die Tests pruefen:

1. Ein User hat genau einen Settings-Datensatz.
2. Die `SettingsUserFactory` verwendet die neuen direkten Settings-Felder.
3. Pro User sind keine doppelten Settings-Zeilen erlaubt.

## 5. Erwartetes Ergebnis

Bei erfolgreichem Lauf:

- `PASS  Tests\\Feature\\SettingsUserTest`
- `3 passed`

## 6. Typische Fehlerquellen

- Migration fuer die neue Settings-Struktur fehlt:
  - `database/migrations/2026_03_10_100000_refactor_settings_user_table.php`
- `SettingsUser`-Model ist nicht auf die neuen Felder angepasst:
  - `app/Models/SettingsUser.php`
- `User`-Model hat keine `settings()`-Relation:
  - `app/Models/User.php`
- Die Testdatenbank ist nicht erreichbar oder `.env.testing` ist falsch konfiguriert.
