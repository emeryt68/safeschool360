# SafeSchool360 – MVP

Aplikacja do zgłaszania zdarzeń, komunikacji pracowników i dostępu do zatwierdzonych procedur.
Pilotaż: V Liceum Ogólnokształcące w Poznaniu. Implementacja wg *Specyfikacji funkcjonalno-technicznej MVP v1.0* (18.12.2026).

> System nie jest systemem alarmowym ani ratunkowym. Nie zastępuje telefonu 112, pierwszej pomocy, oficjalnych planów ewakuacji ani obowiązujących procedur.

## Stos

Laravel 13 (PHP 8.3+), Livewire 4 + Alpine.js, Tabler UI, Vite · MySQL 8 (InnoDB, utf8mb4) · Redis + Laravel Queue + scheduler + transakcyjny outbox · Laravel Reverb · Spatie Permission + Policies · PWA (manifest, service worker, Web Push VAPID).

## Szybki start (środowisko demonstracyjne)

```bash
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate
# lokalnie bez MySQL/Redis:
#   DB_CONNECTION=sqlite, QUEUE_CONNECTION=database, CACHE_STORE=database,
#   BROADCAST_CONNECTION=log, SESSION_SECURE_COOKIE=false
php artisan migrate --seed
php artisan serve            # http://localhost:8000
php artisan queue:work       # powiadomienia (outbox)
php artisan schedule:work    # outbox:relay co minutę
php artisan reverb:start     # opcjonalnie – realtime; bez niego działa odpytywanie co 30 s
```

Konta demo (hasło `demo-haslo-safeschool`, MFA: wspólny sekret demo – bieżący kod: `php artisan demo:totp`):

| E-mail | Rola |
|---|---|
| nauczyciel@demo.lo5.local | Nauczyciel |
| technik@demo.lo5.local | Realizator (techniczne, ppoż.) |
| obsluga@demo.lo5.local | Realizator (sanitarne) |
| pielegniarka@demo.lo5.local | Realizator (medyczne/wychowawcze – poufne) |
| koordynator@demo.lo5.local | Koordynator (organizacyjne, techniczne, sanitarne) + nauczyciel |
| dyrekcja@demo.lo5.local | Dyrekcja (wszystkie kategorie jawne) |
| admin@demo.lo5.local | Administrator IT (bez dostępu merytorycznego) |
| audytor@demo.lo5.local | Audytor |

Dane demo są syntetyczne. Procedury w seederze to **zaślepki „DEMO – do uzupełnienia przez szkołę”**.

## Bez Redisa (np. XAMPP na Windows)

Kod nie wymaga Redisa. Skopiuj `.env.xampp.example` do `.env`: kolejki, cache, sesje i limity prób działają
wtedy na bazie danych, a skrzynka powiadomień odświeża się co 30 s zamiast przez Reverb.
Wymagane PHP 8.3+ z rozszerzeniami gd, intl, sodium, pdo_mysql, fileinfo.

## Mapy

Pliki SVG trzech kondygnacji dostarczone przez szkołę: `resources/maps/floor-{0,1,2}.svg` oraz manifesty
`floor-*.manifest.json` (powiązanie `svg_id` → kod, nazwa, typ lokalizacji; 75 obiektów). Seeder wgrywa je jako
wersję 1 i publikuje. Nowe wersje: *Administracja → Mapy* (admin wgrywa, dyrekcja zatwierdza po porównaniu
z dokumentacją; poprzednie wersje można przywrócić). Mapy muszą zostać zweryfikowane przed produkcją.

## Organizacja kodu

```
app/Modules/Auth            logowanie, MFA TOTP, kody odzyskiwania (hasze), zaproszenia, sesje
app/Modules/Maps            sanitacja SVG (biała lista), wersjonowanie i publikacja map
app/Modules/Incidents       IncidentService (cykl życia, wersjonowanie, idempotencja), załączniki
app/Modules/Notifications   odbiorcy, Web Push; app/Jobs/ProcessOutboxEvent – worker outbox
app/Modules/Procedures      wersje procedur, sanitacja HTML
app/Modules/Administration  konta, role, zakresy kategorii, grupy odbiorców
app/Modules/Audit           rejestr audytowy (bez treści)
app/Policies/IncidentPolicy + Incident::scopeVisibleTo – jedno źródło reguły widoczności
app/Livewire                ekrany: mapa, formularz, lista, szczegóły, skrzynka, pulpit zarządzania
routes/web.php              ekrany + kontrakty JSON /api/v1 (sesja + CSRF)
```

Kontrolery i komponenty Livewire wywołują te same serwisy domenowe.

## Testy

```bash
php artisan test     # 46 testów: T01–T08 (auth, IDOR, liczniki, workflow, outbox, mapy, procedury, audyt)
```

## Wdrożenie

`deploy/nginx.conf`, `deploy/supervisor.conf` (worker, Reverb, scheduler), `.github/workflows/ci.yml`.
Klucze VAPID: `php artisan webpush:vapid`. HSTS (`APP_HSTS=true`) po weryfikacji domeny.

## Decyzje i odstępstwa od specyfikacji

- **Fortify zastąpiony własnym modułem Auth** – specyfikacja wymaga kodów odzyskiwania przechowywanych jako hasze, a Fortify przechowuje je zaszyfrowane. Zachowane: Argon2id, limit 5 prób/min, reset 30 min, unieważnianie sesji.
- **Bez skanu antymalware załączników** (decyzja właściciela produktu). Zostaje weryfikacja MIME, dekodowanie i ponowne kodowanie obrazu (usuwa EXIF), losowe klucze poza katalogiem publicznym, kontrola dostępu przy pobraniu. `attachments.scan_status = skipped`; API zwraca 201 zamiast 202.
- **Zakres dyrekcji/koordynatora** = jawne nadanie kategorii (`category_grants`). Poufne kategorie nie są nadawane automatycznie.
- **Realizator** widzi pulę nowych, nieprzydzielonych spraw swojej grupy (aby móc je przejąć) oraz sprawy przydzielone.
- **Retencja (F-24)**: pole `retention_days` per kategoria i blokada prawna w modelu; automatyczne usuwanie wyłączone do zatwierdzenia polityki przez szkołę i IOD.

## Otwarte przed produkcją (rozdz. 17–18)

Zatwierdzone mapy i procedury, lista kont i uprawnień, reguły kierowania, polityka retencji i DPIA,
test powiadomień na urządzeniach pilotażowych, test odtworzenia kopii, testy dostępności (N-01) i wydajności (N-02).
