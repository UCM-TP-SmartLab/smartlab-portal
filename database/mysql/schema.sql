-- SmartLab portál – schéma databázy (MySQL)
-- Prepis exportu z Oracle SQL Developer Data Modeler (database/oracle/SmartLab22112026.sql).
--
-- Štruktúra skriptu:
--   1. Základný model – priamy prepis Oracle exportu z Data Modelera (tabuľky a cudzie kľúče).
--   2. Dodatočná logika – úpravy a obmedzenia doplnené priamo pre MySQL (koniec skriptu).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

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

-- Kontroly hodnôt

ALTER TABLE priestor
    ADD CONSTRAINT priestor_kapacita_ck CHECK (kapacita > 0);

ALTER TABLE vybavenie
    ADD CONSTRAINT vybavenie_mnozstvo_ck CHECK (celkove_mnozstvo >= 0
        AND dostupne_mnozstvo BETWEEN 0 AND celkove_mnozstvo);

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
