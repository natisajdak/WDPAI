# Cargo

System do zarządzania flotą wózków widłowych w magazynie: rezerwacje na zmianę, kontrola przed jazdą, zgłaszanie usterek ze zdjęciami i pilnowanie terminów badań UDT.

## Opis problemu i główne funkcje

W magazynie kilkunastu operatorów korzysta z kilku wózków. Bez systemu trudno ustalić, kto i kiedy jeździ danym wózkiem i czy wykonał kontrolę przed jazdą. Usterki zgłasza się ustnie, a terminy badań UDT łatwo przegapić.

Główne funkcje:

- rezerwacja wózka na zmianę z podglądem dostępności,
- checklista kontroli przed jazdą,
- zgłaszanie usterek ze zdjęciami; usterka krytyczna automatycznie wyłącza wózek z eksploatacji,
- obsługa usterek, zarządzanie wózkami, badaniami UDT i użytkownikami (panel kierownika),
- przypomnienia e-mail o wygasających badaniach UDT.

## Architektura

Backend jest napisany obiektowo w PHP 8.4 bez frameworka. Router, kontener zależności, sesje i widoki są częścią projektu.

```mermaid
flowchart TD
    B[Przeglądarka: HTML + Fetch] --> N[nginx: public/]
    N --> I[public/index.php]
    I --> K[Kernel]
    K --> GM["Middleware globalne<br/>SecurityHeaders → Error → Session → CurrentUser → Locale → Csrf"]
    GM --> R[RouteDispatcher + Router]
    R --> RM["Middleware trasy<br/>Auth, Guest, Role:ADMIN"]
    RM --> C[Controller]
    C --> S[Service: logika i reguły biznesowe]
    S --> RI[RepositoryInterface]
    RI -.implementuje.- PR[Pg*Repository: SQL z parametrami]
    PR --> D[Database: PDO + transakcje]
    D --> PG[(PostgreSQL)]
    C --> V[View: templates/]
```

| Warstwa | Katalog | Odpowiedzialność |
|---|---|---|
| Punkt wejścia | `public/index.php`, `config/bootstrap.php` | Ładuje konfigurację, buduje kontener, uruchamia `Kernel` |
| HTTP | `src/Http` | `Request`/`Response`, router, middleware, mapowanie wyjątków na odpowiedzi |
| Kontrolery | `src/Controller` | Czytają żądanie, wywołują serwis, zwracają widok albo JSON. Bez SQL i bez HTML |
| Serwisy | `src/Service` | Logika biznesowa i transakcje |
| Repozytoria | `src/Repository` | Interfejsy oraz implementacje dla PostgreSQL |
| Baza | `src/Database` | Zapytania wyłącznie z parametrami, transakcje |
| Widoki | `src/View`, `templates/` | Szablony z layoutem i partialami. Wyjście kodowane przez `$this->e()` |
| Bezpieczeństwo | `src/Security` | Sesja, CSRF, Content Security Policy |
| Tłumaczenia | `src/I18n`, `lang/` | Katalogi PL/EN, wybór języka |
| Walidacja | `src/Validation` | Reguły i przetłumaczone komunikaty błędów |

**Kierunek zależności:** kontroler → serwis → interfejs repozytorium ← implementacja PostgreSQL. Klasy dostają zależności przez konstruktor. `Container` tworzy je automatycznie, a usługi wymagające konfiguracji są zdefiniowane w [config/services.php](config/services.php).

**Obsługa błędów:** każdy wyjątek trafia do `ErrorMiddleware`. Użytkownik dostaje stronę błędu w swoim języku, a dla ścieżek `/api/*` JSON `{"error": {"code", "message"}}`. Błędy 500 są logowane w kontenerze `app` (`docker compose logs app`). Szczegóły techniczne są widoczne tylko przy `APP_DEBUG=1`. Ostrzeżenia PHP są zamieniane na wyjątki, więc nie mogą przejść niezauważone.

## Diagram ERD bazy danych

Schemat: [database/migrations/002_schema.sql](database/migrations/002_schema.sql) i późniejsze migracje z tego katalogu (`004_login_attempts.sql`, `005_cron_run_messages.sql`). Na diagramie są wszystkie tabele, klucze i istotne kolumny. Pominięte zostały tylko pomocnicze znaczniki czasu (`created_at`).

