
# SmartLab – API katalógu priestorov a vybavenia

## 1. Účel dokumentácie

Dokumentácia opisuje REST API určené na načítanie
katalógu priestorov a vybavenia systému SmartLab.

API poskytuje údaje z databázy MySQL vo formáte JSON
a slúži predovšetkým na prepojenie backendu
s frontendovou aplikáciou Angular.

Implementácia zahŕňa:

- načítanie zoznamu priestorov,
- načítanie detailu priestoru,
- načítanie zoznamu vybavenia,
- načítanie detailu vybavenia,
- zobrazenie otváracích hodín priestorov,
- zobrazenie aktuálnej dostupnosti vybavenia,
- validáciu identifikátorov,
- jednotné spracovanie chybových odpovedí.

## 2. Použité technológie

- PHP 8.4
- MySQL
- PDO
- REST API
- JSON
- Apache

Backend je implementovaný bez použitia PHP frameworku.

## 3. Architektúra

Implementácia využíva oddelenie smerovania požiadaviek,
aplikačnej logiky a prístupu k databáze.

Tok spracovania požiadavky:

HTTP Request
    -> Router
    -> Controller
    -> Repository
    -> MySQL
    -> JSON Response

### 3.1 Štruktúra súborov

```text
backend/
├── app/
│   ├── Controllers/
│   │   ├── SpaceController.php
│   │   └── EquipmentController.php
│   ├── Repositories/
│   │   ├── SpaceRepository.php
│   │   └── EquipmentRepository.php
│   └── Core/
│       ├── Database.php
│       ├── Env.php
│       ├── Response.php
│       └── Router.php
└── public/
    └── index.php
```

### 3.2 Zodpovednosti jednotlivých vrstiev

| Vrstva | Zodpovednosť |
|---|---|
| Router | Smerovanie HTTP požiadaviek |
| Controller | Validácia vstupov a formátovanie odpovedí |
| Repository | Prístup k databáze a vykonávanie SQL dotazov |
| Database | Vytvorenie PDO pripojenia |
| Env | Načítanie konfigurácie prostredia |
| Response | Generovanie JSON a HTTP odpovedí |

## 4. Základná URL

Lokálne vývojové prostredie:

```text
http://smartlab.local
```

Pri integrácii s frontendom sa odporúča používať
relatívne cesty začínajúce `/api/` a nakonfigurovať
vývojový proxy server Angularu.

## 5. Prehľad endpointov

| Metóda | Endpoint | Popis |
|---|---|---|
| GET | /api/spaces | Zoznam priestorov |
| GET | /api/spaces/{id} | Detail priestoru |
| GET | /api/equipment | Zoznam vybavenia |
| GET | /api/equipment/{id} | Detail vybavenia |

Všetky uvedené endpointy sú určené iba na čítanie.

Aktuálna implementácia umožňuje ich použitie
aj bez prihlásenia používateľa.

## 6. Katalóg priestorov

### 6.1 Zoznam priestorov

```http
GET /api/spaces
```

Endpoint vráti všetky priestory zoradené podľa názvu.

HTTP status: `200 OK`

Príklad odpovede (skrátený zoznam):

```json
{
    "data": [
        {
            "id": 1,
            "name": "Zasadacka A",
            "type": "zasadacka",
            "location": "1. poschodie",
            "capacity": 14,
            "description": "Zasadacka urcena na porady, stretnutia a skupinove aktivity.",
            "openingHours": {
                "monday": "08:00-19:00",
                "tuesday": "08:00-19:00",
                "wednesday": "08:00-19:00",
                "thursday": "08:00-19:00",
                "friday": "08:00-19:00",
                "saturday": "08:00-17:00",
                "sunday": "zatvorene"
            }
        }
    ]
}
```

Ak databáza neobsahuje žiadne priestory,
endpoint vráti prázdne pole:

```json
{
    "data": []
}
```

### 6.2 Detail priestoru

```http
GET /api/spaces/1
```

Endpoint vráti jeden priestor podľa identifikátora.

HTTP status: `200 OK`

```json
{
    "data": {
        "id": 1,
        "name": "Zasadacka A",
        "type": "zasadacka",
        "location": "1. poschodie",
        "capacity": 14,
        "description": "Zasadacka urcena na porady, stretnutia a skupinove aktivity.",
        "openingHours": {
            "monday": "08:00-19:00",
            "tuesday": "08:00-19:00",
            "wednesday": "08:00-19:00",
            "thursday": "08:00-19:00",
            "friday": "08:00-19:00",
            "saturday": "08:00-17:00",
            "sunday": "zatvorene"
        }
    }
}
```

