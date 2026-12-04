-- SmartLab portál – testy kolízií rezervácií a rolí (MySQL)
--
-- Spúšťajte na čerstvej databáze po schéme a testovacích údajoch:
--   mysql smartlab < database/mysql/schema.sql
--   mysql smartlab < database/mysql/seed.sql
--   mysql smartlab < database/mysql/tests.sql
-- Každý test vypíše „OK: …“. Pri prvom neúspešnom teste skript skončí chybou
-- „TEST ZLYHAL: …“. Testy menia údaje, po nich treba databázu naplniť znova.
-- Spúšťa ich aj CI.

SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS test_over;
DROP PROCEDURE IF EXISTS test_ocakavaj_chybu;

DELIMITER $$

-- Podmienka p_splnene musí platiť.
CREATE PROCEDURE test_over(IN p_nazov VARCHAR(200), IN p_splnene BOOLEAN)
BEGIN
    IF p_splnene IS NULL OR NOT p_splnene THEN
        SET @test_chyba = LEFT(CONCAT('TEST ZLYHAL: ', p_nazov), 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @test_chyba;
    END IF;
    SELECT CONCAT('OK: ', p_nazov) AS vysledok;
END$$

-- Príkaz p_prikaz musí zlyhať s chybou, ktorej text obsahuje p_ocakavana.
CREATE PROCEDURE test_ocakavaj_chybu(
    IN p_nazov     VARCHAR(200),
    IN p_prikaz    TEXT,
    IN p_ocakavana VARCHAR(200)
)
BEGIN
    DECLARE v_chyba TEXT DEFAULT NULL;

    BEGIN
        DECLARE EXIT HANDLER FOR SQLEXCEPTION
            GET DIAGNOSTICS CONDITION 1 v_chyba = MESSAGE_TEXT;
        SET @test_prikaz = p_prikaz;
        PREPARE test_prikaz FROM @test_prikaz;
        EXECUTE test_prikaz;
        DEALLOCATE PREPARE test_prikaz;
    END;

    IF v_chyba IS NULL THEN
        SET @test_chyba = LEFT(CONCAT('TEST ZLYHAL: ', p_nazov, ' - prikaz prebehol bez chyby'), 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @test_chyba;
    END IF;
    IF LOCATE(p_ocakavana, v_chyba) = 0 THEN
        SET @test_chyba = LEFT(CONCAT('TEST ZLYHAL: ', p_nazov, ' - ', v_chyba), 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = @test_chyba;
    END IF;
    SELECT CONCAT('OK: ', p_nazov) AS vysledok;
END$$

DELIMITER ;

CALL test_over('0. Testovacie udaje su nahrate',
    (SELECT COUNT(*) FROM osoba) = 7 AND (SELECT COUNT(*) FROM priestor) = 8
    AND (SELECT COUNT(*) FROM vybavenie) = 14);

-- =====================================================================
-- Rezervácie priestorov
-- Priestor 2 je schválene rezervovaný 10. 12. 2026 od 09:00 do 12:00.
-- =====================================================================

-- 1. Ten istý priestor v inom čase sa dá schváliť.
INSERT INTO rezervacia_priestoru
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia, osoba_osoba_id)
VALUES ('Test bez casovej kolizie', '2026-12-10 13:00:00', '2026-12-10 15:00:00', 'pending', NOW(), 1);
SET @rez_bez_kolizie = LAST_INSERT_ID();

INSERT INTO polozka_rezervacie_priestoru
    (rezervacia_priestoru_rezervacia_priestoru_id, poradie, priestor_priestor_id)
VALUES (@rez_bez_kolizie, 1, 2);

UPDATE rezervacia_priestoru
SET stav = 'approved', spravca_osoba_id = 6, datum_rozhodnutia = NOW()
WHERE rezervacia_priestoru_id = @rez_bez_kolizie;

CALL test_over('1. Schvalenie priestoru bez kolizie',
    (SELECT stav FROM rezervacia_priestoru WHERE rezervacia_priestoru_id = @rez_bez_kolizie) = 'approved');

-- 2.–4. Čakajúca rezervácia priestoru 2 sa nedá schváliť v obsadenom čase.
INSERT INTO rezervacia_priestoru
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia, osoba_osoba_id)
VALUES ('Test kolizie', '2026-12-10 09:00:00', '2026-12-10 12:00:00', 'pending', NOW(), 2);
SET @rez_kolizia = LAST_INSERT_ID();

INSERT INTO polozka_rezervacie_priestoru
    (rezervacia_priestoru_rezervacia_priestoru_id, poradie, priestor_priestor_id)
VALUES (@rez_kolizia, 1, 2);

CALL test_ocakavaj_chybu('2. Kolizia v rovnakom intervale 09:00-12:00',
    'UPDATE rezervacia_priestoru SET stav = ''approved''
     WHERE rezervacia_priestoru_id = @rez_kolizia',
    'Priestor je uz v tomto termine rezervovany');

CALL test_ocakavaj_chybu('3. Ciastocne prekrytie 11:00-14:00',
    'UPDATE rezervacia_priestoru
     SET datum_cas_zaciatku = ''2026-12-10 11:00:00'', datum_cas_konca = ''2026-12-10 14:00:00'',
         stav = ''approved''
     WHERE rezervacia_priestoru_id = @rez_kolizia',
    'Priestor je uz v tomto termine rezervovany');

CALL test_ocakavaj_chybu('4. Ciastocne prekrytie 07:00-10:00',
    'UPDATE rezervacia_priestoru
     SET datum_cas_zaciatku = ''2026-12-10 07:00:00'', datum_cas_konca = ''2026-12-10 10:00:00'',
         stav = ''approved''
     WHERE rezervacia_priestoru_id = @rez_kolizia',
    'Priestor je uz v tomto termine rezervovany');

-- 5. Interval medzi dvoma rezerváciami (12:00–13:00) nekoliduje.
UPDATE rezervacia_priestoru
SET datum_cas_zaciatku = '2026-12-10 12:00:00', datum_cas_konca = '2026-12-10 13:00:00',
    stav = 'approved', spravca_osoba_id = 6, datum_rozhodnutia = NOW()
WHERE rezervacia_priestoru_id = @rez_kolizia;

CALL test_over('5. Nadvazujuca rezervacia 12:00-13:00 sa da schvalit',
    (SELECT stav FROM rezervacia_priestoru WHERE rezervacia_priestoru_id = @rez_kolizia) = 'approved');

-- 6. Schválenej rezervácii sa nedá presunúť termín do obsadeného času.
CALL test_ocakavaj_chybu('6. Zmena terminu schvalenej rezervacie na 11:30-12:30',
    'UPDATE rezervacia_priestoru
     SET datum_cas_zaciatku = ''2026-12-10 11:30:00'', datum_cas_konca = ''2026-12-10 12:30:00''
     WHERE rezervacia_priestoru_id = @rez_kolizia',
    'Priestor je uz v tomto termine rezervovany');

-- 7. Koniec pred začiatkom odmietne CHECK obmedzenie.
CALL test_ocakavaj_chybu('7. Neplatny casovy interval priestoru',
    'INSERT INTO rezervacia_priestoru
         (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia, osoba_osoba_id)
     VALUES (''Test neplatneho intervalu'', ''2026-12-10 15:00:00'', ''2026-12-10 12:00:00'',
             ''pending'', NOW(), 2)',
    'rezervacia_priestoru_cas_ck');

-- 8. Rezervácia vložená rovno ako schválená: kolíziu zachytí vloženie položky.
INSERT INTO rezervacia_priestoru
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia,
     datum_rozhodnutia, osoba_osoba_id, spravca_osoba_id)
