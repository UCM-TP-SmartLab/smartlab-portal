# Nasadenie na WebSupport (frontend + PHP API)

Stav k 16. 12. 2026 (vetva `deploy`, frontend napojený na API v PR #21).

Predpoklady:

- databáza je pripravená podľa [websupport-databaza.md](websupport-databaza.md)
  (schéma, `seed.sql`, zmenené heslá demo účtov),
- posledný beh CI na vetve `deploy` je zelený.

Výsledok: `https://timovy-projekt.balla-it.net` zobrazuje web a cez
prihlásenie umožňuje rezervácie a ich schvaľovanie. Backend odpovedá na
`https://timovy-projekt.balla-it.net/api/...`.

## Rozloženie na hostingu

```
sub/timovy-projekt/        <- priečinok subdomény
├── public/                <- KOREŇ WEBU (vlastný koreňový adresár)
│   ├── index.html, domov/, ... (prerenderované stránky)
│   ├── index.csr.html     (prihlásené časti a detail zdroja)
│   ├── .htaccess          (pekné URL, 404, klientske cesty, /api)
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

Balík zostavuje CI pri každom pushi (`scripts/package-hosting.sh`) ako
artefakt `hosting-upload`. Artefakty sa držia 7 dní.

V prehliadači: GitHub → repo → **Actions** → posledný zelený beh **CI** na
vetve `deploy` → dole **Artifacts** → **hosting-upload** (zip). Rozbaľ ho.

Alebo cez `gh` v priečinku projektu:

```powershell
$run = gh run list --branch deploy --workflow CI --status success --limit 1 --json databaseId --jq '.[0].databaseId'
```

```powershell
gh run download $run -n hosting-upload -D hosting-upload
```

Priečinok `hosting-upload/` je v `.gitignore`. Pred novým stiahnutím ho zmaž,
`gh` do existujúceho priečinka nestiahne.

## Krok 2: Priprav `.env`

1. V `hosting-upload/` skopíruj `.env.example` ako `.env` (vedľa `app/`,
   **nie** do `public/`):

   ```powershell
   Copy-Item hosting-upload\.env.example hosting-upload\.env
   ```

2. Otvor ho (`notepad hosting-upload\.env`) a doplň `DB_NAME`, `DB_USER`
   a `DB_PASSWORD`. Názov a login sú vo WebAdmine (Databázy → databáza →
   Prihlasovacie údaje). Heslo je to, ktoré si zadal pri vytváraní databázy.
   **Heslo nechaj v úvodzovkách** (`DB_PASSWORD="..."`), potom môže
   obsahovať akékoľvek znaky. `DB_HOST`, `DB_PORT`, `ADMIN_PERSON_IDS`
   a `ALLOWED_ORIGINS` sú už vyplnené.
3. Komentáre v `.env` začínajú `;`. PHP číta `.env` ako INI súbor, kde `#`
   nie je komentár a riadok s `#` a zátvorkou zhodí celé API (chyba 500).
4. `.env` nikam necommituj. Git ho ignoruje.

## Krok 3: PHP 8.4 pre subdoménu

WebAdmin → **Služby** → `balla-it.net` → **Web** → služba subdomény
`timovy-projekt` → **Zobrazenie webového obsahu** → PHP verzia **8.4** →
uložiť. Starý statický web PHP nepoužíva, takže zmena mu neublíži.

## Krok 4: Nahraj súbory (FTP/SFTP alebo WebFTP)

Priečinok subdomény je zvyčajne `/balla-it.net/sub/timovy-projekt/`. Over si
to vo WebAdmine pri službe subdomény. Ak v ňom leží starý web (`index.html`,
`domov/`, `.htaccess`, …), nechaj ho tak, kým neprepneš koreňový adresár.

Nahraj z `hosting-upload/` do priečinka subdomény:

1. priečinok `public/`,
2. priečinok `app/`,
3. súbor `.env` (vyplnený z kroku 2).

Koreňový `.htaccess` z balíka zatiaľ **nenahrávaj**, prepísal by `.htaccess`
starého webu (krok 7).

**WebFTP vo WebAdmine (Monsta FTP):** WebAdmin → Služby → `balla-it.net` →
Pokročilá konfigurácia → FTP účty → login → Prihlásenie pomocou webového FTP
klienta. Prejdi do `balla-it.net / sub / timovy-projekt`. V Prieskumníkovi
Windows otvor `hosting-upload`, označ `public`, `app` a `.env` a pretiahni ich
myšou do zoznamu súborov v Monsta FTP. Počkaj, kým nahrávanie skončí.
Rozbalenie zipu na serveri bežná verzia Monsta FTP nepodporuje, preto sa
nahrávajú priečinky.

Súbory začínajúce bodkou (`.htaccess`, `.env`) niektoré FTP klienty
nezobrazujú. Vo FileZille: Server → Vynútiť zobrazovanie skrytých súborov.
V Monsta FTP ich nemusí byť vidieť. Že sa nahrali, overí krok 6:
`/api/spaces` vráti JSON iba s `public/api/.htaccess` a `.env`,
obnovenie `/rezervacie` funguje iba s `public/.htaccess`.

## Krok 5: Prepni koreňový adresár na `public`

WebAdmin → **Služby** → `balla-it.net` → **Web** → služba subdomény
`timovy-projekt` → **Zobrazenie webového obsahu** → **Pokročilé nastavenia** →
zapni **Vlastný koreňový adresár** → cesta k priečinku `public` v priečinku
subdomény (v tvare, aký WebAdmin ponúka, napr. `sub/timovy-projekt/public`)
→ uložiť. Zmena sa prejaví o niekoľko minút.

## Krok 6: Over

### 6.1 Z PowerShellu

Web musí vrátiť `200`:

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" https://timovy-projekt.balla-it.net/domov/
```

API musí vypísať 8 priestorov zo `seed.sql`:

```powershell
Invoke-RestMethod https://timovy-projekt.balla-it.net/api/spaces | Select-Object -ExpandProperty data | Format-Table id, name, capacity
```

Tajné súbory nesmú byť dostupné. Obe adresy majú vrátiť `404` alebo `403`,
nikdy nie `200`:

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" https://timovy-projekt.balla-it.net/.env
```

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" https://timovy-projekt.balla-it.net/app/Core/Database.php
```

### 6.2 V prehliadači

Prihlasovacie údaje demo účtov má správca nasadenia lokálne v
`.secrets/demo-ucty.md` (nie je v repe).

1. Na `https://timovy-projekt.balla-it.net/prihlasenie` sa prihlás ako
   **novak1@ucm.sk** (študent).
2. Vytvor rezerváciu priestoru **Zasadacka A** na budúci pracovný deň, napr.
   10:00–11:00. Otváracie hodiny zo `seed.sql`: Po–Pi 8:00–19:00,
   So 8:00–17:00, v nedeľu zatvorené. Rezervácia sa objaví v zozname ako
   *Čaká na schválenie*.
3. Obnov stránku na `/rezervacie`. Musí sa načítať, nie skončiť na 404
   (overuje fallback na `index.csr.html`).
4. Odhlás sa a na `/administracia/prihlasenie` sa prihlás ako
   **javorova1@ucm.sk** (správca Zasadacej A, osoba 6, zároveň administrátor).
5. Rezervácia musí byť vo fronte. Schváľ ju.
6. Znova sa prihlás ako študent. Rezervácia má stav *Schválená*.

Voliteľne skontroluj session cookie v prehliadači (DevTools → Application →
Cookies). `PHPSESSID` má mať príznaky `Secure` a `HttpOnly`.

## Krok 7: Uprac starý web

Až keď krok 6 prešiel:

1. V priečinku subdomény zmaž všetko okrem `public/`, `app/` a `.env`
   (starý `index.html`, `domov/`, `main-*.js`, `chunk-*.js`, `styles-*.css`,
   `.htaccess`, …).
2. Nahraj koreňový `.htaccess` z balíka. Zakazuje prístup k `.env`, keby
   sa koreňový adresár niekedy omylom vrátil späť. Prepíše aj starý
   `.htaccess`, ak ho FTP klient nezobrazuje a nedal sa zmazať.

## Ďalšie nasadenie (aktualizácia)

1. Stiahni nový balík z posledného zeleného CI na `deploy` (krok 1).
2. Obsah `public/` na serveri zmaž a nahraj nový. Frontend má súbory
   s hashom v názve, takže staré by sa inak hromadili.
3. `app/` prepíš novým.
4. `.env` ani nastavenia WebAdminu nemeň. `.env` uprav, iba ak pribudne nová
   premenná v `deploy/backend.env.example`.
5. Zopakuj krok 6.

## Riešenie problémov

| Príznak | Pravdepodobná príčina |
|---|---|
| `/api/spaces` vráti **503** | zlé `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST` alebo `DB_PORT` v `.env` |
| `/api/...` vráti **500** | `.env` alebo `app/` nie je vedľa `public/` (index.php ich hľadá o dva priečinky vyššie), alebo `.env` má chybu syntaxe (komentár s `#`, heslo bez úvodzoviek so znakom `;`) |
| `/api/spaces` vráti **HTML stránku 404** | chýba `public/api/.htaccess` (skrytý súbor sa nenahral) |
| obnovenie `/rezervacie` alebo `/administracia` skončí **404** | chýba `public/index.csr.html` alebo `public/.htaccess` |
| prihlásenie alebo uloženie rezervácie vráti **403** | stránka nie je otvorená na `https://timovy-projekt.balla-it.net` (`ALLOWED_ORIGINS`), alebo neplatný CSRF token: obnov stránku a skús znova |
| prihlásenie vráti **401** | zlé heslo, alebo účet nemá stav `aktivny` |
| uloženie vráti **401** („Prihláste sa…“) | relácia vypršala: prihlás sa znova |
| rezervácia sa neuloží (**400**) | termín je v minulosti, mimo otváracích hodín alebo koliduje s inou rezerváciou. Text chyby z backendu sa zobrazí vo formulári |
| web vráti **403** alebo starý obsah | koreňový adresár nie je `…/public`, alebo sa zmena ešte neprejavila |
| `/.env` vráti **200** | koreňový adresár ukazuje na priečinok subdomény, nie na `public/`. Hneď oprav krok 5 a zmeň heslo k databáze |

Podrobnosti chýb zapisuje PHP do error logu hostingu (WebAdmin). API
používateľovi podrobnosti zámerne neukazuje.