### 6.3 Dátový model priestoru

| Atribút | Typ | Význam |
|---|---|---|
| id | integer | Identifikátor priestoru |
| name | string | Názov priestoru |
| type | string | Typ priestoru |
| location | string | Umiestnenie priestoru |
| capacity | integer | Kapacita priestoru |
| description | string | Popis priestoru |
| openingHours | object | Otváracie hodiny |

Objekt `openingHours` obsahuje sedem atribútov:

- monday
- tuesday
- wednesday
- thursday
- friday
- saturday
- sunday

Otváracie hodiny sa prenášajú v textovom formáte
uloženom v databáze, napríklad `08:00-19:00`.

Hodnota `zatvorene` označuje deň,
počas ktorého priestor nie je otvorený.

Otváracie hodiny nevyjadrujú obsadenosť priestoru
existujúcimi rezerváciami.

### 6.4 Zdroj údajov

Údaje sú získavané z databázovej tabuľky `PRIESTOR`.

Databázové názvy stĺpcov sú v controlleri
transformované na anglické názvy atribútov REST API.

## 7. Katalóg vybavenia

### 7.1 Zoznam vybavenia

```http
GET /api/equipment
```

Endpoint vráti všetko vybavenie zoradené podľa názvu.

HTTP status: `200 OK`

Príklad odpovede (skrátený zoznam):

```json
{
    "data": [
        {
            "id": 1,
            "name": "Kamera Canon EOS",
            "type": "kamera",
            "usageOptions": "video produkcia, fotografovanie, livestream",
            "description": "Digitalna kamera urcena na tvorbu multimedialneho obsahu.",
            "totalQuantity": 5,
            "damagedQuantity": 0,
            "availableQuantity": 5
        }
    ]
}
```

Ak databáza neobsahuje žiadne vybavenie,
endpoint vráti prázdne pole:

```json
{
    "data": []
}
```

### 7.2 Detail vybavenia

```http
GET /api/equipment/1
```

Endpoint vráti detail vybavenia podľa identifikátora.

HTTP status: `200 OK`

```json
{
    "data": {
        "id": 1,
        "name": "Kamera Canon EOS",
        "type": "kamera",
        "usageOptions": "video produkcia, fotografovanie, livestream",
        "description": "Digitalna kamera urcena na tvorbu multimedialneho obsahu.",
        "totalQuantity": 5,
        "damagedQuantity": 0,
        "availableQuantity": 5
    }
}
```

### 7.3 Dátový model vybavenia

| Atribút | Typ | Význam |
|---|---|---|
| id | integer | Identifikátor vybavenia |
| name | string | Názov vybavenia |
| type | string | Typ vybavenia |
| usageOptions | string | Možnosti použitia |
| description | string | Popis vybavenia |
| totalQuantity | integer | Celkový počet kusov |
| damagedQuantity | integer | Počet poškodených kusov |
| availableQuantity | integer | Aktuálne dostupný počet kusov |

### 7.4 Zdroj údajov

Údaje sú získavané z databázovej tabuľky:

- `VYBAVENIE`

Aktuálna dostupnosť je získavaná z databázového pohľadu:

- `AKTUALNA_DOSTUPNOST_VYBAVENIA`

Tabuľka a pohľad sú prepojené prostredníctvom
identifikátora `vybavenie_id`.

Backend nepoužíva na určenie aktuálnej dostupnosti
priamo stĺpec `dostupne_mnozstvo` tabuľky `VYBAVENIE`.

## 8. Aktuálna dostupnosť vybavenia

Databázový pohľad vypočítava dostupnosť podľa vzťahu:

```text
Dostupné množstvo =
    celkové množstvo
    - poškodené množstvo
    - množstvo v prebiehajúcich schválených rezerváciách
```

Pri výpočte sa zohľadňujú rezervácie:

- so stavom `schvalena`,
- ktorých začiatok už nastal,
- ktorých koniec ešte nenastal.

Príklad:

| Údaj | Množstvo |
|---|---:|
| Celkové množstvo | 10 |
| Poškodené množstvo | 1 |
| Aktuálne rezervované množstvo | 0 |
| Dostupné množstvo | 9 |

### 8.1 Obmedzenie aktuálnej dostupnosti

Atribút `availableQuantity` predstavuje dostupnosť
v aktuálnom okamihu podľa databázového času.

Nepredstavuje dostupnosť v budúcom termíne.

Pri vytváraní a schvaľovaní rezervácií bude potrebné
samostatne kontrolovať dostupnosť v požadovanom
časovom intervale.

