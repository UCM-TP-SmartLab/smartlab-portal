# Nasadenie na WebSupport (frontend + PHP API)

Stav k 16. 12. 2026. Predpoklady:

- databáza je pripravená podľa [websupport-databaza.md](websupport-databaza.md),
- zmeny sú pushnuté do vetvy `deploy` a CI na nej prešlo.

Výsledok: `https://timovy-projekt.balla-it.net` zobrazuje statický web ako
doteraz a na `https://timovy-projekt.balla-it.net/api/...` odpovedá backend.
Prihlásenie a rezervácie vo webovom rozhraní pribudnú až s napojením
frontendu ([frontend-napojenie-na-backend.md](frontend-napojenie-na-backend.md)).
Dovtedy sa API overuje z PowerShellu (krok 6).

## Rozloženie na hostingu

```
sub/timovy-projekt/        <- priečinok subdomény
├── public/                <- KOREŇ WEBU (vlastný koreňový adresár)
│   ├── index.html, domov/, ... (statický frontend)
│   ├── .htaccess          (pekné URL, 404)
│   └── api/
│       ├── index.php      (vstup API)
│       └── .htaccess      (všetko pod /api/ -> index.php)
├── app/                   <- PHP kód API, zvonku nedostupný
├── .env                   <- heslo k databáze, zvonku nedostupné
└── .htaccess              <- poistka: zakáže .env
```

`api/index.php` si `app/` a `.env` nájde o dva priečinky vyššie. Do koreňa
webu sa tak nikdy nedostanú, ani keď sa v `public/` niečo pokazí.

## Krok 1: Stiahni balík

Balík zostavuje CI pri každom pushi (`scripts/package-hosting.sh`).

V prehliadači: GitHub → repo → **Actions** → posledný beh **CI** na vetve
`deploy` → dole **Artifacts** → **hosting-upload** (zip). Rozbaľ ho.

Alebo cez `gh` v priečinku projektu:

```powershell
$run = gh run list --branch deploy --workflow CI --status success --limit 1 --json databaseId --jq '.[0].databaseId'
```

```powershell
gh run download $run -n hosting-upload -D hosting-upload
```

Priečinok `hosting-upload/` je v `.gitignore`.

## Krok 2: Priprav `.env`

1. V rozbalenom balíku skopíruj `.env.example` ako `.env` (vedľa `app/`,
   **nie** do `public/`).
2. Doplň `DB_NAME`, `DB_USER` a `DB_PASSWORD` z WebAdminu (Databázy →
   databáza → Prihlasovacie údaje). Heslo je to, ktoré si zadal pri vytváraní
   databázy. `DB_HOST`, `DB_PORT`, `ADMIN_PERSON_IDS` a `ALLOWED_ORIGINS` sú
   už vyplnené.
3. `.env` nikam necommituj. Git ho ignoruje.

## Krok 3: PHP 8.4 pre subdoménu

WebAdmin → **Služby** → `balla-it.net` → **Web** → služba subdomény
`timovy-projekt` → **Zobrazenie webového obsahu** → PHP verzia **8.4** →
uložiť. Súčasný statický web PHP nepoužíva, takže zmena mu neublíži.

## Krok 4: Nahraj súbory (FTP/SFTP alebo WebFTP)

Priečinok subdomény je zvyčajne `/balla-it.net/sub/timovy-projekt/`. Over si
to vo WebAdmine pri službe subdomény. Dnes v ňom leží starý statický web
(`index.html`, `domov/`, `.htaccess`, …). Kým neprepneš koreňový adresár,
nechaj ho tak, aby web fungoval.

Nahraj z balíka do priečinka subdomény:

1. priečinok `public/`,
2. priečinok `app/`,
3. súbor `.env` (vyplnený z kroku 2).

Koreňový `.htaccess` z balíka zatiaľ **nenahrávaj**, prepísal by `.htaccess`
starého webu (krok 7).