VALUES ('Test priamo schvalenej', '2026-12-10 10:00:00', '2026-12-10 11:00:00', 'approved',
        NOW(), NOW(), 1, 6);
SET @rez_priamo = LAST_INSERT_ID();

CALL test_ocakavaj_chybu('8a. Polozka schvalenej rezervacie v obsadenom priestore',
    'INSERT INTO polozka_rezervacie_priestoru
         (rezervacia_priestoru_rezervacia_priestoru_id, poradie, priestor_priestor_id)
     VALUES (@rez_priamo, 1, 2)',
    'Priestor je uz v tomto termine rezervovany');

INSERT INTO polozka_rezervacie_priestoru
    (rezervacia_priestoru_rezervacia_priestoru_id, poradie, priestor_priestor_id)
VALUES (@rez_priamo, 1, 4);

CALL test_over('8b. Polozka schvalenej rezervacie vo volnom priestore',
    (SELECT COUNT(*) FROM polozka_rezervacie_priestoru
     WHERE rezervacia_priestoru_rezervacia_priestoru_id = @rez_priamo) = 1);

-- =====================================================================
-- Rezervácie vybavenia
-- Kamery (vybavenie 1): 5 kusov, 0 poškodených. Schválená rezervácia
-- 11. 12. 2026 od 08:00 do 15:00 má 2 kamery.
-- =====================================================================

