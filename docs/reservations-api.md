# SmartLab – Rezervačné API

## 1. Účel dokumentácie

Dokumentácia opisuje REST API rezervačného systému SmartLab
určené na vytváranie, zobrazovanie, rušenie, schvaľovanie
a zamietanie rezervácií priestorov a vybavenia.

Backend je implementovaný v PHP s využitím databázy MySQL
a architektúry Controller – Service – Repository.

## 2. Základné informácie

Lokálna adresa backendu:

```text
http://smartlab.local
```

Základná cesta rezervačného API:

```text
/api/reservations
```

Formát požiadaviek a odpovedí: JSON.

Časové pásmo: Europe/Bratislava.

Formát dátumu a času:

```text
YYYY-MM-DD HH:mm:ss
```

Príklad:

```text
2027-01-15 09:00:00
```

Identifikátory rezervácií a zdrojov sú kladné celé čísla.

Rezervácie priestorov a vybavenia majú samostatné
identifikátory. Na jednoznačnú identifikáciu rezervácie
na frontende je preto potrebné používať kombináciu
typu rezervácie a jej ID.

## 3. Autentifikácia a bezpečnosť

Všetky rezervačné endpointy vyžadujú prihláseného
používateľa s aktívnym účtom a príslušným oprávnením.

Autentifikácia využíva PHP session a session cookie.

Pri požiadavkách, ktoré menia údaje, je potrebné
odoslať platný CSRF token.

HTTP hlavičky:

```http
Content-Type: application/json
Accept: application/json
X-CSRF-Token: <csrfToken>
```

CSRF token získava frontend z odpovede endpointu:

- POST /api/auth/login
- GET /api/auth/me

Pri komunikácii s backendom musí frontend zabezpečiť
odosielanie session cookie.

V Angulari je možné použiť nastavenie:

```typescript
{ withCredentials: true }
```

Pri lokálnom vývoji sa odporúča Angular proxy
a používanie relatívnych ciest /api.

Samotné withCredentials nemusí postačovať pri komunikácii
medzi rozdielnymi webovými lokalitami vzhľadom na
nastavenie SameSite session cookie.

Podrobnosti o autentifikácii sú uvedené v dokumente
[auth-api.md](auth-api.md).

## 4. Používateľské roly a oprávnenia

| Oprávnenie | Student | Teacher | Partner | Manager |
|---|---|---|---|---|
| reservations:create | Áno | Áno | Áno | Áno |
| reservations:read_own | Áno | Áno | Áno | Áno |
| reservations:cancel_own | Áno | Áno | Áno | Áno |
| reservations:read_assigned | Nie | Nie | Nie | Áno |
| reservations:approve | Nie | Nie | Nie | Áno |
| reservations:reject | Nie | Nie | Nie | Áno |

Interné názvy rolí:

- student
- teacher
- trnava_partner
- manager
- admin

Administrátorská rola je doplnková rola.

Používateľ môže mať viacero rolí. Jeho výsledné
oprávnenia predstavujú zjednotenie oprávnení
jednotlivých rolí.

Administrátorská rola sama osebe neumožňuje
schvaľovať rezervácie zdrojov iného správcu.

Frontend má zobrazovať dostupné akcie podľa
oprávnení používateľa.

Backend vykonáva nezávislú kontrolu oprávnení
pri každej požiadavke.

## 5. Prehľad endpointov

| Metóda | Endpoint | Oprávnenie |
|---|---|---|
| POST | /api/reservations/spaces | reservations:create |
| POST | /api/reservations/equipment | reservations:create |
| GET | /api/reservations/my | reservations:read_own |
| GET | /api/reservations/assigned | reservations:read_assigned |
| POST | /api/reservations/spaces/{id}/cancel | reservations:cancel_own |
| POST | /api/reservations/equipment/{id}/cancel | reservations:cancel_own |
| POST | /api/reservations/spaces/{id}/approve | reservations:approve |
| POST | /api/reservations/equipment/{id}/approve | reservations:approve |
| POST | /api/reservations/spaces/{id}/reject | reservations:reject |
| POST | /api/reservations/equipment/{id}/reject | reservations:reject |

