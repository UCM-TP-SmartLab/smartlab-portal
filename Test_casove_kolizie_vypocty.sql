/* 1. Test – úspešné schválenie rezervácie priestoru bez kolízie*/
/* Priestor č. 2 je rezervovaný 10. 12. 2026 od 09:00 do 12:00.
   Vytvoríme novú rezerváciu v rovnakom priestore, ale v inom čase.*/

INSERT INTO REZERVACIA_PRIESTORU
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test bez casovej kolizie',
    '2026-12-10 13:00:00',
    '2026-12-10 15:00:00',
    'caka_na_schvalenie',
    NOW(),
    1,
    NULL
);

-- Priradenie priestoru č. 2
INSERT INTO POLOZKA_REZERVACIE_PRIESTORU
VALUES (6, 1, 2);

-- Schválenie rezervácie
UPDATE REZERVACIA_PRIESTORU
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_priestoru_id = 6;

/* Výsledok testu: rezervácia schválená*/
-- =====================================================================================

/* 2. Test – kolízia v rovnakom časovom intervale */
/* Priestor č. 2 je už rezervovaný 10. 12. 2026 od 09:00 do 12:00.
   Pokúsime sa vytvoriť ďalšiu rezerváciu v rovnakom čase. */

INSERT INTO REZERVACIA_PRIESTORU
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test kolizie rovnaky interval',
    '2026-12-10 09:00:00',
    '2026-12-10 12:00:00',
    'caka_na_schvalenie',
    NOW(),
    2,
    NULL
);

-- Priradenie rovnakého priestoru
INSERT INTO POLOZKA_REZERVACIE_PRIESTORU
VALUES (7, 1, 2);

-- Pokus o schválenie
UPDATE REZERVACIA_PRIESTORU
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_priestoru_id = 7;

/* Výsledok testu: #1644 - Priestor je uz v tomto termine rezervovany!*/
-- =====================================================================================

/* 3. Test – čiastočné prekrytie rezervácie */

/* Existujúca rezervácia: 10.12.2026 od 09:00 do 12:00.
   Nová rezervácia: 10.12.2026 od 11:00 do 14:00. */

INSERT INTO REZERVACIA_PRIESTORU
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test ciastocneho prekrytia zaciatku',
    '2026-12-10 11:00:00',
    '2026-12-10 14:00:00',
    'caka_na_schvalenie',
    NOW(),
    2,
    NULL
);

INSERT INTO POLOZKA_REZERVACIE_PRIESTORU
VALUES (8, 1, 2);

UPDATE REZERVACIA_PRIESTORU
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_priestoru_id = 8;

/* Výsledok testu: #1644 - Priestor je uz v tomto termine rezervovany!*/
-- =====================================================================================
/* 4. Test – čiastočné prekrytie rezervácie */

/* Existujúca rezervácia: 10.12.2026 od 09:00 do 12:00.
   Nová rezervácia: 10.12.2026 od 07:00 do 10:00. */

INSERT INTO REZERVACIA_PRIESTORU
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test ciastocneho prekrytia konca',
    '2026-12-10 07:00:00',
    '2026-12-10 10:00:00',
    'caka_na_schvalenie',
    NOW(),
    2,
    NULL
);

INSERT INTO POLOZKA_REZERVACIE_PRIESTORU
VALUES (9, 1, 2);

UPDATE REZERVACIA_PRIESTORU
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_priestoru_id = 9;

/* Výsledok testu: #1644 - Priestor je uz v tomto termine rezervovany!*/
-- =====================================================================================
/* 5. Test – neplatny casovy interval */

INSERT INTO REZERVACIA_PRIESTORU
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test neplatneho casoveho intervalu',
    '2026-12-10 15:00:00',
    '2026-12-10 12:00:00',
    'caka_na_schvalenie',
    NOW(),
    2,
    NULL
);

UPDATE REZERVACIA_PRIESTORU
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_priestoru_id = 11;

/* Výsledok testu: #1644 - Koniec rezervacie musi byt neskor ako zaciatok! */
-- =====================================================================================

/* 6. Test – úspešné schválenie rezervácie vybavenia bez kolízie */
/*  Nová rezervácia bude 11. 12. 2026 od 15:00 do 17:00.
    Rezervácia začína presne v čase, keď sa predchádzajúca končí */

INSERT INTO REZERVACIA_VYBAVENIA
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test vybavenia bez kolizie',
    '2026-12-11 15:00:00',
    '2026-12-11 17:00:00',
    'caka_na_schvalenie',
    NOW(),
    2,
    NULL
);

SET @rez_id = LAST_INSERT_ID();

INSERT INTO POLOZKA_REZERVACIE_VYBAVENIA
(
    REZERVACIA_VYBAVENIA_rez_v_id,
    poradie,
    VYBAVENIE_vybavenie_id,
    rezervovane_mnozstvo
)
VALUES
(@rez_id, 1, 1, 5);

