# Prenos databázy z repa na WebSupport (krok po kroku)

Stav k 16. 12. 2026. Postup vychádza zo súborov v `database/mysql/` na vetve
`deploy` a z návodov WebSupportu (odkazy na konci). Obrazovky vo WebAdmine sa
môžu mierne líšiť, ide o menu WebAdmin → Služby → doména → Databázy.

## Čo sa nahráva

| Súbor | Čo robí | Na hostingu |
|---|---|---|
| `database/mysql/schema.sql` | **zmaže** a znovu vytvorí 12 tabuliek, 1 pohľad, 4 procedúry, 10 triggerov | áno, raz |
| `database/mysql/seed.sql` | testovacie osoby, účty, priestory, vybavenie, rezervácie | áno, na skúšanie |
| `database/mysql/tests.sql` | 20 testov kolízií a rolí, **mení údaje** | iba na overenie (krok 6), potom znovu naimportovať |

`schema.sql` začína príkazmi `DROP TABLE`. Na databázu so skutočnými údajmi
ho už nikdy nespúšťaj. Budúce zmeny schémy treba robiť cez `ALTER TABLE`
skripty a predtým spraviť zálohu (phpMyAdmin → Exportovať).

## Krok 1: Vytvor databázu vo WebAdmine

1. Prihlás sa na https://admin.websupport.sk.
2. **Služby** → klikni na doménu `balla-it.net` → v ľavom menu **Databázy**.
3. Vpravo hore **Vytvoriť novú databázu**.
4. Typ databázy: **MySQL 8.4** (ak nie je, tak **MySQL 8.0**). **Nie MariaDB**.
   Schéma používa CHECK obmedzenia a triggery testované v CI na MySQL 8.0
   a 8.4.
5. **Predvolené kódovanie znakov:** `utf8mb4_unicode_ci`, rovnaké ako v CI
   a v tabuľkách schémy. Ak v zozname nie je, nechaj `utf8mb4_general_ci`.
   Tabuľky si kóláciu nastavujú samy.
6. **Poznámka:** voliteľná, napr. „SmartLab portál“.
7. **Typ užívateľa:** Vytvoriť nového užívateľa. Názov databázy
   a používateľské meno sa vygenerujú automaticky.
8. **Heslo:** **Generuj náhodné**, skopíruj ho do správcu hesiel a vlož aj
   do potvrdenia. Pôjde do `backend/.env`, ktorý sa číta cez
   `parse_ini_file`. Ak vygenerované heslo obsahuje `"`, `;`, `#`, `=`,
   `\` alebo medzeru, vygeneruj nové.
9. **Povolené IP adresy:** nechaj prázdne. Na import cez phpMyAdmin to
   netreba. IP adresu pridáš, len keď sa budeš chcieť pripájať z domu cez
   MySQL Workbench. Čo znamená prázdne pole (prístup odkiaľkoľvek alebo
   žiadny externý prístup), ukáže ikona ⓘ pri poli.
10. **Vytvoriť databázu**.

Databázu nejde vytvoriť v phpMyAdmin, iba vo WebAdmine.

## Krok 2: Zapíš si údaje na pripojenie

Klikni na názov databázy. V časti **Odporúčané pripojenie** si zapíš:

| Údaj | Príklad | Pôjde do `backend/.env` ako |
|---|---|---|
| server | napr. `db.r6.websupport.sk` (podľa WebAdminu) | `DB_HOST` |
| port | napr. `3317` pre MySQL 8.4, nie 3306 (podľa WebAdminu) | `DB_PORT` |
| názov databázy | vygenerovaný | `DB_NAME` |
| používateľ | vygenerovaný | `DB_USER` |
| heslo | z kroku 1 | `DB_PASSWORD` |

Databáza beží na samostatnom serveri a port sa líši od 3306. Používaj
**Odporúčané pripojenie** (server + port), nie „Localhost“ ani socket.
„Localhost“ ide na predvolený databázový server hostingu, ktorý nemusí byť
MySQL 8.4. Heslo sa dodatočne zistiť nedá, iba zmeniť cez **Zabudnuté heslo?**.

## Krok 3: Otvor phpMyAdmin a skontroluj server

1. V detaile databázy, časť **Správa databázy**, klikni na odkaz
   **phpMyAdmin** (napr. `https://dbadmin.r6.websupport.sk`). Prihlás sa
   loginom a heslom databázového používateľa.
2. Vľavo vyber svoju databázu a otvor záložku **SQL**. Spusti:

   ```sql
   SELECT VERSION(), NOW(), @@session.time_zone, @@global.time_zone;
   ```

3. Skontroluj:
   - `VERSION()` začína na `8.`. Ak nie, vybral si zlý typ databázy.
   - `NOW()` ukazuje **slovenský čas**. Ak je posunutý o 1–2 hodiny (UTC),
     zapíš si to. Databáza porovnáva `NOW()` s časmi rezervácií, ktoré sú
     v čase Europe/Bratislava. Backend potom musí po pripojení nastaviť
     časové pásmo relácie (oprava v `Database::connect`, pozri krok 9).

