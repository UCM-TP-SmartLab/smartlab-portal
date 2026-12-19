# SmartLab UCM & Trnava

Staticky generovaný Angular portál s dizajnom Eukalyptus. Verejné obsahové
stránky majú HTML aj bez JavaScriptu. Prehliadač načítava katalóg, reláciu
a rezervácie cez /api na tej istej doméne. Prihlásenie používa session cookie
a zápisové operácie posielajú hlavičku X-CSRF-Token.

## Spustenie

Potrebný je Node **24.x** a npm. Verzie závislostí zaznamenáva `package-lock.json`.

```sh
npm ci
npm start
```

Frontend beží na `http://localhost:4200` a proxy posiela `/api` na
`http://127.0.0.1:8000`. Pripravte testovaciu databázu a vlastný `backend/.env`
podľa [autentifikačného API](docs/auth-api.md). Do `ALLOWED_ORIGINS` pridajte
`http://localhost:4200`. V koreňovom adresári spustite backend samostatne.

```sh
php -S 127.0.0.1:8000 -t backend/public backend/public/index.php
```

```sh
npm run start:demo
```

Lokálne demo: `http://localhost:4201`. Žltý banner označuje syntetické údaje.
Vstup študenta je `/prihlasenie`, správcu `/administracia/prihlasenie`.
Demo nevyžaduje heslo, neodosiela žiadosti a pri obnovení stránky vymaže stav.
Na skúšku schválenia vytvorte rezerváciu ako študent, potom v tej istej karte
cez hlavičku prejdite do administrácie a zvoľte správcu. Nepoužite obnovenie
stránky medzi krokmi.

## Lokálne testovanie v Dockeri

Celú stránku (frontend, PHP API a MySQL 8.4) spustí Docker Desktop. Kontajner
napodobňuje hosting: Apache + PHP 8.4, koreň webu `public/` s `deploy/.htaccess`,
API pod `/api`, `app/` a `.env` mimo koreňa webu.

```sh
docker compose up --build
```

- Web: `http://localhost:8080`, prihlasovacie údaje sú v `database/mysql/seed.sql`
  (správca `javorova1@ucm.sk`, `ADMIN_PERSON_IDS=6`).
- MySQL: `localhost:3307`, root/`root`, databáza `smartlab`.
- Adminer: `docker compose --profile tools up`, potom `http://localhost:8081`.

Schéma a seed sa nahrajú iba pri prvom štarte. Databázu nanovo pripraví
`docker compose down -v`. Zmeny v `backend/app` sa prejavia hneď, zmeny
frontendu až po `docker compose up --build`. Konfiguráciu API má
`docker/backend.env` (iba lokálne testovacie heslá).

## Produkčný build a hosting

```sh
npm run build
npm run check:static
npm run preview
```

Náhľad je na `http://127.0.0.1:4300`. Nasadzuje sa **iba `dist/smartlab/browser`**.
Skripty prerenderovania bežia pri builde. `src/main.server.ts` je vstup buildu,
nie server na produkčné nasadenie. `scripts/serve-static.mjs` je len lokálna
pomôcka; na hostingu ho netreba spúšťať.

Hosting musí doručovať `/domov` aj `/domov/` zo súboru `/domov/index.html`.
Rovnako postupuje pre ostatné vygenerované cesty. `/` je statický vstup.
Neznáme verejné cesty dostanú HTTP 404 a obsah `404.html`. Pravidlá v
`deploy/.htaccess` obslúžia priame vstupy na chránené cesty a detaily katalógu
cez `index.csr.html`. Požiadavky pod `/api` preberá PHP backend.
Postup nasadenia nájdete v [návode pre WebSupport](docs/websupport-nasadenie.md).
Aktuálna konfigurácia predpokladá hosting v koreni domény (`base href="/"`).

Skutočnú doménu nastavte do `site.config.json`, napr. ako čistý HTTPS pôvod
v poli `origin`, a znovu vykonajte build. Dovtedy sa absolútne canonical URL
a sitemap nevytvárajú. Po nastavení sa `sitemap.xml` generuje zo skutočne
prerenderovaných verejných ciest; súkromné cesty a 404 sú vylúčené.

## Obsah a architektúra

- Schválený verejný obsah: `src/app/data/public-content.ts`. Nové záznamy
  sa publikujú novým buildom, detaily sa automaticky prerenderujú.
- Demo fixtures: `src/app/core/data/demo-fixtures.ts`. Nie sú importované
  produkčným providerom. Demo nemožno zapnúť URL parametrom ani localStorage.
- NgModule features: `src/app/modules`. Verejný obsah má vlastné feature state;
  katalógový parent vlastní zdroje/obsadenosť a workspace parent jediný store
  pre študentské rezervácie, prístupové žiadosti aj správcovskú frontu.
- Komponenty používajú NgRx a `async`; provider operácie vykonávajú effects.
  Form factories, policy služby a časové utility sú oddelené od šablón.
- Lokálne SVG sú z `Eukalyptus-design`. Font Manrope sa balí z
  `@fontsource/manrope`; SIL OFL licencia je v závislosti a v build licenciách.

Bez dodaných schválených obsahových záznamov sú produkčné zoznamy prázdne.
Fotografie, kapacity, e-mail, telefón ani prevádzkové hodiny sa nevymýšľajú.

## Hotové obrazovky a hranice

Domov, O SmartLabe, kontakt, aktuality/projekty/podujatia/partneri/študentské
príležitosti so zoznamom a detailom; katalóg a detail zdroja; samostatná
obsadenosť; verejný kalendár podujatí; študentské a správcovské prihlásenie;
vytvorenie a zrušenie vlastných rezervácií, prehľad stavov, správcovská fronta,
schválenie a zamietnutie. Živá obsadenosť, prístupové žiadosti, administrátorské
prehľady, ICS a notifikácie sú v produkcii nedostupné.

Zmluvy sú v dokumentácii [prihlásenia](docs/auth-api.md),
[katalógu](docs/catalog-api.md), [rezervácií](docs/reservations-api.md)
a [účtov](docs/accounts-api.md).

## Overenie

```sh
npm run lint
npm test -- --watch=false
npm run build
npm run check:static
npm run validate:html  # W3C validácia HTML a CSS po builde, potrebuje Javu
npx playwright install chromium
npm run test:e2e
```

Databáza (MySQL 8, nie MariaDB) – do prázdnej databázy `smartlab`:

```sh
mysql smartlab < database/mysql/schema.sql
mysql smartlab < database/mysql/seed.sql   # testovacie údaje
mysql smartlab < database/mysql/tests.sql  # testy kolízií, menia údaje
```

E2E automaticky spustí lokálny statický náhľad a samostatný demo dev server.
Testy overujú rezerváciu, konflikt so zachovaním formulára, rozhodnutie,
guardy, verejné HTML bez JS, mobilné menu a šírky 375/800/1440 px. Produkčné
scenáre simulujú backend cez Playwright a kontrolujú, že fetch/XHR smeruje iba
pod `/api` na tej istej doméne. Rezervácie odosielajú lokálny čas Europe/Bratislava.
Formulár odmietne neexistujúcu alebo dvojznačnú hodinu pri zmene času.