UPDATE REZERVACIA_VYBAVENIA
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_vybavenia_id = @rez_id;

/* Výsledok testu: rezervácia schválená */
-- =====================================================================================

/* 7. Test – kolízia pri nedostatočnom množstve vybavenia */

/* Existujúca rezervácia:
   11.12.2026 od 08:00 do 15:00. Rezervované 2 kamery.
   Nová rezervácia:
   11.12.2026 od 09:00 do 12:00. Požadované 4 kamery.
   Spolu by bolo rezervovaných 6 kamier, pričom k dispozícii je iba 5. */

INSERT INTO REZERVACIA_VYBAVENIA
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test kolizie mnozstva vybavenia',
    '2026-12-11 09:00:00',
    '2026-12-11 12:00:00',
    'caka_na_schvalenie',
    NOW(),
    2,
    NULL
);

SET @rez_id = LAST_INSERT_ID();

INSERT INTO POLOZKA_REZERVACIE_VYBAVENIA
VALUES
(@rez_id, 1, 1, 4);

UPDATE REZERVACIA_VYBAVENIA
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_vybavenia_id = @rez_id;

/* Výsledok testu: #1644 - Nie je dostatok volneho vybavenia v tomto termine! */
-- =====================================================================================

/* 8. Test – čiastočné prekrytie začiatku rezervácie  */

/* Existujúca rezervácia končí o 15:00.

   Nová rezervácia:
   11.12.2026 od 14:00 do 17:00.
   Požadované 4 kamery. */

INSERT INTO REZERVACIA_VYBAVENIA
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test ciastocneho prekrytia zaciatku',
    '2026-12-11 14:00:00',
    '2026-12-11 17:00:00',
    'caka_na_schvalenie',
    NOW(),
    2,
    NULL
);

SET @rez_id = LAST_INSERT_ID();

INSERT INTO POLOZKA_REZERVACIE_VYBAVENIA
VALUES
(@rez_id, 1, 1, 4);

UPDATE REZERVACIA_VYBAVENIA
SET stav = 'schvalena',
    SPRAVCA_osoba_id = 6,
    datum_rozhodnutia = NOW()
WHERE rezervacia_vybavenia_id = @rez_id;

/* Výsledok testu: #1644 - Nie je dostatok volneho vybavenia v tomto termine! */
-- =====================================================================================

/* 9. Test – Kontrola aktuálnej dostupnosti mnozstva pre VYBAVENIE */

SELECT *
FROM AKTUALNA_DOSTUPNOST_VYBAVENIA
WHERE vybavenie_id = 10;

/* Výsledok testu: podľa očakávania, dostupné množstvo je 9 */
/* Teraz vytvoríme rezerváciu 3 ks a opäť skontrolujeme dostupné množstvo */

INSERT INTO REZERVACIA_VYBAVENIA
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    datum_rozhodnutia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES
(
    'Test dostupnosti Raspberry Pi 5',
    NOW() - INTERVAL 1 HOUR,
    NOW() + INTERVAL 3 HOUR,
    'schvalena',
    NOW(),
    NOW(),
    1,
    6
);

SET @test_rezervacia = LAST_INSERT_ID();

INSERT INTO POLOZKA_REZERVACIE_VYBAVENIA
(
    REZERVACIA_VYBAVENIA_rez_v_id,
    poradie,
    VYBAVENIE_vybavenie_id,
    rezervovane_mnozstvo
)
VALUES
(
    @test_rezervacia,
    1,
    10,
    3
);

/* Opätovná kontrola dostupnosti */
SELECT *
FROM AKTUALNA_DOSTUPNOST_VYBAVENIA
WHERE vybavenie_id = 10;

/* Výsledok testu: podľa očakávania, dostupné množstvo je 6 */
-- =====================================================================================

/* 10. Test – Prekrývanie rolí - študent a správca môže byť 1 osoba */

/* Osoba č. 2 je študent. Pridáme ju medzi správcov. */

INSERT INTO SPRAVCA (osoba_id)
VALUES (2);

/* Výsledok testu: podľa očakávania, pridané */
-- =====================================================================================

/* 11. Test – Prekrývanie rolí - vyučujúci  a správca môže byť 1 osoba */

/* Osoba č. 4 je vyučujúci. Pridáme ju medzi správcov. */

INSERT INTO SPRAVCA (osoba_id)
VALUES (4);

/* Výsledok testu: podľa očakávania, pridané */
-- =====================================================================================

/* 12. Test – Prekrývanie rolí -  Partner Mesto Trnava a správca sa nesmú prekrývať */

INSERT INTO SPRAVCA (osoba_id)
VALUES (3);

/* Výsledok testu: #1644 - Spravca nemoze byt zaroven Partner Mesto Trnava! */
-- =====================================================================================




