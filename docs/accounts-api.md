# SmartLab – Registračné API a správa používateľských účtov

## 1. Účel dokumentácie

Dokumentácia opisuje REST API určené na registráciu
nových používateľov, zobrazenie čakajúcich účtov
a ich schvaľovanie alebo zamietanie administrátorom.

Registračný modul nadväzuje na existujúci systém
autentifikácie a autorizácie.

Podrobnosti o autentifikácii sú uvedené v dokumente
[auth-api.md](auth-api.md).

## 2. Základné informácie

Lokálna adresa backendu:

```text
http://smartlab.local
```

Formát požiadaviek a odpovedí: JSON.

Identifikátory používateľov sú kladné celé čísla.

API používa anglické názvy používateľských rolí,
oprávnení a stavov účtov.

## 3. Prehľad endpointov

| Metóda | Endpoint | Oprávnenie |
|---|---|---|
| POST | /api/auth/register | Verejný endpoint |
| GET | /api/accounts/pending | accounts:read_pending |
| POST | /api/accounts/{id}/approve | accounts:approve |
| POST | /api/accounts/{id}/reject | accounts:reject |

Registrácia nevyžaduje prihlásenie ani CSRF token.

Ostatné endpointy vyžadujú prihláseného používateľa
s aktívnym účtom a príslušným oprávnením.

## 4. Používateľské roly

SmartLab používa nasledujúce roly:

| Rola | Význam | Verejná registrácia |
|---|---|---|
| student | Študent | Áno |
| teacher | Vyučujúci | Áno |
| trnava_partner | Partner mesta Trnava | Áno |
| manager | Správca zdrojov | Nie |
| admin | Administrátor | Nie |

Pri verejnej registrácii si používateľ vyberá
jednu z povolených registračných rolí.

Roly manager a admin nie je možné získať
prostredníctvom verejnej registrácie.

Administrátorská rola je doplnková rola,
ktorá sa v aktuálnej implementácii prideľuje
prostredníctvom konfigurácie backendu.

Konfiguračná premenná:

```text
ADMIN_PERSON_IDS
```

Administrátorskú rolu môže aktuálne získať
používateľ s rolou teacher alebo manager,
ktorého ID je uvedené v konfigurácii.

Definitívne pravidlá prideľovania administrátorskej
roly podliehajú dohode projektového tímu.

## 5. Povolené e-mailové domény

Aktuálna implementácia používa nasledujúce
registračné pravidlá:

| Rola | Povolená doména |
|---|---|
| student | ucm.sk |
| teacher | ucm.sk |
| trnava_partner | trnava.sk |

Kontroluje sa presná e-mailová doména.

Príklady:

```text
student@ucm.sk
vyucujuci@ucm.sk
partner@trnava.sk
```

E-mailová adresa sa pred uložením normalizuje
odstránením okrajových medzier a prevodom
na malé písmená.

Kontrola domény sama osebe nepotvrdzuje
vlastníctvo e-mailovej adresy ani príslušnosť
používateľa k požadovanej role.

Overenie používateľa je v aktuálnej implementácii
súčasťou manuálneho schvaľovacieho procesu.

Povolené domény predstavujú aktuálne implementované
pravidlá a podliehajú potvrdeniu projektovým tímom.

## 6. Stavy používateľských účtov

Databáza eviduje nasledujúce stavy účtov:

| Stav API | Databázový stav | Význam |
|---|---|---|
| pending | cakajuci | Čaká na schválenie |
| active | aktivny | Aktívny účet |
| rejected | zamietnuty | Zamietnutý účet |
| blocked | blokovany | Zablokovaný účet |

Stav blocked je uvedený ako anglický ekvivalent
databázového stavu. Aktuálne registračné API
neposkytuje endpoint na blokovanie účtov
ani odpoveď obsahujúcu tento stav.

Prihlásiť sa môže iba používateľ s aktívnym účtom.

Nový používateľský účet sa vytvára v stave pending.

Povolené prechody v rámci registračného API:

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> active
    pending --> rejected