```mermaid
erDiagram
    ROLES ||--o{ USERS : "przypisana do"
    USERS ||--o{ PASSWORD_RESET_TOKENS : "posiada"
    USERS ||--o{ RESERVATIONS : "tworzy"
    USERS |o--o{ FAULTS : "zgłasza / rozwiązuje"
    WAREHOUSES |o--o{ FORKLIFTS : "przechowuje"
    FORKLIFT_MODELS ||--o{ FORKLIFTS : "jest modelem"
    FORKLIFTS ||--o{ TECHNICAL_INSPECTIONS : "badany"
    TECHNICAL_INSPECTIONS ||--o{ UDT_REMINDERS : "przypomnienia"
    FORKLIFTS ||--o{ RESERVATIONS : "rezerwowany"
    FORKLIFTS ||--o{ FAULTS : "dotyczy"
    RESERVATIONS ||--o| INSPECTIONS : "kontrola przed jazdą"
    INSPECTIONS ||--|{ INSPECTION_ANSWERS : "zawiera"
    CHECKLIST_ITEMS ||--o{ INSPECTION_ANSWERS : "oceniana w"
    INSPECTIONS |o--o{ FAULTS : "wykrywa"
    FAULTS ||--o{ FAULT_PHOTOS : "ma"

    ROLES {
        smallint id PK
        varchar code UK "OPERATOR | ADMIN"
        varchar name_key
    }
    USERS {
        bigint id PK
        smallint role_id FK
        varchar email UK
        varchar password_hash "NULL do ustawienia hasła"
        varchar first_name
        varchar last_name
        char locale "pl | en"
        boolean is_active
        timestamptz last_login_at
    }
    PASSWORD_RESET_TOKENS {
        bigint id PK
        bigint user_id FK
        char token_hash UK "SHA-256"
        timestamptz expires_at
        timestamptz used_at
    }
    WAREHOUSES {
        int id PK
        varchar name UK
        varchar address
    }
    FORKLIFT_MODELS {
        int id PK
        varchar manufacturer "UK z model_name"
        varchar model_name
        varchar fuel_type "ELECTRIC | LPG | DIESEL"
        int max_load_kg
        int max_lift_height_mm
    }
    FORKLIFTS {
        bigint id PK
        int model_id FK
        int warehouse_id FK "NULL po likwidacji magazynu"
        varchar internal_code UK
        varchar serial_number UK
        smallint production_year
        varchar status "AVAILABLE | OUT_OF_SERVICE | RETIRED"
        timestamptz updated_at
    }
    TECHNICAL_INSPECTIONS {
        bigint id PK
        bigint forklift_id FK
        date inspection_date
        date valid_until
        varchar protocol_number UK
        text notes
    }
    UDT_REMINDERS {
        bigint id PK
        bigint technical_inspection_id FK "UK z days_before"
        smallint days_before
        timestamptz sent_at
    }
    RESERVATIONS {
        bigint id PK
        bigint forklift_id FK
        bigint user_id FK
        timestamptz starts_at
        timestamptz ends_at
        varchar status "ACTIVE | CANCELLED | COMPLETED"
        timestamptz cancelled_at
    }
    CHECKLIST_ITEMS {
        int id PK
        varchar code UK
        varchar label_key
        boolean is_critical
        smallint sort_order
        boolean is_active
    }
    INSPECTIONS {
        bigint id PK
        bigint reservation_id FK, UK
        timestamptz performed_at
        text notes
    }
    INSPECTION_ANSWERS {
        bigint inspection_id PK, FK
        int checklist_item_id PK, FK
        boolean is_ok
        text comment "wymagany przy NIE OK"
    }
    FAULTS {
        bigint id PK
        bigint forklift_id FK
        bigint reported_by FK
        bigint inspection_id FK
        bigint resolved_by FK
        varchar title
        text description
        varchar severity "LOW | MEDIUM | CRITICAL"
        varchar status "OPEN | IN_PROGRESS | RESOLVED | REJECTED"
        timestamptz resolved_at
        text resolution_note
    }
    FAULT_PHOTOS {
        bigint id PK
        bigint fault_id FK
        varchar file_path UK "ścieżka względna"
        varchar original_name
        varchar mime_type
        int size_bytes
    }
    CRON_RUNS {
        bigint id PK
        varchar job_name
        timestamptz started_at
        timestamptz finished_at
        varchar status "RUNNING | SUCCESS | FAILED"
        int affected_rows
        varchar message_key "klucz tłumaczenia wyniku"
        jsonb message_params
        text error "komunikat wyjątku przy FAILED"
    }
    LOGIN_ATTEMPTS {
        bigint id PK
        varchar email "bez FK: także nieistniejące konta"
        inet ip_address
        boolean succeeded
        timestamptz attempted_at
    }
```

`CRON_RUNS` i `LOGIN_ATTEMPTS` nie mają relacji z innymi tabelami. Są to logi techniczne: wpis o próbie logowania musi powstać także dla adresu, który nie należy do żadnego konta.

### Zachowanie kluczy obcych przy usuwaniu

| Klucz obcy | ON DELETE | Uzasadnienie |
|---|---|---|
| `users.role_id` | RESTRICT | Nie usuwamy roli, do której są przypisani użytkownicy |
| `password_reset_tokens.user_id` | CASCADE | Token nie ma sensu bez użytkownika |
| `forklifts.model_id` | RESTRICT | Nie usuwamy modelu, który ma wózki |
| `forklifts.warehouse_id` | SET NULL | Po likwidacji magazynu wózek zostaje, tylko bez przypisania |
| `technical_inspections.forklift_id` | CASCADE | Badania są częścią historii wózka |
| `udt_reminders.technical_inspection_id` | CASCADE | Log przypomnień należy do badania |
| `reservations.forklift_id`, `reservations.user_id` | RESTRICT | Historia użycia jest ważna: wózki wycofujemy statusem `RETIRED`, konta dezaktywujemy |
| `inspections.reservation_id` | CASCADE | Kontrola istnieje tylko w ramach rezerwacji |
| `inspection_answers.inspection_id` | CASCADE | Odpowiedzi są częścią kontroli |
| `inspection_answers.checklist_item_id` | RESTRICT | Pozycję checklisty dezaktywujemy, a nie usuwamy |
| `faults.forklift_id` | RESTRICT | Historia usterek jest ważna |
| `faults.reported_by`, `faults.resolved_by`, `faults.inspection_id` | SET NULL | Zgłoszenie zostaje, nawet gdy powiązany rekord zniknie |
| `fault_photos.fault_id` | CASCADE | Zdjęcia są częścią zgłoszenia (pliki usuwa aplikacja) |

### Mechanizmy w bazie

| Obiekt | Rodzaj | Do czego służy |
|---|---|---|
| `reservations_forklift_no_overlap`, `reservations_user_no_overlap` | ograniczenia `EXCLUDE` | Rezerwacje jednego wózka i jednego operatora nie mogą się nakładać, nawet przy równoczesnych żądaniach |
| `trg_faults_critical_after_insert` | wyzwalacz | Usterka `CRITICAL` wyłącza wózek i anuluje jego przyszłe rezerwacje |
| `trg_forklifts_set_updated_at` | wyzwalacz | Aktualizuje `forklifts.updated_at` |
| `fn_forklift_is_available()` | funkcja | Sprawdza status, ważność UDT i kolizje rezerwacji w danym przedziale czasu |
| `v_forklift_overview` | widok | Lista wózków z modelem, magazynem, ważnością UDT i liczbą otwartych usterek |
| `v_monthly_usage` | widok | Raport miesięczny: godziny pracy i liczba usterek dla każdego wózka |

## Routing / endpointy

Trasy są zdefiniowane w [config/routes.php](config/routes.php). Router dopasowuje metodę HTTP i wzorzec ścieżki:

- `{name}`: dowolny segment, np. `/forklifts/{id}`,
- `{name:regex}`: segment pasujący do wyrażenia, np. `/lang/{locale:pl|en}`.

Nieistniejąca ścieżka zwraca **404**. Istniejąca ścieżka z inną metodą zwraca **405** z nagłówkiem `Allow`. Identyfikator, który nie jest dodatnią liczbą całkowitą (`Request::idParam()`), zwraca **400**. Każde żądanie inne niż GET musi zawierać token CSRF, w przeciwnym razie kończy się **403**.