## 6. Stavy rezervácií

API používa nasledujúce stavy:

| Stav | Význam |
|---|---|
| pending | Čaká na schválenie |
| approved | Schválená |
| rejected | Zamietnutá |
| cancelled | Zrušená |

Frontend pracuje výhradne s anglickými názvami stavov.

Povolené prechody medzi stavmi:

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> approved
    pending --> rejected
    pending --> cancelled
    approved --> cancelled
```

Schválenie a zamietnutie vykonáva príslušný správca.

Zrušenie vykonáva vlastník rezervácie za podmienok
uvedených v tejto dokumentácii.

Zamietnutú alebo zrušenú rezerváciu nie je možné
opätovne schváliť.

## 7. Vytvorenie rezervácie priestoru

### Endpoint

```http
POST /api/reservations/spaces
```

### Oprávnenie

```text
reservations:create
```

### Telo požiadavky

```json
{
    "spaceIds": [1],
    "purpose": "Praktické cvičenie",
    "start": "2027-01-15 09:00:00",
    "end": "2027-01-15 11:00:00"
}
```

### Parametre

| Parameter | Typ | Povinný | Význam |
|---|---|---|---|
| spaceIds | integer[] | Áno | Identifikátory priestorov |
| purpose | string | Áno | Účel rezervácie |
| start | string | Áno | Začiatok rezervácie |
| end | string | Áno | Koniec rezervácie |

### Úspešná odpoveď

HTTP 201 Created

```json
{
    "data": {
        "id": 101,
        "status": "pending"
    }
}
```

### Validačné pravidlá

- Zoznam priestorov nesmie byť prázdny.
- Identifikátory musia byť kladné celé čísla.
- Identifikátory sa nesmú opakovať.
- Všetky požadované priestory musia existovať.
- Všetky priestory musia patriť rovnakému správcovi.
- Účel rezervácie nesmie byť prázdny.
- Maximálna dĺžka účelu je 200 znakov.
- Dátum a čas musia mať požadovaný formát.
- Začiatok musí byť pred koncom rezervácie.
- Začiatok a koniec musia rešpektovať otváracie hodiny.
- Rezervácia nesmie kolidovať so schválenou
  rezerváciou rovnakého priestoru.

Čakajúce rezervácie samy osebe neblokujú priestor.

Dostupnosť sa opätovne kontroluje pri schvaľovaní.

Pri viacdňovej rezervácii aktuálna implementácia
kontroluje otváracie hodiny dňa začiatku a dňa konca.
Neoveruje samostatne každý deň medzi nimi.

## 8. Vytvorenie rezervácie vybavenia

### Endpoint

```http
POST /api/reservations/equipment
```

### Oprávnenie

```text
reservations:create
```

### Telo požiadavky

```json
{
    "items": [
        {
            "equipmentId": 1,
            "quantity": 2
        },
        {
            "equipmentId": 3,
            "quantity": 1
        }
    ],
    "purpose": "Realizácia školského projektu",
    "start": "2027-01-15 09:00:00",
    "end": "2027-01-15 12:00:00"
}
```

### Parametre

| Parameter | Typ | Povinný | Význam |
|---|---|---|---|
| items | object[] | Áno | Položky rezervácie |
| items[].equipmentId | integer | Áno | ID vybavenia |
| items[].quantity | integer | Áno | Požadované množstvo |
| purpose | string | Áno | Účel rezervácie |
| start | string | Áno | Začiatok rezervácie |
| end | string | Áno | Koniec rezervácie |

### Úspešná odpoveď

HTTP 201 Created

```json
{
    "data": {
        "id": 102,
        "status": "pending"
    }
}
```

### Validačné pravidlá

- Zoznam položiek nesmie byť prázdny.
- Identifikátory vybavenia musia byť kladné celé čísla.
- Množstvo musí byť kladné celé číslo.
- Rovnaké vybavenie sa nesmie v zozname opakovať.
- Všetko požadované vybavenie musí existovať.
- Všetko vybavenie musí patriť rovnakému správcovi.
- Účel rezervácie nesmie byť prázdny.
- Maximálna dĺžka účelu je 200 znakov.
- Začiatok musí byť pred koncom rezervácie.
- Požadované množstvo nesmie prekročiť dostupné množstvo.

### Výpočet dostupnosti

Dostupné množstvo sa vypočíta ako:

```text
Dostupné množstvo =
    celkové množstvo
    - poškodené množstvo
    - maximálne súčasne rezervované množstvo