## Krok 4: Naimportuj schému

1. V phpMyAdmin vyber databázu → záložka **Importovať**.
2. Súbor: `database/mysql/schema.sql` z repa.
3. Kódovanie súboru: **utf-8**. Formát: **SQL**. Ostatné nechaj predvolené.
4. **Vykonaj** (Import).

Skript obsahuje `DELIMITER $$` kvôli procedúram a triggerom. Import súboru
v phpMyAdmin to zvládne. Obsah radšej nevkladaj ručne do okna SQL.

Ak import skončí chybou **#1419** (`You do not have the SUPER privilege and
binary logging is enabled`), pokračuj časťou
[Riešenie problémov](#riešenie-problémov).

## Krok 5: Skontroluj, čo vzniklo

Záložka **SQL**:

```sql
SELECT
  (SELECT COUNT(*) FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE') AS tabulky,
  (SELECT COUNT(*) FROM information_schema.views
    WHERE table_schema = DATABASE()) AS pohlady,
  (SELECT COUNT(*) FROM information_schema.routines
    WHERE routine_schema = DATABASE() AND routine_type = 'PROCEDURE') AS procedury,
  (SELECT COUNT(*) FROM information_schema.triggers
    WHERE trigger_schema = DATABASE()) AS triggery;
```

Očakávané: **12 tabuliek, 1 pohľad, 4 procedúry, 10 triggerov**.

## Krok 6: Over kolízie a roly na serveri WebSupportu (voliteľné, nie cez phpMyAdmin)

`tests.sql` volá testovacie procedúry (`CALL`), ktoré vracajú výsledok cez
`SELECT`. **phpMyAdmin to nezvládne.** Import skončí chybou
`#2014 - Commands out of sync` pri `SET FOREIGN_KEY_CHECKS = ON`. Ten
príkaz pridáva phpMyAdmin sám, nie je v našich súboroch. Testy preto
spúšťaj iba cez MySQL Workbench alebo klienta `mysql`, inak krok 6 preskoč.
Rovnaké skripty prechádzajú v CI na MySQL 8.4 pri každom pushi.

1. **Importovať** → `database/mysql/seed.sql`.
2. Spusti `database/mysql/tests.sql` (Workbench: File → Run SQL Script).
3. Skript musí prejsť bez chyby. Pri zlyhaní skončí hláškou `TEST ZLYHAL: …`
   s názvom testu.
4. Testy zmenili údaje, preto znovu **Importovať** `schema.sql` (všetko zmaže
   a vytvorí nanovo) a pokračuj krokom 7.

**Ak si `tests.sql` už spustil cez phpMyAdmin a skončil chybou #2014:**
testy mohli prebehnúť len čiastočne. Znovu naimportuj `schema.sql`, potom
v záložke **SQL** zmaž testovacie procedúry, ktoré `schema.sql` nemaže:

```sql
DROP PROCEDURE IF EXISTS test_over;
DROP PROCEDURE IF EXISTS test_ocakavaj_chybu;
```

Over v kroku 5 (12 / 1 / 4 / 10) a pokračuj krokom 7.

## Krok 7: Naimportuj testovacie údaje

**Importovať** → `database/mysql/seed.sql`.

Vzniknú tieto účty (osoba_id podľa poradia v `seed.sql`):

| osoba_id | e-mail | rola |
|---|---|---|
| 1 | novak1@ucm.sk | študent |
| 2 | horvath2@ucm.sk | študent |
| 3 | kovacova4@trnava.sk | partner Mesto Trnava |
| 4 | mrazova5@ucm.sk | vyučujúci |
| 5 | kovacova3@trnava.sk | partner Mesto Trnava |
| 6 | javorova1@ucm.sk | správca |
| 7 | petras1@ucm.sk | správca |

## Krok 8: Zmeň heslá testovacích účtov

Heslá zo `seed.sql` sú v repe verejne (komentár na začiatku súboru) a doména
je verejná. Pred prvým nasadením ich zmeň aspoň pre účty, ktoré budeš
používať. Ostatné môžeš zablokovať.

1. Lokálne vygeneruj hash (XAMPP PHP). Text `NoveSilneHeslo` nahraď vlastným:

   ```powershell
   C:\xampp\php\php.exe -r "echo password_hash('NoveSilneHeslo', PASSWORD_DEFAULT), PHP_EOL;"
   ```

2. V phpMyAdmin → **SQL** (hash vlož celý, začína na `$2y$`):

   ```sql
   UPDATE prihlasovacie_ucty SET hash_hesla = '$2y$10$...' WHERE osoba_osoba_id = 1;  -- študent
   UPDATE prihlasovacie_ucty SET hash_hesla = '$2y$10$...' WHERE osoba_osoba_id = 6;  -- správca
   ```

3. Účty, ktoré nepotrebuješ, vypni:

   ```sql
   UPDATE prihlasovacie_ucty SET stav_uctu = 'zamietnuty'
   WHERE osoba_osoba_id IN (2, 3, 4, 5, 7);
   ```

   Backend prihlási iba účet so stavom `aktivny`. `zamietnuty` je hodnota,
   ktorú sám nastavuje pri zamietnutí registrácie. Návrat: `stav_uctu = 'aktivny'`.

## Krok 9: Pripoj backend

Pokračuj podľa [websupport-nasadenie.md](websupport-nasadenie.md):
balík z CI, `.env` zo šablóny `deploy/backend.env.example`, PHP 8.4,
nahratie a prepnutie koreňového adresára.

- `Database::connect` od vetvy `deploy` používa `DB_PORT` (WebSupport: 3317).
- Ak v kroku 3 `NOW()` nebolo v slovenskom čase, `Database::connect` musí po
  pripojení nastaviť časové pásmo relácie (`SET time_zone = ...`). Na
  serveri `db.r6.websupport.sk` je `CET` s letným časom, takže to netreba.

## Krok 10: Over z webu

Overenie API, prihlásenia a nedostupnosti `.env` je v kroku 6 v
[websupport-nasadenie.md](websupport-nasadenie.md).

## Riešenie problémov

**#1419 – SUPER privilege and binary logging is enabled.** MySQL s binárnym
logovaním nedovolí bežnému používateľovi vytvoriť trigger. Import sa zastaví
na prvom `CREATE TRIGGER`, takže nevzniknú ani ďalšie triggery a pohľad
`aktualna_dostupnost_vybavenia`. Bez pohľadu nefunguje katalóg vybavenia.

1. Spýtaj sa podpory WebSupportu, či vedia pre databázu povoliť vytváranie
   triggerov (`log_bin_trust_function_creators`).
2. Ak nie, aplikácia môže bežať aj bez triggerov. Backend kolízie kontroluje
   aj sám v PHP (`hasSpaceConflict`, `findOverlappingEquipmentReservations`,
   v transakcii so zamknutím riadkov). Triggery sú druhá vrstva ochrany.
   Postup:
   - z kópie `schema.sql` vymaž všetkých 10 blokov `CREATE TRIGGER … END$$`
     (riadky 427–523 v aktuálnej verzii). Riadok `DELIMITER ;` za nimi
     (riadok 525) a pohľad pod ním ponechaj,
   - naimportuj ju znovu,
   - over v kroku 5: 0 triggerov, ostatné sedí.
   - Test v kroku 6 v tomto prípade zlyhá na kolíziách, to je očakávané.
   - Kontrola exkluzivity rolí (napr. študent nesmie byť partner) potom
     neplatí. Pri seed údajoch to nevadí.

**#1044 / #1142 – access denied pri CREATE PROCEDURE alebo CREATE VIEW.**
Používateľ databázy nemá všetky práva. WebAdmin → Databázy → databáza →
Používatelia → nastav práva **všetky**.

**Chyba syntaxe pri `DELIMITER`.** Skript bol vložený do okna SQL. Použi
záložku **Importovať** so súborom.

**Rozbitá diakritika.** Pri importe nebolo zvolené kódovanie súboru utf-8.
Znovu naimportuj `schema.sql` a `seed.sql`.

**Backend vracia 503 „Služba je momentálne nedostupná“.** Skontroluj
`DB_HOST` a `DB_PORT` v `.env`. Over, či je už nasadená oprava `DB_PORT`
v `Database.php`. Chyba sa zapisuje do PHP error logu na hostingu.

**Pripojenie z domáceho počítača.** Návody WebSupportu ukazujú aj MySQL
Workbench (server a port z kroku 2). Či je externý prístup povolený
z ľubovoľnej IP, návody neuvádzajú. Klient `mysql.exe` z XAMPP je klient
MariaDB a k MySQL 8 sa nemusí vedieť prihlásiť (`caching_sha2_password`).
Použi Workbench.

## Zdroje

- [Vytváranie databáz – WebSupport](https://www.websupport.sk/podpora/kb/vytvaranie-databaz/)
- [Prihlasovacie údaje do databázy](https://www.websupport.sk/podpora/kb/prihlasovacie-udaje-do-databazy/)
- [Pripojenie databázy na webovú aplikáciu](https://www.websupport.sk/podpora/kb/pripojenie-databazy-na-webovu-aplikaciu/)
- [Import databáz](https://websupport.sk/podpora/kb/import-databaz)
- [Prihlásenie k databáze cez MySQL Workbench](https://www.websupport.sk/podpora/kb/prihlasenie-k-databaze-cez-mysql-workbench/)
- [Napojenie WordPress na inú databázu (príklady serverov a portov)](https://www.websupport.sk/podpora/kb/napojenie-wordpress-na-inu-databazu/)
- [Technická špecifikácia hostingu](https://www.websupport.sk/en/the-hosting-technical-description)