-- 9. Rezervácia, ktorá začína presne vtedy, keď predchádzajúca končí.
INSERT INTO rezervacia_vybavenia
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia, osoba_osoba_id)
VALUES ('Test vybavenia bez kolizie', '2026-12-11 15:00:00', '2026-12-11 17:00:00', 'pending', NOW(), 2);
SET @rez_vyb_nadvazuje = LAST_INSERT_ID();

INSERT INTO polozka_rezervacie_vybavenia
    (rezervacia_vybavenia_rezervacia_vybavenia_id, poradie, vybavenie_vybavenie_id, rezervovane_mnozstvo)
VALUES (@rez_vyb_nadvazuje, 1, 1, 5);

UPDATE rezervacia_vybavenia
SET stav = 'approved', spravca_osoba_id = 6, datum_rozhodnutia = NOW()
WHERE rezervacia_vybavenia_id = @rez_vyb_nadvazuje;

CALL test_over('9. Nadvazujuca rezervacia 5 kamier 15:00-17:00',
    (SELECT stav FROM rezervacia_vybavenia WHERE rezervacia_vybavenia_id = @rez_vyb_nadvazuje) = 'approved');

-- 10.–11. Nedostatok kamier.
INSERT INTO rezervacia_vybavenia
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia, osoba_osoba_id)
VALUES ('Test kolizie mnozstva', '2026-12-11 09:00:00', '2026-12-11 12:00:00', 'pending', NOW(), 2);
SET @rez_vyb_kolizia = LAST_INSERT_ID();

INSERT INTO polozka_rezervacie_vybavenia
    (rezervacia_vybavenia_rezervacia_vybavenia_id, poradie, vybavenie_vybavenie_id, rezervovane_mnozstvo)
VALUES (@rez_vyb_kolizia, 1, 1, 4);

CALL test_ocakavaj_chybu('10. 4 kamery 09:00-12:00 (2 + 4 > 5)',
    'UPDATE rezervacia_vybavenia SET stav = ''approved''
     WHERE rezervacia_vybavenia_id = @rez_vyb_kolizia',
    'Nie je dostatok volneho vybavenia');

CALL test_ocakavaj_chybu('11. 4 kamery 14:00-17:00 (prekrytie oboch rezervacii)',
    'UPDATE rezervacia_vybavenia
     SET datum_cas_zaciatku = ''2026-12-11 14:00:00'', datum_cas_konca = ''2026-12-11 17:00:00'',
         stav = ''approved''
     WHERE rezervacia_vybavenia_id = @rez_vyb_kolizia',
    'Nie je dostatok volneho vybavenia');

