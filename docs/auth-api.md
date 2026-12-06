
# SmartLab – Autentifikačné API

## 1. Účel dokumentácie

Dokumentácia opisuje autentifikáciu, autorizáciu a základné
bezpečnostné mechanizmy backendovej časti systému SmartLab.

Je určená predovšetkým na integráciu frontendovej aplikácie
a testovanie backendového API.

## 2. Použité technológie

- PHP 8.4
- MySQL
- PDO a parametrizované SQL požiadavky
- REST API
- JSON
- PHP Session
- RBAC (Role-Based Access Control)
- CSRF ochrana
- CORS

Backend je implementovaný v čistom PHP bez použitia frameworku.

## 3. Konfigurácia lokálneho prostredia

Lokálna základná adresa API:

    http://smartlab.local/api

V adresári `backend` sa nachádza vzorový konfiguračný
súbor `.env.example`.

Pred spustením aplikácie je potrebné vytvoriť jeho kópiu
s názvom `.env` a nastaviť vlastné konfiguračné hodnoty.

| Premenná | Význam |
|---|---|
| DB_HOST | Adresa databázového servera |
| DB_PORT | Port MySQL (aktuálne sa používa predvolený port 3306) |
| DB_NAME | Názov databázy |
| DB_USER | Databázový používateľ |
| DB_PASSWORD | Databázové heslo |
| ADMIN_PERSON_IDS | Identifikátory administrátorov oddelené čiarkou |
| ALLOWED_ORIGINS | Povolené Origin adresy oddelené čiarkou |

Príklad povolených Origin adries:

    ALLOWED_ORIGINS="http://localhost:4200,http://smartlab.local"

Súbor `.env` obsahuje citlivé údaje a nesmie byť
odosielaný do Git repozitára.

Databázové heslá používateľských účtov musia byť uložené
ako hashe kompatibilné s PHP funkciou `password_verify()`.

Ak testovacie SQL údaje obsahujú heslá v otvorenom tvare,
pred testovaním autentifikácie je potrebné vytvoriť ich
hashe pomocou funkcie `password_hash()`.

## 4. Prehľad autentifikačných endpointov

| Metóda | Endpoint | Autentifikácia | CSRF token |
|---|---|---|---|
| POST | /api/auth/login | Nie | Nie |
| GET | /api/auth/me | Áno | Nie |
| POST | /api/auth/logout | Áno | Áno |

## 5. Prihlásenie používateľa

### POST /api/auth/login

Endpoint overí prihlasovacie údaje, stav používateľského
účtu a vytvorí autentifikovanú session.

### Hlavičky požiadavky

    Content-Type: application/json

### Telo požiadavky

```json
{
    "email": "novak1@ucm.sk",
    "password": "heslo123"
}
```

Uvedené prihlasovacie údaje slúžia výhradne na lokálne
testovanie.

### Úspešná odpoveď – HTTP 200

```json
{
    "user": {
        "id": 1,
        "firstName": "Martin",
        "lastName": "Novák",
        "email": "novak1@ucm.sk",
        "roles": [
            "student"
        ],
        "permissions": [
            "reservations:create",
            "reservations:read_own",
            "reservations:cancel_own"
        ]
    },
    "csrfToken": "<vygenerovany-csrf-token>"
}
```

Identifikátor používateľa je celé číslo.

Roly a oprávnenia sú reprezentované ako polia reťazcov.

CSRF token je náhodne vygenerovaný reťazec obsahujúci
64 hexadecimálnych znakov.

Po úspešnom prihlásení sa regeneruje identifikátor session.

### Neúspešné prihlásenie – HTTP 401

```json
{
    "error": {
        "code": "LOGIN_FAILED",
        "message": "Neplatné prihlasovacie údaje."
    }
}
```

Rovnaká odpoveď sa používa pri nesprávnom hesle,
neexistujúcom účte alebo neaktívnom účte.

Klientovi sa neposkytuje informácia o konkrétnom dôvode
neúspešného prihlásenia.

## 6. Informácie o prihlásenom používateľovi

### GET /api/auth/me

Endpoint vráti informácie o aktuálne prihlásenom
používateľovi na základe session cookie.

Používa sa napríklad pri:

- obnovení stránky,
- opätovnom otvorení frontendovej aplikácie,
- overení aktuálneho prihlásenia,
- získaní aktuálnych rolí a oprávnení,
- získaní CSRF tokenu.

### Úspešná odpoveď – HTTP 200

Formát odpovede je rovnaký ako pri úspešnom prihlásení:

```json
{
    "user": {
        "id": 1,
        "firstName": "Martin",
        "lastName": "Novák",
        "email": "novak1@ucm.sk",
        "roles": [
            "student"
        ],
        "permissions": [
            "reservations:create",
            "reservations:read_own",
            "reservations:cancel_own"
        ]
    },
    "csrfToken": "<aktualny-csrf-token>"
}
```

Backend opätovne overuje existenciu používateľského účtu,
jeho aktuálny stav, roly a oprávnenia.

Ak účet prestane byť aktívny, existujúca session sa pri
tejto kontrole zruší.

### Neprihlásený používateľ – HTTP 401

```json
{
    "error": {
        "code": "UNAUTHENTICATED",
        "message": "Používateľ nie je prihlásený."
    }
}
```

### Nedostupný používateľský účet – HTTP 401

```json
{
    "error": {
        "code": "UNAUTHENTICATED",
        "message": "Používateľský účet nie je dostupný."
    }
}
```

## 7. Odhlásenie používateľa

### POST /api/auth/logout

Endpoint zruší aktuálnu session a odošle pokyn
na odstránenie session cookie.

### Požadovaná hlavička

    X-CSRF-Token: <aktualny-csrf-token>

Požiadavka musí obsahovať platnú session cookie.

### Úspešná odpoveď – HTTP 200

```json
{
    "message": "Používateľ bol odhlásený."
}
```

Po odhlásení nie je možné použiť pôvodnú session
na ďalšie autentifikované požiadavky.

## 8. Stavy používateľského účtu

| Stav v databáze | Prihlásenie |
|---|---|
| aktivny | Povolené |
| cakajuci | Zamietnuté |
| zamietnuty | Zamietnuté |
| blokovany | Zamietnuté |

Prihlásiť sa môže iba používateľ s aktívnym účtom.

Pri zistení zablokovania už prihláseného účtu
prostredníctvom endpointu `/api/auth/me` sa jeho
session zruší.

Po opätovnej aktivácii účtu je potrebné nové prihlásenie,
ak bola pôvodná session zneplatnená.

## 9. Roly používateľov

Backend aktuálne podporuje nasledujúce roly:

| Rola | Význam |
|---|---|
| student | Študent |
| teacher | Vyučujúci |
| trnava_partner | Partner mesta Trnava |
| manager | Správca |
| admin | Administrátor |

Používateľ môže mať viacero rolí, pokiaľ ich kombináciu
umožňujú databázové pravidlá.

Výsledné oprávnenia predstavujú zjednotenie oprávnení
všetkých jeho rolí bez duplicít.

Administrátorská rola sa v aktuálnej implementácii
prideľuje prostredníctvom konfigurácie `ADMIN_PERSON_IDS`.

Administrátor musí mať zároveň rolu `manager`
alebo `teacher`.

Neprihlásený návštevník nemá autentifikovanú rolu
ani používateľský účet v databáze.

## 10. Oprávnenia používateľov

Aktuálna mapa oprávnení:

| Oprávnenie | student | teacher | trnava_partner | manager | admin |
|---|---|---|---|---|---|
| reservations:create | Áno | Áno | Áno | Áno | Nie |
| reservations:read_own | Áno | Áno | Áno | Áno | Nie |
| reservations:cancel_own | Áno | Áno | Áno | Áno | Nie |
| reservations:read_assigned | Nie | Nie | Nie | Áno | Nie |
| reservations:approve | Nie | Nie | Nie | Áno | Nie |
| reservations:reject | Nie | Nie | Nie | Áno | Nie |
| spaces:manage_assigned | Nie | Nie | Nie | Áno | Nie |
| equipment:manage_assigned | Nie | Nie | Nie | Áno | Nie |
| spaces:manage_all | Nie | Nie | Nie | Nie | Áno |
| equipment:manage_all | Nie | Nie | Nie | Nie | Áno |

Tabuľka zobrazuje oprávnenia jednotlivých rolí samostatne.
Pri kombinácii rolí sa ich oprávnenia zjednocujú.

Frontend môže používať pole `permissions` na zobrazovanie
alebo skrývanie jednotlivých ovládacích prvkov.

Rozhodujúca kontrola oprávnení však musí vždy prebiehať
na backende.

Kontrola vlastníctva rezervácií a príslušnosti priestorov
alebo vybavenia ku konkrétnemu správcovi bude súčasťou
implementácie príslušných API endpointov.

Mapa oprávnení sa bude rozširovať podľa ďalších
funkcionalít systému.

## 11. Session a integrácia s Angularom

Autentifikácia využíva serverové PHP sessions.

Identifikátor session je prenášaný prostredníctvom
cookie `PHPSESSID`.

Cookie má nastavené:

- HttpOnly,
- SameSite=Lax,
- Secure pri HTTPS.