```

Schválenie alebo zamietnutie účtu môže vykonať
iba používateľ s príslušným administrátorským
oprávnením.

O už schválenom alebo zamietnutom účte
nie je možné prostredníctvom týchto endpointov
opätovne rozhodnúť.

## 7. Registrácia používateľa

### Endpoint

```http
POST /api/auth/register
```

### Prístup

Verejný endpoint.

Nevyžaduje autentifikáciu ani CSRF token.

Požiadavka musí rešpektovať pravidlá povolených
originov backendu.

### HTTP hlavičky

```http
Content-Type: application/json
Accept: application/json
```

### Telo požiadavky

```json
{
    "firstName": "Ján",
    "lastName": "Novák",
    "email": "jan.novak@ucm.sk",
    "phone": "+421900123456",
    "password": "BezpecneHeslo123!",
    "role": "student"
}
```

### Parametre

| Parameter | Typ | Povinný | Význam |
|---|---|---|---|
| firstName | string | Áno | Meno používateľa |
| lastName | string | Áno | Priezvisko používateľa |
| email | string | Áno | E-mailová adresa |
| phone | string | Áno | Telefónne číslo |
| password | string | Áno | Heslo |
| role | string | Áno | Požadovaná rola |

### Validačné pravidlá

#### Meno a priezvisko

- Nesmú byť prázdne.
- Minimálna dĺžka je 1 znak.
- Maximálna dĺžka je 50 znakov.
- Okrajové medzery sa odstránia.

#### E-mailová adresa

- Musí mať platný formát.
- Maximálna dĺžka je 100 bajtov.
- Musí byť jedinečná.
- Doména musí zodpovedať požadovanej role.
- Adresa sa normalizuje pred uložením.

#### Telefónne číslo

- Nesmie byť prázdne.
- Maximálna dĺžka je 30 bajtov.
- Musí obsahovať aspoň jednu číslicu.
- Povolené sú číslice, medzery, zátvorky,
  pomlčky a znak plus na začiatku.

Kontrola telefónneho čísla neoveruje jeho
skutočnú existenciu ani vlastníctvo.

#### Heslo

- Minimálna dĺžka je 8 znakov.
- Maximálna dĺžka je 72 bajtov.
- Nesmie pozostávať iba z medzier.
- Nesmie obsahovať nulový znak.

Heslo sa ukladá výhradne vo forme hashu
vytvoreného pomocou PHP funkcie password_hash().

Pri prihlasovaní sa používa password_verify().

#### Používateľská rola

Povolené hodnoty:

- student
- teacher
- trnava_partner

Ostatné hodnoty budú zamietnuté.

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

Registrácia automaticky neprihlási používateľa.

Používateľ musí počkať na schválenie účtu
administrátorom.

### Duplicitná registrácia

Ak e-mailová adresa už existuje, API vráti
HTTP 400 Bad Request.

```json
{
    "error": {
        "code": "INVALID_INPUT",
        "message": "Registraciu nie je mozne dokoncit."
    }
}
```

Jedinečnosť e-mailovej adresy je zabezpečená
aj databázovým obmedzením.

## 8. Zobrazenie čakajúcich účtov

### Endpoint

```http
GET /api/accounts/pending
```

### Oprávnenie

```text
accounts:read_pending
```

Požiadavka vyžaduje platnú session cookie.

CSRF token nie je pri tejto GET požiadavke potrebný.

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": [
        {
            "id": 101,
            "firstName": "Ján",
            "lastName": "Novák",
            "email": "jan.novak@ucm.sk",
            "phone": "+421900123456",
            "status": "pending",
            "roles": [
                "student"
            ]
        },
        {
            "id": 102,
            "firstName": "Jana",
            "lastName": "Malá",
            "email": "jana.mala@ucm.sk",
            "phone": "+421900123457",
            "status": "pending",
            "roles": [
                "teacher"
            ]
        }
    ]
}
```

### Popis návratových údajov

| Pole | Typ | Význam |
|---|---|---|
| id | integer | Identifikátor osoby |
| firstName | string | Meno |
| lastName | string | Priezvisko |
| email | string | E-mailová adresa |
| phone | string | Telefónne číslo |
| status | string | Stav účtu |
| roles | string[] | Pridelené roly |