Údaj z katalógu preto nemožno považovať
za potvrdenie dostupnosti budúcej rezervácie.

## 9. Formát API odpovedí

### 9.1 Úspešná odpoveď

Zoznam položiek:

```json
{
    "data": []
}
```

Detail položky:

```json
{
    "data": {}
}
```

### 9.2 Chybová odpoveď

```json
{
    "error": {
        "code": "ERROR_CODE",
        "message": "Popis chyby."
    }
}
```

Content-Type odpovedí:

```text
application/json; charset=utf-8
```

Frontend môže pri spracovaní chýb používať
HTTP status a atribút `error.code`.

Atribút `error.message` obsahuje textový popis chyby.

## 10. HTTP statusy a chybové kódy

| HTTP status | Kód | Význam |
|---|---|---|
| 200 | - | Úspešné načítanie údajov |
| 400 | INVALID_SPACE_ID | Neplatný identifikátor priestoru |
| 400 | INVALID_EQUIPMENT_ID | Neplatný identifikátor vybavenia |
| 404 | SPACE_NOT_FOUND | Priestor neexistuje |
| 404 | EQUIPMENT_NOT_FOUND | Vybavenie neexistuje |
| 503 | SERVICE_UNAVAILABLE | Služba je nedostupná |

### 10.1 Neplatný identifikátor priestoru

```http
GET /api/spaces/abc
```

HTTP status: `400 Bad Request`

```json
{
    "error": {
        "code": "INVALID_SPACE_ID",
        "message": "ID priestoru musí byť kladné celé číslo."
    }
}
```

### 10.2 Neexistujúci priestor

```http
GET /api/spaces/999999
```

HTTP status: `404 Not Found`

```json
{
    "error": {
        "code": "SPACE_NOT_FOUND",
        "message": "Požadovaný priestor neexistuje."
    }
}
```

### 10.3 Neplatný identifikátor vybavenia

```http
GET /api/equipment/abc
```

HTTP status: `400 Bad Request`

```json
{
    "error": {
        "code": "INVALID_EQUIPMENT_ID",
        "message": "ID vybavenia musí byť kladné celé číslo."
    }
}
```

### 10.4 Neexistujúce vybavenie

```http
GET /api/equipment/999999
```

HTTP status: `404 Not Found`

```json
{
    "error": {
        "code": "EQUIPMENT_NOT_FOUND",
        "message": "Požadované vybavenie neexistuje."
    }
}
```

### 10.5 Nedostupnosť služby

HTTP status: `503 Service Unavailable`

```json
{
    "error": {
        "code": "SERVICE_UNAVAILABLE",
        "message": "Služba je momentálne nedostupná."
    }
}
```

Táto odpoveď je implementovaná pre zachytené
výnimky typu RuntimeException pri spracovaní
katalógových požiadaviek.

## 11. Bezpečnosť

Implementácia využíva nasledujúce opatrenia:

- validácia identifikátorov z URL,
- kontrola kladných celočíselných hodnôt,
- parametrizované SQL dotazy pri načítaní detailu,
- PDO prepared statements,
- konfigurácia databázového pripojenia cez `.env`,
- nezverejňovanie prihlasovacích údajov databázy,
- zaznamenávanie zachytených výnimiek do logu,
- jednotné chybové odpovede bez detailov SQL výnimiek.

Verejné katalógové endpointy neposkytujú osobné údaje
používateľov ani identifikátory priradených správcov.

Operácie vytvárania, úpravy a odstraňovania zdrojov
nie sú súčasťou tejto implementácie.

## 12. Integrácia s frontendom

Frontend musí zohľadniť nasledujúce vlastnosti API:

- zoznamy sú uložené v poli `data`,
- detail je uložený v objekte `data`,
- identifikátory sú číselné hodnoty,
- kapacita a množstvá sú číselné hodnoty,
- názvy atribútov používajú anglické pomenovania,
- názvy atribútov používajú konvenciu camelCase,
- atribút `type` predstavuje databázový typ zdroja,
  napríklad `zasadacka`, `kamera` alebo `notebook`,
- dostupnosť vybavenia predstavuje aktuálny stav.

Identifikátory priestorov a vybavenia pochádzajú
z dvoch samostatných databázových tabuliek.

Priestor a vybavenie preto môžu mať rovnaké ID.
Frontend ich musí rozlišovať aj podľa druhu zdroja.

Presné mapovanie frontendových modelov na API
bude predmetom integračného testovania.

## 13. Pravidlá budúcich rezervácií