Frontend nemusí a nemá manuálne spracovávať
identifikátor PHP session.

Pri komunikácii s backendom je potrebné používať
nastavenie `withCredentials: true`.

Príklad prihlásenia v Angular aplikácii:

```typescript
this.http.post<AuthResponse>(
    `${apiUrl}/auth/login`,
    {
        email: email,
        password: password
    },
    {
        withCredentials: true
    }
);
```

Príklad získania aktuálneho používateľa:

```typescript
this.http.get<AuthResponse>(
    `${apiUrl}/auth/me`,
    {
        withCredentials: true
    }
);
```

Príklad odhlásenia:

```typescript
this.http.post(
    `${apiUrl}/auth/logout`,
    {},
    {
        withCredentials: true,
        headers: {
            'X-CSRF-Token': csrfToken
        }
    }
);
```

Ukážky predpokladajú, že `apiUrl` obsahuje základnú
adresu API a frontend má definovaný typ `AuthResponse`.

Odporúčaný formát TypeScript rozhraní:

```typescript
export interface AuthUser {
    id: number;
    firstName: string;
    lastName: string;
    email: string;
    roles: string[];
    permissions: string[];
}

export interface AuthResponse {
    user: AuthUser;
    csrfToken: string;
}

export interface ApiError {
    error: {
        code: string;
        message: string;
    };
}
```

Pri lokálnom vývoji sa odporúča použiť Angular proxy
a relatívnu adresu `/api`.

Pri priamej komunikácii medzi `localhost:4200`
a `smartlab.local` môže prehliadač obmedziť odosielanie
session cookies z dôvodu nastavenia SameSite=Lax.

Samotná konfigurácia CORS a withCredentials toto
obmedzenie neodstraňuje.

Integrácia session v prehliadači bude predmetom
spoločného testovania frontendu a backendu.

## 12. CSRF ochrana

CSRF token sa generuje pri úspešnom prihlásení
a ukladá sa do serverovej session.

Frontend ho získava z odpovede endpointov:

- POST /api/auth/login
- GET /api/auth/me

Pri požiadavkách meniacich údaje musí frontend
odosielať token v HTTP hlavičke:

    X-CSRF-Token: <token>

Kontrola sa aktuálne vykonáva pri metódach:

- POST
- PUT
- PATCH
- DELETE

Výnimkou je endpoint `/api/auth/login`.

Odporúča sa uchovávať CSRF token v pamäti frontendovej
aplikácie a po obnovení stránky ho získať cez
endpoint `/api/auth/me`.

Po odhlásení musí frontend odstrániť údaje používateľa
aj CSRF token zo svojho aplikačného stavu.

## 13. CORS a kontrola Origin

Povolené Origin adresy sa načítavajú z konfiguračnej
premennej `ALLOWED_ORIGINS`.

Backend podporuje:

- presné porovnanie Origin adries,
- predbežné OPTIONS požiadavky,
- komunikáciu so session cookies,
- hlavičku X-CSRF-Token,
- hlavičku Vary: Origin.

Nepovolené Origin adresy sú odmietnuté pri OPTIONS
požiadavkách a požiadavkách meniacich údaje.

Požiadavky bez hlavičky Origin sú povolené,
napríklad pri testovaní pomocou curl.

CORS nenahrádza autentifikáciu ani autorizáciu.

## 14. HTTP stavové a chybové kódy

| HTTP stav | Chybový kód | Význam |
|---|---|---|
| 200 | - | Úspešná požiadavka |
| 204 | - | Úspešná OPTIONS požiadavka |
| 400 | INVALID_INPUT | Neplatné vstupné údaje |
| 401 | LOGIN_FAILED | Neúspešné prihlásenie |
| 401 | UNAUTHENTICATED | Používateľ nie je autentifikovaný |
| 403 | FORBIDDEN | Nedostatočné oprávnenie |
| 403 | INVALID_CSRF_TOKEN | Chýbajúci alebo neplatný CSRF token |
| 403 | FORBIDDEN_ORIGIN | Nepovolený pôvod požiadavky |
| 404 | NOT_FOUND | Požadovaná cesta neexistuje |
| 415 | UNSUPPORTED_MEDIA_TYPE | Nepodporovaný formát požiadavky |
| 500 | INTERNAL_SERVER_ERROR | Neočakávaná chyba servera |
| 503 | SERVICE_UNAVAILABLE | Služba je momentálne nedostupná |

Chybové odpovede majú jednotnú štruktúru:

```json
{
    "error": {
        "code": "ERROR_CODE",
        "message": "Popis chyby."
    }
}
```

Interné informácie o neočakávaných výnimkách sa
zaznamenávajú do serverového logu a neposkytujú sa klientovi.