| Metoda | Ścieżka | Kontroler | Dostęp | Opis |
|---|---|---|---|---|
| GET | `/` | `HomeController::index` | wszyscy | Przekierowanie na pulpit albo do logowania |
| GET | `/health` | `HealthController::show` | wszyscy | Stan aplikacji i połączenia z bazą (JSON, 200 albo 503) |
| GET | `/lang/{locale:pl\|en}` | `LocaleController::switch` | wszyscy | Zmiana języka (u zalogowanego zapisywana w profilu) i powrót na poprzednią stronę |
| GET, POST | `/login` | `AuthController` | gość | Logowanie. Limit 5 nieudanych prób na 15 min (429) |
| GET, POST | `/forgot-password` | `PasswordResetController` | gość | Wysłanie linku do resetu hasła (zawsze ta sama odpowiedź) |
| GET, POST | `/reset-password?token=…` | `PasswordResetController` | gość | Ustawienie nowego hasła jednorazowym tokenem |
| POST | `/logout` | `AuthController::logout` | zalogowany | Wylogowanie (wymaga CSRF) |
| GET | `/dashboard` | `DashboardController::index` | zalogowany | Pulpit: kierownik widzi stan floty, operator wózki dostępne od ręki |
| GET | `/forklifts?status=&warehouse=&fuel=&min_load=&q=&sort=&page=` | `ForkliftController::index` | zalogowany | Lista wózków z filtrami (**query params**). Niepoprawna wartość filtra daje 400 |
| GET | `/forklifts/{id}` | `ForkliftController::show` | zalogowany | Szczegóły wózka i historia UDT (**path param**: `abc`, `0`, `007` dają 400, nieistniejące id 404) |
| GET | `/reservations?scope=upcoming\|history\|cancelled` | `ReservationController::index` | zalogowany | Rezerwacje: operator widzi swoje, kierownik wszystkie |
| POST | `/reservations/{id}/cancel` | `ReservationController::cancel` | właściciel lub ADMIN | Anulowanie przed rozpoczęciem. Cudza rezerwacja daje 403 |
| GET | `/reservations/{id}/inspection` | `InspectionController::show` | właściciel lub ADMIN | Checklista kontroli przed jazdą albo jej wynik |
| POST | `/reservations/{id}/inspection` | `InspectionController::store` | właściciel (OPERATOR) | Zapis kontroli. Usterka z „NIE OK” powstaje w tej samej transakcji |
| GET | `/faults?status=&severity=&forklift=` | `FaultController::index` | zalogowany | Usterki: operator widzi swoje, kierownik wszystkie |
| GET | `/faults/new?forklift={id}` | `FaultController::create` | OPERATOR | Formularz zgłoszenia ze zdjęciami |
| POST | `/faults` | `FaultController::store` | OPERATOR | Zgłoszenie (`multipart/form-data`). Odrzucone zdjęcie daje 422 |
| GET | `/faults/{id}` | `FaultController::show` | zgłaszający lub ADMIN | Szczegóły, zdjęcia, zmiana statusu (kierownik) |
| GET | `/fault-photos/{id}` | `FaultPhotoController::show` | zgłaszający lub ADMIN | Zdjęcie spoza `public/` po sprawdzeniu uprawnień |
| POST | `/api/faults/{id}/status` | `Api\FaultApiController::changeStatus` | ADMIN | **Fetch POST**: zmiana statusu. 409 przy niedozwolonym przejściu, 422 bez notatki przy zamknięciu |
| GET | `/api/forklifts/{id}/availability?date=YYYY-MM-DD` | `Api\AvailabilityController::show` | zalogowany | **Fetch GET**: zajęte godziny wózka w danym dniu (JSON) |
| POST | `/api/reservations` | `Api\ReservationApiController::store` | OPERATOR | **Fetch POST**: rezerwacja (JSON). 201, 403 dla kierownika, 404, 409 przy konflikcie, 422 przy błędnych danych |
| GET | `/api/me` | `Api\MeController::show` | zalogowany | Dane zalogowanego użytkownika (JSON). Bez sesji zwraca 401 |
| GET | `/admin/users` | `Admin\UserAdminController::index` | ADMIN | Lista kont. Operator dostaje 403 |
| GET, POST | `/admin/users/new`, `/admin/users` | `Admin\UserAdminController` | ADMIN | Nowe konto bez hasła i e-mail powitalny z linkiem do ustawienia hasła |
| POST | `/admin/users/{id}/toggle-active` | `Admin\UserAdminController::toggleActive` | ADMIN | Aktywacja albo dezaktywacja (anuluje przyszłe rezerwacje) |
| GET, POST | `/admin/forklifts/new`, `/admin/forklifts` | `Admin\ForkliftAdminController` | ADMIN | Dodanie wózka |
| GET, POST | `/admin/forklifts/{id}/edit`, `/admin/forklifts/{id}` | `Admin\ForkliftAdminController` | ADMIN | Edycja i zmiana statusu (wycofanie anuluje przyszłe rezerwacje) |
| GET, POST | `/admin/forklifts/{id}/udt` | `Admin\ForkliftAdminController` | ADMIN | Historia i dodawanie badań UDT |
| GET | `/admin/cron-runs` | `Admin\CronRunController::index` | ADMIN | Zadania cykliczne i historia uruchomień |
| POST | `/admin/cron-runs/{job:[a-z-]+}/run` | `Admin\CronRunController::run` | ADMIN | Ręczne uruchomienie zadania (nieznane zadanie daje 404) |
| GET | `/admin/reports` | `Admin\ReportController::index` | ADMIN | Przekierowanie na bieżący miesiąc |
| GET | `/admin/reports/{year:\d{4}}/{month:0[1-9]\|1[0-2]}` | `Admin\ReportController::monthly` | ADMIN | **Regex w trasie**: raport miesięczny z widoku `v_monthly_usage`. `2026/13` daje 404 |

**Kontrola dostępu:** gość wchodzący na stronę chronioną jest przekierowany do `/login`, a po zalogowaniu wraca pod zapamiętany adres. Na ścieżkach `/api/*` dostaje 401. Zalogowany użytkownik bez wymaganej roli dostaje 403 niezależnie od tego, czy link był widoczny w menu.