Endpoint vracia iba účty čakajúce na schválenie.

Účty sú zoradené podľa identifikátora osoby
vzostupne.

Odpoveď neobsahuje heslá ani ich hashe.

Ak neexistujú žiadne čakajúce účty:

```json
{
    "data": []
}
```

## 9. Schválenie používateľského účtu

### Endpoint

```http
POST /api/accounts/{id}/approve
```

### Oprávnenie

```text
accounts:approve
```

Parameter id predstavuje identifikátor osoby,
nie samostatný identifikátor prihlasovacieho účtu.

### HTTP hlavičky

```http
Accept: application/json
X-CSRF-Token: <csrfToken>
```

Telo požiadavky nie je potrebné.

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": {
        "id": 101,
        "status": "active"
    }
}
```

### Podmienky schválenia

- Identifikátor musí byť kladné celé číslo.
- Používateľský účet musí existovať.
- Účet musí byť v stave pending.
- Účet musí mať pridelenú aspoň jednu rolu.
- Účet nesmie obsahovať rolu manager.
- Prihlásený používateľ musí mať oprávnenie
  accounts:approve.

Schvaľovanie účtov s rolou manager nie je
v aktuálnom registračnom procese podporované,
pretože správca musí mať vyriešené pridelenie zdrojov.

Po schválení sa stav účtu zmení na active.

Používateľ sa následne môže prihlásiť
prostredníctvom autentifikačného API.

## 10. Zamietnutie používateľského účtu

### Endpoint

```http
POST /api/accounts/{id}/reject
```

### Oprávnenie

```text
accounts:reject
```

### HTTP hlavičky

```http
Accept: application/json
X-CSRF-Token: <csrfToken>
```

Telo požiadavky nie je potrebné.

### Úspešná odpoveď

HTTP 200 OK

```json
{
    "data": {
        "id": 102,
        "status": "rejected"
    }
}
```

### Podmienky zamietnutia

- Identifikátor musí byť kladné celé číslo.
- Používateľský účet musí existovať.
- Účet musí byť v stave pending.
- Prihlásený používateľ musí mať oprávnenie
  accounts:reject.

Zamietnutý účet zostáva uložený v databáze.

Používateľ so zamietnutým účtom sa nemôže prihlásiť.

Dôvod zamietnutia sa v aktuálnej implementácii
neukladá, pretože databázová schéma používateľských
účtov neobsahuje príslušný atribút.

Opätovná registrácia s rovnakou e-mailovou adresou
nie je možná, pokiaľ pôvodný účet zostáva v databáze.

## 11. Autentifikácia po registrácii

Používateľ sa prihlasuje prostredníctvom:

```http
POST /api/auth/login
```

Príklad požiadavky:

```json
{
    "email": "jan.novak@ucm.sk",
    "password": "BezpecneHeslo123!"
}
```

Prihlásenie je možné iba po schválení účtu.

Čakajúce, zamietnuté a zablokované účty
nemajú prístup k autentifikovaným funkciám.

Pri neúspešnom prihlásení API vracia
HTTP 401 Unauthorized.

```json
{
    "error": {
        "code": "LOGIN_FAILED",
        "message": "Neplatné prihlasovacie údaje."
    }
}
```

Odpoveď zámerne nerozlišuje medzi neplatným
heslom, neexistujúcim účtom a neaktívnym účtom.

Podrobnosti o úspešnom prihlásení, session
a CSRF tokene sú uvedené v dokumente
[auth-api.md](auth-api.md).

## 12. Oprávnenia administrátora

Registračný modul zavádza tri oprávnenia:

| Oprávnenie | Význam |
|---|---|
| accounts:read_pending | Zobrazenie čakajúcich účtov |
| accounts:approve | Schvaľovanie účtov |
| accounts:reject | Zamietanie účtov |

Tieto oprávnenia sú pridelené role admin.

Bežný študent, vyučujúci, partner ani správca
bez administrátorskej roly nemá tieto oprávnenia.

Frontend má dostupnosť administrátorských funkcií
určovať podľa zoznamu permissions získaného
z autentifikačného API.

Backend vykonáva nezávislú kontrolu oprávnení
pri každej chránenej požiadavke.

## 13. Bezpečnosť

Registračný modul využíva existujúce
bezpečnostné mechanizmy backendu:

- PHP session.
- Kontrolu aktívneho používateľského účtu.
- Autorizáciu podľa oprávnení.
- CSRF ochranu.
- Kontrolu povolených originov.
- Validáciu vstupných údajov.
- Parametrizované SQL požiadavky.
- Bezpečné hashovanie hesiel.
- Jednotné chybové odpovede.
- Zákaz ukladania citlivých odpovedí do cache.

Verejná registrácia je vyňatá z kontroly
autentifikácie a CSRF tokenu.

Kontrola povoleného originu zostáva zachovaná.

Požiadavky bez hlavičky Origin sú podporované
napríklad pri komunikácii prostredníctvom CLI.

Pri schvaľovaní a zamietaní účtov je potrebná
platná session cookie a platný CSRF token.

Kontrola originu nenahrádza autentifikáciu,
autorizáciu ani ochranu pred automatizovanými
registračnými požiadavkami.

## 14. Databázové transakcie

Registrácia používateľa pozostáva z troch
databázových operácií:

1. Vytvorenie osoby.
2. Vytvorenie prihlasovacieho účtu.
3. Pridelenie požadovanej používateľskej roly.

Všetky operácie sa vykonávajú v jednej
databázovej transakcii.

Ak niektorá operácia zlyhá, vykoná sa rollback.

Tým sa zabraňuje vzniku neúplných používateľských
účtov.

Používateľská rola sa ukladá už pri registrácii,
ale používateľ nemôže využívať jej oprávnenia,
kým jeho účet nie je aktívny.

Schvaľovanie a zamietanie využíva podmienenú
aktualizáciu databázového záznamu.

Aktualizácia je možná iba vtedy, ak sa účet
stále nachádza v stave cakajuci.

Tým sa zabraňuje opakovanému rozhodovaniu
o rovnakom účte.

Súbežné rozhodovanie o účtoch a súbežné
registrácie neboli samostatne záťažovo testované.

## 15. Chybové odpovede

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
| 201 | Používateľský účet bol vytvorený |
| 400 | Neplatné údaje alebo porušenie pravidiel |
| 401 | Používateľ nie je prihlásený alebo nemá aktívny účet |
| 403 | Nedostatočné oprávnenie, neplatný CSRF alebo nepovolený origin |
| 404 | Požadovaná cesta neexistuje |
| 405 | Nepodporovaná HTTP metóda |
| 415 | Nepodporovaný Content-Type |
| 500 | Neočakávaná chyba servera |
| 503 | Databázová služba nie je dostupná |

Pri neexistujúcom účte alebo účte,
o ktorom už bolo rozhodnuté, API vracia HTTP 400.

### Príklad nepovolenej registračnej roly

HTTP 400 Bad Request

```json
{
    "error": {
        "code": "INVALID_INPUT",
        "message": "Nepovolena registracna rola."
    }
}
```

### Príklad nepovolenej e-mailovej domény

HTTP 400 Bad Request

```json
{
    "error": {
        "code": "INVALID_INPUT",
        "message": "Emailova domena nezodpoveda pozadovanej role."
    }
}
```

Frontend má spracovávať HTTP stav a error.code.

Pole error.message obsahuje textový popis chyby
a nemá sa používať ako stabilný identifikátor chyby.

## 16. Odporúčania pre frontend

### Registračný formulár

Registračný formulár má obsahovať:

- Meno.
- Priezvisko.
- E-mailovú adresu.
- Telefónne číslo.
- Heslo.
- Výber používateľskej roly.

Frontend môže obsahovať aj potvrdenie hesla.

Potvrdenie hesla je lokálna kontrola formulára
a nie je súčasťou dátového kontraktu API.

Po úspešnej registrácii má frontend informovať
používateľa, že jeho účet čaká na schválenie.

### Administrátorské rozhranie

Administrátorské rozhranie má umožniť:

- Zobrazenie čakajúcich účtov.
- Zobrazenie základných údajov používateľa.
- Zobrazenie požadovanej roly.
- Schválenie účtu.
- Zamietnutie účtu.

Po úspešnom schválení alebo zamietnutí
má frontend obnoviť zoznam čakajúcich účtov.

Počas spracovania požiadavky sa odporúča
zabrániť opakovanému odoslaniu rovnakej akcie.

### Komunikácia s backendom

Pri autentifikovaných požiadavkách je potrebné
zabezpečiť odosielanie session cookie.

V Angulari je možné použiť:

```typescript
{ withCredentials: true }
```

Pri lokálnom vývoji sa odporúča Angular proxy
a používanie relatívnych ciest /api.

Samotné withCredentials nemusí postačovať
pri komunikácii medzi rozdielnymi webovými
lokalitami vzhľadom na SameSite session cookie.

### Odporúčané TypeScript typy

```typescript
export type RegistrationRole =
    | 'student'
    | 'teacher'
    | 'trnava_partner';

