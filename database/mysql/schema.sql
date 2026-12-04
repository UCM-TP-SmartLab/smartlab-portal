-- SmartLab portál – schéma databázy (MySQL)
-- Prepis exportu z Oracle SQL Developer Data Modeler (database/oracle/SmartLab22112026.sql).
--
-- Štruktúra skriptu:
--   1. Základný model – priamy prepis Oracle exportu z Data Modelera (tabuľky a cudzie kľúče).
--   2. Dodatočná logika – úpravy a obmedzenia doplnené priamo pre MySQL.
--   3. Kontrola kolízií a rolí – procedúry, triggery a pohľad (koniec skriptu).
--
-- Časť 3 používa DELIMITER, preto skript importujte cez klienta mysql, MySQL
-- Workbench alebo phpMyAdmin, nie cez PDO::exec(). Testovacie údaje sú
-- v seed.sql, testy kolízií v tests.sql.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Triggery sa zmažú spolu so svojimi tabuľkami.
DROP VIEW IF EXISTS aktualna_dostupnost_vybavenia;
DROP PROCEDURE IF EXISTS kontrola_priestoru;
DROP PROCEDURE IF EXISTS kontrola_polozky_priestoru;
DROP PROCEDURE IF EXISTS kontrola_vybavenia;
DROP PROCEDURE IF EXISTS kontrola_polozky_vybavenia;

DROP TABLE IF EXISTS polozka_rezervacie_priestoru;
DROP TABLE IF EXISTS polozka_rezervacie_vybavenia;
DROP TABLE IF EXISTS rezervacia_priestoru;
DROP TABLE IF EXISTS rezervacia_vybavenia;
DROP TABLE IF EXISTS priestor;
DROP TABLE IF EXISTS vybavenie;
DROP TABLE IF EXISTS prihlasovacie_ucty;
DROP TABLE IF EXISTS partner_mesto_trnava;
DROP TABLE IF EXISTS spravca;
DROP TABLE IF EXISTS student;
DROP TABLE IF EXISTS vyucujuci;
DROP TABLE IF EXISTS osoba;

SET FOREIGN_KEY_CHECKS = 1;

-- Tabuľky