```

Do výpočtu vstupujú schválené rezervácie,
ktoré sa časovo prekrývajú s požadovaným intervalom.

Backend zohľadňuje maximálne množstvo vybavenia
rezervovaného súčasne, nie jednoduchý súčet
všetkých prekrývajúcich sa rezervácií.

Príklad:

- Celkové množstvo: 10 ks.
- Poškodené množstvo: 1 ks.
- Maximálne súčasne rezervované množstvo: 4 ks.
- Dostupné množstvo: 5 ks.

Čakajúce rezervácie neblokujú dostupné množstvo.

Dostupnosť sa opätovne kontroluje pri schvaľovaní.

## 9. Zobrazenie vlastných rezervácií

### Endpoint

```http
GET /api/reservations/my
```

### Oprávnenie

```text
reservations:read_own
```

Identita používateľa sa získava zo session.

Frontend neposiela identifikátor používateľa.

Endpoint vracia vlastné rezervácie priestorov
aj vybavenia vrátane všetkých ich stavov.

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": [
        {
            "id": 101,
            "type": "space",
            "purpose": "Praktické cvičenie",
            "status": "pending",
            "start": "2027-01-15 09:00:00",
            "end": "2027-01-15 11:00:00",
            "createdAt": "2026-12-11 10:00:00",
            "decidedAt": null,
            "reason": null,
            "items": [
                {
                    "resourceId": 1,
                    "name": "Laboratórium",
                    "quantity": 1,
                    "order": 1
                }
            ]
        },
        {
            "id": 102,
            "type": "equipment",
            "purpose": "Školský projekt",
            "status": "approved",
            "start": "2027-01-16 09:00:00",
            "end": "2027-01-16 12:00:00",
            "createdAt": "2026-12-10 10:00:00",
            "decidedAt": "2026-12-11 08:00:00",
            "reason": null,
            "items": [
                {
                    "resourceId": 1,
                    "name": "Kamera Canon EOS",
                    "quantity": 2,
                    "order": 1
                }
            ]
        }
    ]
}
```

### Popis návratových údajov

| Pole | Typ | Význam |
|---|---|---|
| id | integer | ID rezervácie |
| type | string | space alebo equipment |
| purpose | string | Účel rezervácie |
| status | string | Stav rezervácie |
| start | string | Začiatok rezervácie |
| end | string | Koniec rezervácie |
| createdAt | string | Dátum vytvorenia |
| decidedAt | string/null | Dátum posledného rozhodnutia |
| reason | string/null | Dôvod zamietnutia alebo zrušenia |
| items | object[] | Položky rezervácie |

### Položka rezervácie

| Pole | Typ | Význam |
|---|---|---|
| resourceId | integer | ID zdroja |
| name | string | Názov zdroja |
| quantity | integer | Rezervované množstvo |
| order | integer | Poradie položky |

Pri rezervácii priestoru má quantity hodnotu 1.

Rezervácie sú zoradené podľa dátumu vytvorenia
od najnovšej po najstaršiu.

Ak používateľ nemá žiadne rezervácie:

```json
{
    "data": []
}
```

## 10. Zobrazenie rezervácií pridelených správcovi

### Endpoint

```http
GET /api/reservations/assigned
```

### Oprávnenie

```text
reservations:read_assigned
```

Identita správcu sa získava zo session.

Endpoint vracia rezervácie zdrojov, ktoré patria
prihlásenému správcovi.

Všetky položky jednej rezervácie musia patriť
danému správcovi.