## 15. Štruktúra backendovej implementácie

    backend/
    ├── app/
    │   ├── Controllers/
    │   │   └── AuthController.php
    │   ├── Core/
    │   │   ├── AccessGuard.php
    │   │   ├── Auth.php
    │   │   ├── Authorization.php
    │   │   ├── Csrf.php
    │   │   ├── Database.php
    │   │   ├── Env.php
    │   │   ├── Response.php
    │   │   ├── Router.php
    │   │   └── Session.php
    │   └── Repositories/
    │       └── AccountRepository.php
    ├── public/
    │   └── index.php
    └── .env.example

| Trieda | Zodpovednosť |
|---|---|
| AuthController | Spracovanie autentifikačných endpointov |
| AccountRepository | Prístup k údajom používateľských účtov a rolí |
| Auth | Správa autentifikovanej identity |
| Session | Správa PHP session |
| Authorization | Priradenie rolí a oprávnení |
| AccessGuard | Kontrola prístupu k chráneným endpointom |
| Csrf | Generovanie a overovanie CSRF tokenov |
| Database | Databázové pripojenie |
| Env | Načítanie konfigurácie |
| Router | Smerovanie API požiadaviek |
| Response | Generovanie JSON odpovedí |

## 16. Vykonané testovanie

Autentifikácia bola testovaná lokálne pomocou PHP CLI
a HTTP požiadaviek prostredníctvom curl.

| Testovaný scenár | Výsledok |
|---|---|
| Prihlásenie aktívneho účtu | Úspešné |
| Prihlásenie čakajúceho účtu | Úspešne odmietnuté |
| Prihlásenie zamietnutého účtu | Úspešne odmietnuté |
| Prihlásenie blokovaného účtu | Úspešne odmietnuté |
| Získanie prihláseného používateľa | Úspešné |
| Získanie rolí a oprávnení | Úspešné |
| Kombinovanie oprávnení viacerých rolí | Úspešné |
| Kontrola oprávnení cez AccessGuard | Úspešné |
| Zablokovanie prihláseného účtu a kontrola cez me | Úspešné |
| Použitie zneplatnenej session | Úspešne odmietnuté |
| Požiadavka bez autentifikácie | HTTP 401 |
| Požiadavka bez potrebného oprávnenia | HTTP 403 |
| Chýbajúci alebo neplatný CSRF token | HTTP 403 |
| Odhlásenie s platným CSRF tokenom | Úspešné |
| Nepodporovaný Content-Type pri prihlásení | HTTP 415 |
| OPTIONS s povoleným Origin | HTTP 204 |
| OPTIONS s nepovoleným Origin | HTTP 403 |
| POST s povoleným Origin | Úspešné |
| POST s nepovoleným Origin | HTTP 403 |
| Centrálne spracovanie testovacej výnimky | HTTP 500 |
| Zaznamenanie výnimky do serverového logu | Úspešné |

Testovanie AccessGuard prebiehalo prostredníctvom
dočasného testovacieho endpointu.

Dočasné testovacie endpointy boli po testovaní odstránené.

Kontrola neaktívnych účtov priamo cez AccessGuard
zatiaľ nebola samostatne otestovaná.

## 17. Aktuálny stav a ďalší vývoj

Autentifikačné API je pripravené na integráciu
s frontendovou aplikáciou a interné testovanie.

V ďalších etapách prvého semestra sa predpokladá:

- implementácia katalógu priestorov a vybavenia,
- implementácia rezervácií,
- kontrola vlastníctva a príslušnosti rezervácií,
- registrácia používateľov,
- manuálne schvaľovanie účtov administrátorom,
- rozšírenie oprávnení podľa ďalších funkcionalít,
- integračné testovanie s Angular aplikáciou.

Po dohode v tíme sa podrobnejšie bezpečnostné rozšírenia
autentifikácie presúvajú na druhý semester.

Plánované rozšírenie:

- obmedzenie opakovaných prihlasovacích pokusov
  (rate limiting).

Ďalšie možné rozšírenia:

- automatické overovanie e-mailovej adresy,
- obnova zabudnutého hesla,
- rozšírené zaznamenávanie bezpečnostných udalostí.

Aktuálna implementácia je určená na vývoj a interné
testovanie. Pred verejným produkčným nasadením je
potrebné doplniť primeranú ochranu proti opakovaným
prihlasovacím pokusom, zabezpečiť HTTPS a overiť
produkčnú konfiguráciu servera.

---

Projekt: SmartLab

Časť: Backend – autentifikácia a autorizácia

Autor: Marián Brestovanský

Posledná aktualizácia: 06.12.2026