export type AccountStatus =
    | 'pending'
    | 'active'
    | 'rejected';

export interface RegistrationRequest {
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
    password: string;
    role: RegistrationRole;
}

export interface AccountResult {
    id: number;
    status: AccountStatus;
}

export interface PendingAccount {
    id: number;
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
    status: 'pending';
    roles: string[];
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

Typy predstavujú odporúčaný dátový kontrakt
pre komunikáciu s backendom.

Spoločné typy ApiResponse a ApiError je možné
zdieľať s ostatnými modulmi frontendovej aplikácie.

## 17. Architektúra implementácie

### AccountController

Umiestnenie:

```text
backend/app/Controllers/AccountController.php
```

Zodpovednosť:

- Spracovanie HTTP požiadaviek.
- Kontrola Content-Type.
- Spracovanie JSON údajov.
- Kontrola povinných polí a dátových typov.
- Kontrola oprávnení.
- Validácia identifikátorov.
- Volanie servisnej vrstvy.
- Vytváranie JSON odpovedí.

### AccountService

Umiestnenie:

```text
backend/app/Services/AccountService.php
```

Zodpovednosť:

- Validácia registračných údajov.
- Kontrola e-mailových domén.
- Kontrola povolených rolí.
- Hashovanie hesiel.
- Riadenie registračných transakcií.
- Spracovanie duplicitných registrácií.
- Transformácia údajov do formátu API.
- Kontrola podmienok schválenia a zamietnutia.

### AccountRepository

Umiestnenie:

```text
backend/app/Repositories/AccountRepository.php
```

Zodpovednosť:

- Komunikácia s databázou MySQL.
- Vyhľadávanie používateľských účtov.
- Kontrola existencie e-mailovej adresy.
- Vytváranie osôb.
- Vytváranie prihlasovacích účtov.
- Prideľovanie používateľských rolí.
- Vyhľadávanie čakajúcich účtov.
- Aktualizácia stavov účtov.

### Authorization

Umiestnenie:

```text
backend/app/Core/Authorization.php
```

Zodpovednosť:

- Vyhodnocovanie používateľských rolí.
- Prideľovanie oprávnení.
- Vyhodnocovanie administrátorskej roly.

### Routing

Umiestnenie:

```text
backend/public/index.php
```

Zodpovednosť:

- Registrácia API endpointov.
- Vytváranie závislostí jednotlivých vrstiev.
- Globálne bezpečnostné kontroly.
- Výnimka z autentifikácie a CSRF pre registráciu.
- Smerovanie HTTP požiadaviek.

## 18. Testovanie

Registračný modul bol testovaný na troch úrovniach.

| Vrstva | Úspešné kontroly |
|---|---|
| AccountRepository | 25/25 |
| AccountService | 55/55 |
| HTTP API | 72/72 |
| Celkovo | 152/152 |

Testované oblasti:

- Vytváranie používateľských účtov.
- Prideľovanie používateľských rolí.
- Validácia registračných údajov.
- Kontrola e-mailových domén.
- Kontrola nepovolených rolí.
- Duplicitné registrácie.
- Databázové transakcie.
- Vyhľadávanie čakajúcich účtov.
- Schvaľovanie účtov.
- Zamietanie účtov.
- Opakované rozhodovanie.
- Neplatné identifikátory.
- Autentifikácia a autorizácia.
- Kontrola CSRF tokenov.
- Kontrola povolených originov.
- Prihlásenie schváleného používateľa.
- Odmietnutie prihlásenia neaktívneho používateľa.
- Odhlásenie používateľa.
- Odstránenie testovacích údajov.

Uvedených 152 úspešných kontrol bolo vykonaných pred integráciou aktualizovanej databázovej schémy.

Úspešná registrácia partnera mesta Trnava bola v pôvodných testoch overená na úrovni servisnej vrstvy. HTTP test celého schvaľovacieho procesu bol vykonaný s účtami študenta a vyučujúceho.

Uvedené počty predstavujú úspešné kontroly v záverečných behoch testovacích skriptov, nie počet samostatných automatizovaných jednotkových testov v CI.

### Regresné testovanie po integrácii databázovej schémy

Dňa 15. 12. 2026 bolo vykonané regresné testovanie nad aktualizovanou databázovou schémou v prostredí MySQL 9.1.0.

Výsledky integračného testovania:

- Úspešné overenie všetkých 4 endpointov správy účtov.
- Úspešná registrácia všetkých troch podporovaných používateľských rolí prostredníctvom HTTP API.
- Overenie zoznamu čakajúcich používateľských účtov.
- Overenie administrátorských oprávnení.
- Odmietnutie neoprávneného prístupu študenta a bežného správcu.
- Úspešné schválenie účtu študenta a partnera mesta Trnava.
- Úspešné zamietnutie účtu vyučujúceho.
- Úspešné prihlásenie schválených používateľov.
- Odmietnutie prihlásenia zamietnutého používateľa.
- Overenie uložených stavov účtov a priradených používateľských rolí.
- Overenie odhlásenia a ukončenia používateľskej session.
- Odstránenie vytvorených testovacích účtov.

Regresné testovanie zároveň overilo kompatibilitu registračného modulu s aktualizovanými databázovými triggermi kontrolujúcimi kombinácie používateľských rolí.

Testovanie prebiehalo nad lokálnou testovacou databázou `smartlab_test`.

Počas regresného testovania neboli potrebné dodatočné úpravy integrovaného produkčného PHP kódu.

Regresné testovanie predstavovalo overenie kompatibility s aktualizovanou databázovou schémou, nie úplné zopakovanie všetkých pôvodných 152 kontrol.

## 19. Aktuálne obmedzenia

Aktuálna implementácia nezahŕňa:

- Automatické overovanie e-mailovej adresy.
- Potvrdenie registrácie e-mailovým odkazom.
- Jednorazové overovacie kódy.
- Automatické e-mailové notifikácie.
- Obnovu zabudnutého hesla.
- Zmenu hesla.
- Verejnú registráciu správcu.
- Dynamické prideľovanie administrátorskej roly.
- Dodatočnú správu používateľských rolí.
- Blokovanie a odblokovanie účtov cez API.
- Opätovné schválenie zamietnutého účtu.
- Ukladanie dôvodu zamietnutia účtu.
- Samostatnú históriu rozhodnutí o účtoch.
- Obmedzovanie počtu registračných požiadaviek.
- Stránkovanie zoznamu čakajúcich účtov.

Vlastníctvo e-mailovej adresy nie je automaticky
overované.

Pred nasadením do produkčného prostredia
je potrebné posúdiť doplnenie ochrany pred
automatizovanými registráciami a spôsob
overovania identity používateľov.

Kompatibilita s aktualizovanou databázovou schémou
bola overená regresným testovaním.

Integrácia s frontendovou aplikáciou podlieha
ďalšiemu overeniu.

## 20. Záver

Registračné API poskytuje základnú funkcionalitu
registrácie používateľov a manuálneho schvaľovania
alebo zamietania používateľských účtov.

Backend zabezpečuje validáciu údajov,
bezpečné ukladanie hesiel, kontrolu oprávnení
a konzistenciu databázových údajov.

Registračný modul je prepojený s existujúcim
systémom autentifikácie a autorizácie.

Dokumentácia slúži ako podklad pre integráciu
frontendovej aplikácie s backendom.