-- 12. Rozhoduje najvyššia obsadenosť v jednom okamihu, nie súčet všetkých
-- prekrývajúcich sa rezervácií. 22. 12.: 3 kamery 08–09 a 2 kamery 10–11,
-- nová rezervácia 08–12 s 1 kamerou má v špičke 3 + 1 = 4 kamery.
INSERT INTO rezervacia_vybavenia
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia,
     datum_rozhodnutia, osoba_osoba_id, spravca_osoba_id)
VALUES
    ('Test spicky A', '2026-12-22 08:00:00', '2026-12-22 09:00:00', 'approved', NOW(), NOW(), 1, 6),
    ('Test spicky B', '2026-12-22 10:00:00', '2026-12-22 11:00:00', 'approved', NOW(), NOW(), 1, 6),
    ('Test spicky C', '2026-12-22 08:00:00', '2026-12-22 12:00:00', 'pending', NOW(), NULL, 2, NULL),
    ('Test spicky D', '2026-12-22 08:00:00', '2026-12-22 12:00:00', 'pending', NOW(), NULL, 2, NULL);
SET @rez_spicka_a = (SELECT rezervacia_vybavenia_id FROM rezervacia_vybavenia WHERE ucel = 'Test spicky A');
SET @rez_spicka_b = (SELECT rezervacia_vybavenia_id FROM rezervacia_vybavenia WHERE ucel = 'Test spicky B');
SET @rez_spicka_c = (SELECT rezervacia_vybavenia_id FROM rezervacia_vybavenia WHERE ucel = 'Test spicky C');
SET @rez_spicka_d = (SELECT rezervacia_vybavenia_id FROM rezervacia_vybavenia WHERE ucel = 'Test spicky D');

INSERT INTO polozka_rezervacie_vybavenia
    (rezervacia_vybavenia_rezervacia_vybavenia_id, poradie, vybavenie_vybavenie_id, rezervovane_mnozstvo)
VALUES
    (@rez_spicka_a, 1, 1, 3),
    (@rez_spicka_b, 1, 1, 2),
    (@rez_spicka_c, 1, 1, 1),
    (@rez_spicka_d, 1, 1, 3);

UPDATE rezervacia_vybavenia
SET stav = 'approved', spravca_osoba_id = 6, datum_rozhodnutia = NOW()
WHERE rezervacia_vybavenia_id = @rez_spicka_c;

CALL test_over('12a. 1 kamera 08:00-12:00 pri spicke 3 kamery',
    (SELECT stav FROM rezervacia_vybavenia WHERE rezervacia_vybavenia_id = @rez_spicka_c) = 'approved');

CALL test_ocakavaj_chybu('12b. 3 kamery 08:00-12:00 (v spicke 3 + 1 + 3 > 5)',
    'UPDATE rezervacia_vybavenia SET stav = ''approved''
     WHERE rezervacia_vybavenia_id = @rez_spicka_d',
    'Nie je dostatok volneho vybavenia');

-- 13. Rezervácia vložená rovno ako schválená: nedostatok zachytí vloženie položky.
INSERT INTO rezervacia_vybavenia
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia,
     datum_rozhodnutia, osoba_osoba_id, spravca_osoba_id)
VALUES ('Test priamo schvalenej', '2026-12-11 09:00:00', '2026-12-11 12:00:00', 'approved',
        NOW(), NOW(), 1, 6);
SET @rez_vyb_priamo = LAST_INSERT_ID();

CALL test_ocakavaj_chybu('13. Polozka schvalenej rezervacie: 4 kamery (2 + 4 > 5)',
    'INSERT INTO polozka_rezervacie_vybavenia
         (rezervacia_vybavenia_rezervacia_vybavenia_id, poradie, vybavenie_vybavenie_id, rezervovane_mnozstvo)
     VALUES (@rez_vyb_priamo, 1, 1, 4)',
    'Nie je dostatok volneho vybavenia');