*Kolejne trasy będą dochodzić w następnych etapach (plan: [PLAN.md, sekcja 6](PLAN.md)).*

## Uruchomienie przez Docker

### Wymagania

- Docker z Docker Compose v2 (Docker Desktop, OrbStack lub Docker Engine)
- Git

### Kroki

```bash
git clone <adres-repozytorium> cargo
```

```bash
cd cargo
```

```bash
cp .env.example .env
```

```bash
docker compose up --build
```

Przy pierwszym starcie kontener `app` instaluje zależności Composera, a `db` importuje `database/cargo.sql`.

### Usługi i porty

| Usługa | Rola | Adres na hoście |
|---|---|---|
| `web` | Nginx, serwuje `public/` i przekazuje żądania do PHP | http://localhost:8080 (`WEB_PORT`) |
| `app` | PHP 8.4-FPM z aplikacją | tylko w sieci Dockera (`app:9000`) |
| `cron` | Ten sam obraz PHP, uruchamia zadania cykliczne przez supercronic | brak |
| `db` | PostgreSQL 17, dane w wolumenie `pgdata` | `localhost:5433` (`DB_FORWARD_PORT`) |
| `mailpit` | Lokalna skrzynka do podglądu wysłanych e-maili | http://localhost:8025 (`MAILPIT_UI_PORT`) |

Kontenery komunikują się po nazwach usług: aplikacja łączy się z `db:5432` i wysyła pocztę na `mailpit:1025`.

### Przydatne polecenia

Odtworzenie bazy od zera (usuwa wolumeny z danymi i uploadami):

```bash
docker compose down -v
```

Konsola PHP w kontenerze aplikacji:

```bash
docker compose exec app sh
```

## Zmienne środowiskowe

Wszystkie zmienne są opisane w [.env.example](.env.example). Plik `.env` nie trafia do repozytorium.