Súbory začínajúce bodkou (`.htaccess`, `.env`) niektoré FTP klienty skrývajú.
Vo FileZille: Server → Vynútiť zobrazovanie skrytých súborov. Over, že
`public/.htaccess`, `public/api/.htaccess` a `app/.htaccess` sú na serveri.

## Krok 5: Prepni koreňový adresár na `public`

WebAdmin → **Služby** → `balla-it.net` → **Web** → služba subdomény
`timovy-projekt` → **Zobrazenie webového obsahu** → **Pokročilé nastavenia** →
zapni **Vlastný koreňový adresár** → cesta k priečinku `public` v priečinku
subdomény (v tvare, aký WebAdmin ponúka, napr. `sub/timovy-projekt/public`)
→ uložiť. Zmena sa prejaví o niekoľko minút.

## Krok 6: Over

Web:

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" https://timovy-projekt.balla-it.net/domov/
```

Očakávané: `200`.

API (vráti 8 priestorov zo `seed.sql`):

```powershell
Invoke-RestMethod https://timovy-projekt.balla-it.net/api/spaces | Select-Object -ExpandProperty data | Format-Table id, name, capacity
```

Tajné súbory nesmú byť dostupné. Obe adresy majú vrátiť `404` (alebo `403`):

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" https://timovy-projekt.balla-it.net/.env
```

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" https://timovy-projekt.balla-it.net/app/Core/Database.php
```

Prihlásenie (heslo z `.secrets/demo-ucty.md`):

```powershell
$s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$body = @{ email = 'novak1@ucm.sk'; password = 'HESLO-Z-DEMO-UCTY' } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri https://timovy-projekt.balla-it.net/api/auth/login -ContentType 'application/json' -Body $body -WebSession $s
Invoke-RestMethod https://timovy-projekt.balla-it.net/api/auth/me -WebSession $s
$s.Cookies.GetCookies('https://timovy-projekt.balla-it.net') | Select-Object Name, Secure, HttpOnly
```

Očakávané: login aj `me` vrátia `user` s rolami a `csrfToken`, cookie
`PHPSESSID` má `Secure = True` a `HttpOnly = True`.

## Krok 7: Uprac starý web

Až keď krok 6 prešiel:

1. V priečinku subdomény zmaž všetko okrem `public/`, `app/` a `.env`
   (starý `index.html`, `domov/`, `main-*.js`, `chunk-*.js`, `styles-*.css`,
   `.htaccess`, …).
2. Nahraj koreňový `.htaccess` z balíka. Zakazuje prístup k `.env`, keby
   sa koreňový adresár niekedy omylom vrátil späť.

## Ďalšie nasadenie (aktualizácia)

1. Stiahni nový balík (krok 1).
2. Obsah `public/` na serveri zmaž a nahraj nový. Frontend má súbory
   s hashom v názve, takže staré by sa inak hromadili.
3. `app/` prepíš novým.
4. `.env` nechaj tak. Meň ho, iba ak pribudne nová premenná v
   `deploy/backend.env.example`.

## Riešenie problémov

| Príznak | Pravdepodobná príčina |
|---|---|
| `/api/spaces` vráti **503** | zlé `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST` alebo `DB_PORT` v `.env` |
| `/api/...` vráti **500** | `.env` alebo `app/` nie je vedľa `public/` (index.php ich hľadá o dva priečinky vyššie) |
| `/api/spaces` vráti **404 HTML** stránku webu | chýba `public/api/.htaccess` (skrytý súbor sa nenahral) |
| web vráti **403** alebo starý obsah | koreňový adresár nie je `…/public`, alebo sa zmena ešte neprejavila |
| `/.env` vráti **200** | koreňový adresár ukazuje na priečinok subdomény, nie na `public/`. Hneď oprav krok 5 a zmeň heslo k databáze |

Podrobnosti chýb zapisuje PHP do error logu hostingu (WebAdmin). API
používateľovi podrobnosti zámerne neukazuje.