Endpoint vracia rezervácie vo všetkých stavoch.

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": [
        {
            "id": 101,
            "type": "space",
            "purpose": "Praktické cvičenie",
            "status": "pending",
            "start": "2027-01-15 09:00:00",
            "end": "2027-01-15 11:00:00",
            "createdAt": "2026-12-11 10:00:00",
            "decidedAt": null,
            "reason": null,
            "requester": {
                "id": 1,
                "firstName": "Ján",
                "lastName": "Novák"
            },
            "items": [
                {
                    "resourceId": 1,
                    "name": "Laboratórium",
                    "quantity": 1,
                    "order": 1
                }
            ]
        }
    ]
}
```

Oproti zoznamu vlastných rezervácií obsahuje
odpoveď aj objekt requester.

| Pole | Typ | Význam |
|---|---|---|
| requester.id | integer | ID žiadateľa |
| requester.firstName | string | Meno žiadateľa |
| requester.lastName | string | Priezvisko žiadateľa |

Ak správca nemá žiadne pridelené rezervácie:

```json
{
    "data": []
}
```

## 11. Zrušenie rezervácie

### Endpointy

```http
POST /api/reservations/spaces/{id}/cancel
POST /api/reservations/equipment/{id}/cancel
```

### Oprávnenie

```text
reservations:cancel_own
```

### Telo požiadavky

```json
{
    "reason": "Zmena termínu praktického cvičenia."
}
```

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": {
        "id": 101,
        "type": "space",
        "status": "cancelled"
    }
}
```

### Podmienky zrušenia

- Rezervácia musí existovať.
- Používateľ musí byť vlastníkom rezervácie.
- Rezervácia musí byť v stave pending alebo approved.
- Rezervácia sa ešte nesmie začať.
- Dôvod zrušenia je povinný.
- Maximálna dĺžka dôvodu je 500 znakov.

Zrušená rezervácia zostáva uložená v databáze.

Zrušením schválenej rezervácie sa uvoľní rezervovaný
priestor alebo množstvo vybavenia.

## 12. Schválenie rezervácie

### Endpointy

```http
POST /api/reservations/spaces/{id}/approve
POST /api/reservations/equipment/{id}/approve
```

### Oprávnenie

```text
reservations:approve
```

Telo požiadavky nie je potrebné.

Platný CSRF token je povinný.

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": {
        "id": 101,
        "type": "space",
        "status": "approved"
    }
}
```

### Podmienky schválenia

- Rezervácia musí existovať.
- Rezervácia musí byť v stave pending.
- Rezervácia sa ešte nesmie začať.
- Správca musí spravovať všetky položky rezervácie.
- Priestor musí byť stále dostupný.
- Pri rezervácii priestoru sa opätovne kontrolujú
  otváracie hodiny.
- Pri rezervácii vybavenia musí byť dostupné
  požadované množstvo.

Pri schválení sa uloží identifikátor správcu
a dátum rozhodnutia.

Schválenie rezervácie sa vykonáva v databázovej
transakcii.

Ak už zdroj nie je dostupný, schválenie zlyhá
a rezervácia zostáva v stave pending.

## 13. Zamietnutie rezervácie

### Endpointy

```http
POST /api/reservations/spaces/{id}/reject
POST /api/reservations/equipment/{id}/reject
```

### Oprávnenie

```text
reservations:reject
```

### Telo požiadavky

```json
{
    "reason": "Požadovaný zdroj nie je dostupný."
}
```

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": {
        "id": 101,
        "type": "space",
        "status": "rejected"
    }
}
```

### Podmienky zamietnutia

- Rezervácia musí existovať.
- Rezervácia musí byť v stave pending.
- Správca musí spravovať všetky položky rezervácie.
- Dôvod zamietnutia je povinný.
- Maximálna dĺžka dôvodu je 500 znakov.

Na rozdiel od schválenia je možné zamietnuť
aj čakajúcu rezerváciu, ktorej termín už uplynul.

Pri zamietnutí sa uloží identifikátor správcu,
dátum rozhodnutia a dôvod zamietnutia.

Zamietnutá rezervácia zostáva uložená v databáze.

## 14. Časové kolízie

Dva časové intervaly sa prekrývajú, ak platí:

```text
existingStart < requestedEnd
AND
existingEnd > requestedStart
```

Rezervácie, ktoré na seba bezprostredne nadväzujú,
sa nepovažujú za kolidujúce.