| Zmienna | Opis |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_DEFAULT_LOCALE` | Tryb pracy, adres aplikacji, domyślny język |
| `WEB_PORT`, `MAILPIT_UI_PORT`, `DB_FORWARD_PORT` | Porty wystawione na hoście |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Połączenie z PostgreSQL (te same wartości inicjalizują kontener `db`) |
| `SESSION_NAME`, `SESSION_SECURE`, `SESSION_LIFETIME` | Ustawienia cookie sesji |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Serwer SMTP |
| `UPLOAD_MAX_BYTES` | Maksymalny rozmiar jednego zdjęcia |
| `UDT_REMINDER_DAYS` | Ile dni przed końcem ważności badania UDT wysyłać przypomnienia |

## Import bazy i dane demonstracyjne

Plik [database/cargo.sql](database/cargo.sql) odtwarza cały schemat i dane demo na pustej bazie. Kontener `db` importuje go automatycznie przy pierwszym starcie, czyli wtedy, gdy wolumen `pgdata` jest pusty.

Plik jest generowany przez skrypt z migracji (`database/migrations`) i seedów (`database/seeds`). Po zmianie którejkolwiek z nich trzeba go wygenerować ponownie:

```bash
bin/build-sql.sh
```

Po pobraniu zmian z nową migracją trzeba odtworzyć bazę, bo skrypt importu działa tylko na pustym wolumenie. Ponowny import od zera (usuwa dane i uploady):

```bash
docker compose down -v && docker compose up --build
```

Import do istniejącej, pustej bazy bez Dockera:

```bash
psql -v ON_ERROR_STOP=1 -d cargo -f database/cargo.sql
```

### Konta demonstracyjne

Hasło każdego konta: `Cargo2026!`

| E-mail | Rola | Uwagi |
|---|---|---|
| `admin@cargo.local` | ADMIN | Kierownik: wózki, UDT, użytkownicy, usterki, raporty |
| `operator@cargo.local` | OPERATOR | Ma trwającą rezerwację WD-01 bez kontroli przed jazdą (demo checklisty) |
| `operator2@cargo.local` | OPERATOR | Interfejs i e-maile po angielsku |
| `nieaktywny@cargo.local` | OPERATOR | Konto dezaktywowane: logowanie jest odrzucane |

### Stan floty w danych demo

Daty są liczone względem chwili importu, więc scenariusze demo działają niezależnie od dnia uruchomienia.

| Wózek | Stan |
|---|---|
| WD-01, WD-02, WD-03, WD-07 | Dostępne. WD-01 i WD-07 są teraz w użyciu |
| WD-04 | Wyłączony przez wyzwalacz po zgłoszeniu usterki krytycznej (hamulce) |
| WD-05 | Badanie UDT wygasa za 10 dni (demo przypomnienia CRON) |
| WD-06 | Badanie UDT wygasło (rezerwacja jest odrzucana) |
| WD-08 | Wycofany z eksploatacji (`RETIRED`) |

## Testy

Testy jednostkowe (PHPUnit 12) są w katalogu [tests/Unit](tests/Unit). Są izolowane: nie korzystają z bazy ani z sesji PHP, tylko z atrap z [tests/Fake](tests/Fake).

Uruchomienie testów (przy działających kontenerach):

```bash
docker compose exec app composer test
```

Sprawdzenie składni wszystkich plików PHP:

```bash
docker compose exec app composer lint
```

Pokrycie kodu testami (rozszerzenie pcov jest tylko w obrazie dev). Podsumowanie pojawia się w terminalu, a raport HTML w `var/coverage/index.html`:

```bash
docker compose exec app composer test:coverage
```

Stan: **242 testy, 499 asercji**. Warstwy z logiką są pokryte w 85–100%: `Domain` (polityki, value objecty, enumy), `Service`, `Security`, `Router`, middleware, `Cron`, `Validation`, `Mail`, `ErrorResponder`. Łączny wynik to około 41% linii, bo testy jednostkowe celowo nie obejmują kontrolerów i repozytoriów `Pg*`. To cienkie warstwy, które tylko przekazują dane między HTTP, serwisami i SQL-em. Sprawdzaliśmy je ręcznie i żądaniami `curl` na działającym Dockerze. Zapytania SQL zabezpieczają też ograniczenia w samej bazie (`EXCLUDE`, `CHECK`, `UNIQUE`, klucze obce).

| Obszar | Co sprawdzają testy |
|---|---|
| `RouterTest` | Trasa statyczna, parametr ścieżki, regex, 404, 405 z nagłówkiem `Allow`, grupy |
| `RequestTest`, `MiddlewarePipelineTest` | Parametry query (tablice ignorowane), ciało JSON tylko z `Content-Type: application/json`, niepoprawny lub zbyt głęboki JSON → 400, normalizacja ścieżki, niezmienność obiektu żądania; kolejność middleware i przerwanie łańcucha |
| `SecurityHeadersMiddlewareTest` | CSP bez `unsafe-inline` i `unsafe-eval`, nonce losowy dla każdego żądania (128 bitów), `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` |
| `ErrorResponderTest` | Strona błędu w języku użytkownika, JSON dla `/api/*`, nagłówek `Allow` przy 405, błąd 500 bez szczegółów na produkcji (bez treści wyjątku i nazwy klasy), szczegóły zakodowane w HTML w trybie debug |
| `ViewTest` | Kodowanie HTML (XSS) w `e()` i parametrach tłumaczeń, adresy z query stringiem, wersjonowanie plików, bezpieczny JSON z tekstami dla JS, formaty dat i liczb PL/EN, aktywna pozycja menu, odrzucanie nazw szablonów spoza `templates/` |
| `EnvTest`, `UniqueViolationTest` | Wymagane zmienne środowiskowe i ich typy; zamiana naruszenia `UNIQUE` (SQLSTATE 23505) na błąd konkretnego pola formularza |
| `IdParamTest` | Poprawne id oraz 0, liczby ujemne, litery, zera wiodące, wartości poza zakresem `bigint` (400) |
| `CsrfTest`, `CsrfMiddlewareTest` | Token z formularza i z nagłówka, brak tokenu, zły token, regeneracja |
| `SafeRedirectTest` | Ochrona przed open redirect |
| `ValidatorTest` | Reguły, przycinanie danych, komunikaty w PL i EN, wyjątek 422 dla API |
| `TranslatorTest`, `LocaleMiddlewareTest` | Tłumaczenia, parametry, identyczne klucze PL/EN, wybór języka |
| `TranslationKeysUsageTest` | Każdy klucz wpisany w `src/`, `templates/` i JS istnieje w katalogu (literówka w kluczu nie trafi do interfejsu) |
| `ContainerTest` | Automatyczne tworzenie zależności i czytelne błędy konfiguracji |
| `AuthServiceTest` | Poprawne logowanie, złe hasło, nieznany e-mail, konto nieaktywne, konto bez hasła, blokada po 5 próbach, regeneracja sesji i tokenu CSRF, utrata dostępu po dezaktywacji |
| `PasswordResetServiceTest` | Link w języku odbiorcy, w bazie tylko hash tokenu, token jednorazowy i wygasający, nowy link unieważnia stary, błąd SMTP nie ujawnia informacji |
| `AuthorizationTest`, `AccessMiddlewareTest` | Uprawnienia ról, 302 lub 401 dla gościa, 403 dla złej roli, `Cache-Control: no-store` |
| `ForkliftFilterTest` | Parsowanie filtrów z adresu, odrzucanie niepoprawnych wartości (w tym próby wstrzyknięcia w sortowanie), escapowanie `%` i `_` |
| `PageTest`, `ForkliftOverviewTest` | Paginacja oraz reguły „czy wózek można rezerwować” i „czy UDT wkrótce wygasa” |
| `TimeRangeTest`, `ReservationPolicyTest` | Nakładanie przedziałów (styk nie jest kolizją), przycinanie do doby, reguły terminu rezerwacji |
| `InspectionPolicyTest`, `InspectionServiceTest` | Okno kontroli (30 min przed startem do końca), usterka CRITICAL lub MEDIUM z kontroli w jednej transakcji, kontrola tylko raz, uprawnienia właściciela i kierownika |
| `UploadPolicyTest` | Prawdziwy JPG i PNG; odrzucenie skryptu PHP udającego JPG, PNG z rozszerzeniem `.jpg`, JPG z rozszerzeniem `.php`, zbyt dużego pliku, błędów PHP i zbyt wielu plików; bezpieczna nazwa do wyświetlenia |
| `FaultServiceTest` | Powiadomienie kierowników, odrzucone zdjęcie przed zapisem, przywrócenie wózka po zamknięciu ostatniej usterki krytycznej, niedozwolone przejścia, notatka przy zamknięciu, uprawnienia operatora |
| `ForkliftAdminServiceTest`, `UserServiceTest`, `MonthlyReportTest` | Duplikat kodu, anulowanie przyszłych rezerwacji przy wycofaniu, blokada przywrócenia przy usterce krytycznej, reguły dat UDT; konto bez hasła z e-mailem powitalnym, dezaktywacja z anulowaniem rezerwacji, zakaz dezaktywacji siebie; sumy raportu |
| `UdtReminderJobTest`, `CronInfrastructureTest` | Jeden e-mail na aktywnego kierownika, brak duplikatów przy drugim uruchomieniu, drugie przypomnienie po progu 7 dni, wycofanie przy błędzie SMTP; zapis sukcesu i błędu w `cron_runs`, kody wyjścia konsoli, zgodność `docker/cron/crontab` z kodem |
| `ReservationServiceTest` | Rezerwacja w transakcji z blokadą wózka, konflikt terminu, wózek wyłączony, UDT wygasające przed końcem, operator na dwóch wózkach naraz, anulowanie przez właściciela, obcego operatora i kierownika |

## Rezerwacje i Fetch API

Główny proces aplikacji. Operator wybiera wózek i dzień, widzi zajęte godziny, a rezerwację zakłada bez przeładowania strony.

```mermaid
sequenceDiagram
    participant P as Przeglądarka (reservation-form.js)
    participant C as ReservationApiController
    participant S as ReservationService
    participant DB as PostgreSQL
    P->>C: POST /api/reservations (JSON + X-CSRF-Token)
    C->>C: walidacja pól (422)
    C->>S: create(user, forklift, start, end)
    S->>S: ReservationPolicy: 30 min – 12 h, nie w przeszłości, maks. 14 dni (422)
    S->>DB: BEGIN
    S->>DB: SELECT … FROM forklifts WHERE id = :id FOR UPDATE
    S->>DB: SELECT fn_forklift_is_available(:id, :from, :to)
    S->>DB: kolizja operatora (R5)
    S->>DB: INSERT INTO reservations … RETURNING id
    S->>DB: COMMIT
    C-->>P: 201 JSON albo 409 z powodem odmowy
    P->>P: komunikat w aria-live, zdarzenie availability:refresh
    P->>C: GET /api/forklifts/{id}/availability?date=… (oś odświeżona)
```

| Mechanizm | Gdzie |
|---|---|
| Reguły terminu (R4) | [ReservationPolicy](src/Domain/Policy/ReservationPolicy.php) |
| Transakcja z blokadą wiersza i funkcją SQL | [ReservationService::create()](src/Service/ReservationService.php), [PgReservationRepository](src/Repository/Pg/PgReservationRepository.php) |
| Ochrona przed wyścigiem | ograniczenia `EXCLUDE` w bazie. Błąd `23P01` jest zamieniany na 409 |
| Fetch GET i POST | [api.js](public/assets/js/modules/api.js), [availability.js](public/assets/js/modules/availability.js), [reservation-form.js](public/assets/js/modules/reservation-form.js) |
| Walidacja w przeglądarce i błędy pól | [form-validation.js](public/assets/js/modules/form-validation.js) |
| Teksty JS w PL/EN | [i18n.js](public/assets/js/modules/i18n.js), klucze `js.*` w `lang/` |

## Kontrola przed jazdą

Operator, który zarezerwował wózek, wypełnia checklistę od 30 minut przed startem rezerwacji do jej końca (`/reservations/{id}/inspection`). Przy każdej odpowiedzi „NIE OK” musi opisać problem.

| Wynik | Skutek |
|---|---|
| Wszystko OK | Zapis kontroli |
| „NIE OK” na pozycji niekrytycznej | Kontrola + usterka **MEDIUM** dla kierownika |
| „NIE OK” na pozycji krytycznej (hamulce, układ kierowniczy, widły, maszt i łańcuchy) | Kontrola + usterka **CRITICAL** → wyzwalacz `trg_faults_critical_after_insert` ustawia wózkowi `OUT_OF_SERVICE` i anuluje jego przyszłe rezerwacje |

Kontrola, odpowiedzi i usterka zapisują się w jednej transakcji ([InspectionService](src/Service/InspectionService.php)). Wynik kontroli nie jest przechowywany, tylko wyliczany z odpowiedzi.

**Demo:** zaloguj się jako `operator@cargo.local`. Na pulpicie przy trwającej rezerwacji WD-01 jest przycisk „Wykonaj kontrolę”. Zaznacz „NIE OK” przy hamulcach: po zapisie WD-01 zmieni status na „Wyłączony z eksploatacji”.

## Usterki i upload zdjęć

Operator zgłasza usterkę ze strony wózka („Zgłoś usterkę”) i może dodać do 3 zdjęć. Kierownik dostaje e-mail, a status zmienia na stronie usterki bez przeładowania. Zamknięcie ostatniej otwartej usterki krytycznej przywraca wózek do eksploatacji.

```mermaid
stateDiagram-v2
    [*] --> OPEN: zgłoszenie (CRITICAL wyłącza wózek)
    OPEN --> IN_PROGRESS
    OPEN --> REJECTED: notatka wymagana
    IN_PROGRESS --> RESOLVED: notatka wymagana
    IN_PROGRESS --> REJECTED: notatka wymagana
    RESOLVED --> [*]: ostatnia krytyczna? wózek wraca do AVAILABLE
    REJECTED --> [*]
```

| Zabezpieczenie uploadu | Gdzie |
|---|---|
| Rozmiar (`UPLOAD_MAX_BYTES`, domyślnie 5 MB), liczba plików (3), błędy `UPLOAD_ERR_*` | [UploadPolicy](src/Upload/UploadPolicy.php) |
| Rzeczywisty typ MIME z zawartości (`finfo`), a nie z nagłówka przeglądarki | [UploadPolicy](src/Upload/UploadPolicy.php) |
| Rozszerzenie z białej listy i zgodne z typem MIME (`zdjecie.jpg` z zawartością PNG albo PHP jest odrzucany) | [UploadPolicy](src/Upload/UploadPolicy.php) |
| Plik musi dać się odczytać jako obraz (`getimagesize`) o rozsądnych wymiarach | [UploadPolicy](src/Upload/UploadPolicy.php) |
| Losowa nazwa `bin2hex(random_bytes(16))`, katalog `storage/uploads` poza `public/`, `move_uploaded_file` | [FileStorage](src/Upload/FileStorage.php) |
| W bazie tylko ścieżka względna (`fault_photos.file_path`) | [PgFaultRepository](src/Repository/Pg/PgFaultRepository.php) |
| Zdjęcie wysyła PHP po sprawdzeniu uprawnień (`/fault-photos/{id}`), z `X-Content-Type-Options: nosniff` | [FaultPhotoController](src/Controller/FaultPhotoController.php) |
| Ochrona przed `../` przy odczycie pliku | `FileStorage::absolutePath()` |

## Panel kierownika

| Funkcja | Gdzie | Reguły |
|---|---|---|
| Dodawanie i edycja wózków | „Dodaj wózek” na liście wózków, „Edytuj wózek” na stronie wózka | Kod `WD-09` (wielkie litery, cyfry, myślnik), unikalny kod i numer seryjny (ograniczenia `UNIQUE` w bazie) |
| Zmiana statusu wózka | formularz edycji | Wyłączenie lub wycofanie anuluje przyszłe rezerwacje (transakcja). Wózka z otwartą usterką krytyczną nie da się przywrócić. Wózki wycofujemy, nie usuwamy (historia, `ON DELETE RESTRICT`) |
| Badania UDT | „Badania UDT” na stronie wózka | Data nie z przyszłości, ważność po dacie badania, unikalny numer protokołu |
| Konta | „Użytkownicy” → „Dodaj konto” | Konto bez hasła. Pracownik ustawia hasło sam z linku w e-mailu. Kierownik nigdy nie zna cudzego hasła |
| Dezaktywacja konta | lista użytkowników | Sesja wygasa przy najbliższym żądaniu, przyszłe rezerwacje są anulowane. Nie można dezaktywować siebie |
| Raport miesięczny | „Raport” w menu | Zakończone rezerwacje, godziny pracy i usterki dla każdego wózka (widok `v_monthly_usage`) |

## Logowanie, sesja i role

| Mechanizm | Implementacja |
|---|---|
| Hasła | `password_hash`/`password_verify` (bcrypt) w [PasswordHasher](src/Security/PasswordHasher.php). Przy nieistniejącym koncie sprawdzany jest hash zastępczy, więc czas odpowiedzi nie zdradza, które e-maile są w bazie |
| Komunikat błędu | Zły e-mail, złe hasło i konto nieaktywne dają ten sam komunikat „Nieprawidłowy e-mail lub hasło” |
| Limit prób | 5 nieudanych prób na 15 minut dla pary e-mail + IP (tabela `login_attempts`), potem odpowiedź 429 |
| Sesja | Po zalogowaniu `session_regenerate_id(true)` i nowy token CSRF. W sesji jest tylko `user_id`. Rola i status konta są czytane z bazy przy każdym żądaniu. Cookie `HttpOnly`, `SameSite=Lax`, `Secure` na produkcji. Sesja wygasa po `SESSION_LIFETIME` sekundach bezczynności |
| Role | `OPERATOR` i `ADMIN` w tabeli `roles`. Trasy `/admin/*` chroni `RoleMiddleware:ADMIN`, a widoki pytają `Authorization` o uprawnienia (`Ability`) |
| Wylogowanie | `POST /logout` z tokenem CSRF: czyści dane sesji, usuwa ją na serwerze i wygasza cookie. Strony chronione mają `Cache-Control: no-store`, więc przycisk Wstecz nie pokazuje ich z pamięci przeglądarki |
| Reset hasła | Jednorazowy token `random_bytes(32)` ważny 60 minut. W bazie jest tylko jego SHA-256. Nowy link unieważnia poprzednie |

## Tłumaczenia (PL/EN)

Wszystkie teksty interfejsu są w katalogach [lang/pl.php](lang/pl.php) i [lang/en.php](lang/en.php) (ponad 400 kluczy). W kodzie nie ma tekstów wpisanych na sztywno: szablony używają `$this->t('klucz')`, a backend przekazuje klucze zamiast gotowych zdań.

| Co | Jak jest tłumaczone |
|---|---|
| Widoki, menu, tytuły stron | `View::t()`, `<html lang>` zgodny z wybranym językiem |
| Komunikaty walidacji | reguły zwracają klucze `validation.*` z parametrami (np. `:max`), a `Validator` tłumaczy je na język użytkownika |
| Strony błędów (400, 401, 403, 404, 405, 500 z własnym tytułem, pozostałe kody z ogólnym) i odpowiedzi JSON API | `ErrorResponder` tłumaczy klucz z wyjątku `HttpException` |
| Statusy i słowniki (enumy) | metoda `labelKey()` w każdym enumie, np. `ForkliftStatus`, `FaultSeverity` |
| Checklista kontroli przed jazdą | klucze `checklist.*` |
| E-maile | `MailComposer` renderuje treść i temat w języku odbiorcy (`users.locale`), także gdy wysyła je CRON |
| Teksty w JavaScripcie | klucze `js.*` przekazane z serwera w `<script type="application/json" id="i18n-data">`, funkcja `t()` w [i18n.js](public/assets/js/modules/i18n.js) |
| Historia zadań CRON | w bazie klucz wyniku i parametry (`cron_runs.message_key`, `message_params`), tłumaczone przy wyświetlaniu |

**Wybór języka.** Przełącznik PL/EN w nagłówku (`GET /lang/{locale}`) zapisuje wybór w sesji, a u zalogowanego użytkownika także w `users.locale`. Kolejność ustalania języka w `LocaleMiddleware`: wybór z sesji, język z profilu, nagłówek `Accept-Language`, język domyślny `APP_DEFAULT_LOCALE`.

**Kontrola kompletności.** `TranslatorTest` sprawdza, że oba katalogi mają identyczny zestaw kluczy, a `TranslationKeysUsageTest`, że każdy klucz użyty w kodzie istnieje. Treści wpisane przez użytkowników (opisy usterek, uwagi, lokalizacje wózków) nie są tłumaczone.

## Wygląd, responsywność i motyw

Style są w czystym CSS, bez frameworka, podzielone na pięć plików w `public/assets/css/`:

| Plik | Zawartość |
|---|---|
| `tokens.css` | Zmienne (design tokens): kolory dla motywu jasnego i `[data-theme="dark"]`, skala typografii z `clamp()`, odstępy, promienie, minimalny rozmiar celu dotykowego (`--tap-target: 2.75rem`) |
| `base.css` | Reset, typografia, linki, widoczny `:focus-visible`, `.visually-hidden`, link „Przejdź do treści”, `prefers-reduced-motion` |
| `layout.css` | Kontener, nagłówek z menu, stopka, siatki kart i kafelków, media queries |
| `components.css` | Przyciski, formularze z błędami, alerty, znaczniki statusów, karty, tabele, paginacja, zakładki |
| `pages.css` | Elementy konkretnych widoków: oś dostępności wózka, galerie zdjęć, checklista kontroli, strona błędu |

Paleta jest „przemysłowa”: grafitowy nagłówek i żółty akcent jak oznakowanie wózków. Statusy mają pary tło/tekst z kontrastem co najmniej 4.5:1 w obu motywach.

**Responsywność.** Style bazowe są dla telefonu (mobile-first), a media queries rozszerzają układ od `40rem` (tablet) i `64rem` (desktop). Siatki używają `grid` z `repeat(auto-fill, minmax(min(100%, …), 1fr))`, więc liczba kolumn dopasowuje się do szerokości. Na telefonie menu jest zwinięte za przyciskiem „Menu” (`aria-expanded`, `aria-controls`, zamykanie klawiszem Escape z powrotem fokusu na przycisk). Bez JavaScriptu menu jest zawsze rozwinięte. Szerokie tabele są w kontenerze `.table-wrap` z przewijaniem w poziomie i `tabindex="0"`, więc przewija się tabela, a nie cała strona. Sprawdzone widoki bez poziomego przewijania strony: 375 px, 768 px i desktop.

**Motyw jasny i ciemny.** W `<head>`, przed arkuszami CSS, jest krótki skrypt inline z nonce CSP. Czyta `localStorage.theme`, a gdy go nie ma, `prefers-color-scheme`, i ustawia `data-theme` na `<html>`. Strona od razu renderuje się we właściwym motywie, bez mignięcia jasnego tła (FOUC). Przycisk w nagłówku (`theme-toggle.js`) przełącza motyw, ustawia `aria-pressed` i zapisuje wybór w `localStorage` (w `try/catch`, bo w trybie prywatnym zapis może się nie udać). `<meta name="color-scheme">` i `color-scheme` w tokenach sprawiają, że także kontrolki formularzy i paski przewijania mają ciemny wariant.

## Raport WCAG

Zastosowane mechanizmy dostępności:

- semantyczny HTML: `header`, `nav`, `main`, `footer`, jeden `h1` na stronę i nagłówki bez przeskoków, `<html lang>` zgodny z wybranym językiem, tabele z `caption` i `th scope`,
- link „Przejdź do treści” jako pierwszy element strony i widoczna ramka `:focus-visible` (3 px, osobny kolor w ciemnym nagłówku),
- każde pole ma `label`, błędy są powiązane przez `aria-describedby`, pole ma `aria-invalid`, a komunikat oprócz koloru ma ikonę „⚠”,
- wyniki operacji wykonywanych przez Fetch są ogłaszane przez `aria-live`, oś dostępności ma `aria-busy` podczas ładowania,
- moja rezerwacja na osi czasu różni się od cudzej wzorem w paski, nie tylko kolorem,
- cele dotykowe mają co najmniej 44 px wysokości,
- `prefers-reduced-motion` skraca animacje i przejścia do zera,
- kontrast tekstu co najmniej 4.5:1 w obu motywach (sprawdzony obliczeniowo dla wszystkich par kolorów z `tokens.css`).

Raporty Lighthouse (zakładka Accessibility) dla co najmniej 5 widoków, w obu motywach, są w katalogu `docs/wcag/` *(do uzupełnienia)*.

## Security Bingo

*(w przygotowaniu)*

## Zadanie CRON i wysyłka e-mail

### E-mail

Wiadomości wysyła [PhpMailerMailer](src/Mail/PhpMailerMailer.php) przez SMTP. Dane serwera pochodzą ze zmiennych `MAIL_*`. Treść powstaje z szablonów [templates/emails](templates/emails) w języku odbiorcy (`users.locale`) i ma wersję HTML oraz tekstową. Błąd SMTP jest logowany i nie przerywa operacji użytkownika.

Lokalnie wszystkie wiadomości trafiają do Mailpit: http://localhost:8025. Żeby to sprawdzić, wejdź na http://localhost:8080/forgot-password, podaj `operator2@cargo.local` i otwórz wiadomość w Mailpit (będzie po angielsku, zgodnie z profilem).

| Wiadomość | Odbiorca | Kiedy |
|---|---|---|
| Link do ustawienia nowego hasła | użytkownik | Formularz „Nie pamiętasz hasła?” |
| Nowe zgłoszenie usterki | wszyscy aktywni kierownicy | Zgłoszenie z formularza albo z negatywnej kontroli przed jazdą |
| Zmiana statusu zgłoszenia | zgłaszający | Kierownik zmienia status usterki |
| Konto gotowe: ustaw hasło (link ważny 72 h) | nowy użytkownik | Kierownik zakłada konto |
| Wygasające badania UDT (lista wózków) | wszyscy aktywni kierownicy | Zadanie CRON `udt-reminders` |

### CRON

Zadania uruchamia kontener `cron` (ten sam obraz PHP co aplikacja) przez [supercronic](https://github.com/aptible/supercronic), według harmonogramu z [docker/cron/crontab](docker/cron/crontab). Supercronic przekazuje zadaniom zmienne środowiskowe z `.env`, czego nie robi zwykły `crond`. Każde uruchomienie jest zapisywane w tabeli `cron_runs` (status, liczba rekordów, czas i wynik jako klucz tłumaczenia z parametrami, więc historia w panelu wyświetla się w języku osoby, która ją ogląda; przy błędzie komunikat wyjątku) i na standardowym wyjściu, które trafia do `docker compose logs cron`.

| Zadanie | Harmonogram | Co robi | Dlaczego można je bezpiecznie powtórzyć |
|---|---|---|---|
| `cron:udt-reminders` | codziennie 06:00 | E-mail do kierowników o badaniach UDT wygasających w ciągu 30 lub 7 dni (`UDT_REMINDER_DAYS`) | Para (badanie, próg) jest najpierw zapisywana w `udt_reminders` z `UNIQUE` i `ON CONFLICT DO NOTHING`. Ponowne uruchomienie nic nie wyśle. Błąd SMTP wycofuje transakcję, więc kolejne uruchomienie spróbuje ponownie |
| `cron:complete-reservations` | co 15 minut | Rezerwacje po czasie dostają status `COMPLETED` (historia, raport) | Aktualizuje tylko aktywne rezerwacje po czasie, więc drugie uruchomienie nie znajdzie już nic do zmiany |
| `cron:purge-expired` | codziennie 03:00 | Usuwa wygasłe lub użyte tokeny resetu hasła i próby logowania starsze niż 30 dni | Usuwa tylko rekordy spełniające warunek czasowy |

Ręczne uruchomienie (np. na demo), w kontenerze crona, z tymi samymi zmiennymi środowiskowymi:

```bash
docker compose exec cron php bin/console.php cron:udt-reminders
```

Lista poleceń:

```bash
docker compose exec cron php bin/console.php
```

Wynik widać w trzech miejscach:
- w panelu kierownika: **Zadania CRON** (`/admin/cron-runs`), gdzie jest też przycisk „Uruchom teraz”,
- w Mailpit: http://localhost:8025 (przypomnienie UDT o wózku WD-05 z danych demo),
- w logach: `docker compose logs cron`.

Sprawdzenie składni harmonogramu:

```bash
docker compose exec cron supercronic -test /etc/supercronic/crontab
```

## Deploy

*(w przygotowaniu)*