-- 14. Zvýšenie množstva v položke schválenej rezervácie.
CALL test_ocakavaj_chybu('14. Zvysenie na 6 kamier v schvalenej rezervacii',
    'UPDATE polozka_rezervacie_vybavenia SET rezervovane_mnozstvo = 6
     WHERE rezervacia_vybavenia_rezervacia_vybavenia_id = 1 AND vybavenie_vybavenie_id = 1',
    'Nie je dostatok volneho vybavenia');

CALL test_ocakavaj_chybu('15. Neplatny casovy interval vybavenia',
    'INSERT INTO rezervacia_vybavenia
         (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia, osoba_osoba_id)
     VALUES (''Test neplatneho intervalu'', ''2026-12-11 15:00:00'', ''2026-12-11 12:00:00'',
             ''pending'', NOW(), 2)',
    'rezervacia_vybavenia_cas_ck');

-- 16. Aktuálna dostupnosť a poškodené kusy. Raspberry Pi 5 (vybavenie 10):
-- 10 kusov, 1 poškodený, teda 9 dostupných.
CALL test_over('16a. Dostupnost Raspberry Pi 5 je 9',
    (SELECT dostupne_mnozstvo FROM aktualna_dostupnost_vybavenia WHERE vybavenie_id = 10) = 9);

INSERT INTO rezervacia_vybavenia
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia,
     datum_rozhodnutia, osoba_osoba_id, spravca_osoba_id)
VALUES ('Test dostupnosti Raspberry Pi 5', NOW() - INTERVAL 1 HOUR, NOW() + INTERVAL 3 HOUR,
        'approved', NOW(), NOW(), 1, 6);
SET @rez_raspberry = LAST_INSERT_ID();

INSERT INTO polozka_rezervacie_vybavenia
    (rezervacia_vybavenia_rezervacia_vybavenia_id, poradie, vybavenie_vybavenie_id, rezervovane_mnozstvo)
VALUES (@rez_raspberry, 1, 10, 3);

CALL test_over('16b. Po rezervacii 3 kusov je dostupnost 6',
    (SELECT dostupne_mnozstvo FROM aktualna_dostupnost_vybavenia WHERE vybavenie_id = 10) = 6);

INSERT INTO rezervacia_vybavenia
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia,
     datum_rozhodnutia, osoba_osoba_id, spravca_osoba_id)
VALUES ('Test poskodenych kusov', NOW(), NOW() + INTERVAL 1 HOUR, 'approved', NOW(), NOW(), 2, 6);
SET @rez_raspberry2 = LAST_INSERT_ID();

CALL test_ocakavaj_chybu('16c. Poskodeny kus sa neda rezervovat (3 + 7 > 9)',
    'INSERT INTO polozka_rezervacie_vybavenia
         (rezervacia_vybavenia_rezervacia_vybavenia_id, poradie, vybavenie_vybavenie_id, rezervovane_mnozstvo)
     VALUES (@rez_raspberry2, 1, 10, 7)',
    'Nie je dostatok volneho vybavenia');

-- =====================================================================
-- Roly osôb
-- =====================================================================

INSERT INTO spravca (osoba_id) VALUES (2);
CALL test_over('17. Student moze byt zaroven spravca',
    EXISTS (SELECT 1 FROM spravca WHERE osoba_id = 2));

INSERT INTO spravca (osoba_id) VALUES (4);
CALL test_over('18. Vyucujuci moze byt zaroven spravca',
    EXISTS (SELECT 1 FROM spravca WHERE osoba_id = 4));

CALL test_ocakavaj_chybu('19. Partner Mesto Trnava nemoze byt spravca',
    'INSERT INTO spravca (osoba_id) VALUES (3)',
    'Spravca nemoze byt zaroven Partner Mesto Trnava');

CALL test_ocakavaj_chybu('20. Student nemoze byt Partner Mesto Trnava',
    'INSERT INTO partner_mesto_trnava (osoba_id) VALUES (1)',
    'Partner Mesto Trnava nemoze mat prekryv');

DROP PROCEDURE test_over;
DROP PROCEDURE test_ocakavaj_chybu;