CREATE TABLE osoba (
    osoba_id        INT          NOT NULL AUTO_INCREMENT,
    meno            VARCHAR(50)  NOT NULL,
    priezvisko      VARCHAR(50)  NOT NULL,
    email           VARCHAR(100) NOT NULL,
    telefonne_cislo VARCHAR(30)  NOT NULL,
    CONSTRAINT osoba_pk PRIMARY KEY (osoba_id),
    CONSTRAINT osoba_email_un UNIQUE (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE partner_mesto_trnava (
    osoba_id INT NOT NULL,
    CONSTRAINT partner_mesto_trnava_pk PRIMARY KEY (osoba_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE spravca (
    osoba_id INT NOT NULL,
    CONSTRAINT spravca_pk PRIMARY KEY (osoba_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE student (
    osoba_id INT NOT NULL,
    CONSTRAINT student_pk PRIMARY KEY (osoba_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE vyucujuci (
    osoba_id INT NOT NULL,
    CONSTRAINT vyucujuci_pk PRIMARY KEY (osoba_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE prihlasovacie_ucty (
    ucet_id        INT          NOT NULL AUTO_INCREMENT,
    hash_hesla     VARCHAR(250) NOT NULL,
    stav_uctu      VARCHAR(20)  NOT NULL,
    osoba_osoba_id INT          NOT NULL,
    CONSTRAINT prihlasovacie_ucty_pk PRIMARY KEY (ucet_id),
    CONSTRAINT prihlas_ucty_o_osoba_id_un UNIQUE (osoba_osoba_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE priestor (
    priestor_id      INT          NOT NULL AUTO_INCREMENT,
    nazov            VARCHAR(100) NOT NULL,
    typ              VARCHAR(100) NOT NULL,
    umiestnenie      VARCHAR(100) NOT NULL,
    kapacita         INT          NOT NULL,
    popis            VARCHAR(500) NOT NULL,
    spravca_osoba_id INT          NOT NULL,
    pondelok         VARCHAR(20)  NOT NULL,
    utorok           VARCHAR(20)  NOT NULL,
    streda           VARCHAR(20)  NOT NULL,
    stvrtok          VARCHAR(20)  NOT NULL,
    piatok           VARCHAR(20)  NOT NULL,
    sobota           VARCHAR(20)  NOT NULL,
    nedela           VARCHAR(20)  NOT NULL,
    CONSTRAINT priestor_pk PRIMARY KEY (priestor_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE vybavenie (
    vybavenie_id      INT          NOT NULL AUTO_INCREMENT,
    nazov             VARCHAR(100) NOT NULL,
    typ               VARCHAR(100) NOT NULL,
    stav              VARCHAR(50)  NOT NULL,
    moznosti_pouzitia VARCHAR(300) NOT NULL,
    popis             VARCHAR(500) NOT NULL,
    spravca_osoba_id  INT          NOT NULL,
    celkove_mnozstvo  INT          NOT NULL,
    dostupne_mnozstvo INT          NOT NULL,
    CONSTRAINT vybavenie_pk PRIMARY KEY (vybavenie_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE rezervacia_priestoru (
    rezervacia_priestoru_id INT          NOT NULL AUTO_INCREMENT,
    ucel                    VARCHAR(200) NOT NULL,
    datum_cas_zaciatku      DATETIME     NOT NULL,
    datum_cas_konca         DATETIME     NOT NULL,
    stav                    VARCHAR(50)  NOT NULL,
    datum_vytvorenia        DATETIME     NOT NULL,
    datum_rozhodnutia       DATETIME     NULL,
    osoba_osoba_id          INT          NOT NULL,
    spravca_osoba_id        INT          NULL,
    CONSTRAINT rezervacia_priestoru_pk PRIMARY KEY (rezervacia_priestoru_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE rezervacia_vybavenia (
    rezervacia_vybavenia_id INT          NOT NULL AUTO_INCREMENT,
    ucel                    VARCHAR(200) NOT NULL,
    datum_cas_zaciatku      DATETIME     NOT NULL,
    datum_cas_konca         DATETIME     NOT NULL,
    stav                    VARCHAR(50)  NOT NULL,
    datum_vytvorenia        DATETIME     NOT NULL,
    datum_rozhodnutia       DATETIME     NULL,
    osoba_osoba_id          INT          NOT NULL,
    spravca_osoba_id        INT          NULL,
    CONSTRAINT rezervacia_vybavenia_pk PRIMARY KEY (rezervacia_vybavenia_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE polozka_rezervacie_priestoru (
    rezervacia_priestoru_rezervacia_priestoru_id INT NOT NULL,
    poradie                                      INT NOT NULL,
    priestor_priestor_id                         INT NOT NULL,
    osoba_id                                     INT NOT NULL,
    osoba_id2                                    INT NOT NULL,
    CONSTRAINT polozka_rez_p_pk PRIMARY KEY (rezervacia_priestoru_rezervacia_priestoru_id, priestor_priestor_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE polozka_rezervacie_vybavenia (
    rezervacia_vybavenia_rezervacia_vybavenia_id INT NOT NULL,
    poradie                                      INT NOT NULL,
    vybavenie_vybavenie_id                       INT NOT NULL,
    osoba_id                                     INT NOT NULL,
    rezervovane_mnozstvo                         INT NOT NULL,
    CONSTRAINT polozka_rez_v_pk PRIMARY KEY (rezervacia_vybavenia_rezervacia_vybavenia_id, vybavenie_vybavenie_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Cudzie kľúče

ALTER TABLE partner_mesto_trnava
    ADD CONSTRAINT partner_mesto_trnava_osoba_fk FOREIGN KEY (osoba_id)
    REFERENCES osoba (osoba_id);

ALTER TABLE spravca
    ADD CONSTRAINT spravca_osoba_fk FOREIGN KEY (osoba_id)
    REFERENCES osoba (osoba_id);

ALTER TABLE student
    ADD CONSTRAINT student_osoba_fk FOREIGN KEY (osoba_id)
    REFERENCES osoba (osoba_id);

ALTER TABLE vyucujuci
    ADD CONSTRAINT vyucujuci_osoba_fk FOREIGN KEY (osoba_id)
    REFERENCES osoba (osoba_id);

ALTER TABLE prihlasovacie_ucty
    ADD CONSTRAINT prihlasovacie_ucty_osoba_fk FOREIGN KEY (osoba_osoba_id)
    REFERENCES osoba (osoba_id);

ALTER TABLE priestor
    ADD CONSTRAINT priestor_spravca_fk FOREIGN KEY (spravca_osoba_id)
    REFERENCES spravca (osoba_id);

ALTER TABLE vybavenie
    ADD CONSTRAINT vybavenie_spravca_fk FOREIGN KEY (spravca_osoba_id)
    REFERENCES spravca (osoba_id);

ALTER TABLE rezervacia_priestoru
    ADD CONSTRAINT rezervacia_priestoru_osoba_fk FOREIGN KEY (osoba_osoba_id)
    REFERENCES osoba (osoba_id);

ALTER TABLE rezervacia_priestoru
    ADD CONSTRAINT rezervacia_priestoru_spravca_fk FOREIGN KEY (spravca_osoba_id)
    REFERENCES spravca (osoba_id);

ALTER TABLE rezervacia_vybavenia
    ADD CONSTRAINT rezervacia_vybavenia_osoba_fk FOREIGN KEY (osoba_osoba_id)
    REFERENCES osoba (osoba_id);

ALTER TABLE rezervacia_vybavenia
    ADD CONSTRAINT rezervacia_vybavenia_spravca_fk FOREIGN KEY (spravca_osoba_id)
    REFERENCES spravca (osoba_id);

ALTER TABLE polozka_rezervacie_priestoru
    ADD CONSTRAINT polozka_rezervacie_priestoru_rezervacia_priestoru_fk FOREIGN KEY (rezervacia_priestoru_rezervacia_priestoru_id)
    REFERENCES rezervacia_priestoru (rezervacia_priestoru_id);

ALTER TABLE polozka_rezervacie_priestoru
    ADD CONSTRAINT polozka_rezervacie_priestoru_priestor_fk FOREIGN KEY (priestor_priestor_id)
    REFERENCES priestor (priestor_id);

ALTER TABLE polozka_rezervacie_vybavenia
    ADD CONSTRAINT polozka_rezervacie_vybavenia_rezervacia_vybavenia_fk FOREIGN KEY (rezervacia_vybavenia_rezervacia_vybavenia_id)
    REFERENCES rezervacia_vybavenia (rezervacia_vybavenia_id);

ALTER TABLE polozka_rezervacie_vybavenia
    ADD CONSTRAINT polozka_rezervacie_vybavenia_vybavenie_fk FOREIGN KEY (vybavenie_vybavenie_id)
    REFERENCES vybavenie (vybavenie_id);

-- =====================================================================
-- Dodatočná logika (nad rámec Oracle exportu)
-- =====================================================================

-- Data Modeler do položiek rezervácií skopíroval stĺpce osoba_id / osoba_id2
-- z nadradených tabuliek. V logickom modeli nie sú, nemajú cudzí kľúč a osobu
-- aj správcu už nesie samotná rezervácia, resp. priestor či vybavenie.
ALTER TABLE polozka_rezervacie_priestoru
    DROP COLUMN osoba_id,
    DROP COLUMN osoba_id2;

ALTER TABLE polozka_rezervacie_vybavenia
    DROP COLUMN osoba_id;

-- Úpravy modelu z PR #14. V Oracle exporte zatiaľ nie sú, treba ich doplniť
-- aj do modelu v Data Modeleri:
--   * dôvod zamietnutia alebo zrušenia rezervácie,
--   * namiesto textového stavu vybavenia sa eviduje počet poškodených kusov.
ALTER TABLE rezervacia_priestoru
    ADD COLUMN dovod_zamietnutia_zrusenia VARCHAR(500) NULL AFTER datum_rozhodnutia;

ALTER TABLE rezervacia_vybavenia
    ADD COLUMN dovod_zamietnutia_zrusenia VARCHAR(500) NULL AFTER datum_rozhodnutia;

ALTER TABLE vybavenie
    DROP COLUMN stav,
    ADD COLUMN poskodene_mnozstvo INT NOT NULL DEFAULT 0 AFTER celkove_mnozstvo;

-- Kontroly hodnôt

ALTER TABLE priestor
    ADD CONSTRAINT priestor_kapacita_ck CHECK (kapacita > 0);

ALTER TABLE vybavenie
    ADD CONSTRAINT vybavenie_mnozstvo_ck CHECK (celkove_mnozstvo >= 0
        AND dostupne_mnozstvo BETWEEN 0 AND celkove_mnozstvo),
    ADD CONSTRAINT vybavenie_poskodene_ck CHECK (poskodene_mnozstvo BETWEEN 0 AND celkove_mnozstvo);

-- Hodnoty stavu zodpovedajú UiRequestStatus vo frontende. CAST na BINARY zaručí
-- presné porovnanie (kolácia *_ci by prijala aj 'Pending' či 'pending ').
ALTER TABLE rezervacia_priestoru
    ADD CONSTRAINT rezervacia_priestoru_cas_ck CHECK (datum_cas_konca > datum_cas_zaciatku),
    ADD CONSTRAINT rezervacia_priestoru_stav_ck
        CHECK (CAST(stav AS BINARY) IN ('pending', 'approved', 'rejected', 'cancelled'));

ALTER TABLE rezervacia_vybavenia
    ADD CONSTRAINT rezervacia_vybavenia_cas_ck CHECK (datum_cas_konca > datum_cas_zaciatku),
    ADD CONSTRAINT rezervacia_vybavenia_stav_ck
        CHECK (CAST(stav AS BINARY) IN ('pending', 'approved', 'rejected', 'cancelled'));

ALTER TABLE polozka_rezervacie_priestoru
    ADD CONSTRAINT polozka_rez_p_poradie_ck CHECK (poradie > 0);

ALTER TABLE polozka_rezervacie_vybavenia
    ADD CONSTRAINT polozka_rez_v_poradie_ck CHECK (poradie > 0),
    ADD CONSTRAINT polozka_rez_v_mnozstvo_ck CHECK (rezervovane_mnozstvo > 0);

-- =====================================================================
-- Kontrola kolízií a rolí (z PR #14)
-- =====================================================================

-- Schválená rezervácia nesmie kolidovať s inými schválenými rezerváciami:
--   * priestor môže mať v jednom čase najviac jednu schválenú rezerváciu,
--   * súčet rezervovaných kusov vybavenia nesmie v žiadnom okamihu prekročiť
--     počet nepoškodených kusov (celkove_mnozstvo - poskodene_mnozstvo).
-- Kontroluje sa pri schválení, pri zmene termínu schválenej rezervácie
-- a pri pridaní alebo zmene položky schválenej rezervácie. Intervaly sú
-- polootvorené: rezervácia do 12:00 nekoliduje s rezerváciou od 12:00.
-- Platnosť intervalu (koniec po začiatku) strážia CHECK obmedzenia vyššie.
--
-- Dve kolidujúce rezervácie schválené v tej istej chvíli z dvoch spojení
-- triggery nezachytia. Backend preto schvaľuje v transakcii a dotknuté riadky
-- priestoru či vybavenia si pred kontrolou zamkne (SELECT ... FOR UPDATE).

DELIMITER $$

-- Priestory rezervácie p_rezervacia_id nesmú byť v čase <p_zaciatok, p_koniec)
-- obsadené inou schválenou rezerváciou. Pri p_priestor_id = NULL sa kontrolujú
-- všetky položky rezervácie, inak iba zadaný priestor.
CREATE PROCEDURE kontrola_priestoru(
    IN p_rezervacia_id INT,
    IN p_priestor_id   INT,
    IN p_zaciatok      DATETIME,
    IN p_koniec        DATETIME
)
READS SQL DATA
BEGIN
    IF EXISTS (
        SELECT 1
        FROM polozka_rezervacie_priestoru ina
        JOIN rezervacia_priestoru r
            ON r.rezervacia_priestoru_id = ina.rezervacia_priestoru_rezervacia_priestoru_id
        WHERE r.rezervacia_priestoru_id <> p_rezervacia_id
          AND r.stav = 'approved'
          AND r.datum_cas_zaciatku < p_koniec
          AND r.datum_cas_konca > p_zaciatok
          AND (ina.priestor_priestor_id = p_priestor_id
               OR (p_priestor_id IS NULL AND ina.priestor_priestor_id IN (
                       SELECT nova.priestor_priestor_id
                       FROM polozka_rezervacie_priestoru nova
                       WHERE nova.rezervacia_priestoru_rezervacia_priestoru_id = p_rezervacia_id)))
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Priestor je uz v tomto termine rezervovany!';
    END IF;
END$$

-- Nová alebo zmenená položka sa kontroluje, iba ak patrí schválenej rezervácii.
CREATE PROCEDURE kontrola_polozky_priestoru(
    IN p_rezervacia_id INT,
    IN p_priestor_id   INT
)
READS SQL DATA
BEGIN
    DECLARE v_zaciatok DATETIME;
    DECLARE v_koniec   DATETIME;

    -- MAX vráti vždy jeden riadok: NULL, ak rezervácia nie je schválená.
    SELECT MAX(datum_cas_zaciatku), MAX(datum_cas_konca)
    INTO v_zaciatok, v_koniec
    FROM rezervacia_priestoru
    WHERE rezervacia_priestoru_id = p_rezervacia_id
      AND stav = 'approved';

    IF v_zaciatok IS NOT NULL THEN
        CALL kontrola_priestoru(p_rezervacia_id, p_priestor_id, v_zaciatok, v_koniec);
    END IF;
END$$

-- Pre každú položku rezervácie p_rezervacia_id: v žiadnom okamihu intervalu
-- <p_zaciatok, p_koniec) nesmú kusy v ostatných schválených rezerváciách spolu
-- s touto položkou prekročiť počet nepoškodených kusov. Obsadenosť rastie iba
-- na začiatku rezervácie, preto stačí overiť okamih p_zaciatok a začiatky
-- ostatných schválených rezervácií vnútri intervalu. Pri p_vybavenie_id = NULL
-- sa kontrolujú všetky položky rezervácie, inak iba zadané vybavenie
-- s množstvom p_mnozstvo.
CREATE PROCEDURE kontrola_vybavenia(
    IN p_rezervacia_id INT,
    IN p_vybavenie_id  INT,
    IN p_mnozstvo      INT,
    IN p_zaciatok      DATETIME,
    IN p_koniec        DATETIME
)
READS SQL DATA
BEGIN
    IF EXISTS (
        SELECT 1
        FROM (
            SELECT vybavenie_vybavenie_id AS vybavenie_id,
                   rezervovane_mnozstvo   AS mnozstvo
            FROM polozka_rezervacie_vybavenia
            WHERE p_vybavenie_id IS NULL
              AND rezervacia_vybavenia_rezervacia_vybavenia_id = p_rezervacia_id
            UNION ALL
            SELECT p_vybavenie_id, p_mnozstvo
            FROM DUAL
            WHERE p_vybavenie_id IS NOT NULL
        ) nova
        JOIN vybavenie v
            ON v.vybavenie_id = nova.vybavenie_id
        JOIN (
            SELECT p_zaciatok AS okamih
            UNION
            SELECT datum_cas_zaciatku
            FROM rezervacia_vybavenia
            WHERE rezervacia_vybavenia_id <> p_rezervacia_id
              AND stav = 'approved'
              AND datum_cas_zaciatku > p_zaciatok
              AND datum_cas_zaciatku < p_koniec
        ) t
        WHERE nova.mnozstvo + (
                SELECT COALESCE(SUM(ina.rezervovane_mnozstvo), 0)
                FROM polozka_rezervacie_vybavenia ina
                JOIN rezervacia_vybavenia r
                    ON r.rezervacia_vybavenia_id = ina.rezervacia_vybavenia_rezervacia_vybavenia_id
                WHERE ina.vybavenie_vybavenie_id = nova.vybavenie_id
                  AND r.rezervacia_vybavenia_id <> p_rezervacia_id
                  AND r.stav = 'approved'
                  AND r.datum_cas_zaciatku <= t.okamih
                  AND r.datum_cas_konca > t.okamih
              ) > v.celkove_mnozstvo - v.poskodene_mnozstvo
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Nie je dostatok volneho vybavenia v tomto termine!';
    END IF;
END$$

-- Nová alebo zmenená položka sa kontroluje, iba ak patrí schválenej rezervácii.
CREATE PROCEDURE kontrola_polozky_vybavenia(
    IN p_rezervacia_id INT,
    IN p_vybavenie_id  INT,
    IN p_mnozstvo      INT
)
READS SQL DATA
BEGIN
    DECLARE v_zaciatok DATETIME;
    DECLARE v_koniec   DATETIME;

    -- MAX vráti vždy jeden riadok: NULL, ak rezervácia nie je schválená.
    SELECT MAX(datum_cas_zaciatku), MAX(datum_cas_konca)
    INTO v_zaciatok, v_koniec
    FROM rezervacia_vybavenia
    WHERE rezervacia_vybavenia_id = p_rezervacia_id
      AND stav = 'approved';

    IF v_zaciatok IS NOT NULL THEN
        CALL kontrola_vybavenia(p_rezervacia_id, p_vybavenie_id, p_mnozstvo, v_zaciatok, v_koniec);
    END IF;
END$$

-- Schválenie rezervácie alebo zmena termínu už schválenej rezervácie.
CREATE TRIGGER rezervacia_priestoru_kolizia_bu
BEFORE UPDATE ON rezervacia_priestoru
FOR EACH ROW
BEGIN
    IF NEW.stav = 'approved'
       AND (OLD.stav <> 'approved'
            OR NEW.datum_cas_zaciatku <> OLD.datum_cas_zaciatku
            OR NEW.datum_cas_konca <> OLD.datum_cas_konca) THEN
        CALL kontrola_priestoru(NEW.rezervacia_priestoru_id, NULL,
                                NEW.datum_cas_zaciatku, NEW.datum_cas_konca);
    END IF;
END$$

CREATE TRIGGER rezervacia_vybavenia_kolizia_bu
BEFORE UPDATE ON rezervacia_vybavenia
FOR EACH ROW
BEGIN
    IF NEW.stav = 'approved'
       AND (OLD.stav <> 'approved'
            OR NEW.datum_cas_zaciatku <> OLD.datum_cas_zaciatku
            OR NEW.datum_cas_konca <> OLD.datum_cas_konca) THEN
        CALL kontrola_vybavenia(NEW.rezervacia_vybavenia_id, NULL, NULL,
                                NEW.datum_cas_zaciatku, NEW.datum_cas_konca);
    END IF;
END$$

-- Položky: rezerváciu možno vložiť rovno ako schválenú, jej položky sa
-- skontrolujú pri vkladaní.
CREATE TRIGGER polozka_rezervacie_priestoru_kolizia_bi
BEFORE INSERT ON polozka_rezervacie_priestoru
FOR EACH ROW
    CALL kontrola_polozky_priestoru(NEW.rezervacia_priestoru_rezervacia_priestoru_id,
                                    NEW.priestor_priestor_id)$$

CREATE TRIGGER polozka_rezervacie_priestoru_kolizia_bu
BEFORE UPDATE ON polozka_rezervacie_priestoru
FOR EACH ROW
    CALL kontrola_polozky_priestoru(NEW.rezervacia_priestoru_rezervacia_priestoru_id,
                                    NEW.priestor_priestor_id)$$

CREATE TRIGGER polozka_rezervacie_vybavenia_kolizia_bi
BEFORE INSERT ON polozka_rezervacie_vybavenia
FOR EACH ROW
    CALL kontrola_polozky_vybavenia(NEW.rezervacia_vybavenia_rezervacia_vybavenia_id,
                                    NEW.vybavenie_vybavenie_id,
                                    NEW.rezervovane_mnozstvo)$$

CREATE TRIGGER polozka_rezervacie_vybavenia_kolizia_bu
BEFORE UPDATE ON polozka_rezervacie_vybavenia
FOR EACH ROW
    CALL kontrola_polozky_vybavenia(NEW.rezervacia_vybavenia_rezervacia_vybavenia_id,
                                    NEW.vybavenie_vybavenie_id,
                                    NEW.rezervovane_mnozstvo)$$

-- Partner Mesto Trnava nesmie mať žiadnu inú rolu. Študent, vyučujúci
-- a správca sa prekrývať môžu.
CREATE TRIGGER partner_mesto_trnava_rola_bi
BEFORE INSERT ON partner_mesto_trnava
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM student WHERE osoba_id = NEW.osoba_id)
       OR EXISTS (SELECT 1 FROM vyucujuci WHERE osoba_id = NEW.osoba_id)
       OR EXISTS (SELECT 1 FROM spravca WHERE osoba_id = NEW.osoba_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Partner Mesto Trnava nemoze mat prekryv s inym podtypom!';
    END IF;
END$$

CREATE TRIGGER student_rola_bi
BEFORE INSERT ON student
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM partner_mesto_trnava WHERE osoba_id = NEW.osoba_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student nemoze byt zaroven Partner Mesto Trnava!';
    END IF;
END$$

CREATE TRIGGER vyucujuci_rola_bi
BEFORE INSERT ON vyucujuci
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM partner_mesto_trnava WHERE osoba_id = NEW.osoba_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Vyucujuci nemoze byt zaroven Partner Mesto Trnava!';
    END IF;
END$$

CREATE TRIGGER spravca_rola_bi
BEFORE INSERT ON spravca
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM partner_mesto_trnava WHERE osoba_id = NEW.osoba_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Spravca nemoze byt zaroven Partner Mesto Trnava!';
    END IF;
END$$

DELIMITER ;

-- Aktuálne voľné množstvo vybavenia: nepoškodené kusy mínus kusy v práve
-- prebiehajúcich schválených rezerváciách. Stĺpec vybavenie.dostupne_mnozstvo
-- sa zatiaľ nikde neprepočítava, aktuálny stav ukazuje tento pohľad.
CREATE OR REPLACE VIEW aktualna_dostupnost_vybavenia AS
SELECT
    v.vybavenie_id,
    v.nazov,
    v.typ,
    v.celkove_mnozstvo,
    v.celkove_mnozstvo - v.poskodene_mnozstvo - COALESCE(SUM(
        CASE WHEN r.rezervacia_vybavenia_id IS NOT NULL THEN p.rezervovane_mnozstvo ELSE 0 END
    ), 0) AS dostupne_mnozstvo
FROM vybavenie v
LEFT JOIN polozka_rezervacie_vybavenia p
    ON p.vybavenie_vybavenie_id = v.vybavenie_id
LEFT JOIN rezervacia_vybavenia r
    ON r.rezervacia_vybavenia_id = p.rezervacia_vybavenia_rezervacia_vybavenia_id
   AND r.stav = 'approved'
   AND NOW() >= r.datum_cas_zaciatku
   AND NOW() < r.datum_cas_konca
GROUP BY
    v.vybavenie_id,
    v.nazov,
    v.typ,
    v.celkove_mnozstvo,
    v.poskodene_mnozstvo;
