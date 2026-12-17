---
marp: true
theme: default
size: 16:9
paginate: true
---

# &lt;meno1&gt; · Frontend

**SmartLab UCM & Trnava · stav vetvy `dev` k 2. 12. 2026 (`110f730`)**

- **Úlohy.** Vytvoriť responzívny Angular portál, verejné stránky a rozhranie pre rezervácie.
- **Stav a výsledok.** Implementovaná je úvodná stránka, verejné zoznamy a detaily, katalóg zdrojov a obsadenosť. Produkčný build generuje verejné stránky ako statické HTML.
- **Demo.** Študent môže vytvoriť a zrušiť rezerváciu, správca o nej môže rozhodnúť v tej istej relácii.
- **Zostáva.** Doplniť schválený verejný obsah. Po schválení integrácie napojiť prihlásenie, dostupnosť a rezervácie na API.
- **Doklad.** [Úvodná stránka](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/110f730c3f9b93eacbc53ec0084b77b3e33e1101/src/app/modules/public/view/home.component.html) a [formulár rezervácie](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/110f730c3f9b93eacbc53ec0084b77b3e33e1101/src/app/modules/reservations/view/create-reservation.component.html).

---

# &lt;meno2&gt; · Backend

- **Úlohy.** Pripraviť PHP API, spracovanie HTTP požiadaviek a pripojenie k databáze cez PDO.
- **Stav a výsledok.** Implementovaný je router s parametrami v URL, jednotné JSON odpovede a CORS pre lokálny vývoj. Pripravená je trieda na pripojenie k databáze.
- **Ukážka.** `GET /api/spaces/1` vracia JSON s ID priestoru a ukážkovou správou.
- **Zostáva.** Načítať priestory z MySQL, doplniť autentifikáciu a rezervačné API. Pri rezervácii kontrolovať oprávnenia a časové kolízie na serveri.
- **Doklad.** [Registrácia API trás](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/110f730c3f9b93eacbc53ec0084b77b3e33e1101/backend/public/index.php) a [trieda Database](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/110f730c3f9b93eacbc53ec0084b77b3e33e1101/backend/app/Core/Database.php).

---

# &lt;meno3&gt; · Databáza

- **Úlohy.** Navrhnúť schému pre osoby, účty, priestory, vybavenie a rezervácie. Pripraviť MySQL verziu Oracle schémy a doplniť pravidlá integrity dát.
- **Stav a výsledok.** Vo vetve sú samostatné SQL súbory pre Oracle a MySQL. MySQL schéma obsahuje cudzie kľúče a obmedzenia pre kapacity, množstvá, časy a stavy rezervácií.
- **Ukážka.** `CHECK (kapacita > 0)` odmietne priestor s nulovou kapacitou. Ďalšie obmedzenie vyžaduje, aby koniec rezervácie nasledoval po jej začiatku.
- **Zostáva.** Overiť schému s PHP API pri načítaní priestorov a pri ukladaní a zmene stavu rezervácií v MySQL.
- **Doklad.** [Obmedzenia v MySQL schéme](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/110f730c3f9b93eacbc53ec0084b77b3e33e1101/database/mysql/schema.sql#L221-L231).

---

# &lt;meno4&gt; · Testovanie

- **Úlohy.** Pripraviť automatizované testy portálu a kontroly pri zmenách vo vetvách `dev` a `main` a pri pull requestoch.
- **Stav a výsledok.** Pripravené sú jednotkové testy vo Vitest a prehliadačové scenáre v Playwright. GitHub Actions spúšťa aj kontrolu buildu, validáciu HTML/CSS, kontrolu PHP trás a import a kontrolu obmedzení schémy na MySQL 8.0 a 8.4.
- **Ukážka.** E2E scenár vytvorí demo rezerváciu, skontroluje odmietnutie kolidujúcej rezervácie a overí rozhodnutie správcu v tej istej relácii.
- **Zostáva.** Po integrácii doplniť testy PHP API s MySQL a overiť celý tok od prihlásenia cez vytvorenie rezervácie až po rozhodnutie správcu. Pokryť aj kolízie a zamietnutie prístupu.
- **Doklad.** [Test rezervácie](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/110f730c3f9b93eacbc53ec0084b77b3e33e1101/tests/e2e/demo-workflows.spec.ts#L20-L47) a [konfigurácia GitHub Actions](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/110f730c3f9b93eacbc53ec0084b77b3e33e1101/.github/workflows/ci.yml).