Príklad:

| Existujúca rezervácia | Nová rezervácia | Kolízia |
|---|---|---|
| 09:00 – 11:00 | 10:00 – 12:00 | Áno |
| 09:00 – 11:00 | 11:00 – 13:00 | Nie |
| 09:00 – 11:00 | 07:00 – 09:00 | Nie |
| 09:00 – 11:00 | 09:00 – 11:00 | Áno |

Pri vybavení časový prekryv nemusí znamenať
nedostupnosť, pokiaľ je k dispozícii dostatočné
množstvo vybavenia.

## 15. Rezervácie zdrojov rôznych správcov

Jedna rezervácia môže obsahovať viacero zdrojov,
ale všetky musia patriť rovnakému správcovi.

Ak používateľ požaduje zdroje rôznych správcov,
je potrebné vytvoriť samostatné rezervácie.

Príklad:

```text
Rezervácia A:
    Priestor 1
    Priestor 3
    Správca A

Rezervácia B:
    Priestor 2
    Správca B
```

Rezervácie priestorov a vybavenia sa vytvárajú
samostatnými endpointmi.

Každá rezervácia má vlastný stav a samostatný
schvaľovací proces.

## 16. Chybové odpovede

API používa jednotný formát chybových odpovedí.

```json
{
    "error": {
        "code": "INVALID_INPUT",
        "message": "Popis chyby."
    }
}
```

### HTTP stavové kódy

| HTTP stav | Význam |
|---|---|
| 200 | Úspešná požiadavka |
| 201 | Rezervácia bola vytvorená |
| 400 | Neplatné údaje alebo porušenie pravidiel |
| 401 | Používateľ nie je prihlásený alebo nemá aktívny účet |
| 403 | Nedostatočné oprávnenie, neplatný CSRF alebo nepovolený origin |
| 404 | Požadovaná cesta neexistuje |
| 405 | Nepodporovaná HTTP metóda |
| 415 | Nepodporovaný Content-Type |
| 500 | Neočakávaná chyba servera |
| 503 | Databázová služba nie je dostupná |

Pri neexistujúcej rezervácii alebo rezervácii,
s ktorou používateľ nemôže vykonať požadovanú
operáciu, môže API vrátiť HTTP 400.

Frontend nemá predpokladať, že neexistujúce ID
rezervácie vždy znamená HTTP 404.

### Príklad validačnej chyby

HTTP 400 Bad Request

```json
{
    "error": {
        "code": "INVALID_INPUT",
        "message": "Priestor nie je v pozadovanom termine dostupny."
    }
}
```

### Príklad neprihláseného používateľa

HTTP 401 Unauthorized

```json
{
    "error": {
        "code": "UNAUTHENTICATED",
        "message": "Používateľ nie je prihlásený."
    }
}
```

Frontend má spracovávať HTTP stav a error.code.

Pole error.message obsahuje textový popis chyby.
Nemá sa používať ako stabilný identifikátor
konkrétneho typu chyby.

## 17. Databázové transakcie a súbežné požiadavky

Vytváranie, rušenie, schvaľovanie a zamietanie
rezervácií využíva databázové transakcie.

Backend využíva:

- Databázové zámky SELECT FOR UPDATE.
- Kontrolu dostupnosti v rámci transakcie.
- Deterministické poradie zamykania zdrojov.
- Podmienené aktualizácie stavov rezervácií.
- Rollback pri neúspešnej operácii.

Pri schvaľovaní a zamietaní rezervácií backend
ošetruje databázový deadlock MySQL s kódom 1213.

Operácia sa môže vykonať najviac trikrát,
vrátane prvého pokusu.

Medzi opakovanými pokusmi je krátke náhodné
časové oneskorenie.

Tým sa znižuje riziko zlyhania pri súbežných
požiadavkách viacerých správcov.

Opakovanie transakcie neznamená úplné odstránenie
možnosti vzniku databázového deadlocku.

## 18. Odporúčania pre frontend

Frontend by mal:

1. Získavať identitu a oprávnenia z autentifikačného API.
2. Odosielať session cookie pri požiadavkách.
3. Odosielať CSRF token pri operáciách meniacich údaje.
4. Používať anglické názvy stavov rezervácií.
5. Rozlišovať rezervácie podľa kombinácie type a id.
6. Zobrazovať akcie podľa oprávnení a stavu rezervácie.
7. Kontrolovať povinné údaje pred odoslaním.
8. Zobrazovať chybové odpovede backendu.
9. Po úspešnej operácii obnoviť zoznam rezervácií.
10. Počas spracovania požiadavky zabrániť opakovanému
    odoslaniu rovnakého formulára.
11. Pri zrušení alebo zamietnutí vyžadovať dôvod.
12. Pri schvaľovaní počítať s možnou zmenou dostupnosti.

Validácia na frontende nenahrádza validáciu backendu.

### Odporúčané TypeScript typy

```typescript
export type ReservationType = 'space' | 'equipment';

export type ReservationStatus =
    | 'pending'
    | 'approved'
    | 'rejected'
    | 'cancelled';

export interface ReservationItem {
    resourceId: number;
    name: string;
    quantity: number;
    order: number;
}

export interface ReservationRequester {
    id: number;
    firstName: string;
    lastName: string;
}

export interface Reservation {
    id: number;
    type: ReservationType;
    purpose: string;
    status: ReservationStatus;
    start: string;
    end: string;
    createdAt: string;
    decidedAt: string | null;
    reason: string | null;
    items: ReservationItem[];
    requester?: ReservationRequester;
}

export interface CreateSpaceReservationRequest {
    spaceIds: number[];
    purpose: string;
    start: string;
    end: string;
}

export interface EquipmentReservationItem {
    equipmentId: number;
    quantity: number;
}

export interface CreateEquipmentReservationRequest {
    items: EquipmentReservationItem[];
    purpose: string;
    start: string;
    end: string;
}

export interface ReservationReasonRequest {
    reason: string;
}

export interface ApiResponse<T> {
    data: T;
}

export interface ApiError {
    error: {
        code: string;
        message: string;
    };
}
```

Tieto typy predstavujú odporúčaný dátový kontrakt
pre komunikáciu s backendom.

Nie sú povinnou vnútornou štruktúrou Angular aplikácie.

## 19. Architektúra implementácie

### ReservationController

Umiestnenie:

```text
backend/app/Controllers/ReservationController.php
```

Zodpovednosť:

- Spracovanie HTTP požiadaviek.
- Kontrola oprávnení.
- Kontrola vstupných údajov.
- Volanie servisnej vrstvy.
- Vytváranie JSON odpovedí.

### ReservationService

Umiestnenie:

```text
backend/app/Services/ReservationService.php
```

Zodpovednosť:

- Implementácia doménových pravidiel.
- Kontrola dostupnosti zdrojov.
- Kontrola časových intervalov.
- Kontrola otváracích hodín.
- Kontrola vlastníctva rezervácií.
- Kontrola pridelenia zdrojov správcom.
- Riadenie databázových transakcií.
- Ošetrenie súbežného rozhodovania.
- Transformácia údajov do formátu API.

### ReservationRepository

Umiestnenie:

```text
backend/app/Repositories/ReservationRepository.php
```

Zodpovednosť:

- Komunikácia s databázou MySQL.
- Vyhľadávanie rezervácií a zdrojov.
- Vytváranie rezervácií a ich položiek.
- Aktualizácia stavov rezervácií.
- Databázové kontroly časových kolízií.
- Zamykanie databázových záznamov.

### Routing

Umiestnenie:

```text
backend/public/index.php
```

Zodpovednosť:

- Registrácia API endpointov.
- Vytváranie závislostí jednotlivých vrstiev.
- Globálne bezpečnostné kontroly.
- Smerovanie HTTP požiadaviek.

## 20. Testovanie

Rezervačný modul bol testovaný na troch úrovniach:

- Repository – komunikácia s databázou.
- Service – doménové a validačné pravidlá.
- HTTP API – požiadavky, odpovede a bezpečnosť.

Testované oblasti:

- Vytváranie rezervácií priestorov.
- Vytváranie rezervácií vybavenia.
- Validácia vstupných údajov.
- Kontrola dostupnosti.
- Kontrola otváracích hodín.
- Časové kolízie.
- Výpočet dostupného množstva vybavenia.
- Vlastné rezervácie používateľa.
- Rezervácie pridelené správcovi.
- Rušenie rezervácií.
- Schvaľovanie a zamietanie rezervácií.
- Kontrola autentifikácie a oprávnení.
- Kontrola CSRF tokenov.
- Databázové transakcie a rollback.
- Súbežné schvaľovanie rezervácií.
- Odstránenie testovacích údajov.

V záverečných behoch testov rezervačného modulu pred integráciou aktualizovanej databázovej schémy bolo úspešných 295 kontrol.

### Regresné testovanie po integrácii databázovej schémy

Dňa 15. 12. 2026 bolo vykonané regresné testovanie nad aktualizovanou databázovou schémou v prostredí MySQL 9.1.0.

Výsledky integračného testovania:

- Úspešné overenie všetkých 10 rezervačných endpointov.
- Overenie vytvárania, zobrazovania, schvaľovania, zamietania a rušenia rezervácií.
- Overenie autentifikácie, oprávnení a ochrany pomocou CSRF tokenov.
- Overenie časových kolízií a dostupného množstva vybavenia.
- Overenie uložených stavov rezervácií a dôvodov zamietnutia a zrušenia.
- Úspešné vykonanie všetkých 25 kontrol databázového testovacieho skriptu `database/mysql/tests.sql`.
- Úspešné overenie súbežného schvaľovania kolíznych rezervácií priestorov a vybavenia.
- Overenie ukončenia databázových transakcií.
- Odstránenie vytvorených testovacích údajov.

Pri súbežnom schvaľovaní bola v oboch prípadoch schválená iba jedna z dvoch kolíznych rezervácií. Druhá rezervácia zostala v stave `pending`. Žiadny testovací proces neskončil neošetrenou databázovou chybou ani s otvorenou transakciou.

Aktivácia mechanizmu opakovania transakcie pri deadlocku nebola počas regresného testovania samostatne zaznamenávaná.

Regresné testovanie API a súbežných transakcií prebiehalo nad lokálnou databázou `smartlab_test`. Samostatné databázové testy prebiehali nad dočasnou databázou `smartlab_db_tests`.

Počas regresného testovania neboli potrebné dodatočné úpravy integrovaného produkčného PHP kódu.

Regresné testovanie predstavovalo overenie kompatibility s aktualizovanou databázovou schémou, nie úplné zopakovanie všetkých pôvodných 295 kontrol.

## 21. Aktuálne obmedzenia

Aktuálna implementácia nezahŕňa:

- Synchronizáciu s Google Calendar.
- Synchronizáciu s Microsoft Outlook.
- Automatické e-mailové notifikácie.
- Úpravu existujúcej rezervácie.
- Automatické rozdelenie rezervácie medzi správcov.
- Samostatnú históriu všetkých zmien stavov.
- Stránkovanie zoznamov rezervácií.

Pri zmene stavu sa aktualizuje dátum posledného
rozhodnutia a príslušný dôvod.

Časové údaje sa prenášajú ako lokálny dátum a čas
bez explicitného UTC offsetu.

Minimálny predstih vytvorenia rezervácie,
maximálna dĺžka rezervácie a presné pravidlá
viacdňových rezervácií zatiaľ nie sú definitívne
dohodnuté.

Aktuálna implementácia samostatne nerieši
nejednoznačné lokálne časy pri zmene letného
a zimného času.

Kompatibilita s aktualizovanou databázovou schémou
bola overená regresným testovaním.

Integrácia s frontendovou aplikáciou podlieha
ďalšiemu overeniu.

## 22. Záver

Rezervačné API poskytuje základnú funkcionalitu
rezervačného systému SmartLab vrátane správy
rezervácií priestorov a vybavenia.

Backend zabezpečuje kontrolu oprávnení,
doménových pravidiel, dostupnosti zdrojov
a konzistencie databázových údajov.

Dokumentácia slúži ako podklad pre integráciu
frontendovej aplikácie s backendom.