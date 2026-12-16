# Napojenie frontendu na backend API

Stav k 16. 12. 2026, vetva `deploy` (z `dev`, commit `9a6107b`).

## 1. Východisko

- Produkčný frontend na `dev` je čisto statický. `ProductionPortalProvider`
  vracia verejný obsah z `public-content.ts` a pri všetkom ostatnom chybu
  `unavailable`. `roleGuard` v produkcii vždy presmeruje na prihlásenie
  s hláškou o nedostupnosti.
- Backend (`backend/`, PR #17, #18, #20) má hotové prihlásenie, katalóg,
  rezervácie, schvaľovanie a správu účtov. Dokumentácia je v
  [auth-api.md](auth-api.md), [catalog-api.md](catalog-api.md),
  [reservations-api.md](reservations-api.md) a [accounts-api.md](accounts-api.md).
- Cieľ: produkčný build volá `/api` na tej istej doméne
  (`https://timovy-projekt.balla-it.net/api/...`). Bez CORS, so session
  cookie a CSRF tokenom.

**Tímové rozhodnutie:** README a E2E testy dnes vyžadujú „nulové runtime API
požiadavky“. Napojenie túto požiadavku ruší. README treba upraviť v rovnakom PR.

### Prečo nezmergovať vetvu `Andrej`

Vetva `Andrej` (a `Napojenie-BackEnd-FrontEnd`) napojenie začala, ale:

- volá endpointy, ktoré backend nemá: `/api/public/*`, `/api/me/*`,
  `/api/management/.../decision`, `/api/access-requests`, `/api/admin/*`,
  `/api/me/notifications`,
- jej dekodér katalógu (`spaces-api.ts`) čaká `id` ako reťazec a `type` ako
  `"room"`. Backend posiela `id` ako číslo a `type` ako `"zasadacka"`,
  takže by odmietol každú odpoveď,
- zaostáva o 8 commitov za `dev` a mení tie isté šablóny ako nový obsah.

Z vetvy sa oplatí prevziať iba kostru: `src/app/config/api.config.ts`
(`API_BASE_URL = '/api'`), štruktúru `session.effects.ts` a štýl
dekodérov s kontrolou tvaru odpovede.

## 2. Prehľad zmien

| Súbor | Zmena |
|---|---|
| `src/app/config/api.config.ts` | **nový** – `API_BASE_URL` (predvolene `/api`) |
| `src/app/core/http/csrf.interceptor.ts` | **nový** – pridá `X-CSRF-Token` k POST/PUT/PATCH/DELETE |
| `src/app/core/data/api-mappers.ts` (+ `.spec.ts`) | **nový** – prevod odpovedí API na frontendové modely a späť |
| `src/app/core/data/api-portal.provider.ts` | **nový** – implementácia `PortalProvider` nad API |
| `src/app/store/session/session.effects.ts` | **nový** – login, obnovenie relácie, odhlásenie |
| `src/app/store/session/session.store.ts` | akcie a stav skutočnej relácie (popri demo akcii) |
| `src/app/app.module.ts` | `provideHttpClient(withFetch(), withInterceptors([csrfInterceptor]))`, `EffectsModule.forRoot([SessionEffects])` |
| `src/app/config/provider.config.ts` | `PORTAL_PROVIDER` → `ApiPortalProvider` |
| `src/app/core/auth/role.guard.ts` | počká na obnovenie relácie, potom rozhodne podľa roly |
| `src/app/core/auth/permission-policy.service.ts` | mapovanie backendových rolí a oprávnení |
| `src/app/modules/auth/view/login.component.*` | skutočný formulár e-mail + heslo |
| `src/app/modules/workspace/store/workspace.effects.ts` | chýbajúce žiadosti o prístup nesmú zhodiť celé načítanie |
| `src/app/app-server.module.ts` | detail zdroja renderovať v prehliadači, nie pri builde |
| `deploy/.htaccess` | fallback klientskych ciest na `index.csr.html` |
| `angular.json` + `proxy.conf.json` | proxy `/api` pre lokálny vývoj |
| `tests/e2e/static.spec.ts` | test „žiadne API“ nahradiť testom s mockom `/api` |
| `README.md` | odstrániť „nulové API“, opísať napojenie |

Demo režim (`provider.config.demo.ts`, `DemoPortalProvider`) zostáva bez zmeny.

## 3. HTTP základ

### 3.1 Konfigurácia

```ts
// src/app/config/api.config.ts
export const API_BASE_URL = new InjectionToken<string>("API_BASE_URL", {
  providedIn: "root",
  factory: () => "/api",
});
```

`app.module.ts`:

```ts
providers: [
  provideHttpClient(withFetch(), withInterceptors([csrfInterceptor])),
],
imports: [
  // ...
  StoreModule.forRoot({ session: sessionReducer }),
  EffectsModule.forRoot([SessionEffects]),
],
```

Frontend aj API bežia na tej istej doméne, takže CORS ani `withCredentials`
netreba. Session cookie (`PHPSESSID`, `HttpOnly`, `SameSite=Lax`) posiela
prehliadač sám.

### 3.2 CSRF

- `POST /api/auth/login` aj `GET /api/auth/me` vracajú `csrfToken`.
- Token sa uloží do session store (iba v pamäti, nie do localStorage).
- Interceptor ho pridá ako `X-CSRF-Token` ku každej zapisujúcej požiadavke
  okrem `/api/auth/login` a `/api/auth/register`.
- Pri odpovedi `403` s kódom `INVALID_CSRF_TOKEN` zavolať znovu `/api/auth/me`
  a požiadavku raz zopakovať.

### 3.3 Telo požiadaviek

Backend pri zápisoch kontroluje `Content-Type: application/json`. Pri
zrušení aj zamietnutí vyžaduje `reason`. Preto každý POST posiela JSON
objekt, aj prázdny `{}` (schválenie). HttpClient pri objekte nastaví
hlavičku sám.

### 3.4 Chyby

Formát chyby: `{ "error": { "code": "...", "message": "..." } }`.

| HTTP / stav | `FrontendOperationError` | Správanie |
|---|---|---|
| sieťová chyba, `500`, `503` | `unavailable` | zobraziť nedostupnosť služby |
| `401` | – | vymazať reláciu, presmerovať na prihlásenie s `returnUrl` |
| `403` | `forbidden` | (po pokuse o obnovu CSRF) |
| `400 INVALID_INPUT` | `invalid` | zobraziť `error.message` z backendu |
| neplatný tvar odpovede | `invalid-response` | |

Kolízia termínu prichádza dnes tiež ako `400 INVALID_INPUT`. Frontend ju preto
nevie odlíšiť a nezobrazí stav „konflikt so zachovaním formulára“. Pozri
[kapitolu 10](#10-požiadavky-na-backend).

## 4. Relácia a prihlásenie

### 4.1 Endpointy

| Akcia | Požiadavka | Odpoveď |
|---|---|---|
| prihlásenie | `POST /api/auth/login` `{ email, password }` | `200 { user, csrfToken }`, `401` pri zlých údajoch |
| obnovenie | `GET /api/auth/me` | `200 { user, csrfToken }` alebo `401` |
| odhlásenie | `POST /api/auth/logout` + CSRF | `200` |

`user = { id: number, firstName, lastName, email, roles: string[], permissions: string[] }`

### 4.2 Stav relácie

Rozšíriť `FrontendSession` (alebo stav store) o:

```ts
status: "unknown" | "anonymous" | "authenticated";
permissions: readonly string[];
csrfToken: string | null;
```

- `id` = `String(user.id)`, `name` = `${firstName} ${lastName}`.
- Pri štarte aplikácie v prehliadači odoslať `restoreSession` → `GET /api/auth/me`.
  Na serveri (prerender) nič nevolať a nechať `status: "anonymous"`.

### 4.3 Mapovanie rolí

Backend: `student`, `teacher`, `trnava_partner`, `manager`, `admin`
(používateľ môže mať viac rolí).

| Backend | `UiRole` | Oblasť |
|---|---|---|
| `admin` | `Admin` | `admin` + `management` |
| `manager` | `Manager` | `management` |
| `student`, `teacher`, `trnava_partner` | `Student` | `student` |

Pri viacerých rolách vyberať v poradí admin → manager → student. Akcie
(tlačidlá) riadiť skôr podľa `permissions` (`reservations:approve`,
`reservations:cancel_own`, …) než podľa roly. Backend oprávnenia aj tak
kontroluje sám.

### 4.4 Guard

`roleGuard` po zmene:

1. počká, kým `status !== "unknown"` (`filter` + `take(1)`),
2. `anonymous` → presmerovanie na `/prihlasenie` alebo
   `/administracia/prihlasenie` s `returnUrl`,
3. `authenticated` → `policy.canAccess(role, area)`, inak `denied=1`.

Vetvu `if (!config.demo) return login` odstrániť. Demo režim má naďalej
vlastnú rolu z `chooseDemoRole`.

### 4.5 Prihlasovacia stránka

- Formulár: e-mail, heslo (max. 72 znakov, backend to kontroluje), tlačidlo.
- Úspech → navigácia na `returnUrl` alebo na `/rezervacie` / `/administracia`.
- `401` → „Nesprávny e-mail alebo heslo.“ Text z backendu nezobrazovať
  doslovne pri neznámych chybách.
- Registrácia (`POST /api/auth/register`) v backende existuje, stránka vo
  frontende chýba. Na prvé skúšanie stačia účty zo `seed.sql`.

## 5. Katalóg

### 5.1 Endpointy a tvar dát

`GET /api/spaces`:

```json
{ "data": [ { "id": 1, "name": "Zasadacka A", "type": "zasadacka",
  "location": "1. poschodie", "capacity": 14, "description": "...",
  "openingHours": { "monday": "08:00-19:00", "sunday": "zatvorene" } } ] }
```

`GET /api/equipment`:

```json
{ "data": [ { "id": 1, "name": "Kamera Canon EOS", "type": "kamera",
  "usageOptions": "...", "description": "...", "totalQuantity": 5,
  "damagedQuantity": 0, "availableQuantity": 5 } ] }
```

### 5.2 Mapovanie na `FrontendResource`

| Pole | Priestor | Vybavenie |
|---|---|---|
| `id` | `space-${id}` | `equipment-${id}` |
| `type` | `"room"` | `"equipment"` |
| `name`, `description` | priamo | priamo |
| `capacity` | `capacity` | – |
| `quantity` | – | `totalQuantity - damagedQuantity` |

Obe ID s predponou, lebo priestory a vybavenie majú samostatné číslovanie.
`availableQuantity` platí iba pre aktuálny okamih, nie pre budúci termín
(catalog-api.md, kap. 8.1). Na rezerváciu sa preto nepoužíva.

Voliteľne rozšíriť `FrontendResource` o `location`, `openingHours`
a `usageOptions` a zobraziť ich v detaile zdroja.

### 5.3 Prerender

`PUBLIC_RESOURCES` je prázdne pole, takže detaily zdrojov sa dnes negenerujú.
V `app-server.module.ts` zmeniť `priestory-a-vybavenie/:id` na
`RenderMode.Client`. Zoznam `/priestory-a-vybavenie` sa môže prerenderovať,
ale dáta sa načítajú až v prehliadači.

## 6. Rezervácie

### 6.1 Čas

Backend pracuje v pásme Europe/Bratislava s formátom `YYYY-MM-DD HH:mm:ss`.
Frontend už lokálny čas validuje (`resolveBratislavaTime`,
`validateInterval` v `shared/utils/bratislava-time.ts`, vrátane odmietnutia
neexistujúcej alebo dvojznačnej hodiny pri zmene času). Na backend posielať
**lokálny** čas, nie UTC:

```ts
const toApi = (date: string, time: string) => `${date} ${time}:00`;
```

`startUtc`/`endUtc` pre frontend vypočítať z lokálneho času cez
`resolveBratislavaTime`.

### 6.2 Vytvorenie

`FrontendReservationDraft { resourceId, date, start, end, quantity, purpose }`:

```ts
// space-12
POST /api/reservations/spaces
{ "spaceIds": [12], "purpose": "...", "start": "2027-01-15 09:00:00", "end": "2027-01-15 11:00:00" }

// equipment-3
POST /api/reservations/equipment
{ "items": [{ "equipmentId": 3, "quantity": 2 }], "purpose": "...", "start": "...", "end": "..." }
```

Odpoveď `201 { data: { id, status } }`. Potom znovu načítať `/my`, alebo
zložiť `FrontendReservation` z draftu a odpovede.

### 6.3 Moje rezervácie a zrušenie

`GET /api/reservations/my` → položky:

```json
{ "id": 101, "type": "space", "purpose": "...", "status": "pending",
  "start": "2027-01-15 09:00:00", "end": "2027-01-15 11:00:00",
  "createdAt": "2026-12-11 10:00:00", "decidedAt": null, "reason": null,
  "items": [ { "resourceId": 1, "name": "Laboratórium", "quantity": 1, "order": 1 } ] }
```

Mapovanie na `FrontendReservation`:

| Pole | Hodnota |
|---|---|
| `id` | `${type}-${id}` (napr. `space-101`) |
| `ownerId` | `session.id` |
| `resourceId` | `${type}-${items[0].resourceId}` |
| `quantity` | `items[0].quantity` |
| `date` | `start.slice(0, 10)` |
| `start` / `end` | `HH:mm` zo `start` / `end` |
| `startUtc` / `endUtc` | prevod z Europe/Bratislava |
| `status`, `purpose`, `reason` | priamo |
| `history` | `[{ status: "pending", at: createdAt }]` + pri `decidedAt` záznam s aktuálnym stavom |

Backend dovoľuje viac položiek v jednej rezervácii a koniec v inom dni.
Frontendový model má jeden zdroj a jeden deň. Pri viac položkách zobraziť
prvú a počet ostatných a pri viacdňovej rezervácii dátum konca.

Zrušenie: `POST /api/reservations/{spaces|equipment}/{id}/cancel`
`{ "reason": "..." }` → `200 { data: { id, type, status } }`. Typ a ID sa
rozdelia z `space-101`. **`reason` je povinný reťazec** (bez neho backend
vráti `400`). Frontend dnes pri zrušení dôvod nezbiera:
`cancelReservation(id, ownerId)` treba rozšíriť o dôvod a do potvrdenia
zrušenia pridať textové pole.

### 6.4 Správca

- Fronta: `GET /api/reservations/assigned`. Rovnaký tvar ako `/my` plus
  `requester: { id, firstName, lastName }`. `ownerId = String(requester.id)`,
  meno žiadateľa sa oplatí pridať do modelu a zobraziť vo fronte.
- Schválenie: `POST /api/reservations/{spaces|equipment}/{id}/approve` `{}`.
- Zamietnutie: `POST /api/reservations/{spaces|equipment}/{id}/reject`
  `{ "reason": "..." }`. Dôvod je povinný a formulár ho už má.
- `decide()` s `kind: "access"` zatiaľ vracia `unavailable` (pozri kap. 7).

## 7. Čo backend nemá

| Funkcia vo frontende | Stav | Riešenie |
|---|---|---|
| Obsadenosť (`availability`) | chýba endpoint | ponechať `unavailable` (stránka má prázdny stav), alebo doplniť backend (kap. 10) |
| Žiadosti študenta o prístup (`accessRequests`, `createAccess`) | chýba endpoint | zoznam vracia `of([])`, vytvorenie `unavailable`. Odkaz v menu skryť |
| Správcovská fronta žiadostí o prístup | – | neskôr napojiť na `GET /api/accounts/pending` a `/api/accounts/{id}/approve|reject` (schvaľovanie registrácií) |
| Administrátorské prehľady zdrojov a rolí | chýba | ponechať nedostupné |
| Notifikácie, ICS | chýba | mimo rozsahu |
| Aktuality, projekty, podujatia, partneri, príležitosti | – | zostávajú statické z `public-content.ts` |

**Pozor:** `WorkspaceEffects.load$` spája `resources`, `reservations`
a `accessRequests` cez `forkJoin`. Ak `accessRequests` vráti chybu, nenačíta
sa nič. Preto zoznam žiadostí musí vrátiť prázdne pole, nie chybu.

## 8. Statický build a hosting

- `outputMode: "static"` zostáva. API sa volá iba v prehliadači: v
  `ApiPortalProvider` a v `SessionEffects` kontrolovať
  `isPlatformBrowser(inject(PLATFORM_ID))`, na serveri vrátiť `EMPTY` alebo
  prázdne dáta. Build nesmie zavolať `/api`, lebo pri builde žiadny server nebeží.
- `deploy/.htaccess` dnes pri neexistujúcom súbore vráti `404.html`.
  Klientske cesty (`/rezervacie/...`, `/administracia/...` okrem prihlásenia,
  `/ziadosti-o-pristup`, `/priestory-a-vybavenie/<id>`) majú dostať
  `index.csr.html` so stavom 200. Pravidlo musí byť pred všeobecným 404
  a nesmie zasiahnuť `/api/`:

  ```apache
  RewriteCond %{REQUEST_URI} !^/api/
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteRule ^(rezervacie|ziadosti-o-pristup|administracia(?!/prihlasenie)|priestory-a-vybavenie/[^/]+)(/.*)?$ /index.csr.html [L]
  ```

  Presný tvar overiť na hostingu. Apache `RewriteRule` podporuje PCRE
  lookahead.

## 9. Testy a lokálny vývoj

### 9.1 Unit testy (Vitest)

- `api-mappers.spec.ts`: priestor, vybavenie, rezervácia (`/my`, `/assigned`),
  neplatný tvar → `invalid-response`, prevod času vrátane prechodu na letný
  a zimný čas.
- Session effects: `me` 200 a 401, login 200 a 401, logout.
- CSRF interceptor: pridá hlavičku iba k zápisom a nie k loginu.
- `ApiPortalProvider`: mapovanie HTTP chýb podľa tabuľky v kap. 3.4.

### 9.2 E2E (Playwright)

- Test „produkcia nemá runtime API“ zmeniť: povolené sú iba požiadavky na
  vlastný pôvod a `/api/*`. Verejné obsahové stránky (aktuality, …) nesmú
  volať API vôbec.
- Prihlásenie, rezervácia a schválenie testovať s `page.route("**/api/**", …)`,
  ktoré vracia odpovede podľa dokumentácie API.
- Demo testy ostávajú.
- Neskôr samostatný CI job: `php -S` + MySQL + zbuildovaný frontend
  a Playwright proti skutočnému API.

### 9.3 Lokálny vývoj

`proxy.conf.json`:

```json
{ "/api": { "target": "http://127.0.0.1:8000", "secure": false } }
```

V `angular.json` → `serve.configurations.development.proxyConfig: "proxy.conf.json"`.

Backend lokálne:

```powershell
php -S 127.0.0.1:8000 -t backend/public backend/public/index.php
```

(s `backend/.env` na lokálnu MySQL 8, napr. z XAMPP PHP 8.2). Vďaka proxy je
frontend aj API na `localhost:4200`, takže cookies fungujú rovnako ako na
hostingu.

## 10. Požiadavky na backend

Malé úpravy, ktoré frontend potrebuje alebo mu výrazne pomôžu:

1. **Kód pre kolíziu termínu.** Napr. `409 RESERVATION_CONFLICT` namiesto
   všeobecného `400 INVALID_INPUT`, aby formulár vedel zobraziť konflikt
   a zachovať zadané údaje.
2. **Obsadenosť zdroja** (voliteľné): napr.
   `GET /api/spaces/{id}/occupancy?date=YYYY-MM-DD` a
   `GET /api/equipment/{id}/occupancy?date=...`, ktoré vrátia
   `[{ start, end, status }]` v stavoch `pending` a `approved`.
3. **`DB_PORT`** v `Database::connect` (potrebné pre WebSupport, nesúvisí
   s frontendom).

## 11. Odporúčané poradie (jeden PR = jeden krok, CI musí prejsť)

1. HTTP základ, CSRF interceptor, relácia (login, me, logout), guard,
   prihlasovacia stránka. Overiť so seed účtami.
2. Katalóg z API, detail zdroja renderovaný v prehliadači, `.htaccess` fallback.
3. Rezervácie študenta: vytvorenie, zoznam, zrušenie.
4. Správca: fronta `/assigned`, schválenie, zamietnutie.
5. Úpravy E2E testov a README. Potom podľa backendu konflikt, obsadenosť
   a schvaľovanie účtov.