Na základe dohody v tíme bude pri implementácii
rezervačného systému platiť:

- počet správcov nebude umelo obmedzený,
- prekrývanie používateľských rolí zostáva zachované,
- každý správca musí spravovať aspoň jeden zdroj,
- všetky položky jednej rezervácie musia patriť
  rovnakému správcovi,
- pri rezervovaní zdrojov rôznych správcov
  používateľ vytvorí samostatné rezervácie,
- rezerváciu schvaľuje alebo zamieta príslušný správca,
- priradenie správcu sa zisťuje z databázy.

Tieto pravidlá zatiaľ nie sú implementované
v katalógových endpointoch.

Budú súčasťou implementácie rezervačného systému.

## 14. Testovanie

Dátum testovania: 06.12.2026

Testovacie prostredie:

- Windows
- Apache 2.4.62
- PHP 8.4.0
- MySQL
- lokálna databáza SmartLab
- curl
- PHP CLI

### 14.1 Syntaktické kontroly

Pomocou príkazu `php -l` boli úspešne skontrolované:

- SpaceRepository.php
- SpaceController.php
- EquipmentRepository.php
- EquipmentController.php
- index.php

### 14.2 Testovanie repository

| Test | Očakávaný výsledok | Stav |
|---|---|---|
| SpaceRepository::findAll() | 8 priestorov | OK |
| SpaceRepository::findById(1) | Detail priestoru | OK |
| SpaceRepository::findById(999999) | NULL | OK |
| EquipmentRepository::findAll() | 14 položiek | OK |
| EquipmentRepository::findById(1) | Detail vybavenia | OK |
| EquipmentRepository::findById(999999) | NULL | OK |

Výsledok: 6/6 úspešných testov.

### 14.3 HTTP testovanie priestorov

| Endpoint | Očakávaný status | Výsledok |
|---|---|---|
| GET /api/spaces | 200 | OK |
| GET /api/spaces/1 | 200 | OK |
| GET /api/spaces/999999 | 404 | OK |
| GET /api/spaces/abc | 400 | OK |
| GET /api/spaces/0 | 400 | OK |
| GET /api/spaces/-1 | 400 | OK |

Výsledok: 6/6 úspešných testov.

### 14.4 HTTP testovanie vybavenia

| Endpoint | Očakávaný status | Výsledok |
|---|---|---|
| GET /api/equipment | 200 | OK |
| GET /api/equipment/1 | 200 | OK |
| GET /api/equipment/999999 | 404 | OK |
| GET /api/equipment/abc | 400 | OK |
| GET /api/equipment/0 | 400 | OK |
| GET /api/equipment/-1 | 400 | OK |

Výsledok: 6/6 úspešných testov.

### 14.5 Overenie dostupnosti vybavenia

Pri vybavení Raspberry Pi 5 boli získané hodnoty:

```json
{
    "totalQuantity": 10,
    "damagedQuantity": 1,
    "availableQuantity": 9
}
```

Bolo overené správne zohľadnenie poškodeného kusu.

Dynamické odpočítavanie množstva počas prebiehajúcej
schválenej rezervácie nebolo v rámci týchto
HTTP testov samostatne overené.

### 14.6 Súhrn testovania

| Oblasť | Výsledok |
|---|---|
| Syntaktické kontroly PHP | OK |
| Repository testy | 6/6 |
| HTTP testy priestorov | 6/6 |
| HTTP testy vybavenia | 6/6 |

Všetky vykonané základné testy boli úspešné.

## 15. Zostávajúce úlohy a obmedzenia

- Integrácia katalógov s Angular frontendom.
- Zosúladenie frontendových dátových modelov.
- Zlúčenie s autentifikačnou vetvou.
- Zosúladenie konfigurácie CORS a spracovania výnimiek.
- Testovanie pri výpadku databázy.
- Testovanie prázdnych katalógov.
- Overenie dostupnosti počas aktívnych rezervácií.
- Overenie databázového času a časového pásma.
- Implementácia dostupnosti v požadovanom termíne.
- Implementácia vytvárania rezervácií.
- Implementácia schvaľovania a zamietania rezervácií.
- Implementácia správy priestorov a vybavenia.

## 16. Stav implementácie

Vývojová vetva: `feature/spaces`

Implementačné commity:

- `277f0d4` - feat(spaces): implement database-backed space catalog
- `ce97ad4` - feat(equipment): implement equipment catalog and document catalog classes

Základné katalógové endpointy sú implementované
a lokálne otestované.

Implementácia je pripravená na kontrolu tímom
a následné integračné testovanie.
