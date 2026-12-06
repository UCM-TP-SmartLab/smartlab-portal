CREATE TABLE OSOBA 
    ( 
     osoba_id        INT AUTO_INCREMENT  NOT NULL , 
     meno            VARCHAR (50)  NOT NULL , 
     priezvisko      VARCHAR (50)  NOT NULL , 
     email           VARCHAR (100)  NOT NULL , 
     telefonne_cislo VARCHAR (30)  NOT NULL ,
     PRIMARY KEY ( osoba_id ),
     UNIQUE ( email )
    ) ENGINE=InnoDB
;


CREATE TABLE PARTNER_MESTO_TRNAVA 
    ( 
     osoba_id INT  NOT NULL 
    ) ENGINE=InnoDB
;

ALTER TABLE PARTNER_MESTO_TRNAVA 
    ADD PRIMARY KEY ( osoba_id ) ;

CREATE TABLE POLOZKA_REZERVACIE_PRIESTORU 
    ( 
     REZERVACIA_PRIESTOR_rez_p_id INT  NOT NULL , 
     poradie                      INT  NOT NULL , 
     PRIESTOR_priestor_id         INT  NOT NULL  
    ) ENGINE=InnoDB
;

ALTER TABLE POLOZKA_REZERVACIE_PRIESTORU 
    ADD PRIMARY KEY ( REZERVACIA_PRIESTOR_rez_p_id, PRIESTOR_priestor_id ) ;

CREATE TABLE POLOZKA_REZERVACIE_VYBAVENIA 
    ( 
     REZERVACIA_VYBAVENIA_rez_v_id INT  NOT NULL , 
     poradie                       INT  NOT NULL , 
     VYBAVENIE_vybavenie_id        INT  NOT NULL ,  
     rezervovane_mnozstvo          INT  NOT NULL 
    ) ENGINE=InnoDB
;

ALTER TABLE POLOZKA_REZERVACIE_VYBAVENIA 
    ADD PRIMARY KEY ( REZERVACIA_VYBAVENIA_rez_v_id, VYBAVENIE_vybavenie_id ) ;

CREATE TABLE PRIESTOR 
    ( 
     priestor_id      INT AUTO_INCREMENT  NOT NULL , 
     nazov            VARCHAR (100)  NOT NULL , 
     typ              VARCHAR (100)  NOT NULL , 
     umiestnenie      VARCHAR (100)  NOT NULL , 
     kapacita         INT  NOT NULL , 
     popis            VARCHAR (500)  NOT NULL , 
     SPRAVCA_osoba_id INT  NOT NULL , 
     pondelok         VARCHAR (20)  NOT NULL , 
     utorok           VARCHAR (20)  NOT NULL , 
     streda           VARCHAR (20)  NOT NULL , 
     stvrtok          VARCHAR (20)  NOT NULL , 
     piatok           VARCHAR (20)  NOT NULL , 
     sobota           VARCHAR (20)  NOT NULL , 
     nedela           VARCHAR (20)  NOT NULL ,
     PRIMARY KEY ( priestor_id ) 
    ) ENGINE=InnoDB
;

CREATE TABLE PRIHLASOVACIE_UCTY 
    ( 
     ucet_id        INT AUTO_INCREMENT  NOT NULL , 
     hash_hesla     VARCHAR (250)  NOT NULL , 
     stav_uctu      VARCHAR (20)  NOT NULL , 
     OSOBA_osoba_id INT  NOT NULL ,
     PRIMARY KEY ( ucet_id ) ,
     UNIQUE ( OSOBA_osoba_id ) 
    ) ENGINE=InnoDB
;

CREATE TABLE REZERVACIA_PRIESTORU 
    ( 
     rezervacia_priestoru_id INT AUTO_INCREMENT  NOT NULL , 
     ucel                    VARCHAR (200)  NOT NULL , 
     datum_cas_zaciatku      DATETIME  NOT NULL , 
     datum_cas_konca         DATETIME  NOT NULL , 
     stav                    VARCHAR (50)  NOT NULL , 
     datum_vytvorenia        DATETIME  NOT NULL , 
     datum_rozhodnutia       DATETIME , 
     dovod_zamietnutia_zrusenia VARCHAR(500),
     OSOBA_osoba_id          INT  NOT NULL , 
     SPRAVCA_osoba_id        INT ,
     PRIMARY KEY ( rezervacia_priestoru_id )
    ) ENGINE=InnoDB
;

CREATE TABLE REZERVACIA_VYBAVENIA 
    ( 
     rezervacia_vybavenia_id INT AUTO_INCREMENT  NOT NULL , 
     ucel                    VARCHAR (200)  NOT NULL , 
     datum_cas_zaciatku      DATETIME  NOT NULL , 
     datum_cas_konca         DATETIME  NOT NULL , 
     stav                    VARCHAR (50)  NOT NULL , 
     datum_vytvorenia        DATETIME  NOT NULL , 
     datum_rozhodnutia       DATETIME , 
     dovod_zamietnutia_zrusenia VARCHAR(500),
     OSOBA_osoba_id          INT  NOT NULL , 
     SPRAVCA_osoba_id        INT ,
     PRIMARY KEY ( rezervacia_vybavenia_id )
    ) ENGINE=InnoDB
;

CREATE TABLE SPRAVCA 
    ( 
     osoba_id INT  NOT NULL 
    ) ENGINE=InnoDB
;

ALTER TABLE SPRAVCA 
    ADD PRIMARY KEY ( osoba_id ) ;

CREATE TABLE STUDENT 
    ( 
     osoba_id INT  NOT NULL 
    ) ENGINE=InnoDB
;

ALTER TABLE STUDENT 
    ADD PRIMARY KEY ( osoba_id ) ;


CREATE TABLE VYBAVENIE 
    ( 
     vybavenie_id      INT AUTO_INCREMENT  NOT NULL , 
     nazov             VARCHAR (100)  NOT NULL , 
     typ               VARCHAR (100)  NOT NULL ,  
     moznosti_pouzitia VARCHAR (300)  NOT NULL , 
     popis             VARCHAR (500)  NOT NULL , 
     SPRAVCA_osoba_id  INT  NOT NULL , 
     celkove_mnozstvo  INT  NOT NULL , 
     poskodene_mnozstvo INT NOT NULL DEFAULT 0,
     dostupne_mnozstvo INT  NOT NULL ,
     PRIMARY KEY ( vybavenie_id )
    ) ENGINE=InnoDB
;

CREATE TABLE VYUCUJUCI 
    ( 
     osoba_id INT  NOT NULL 
    ) ENGINE=InnoDB
;

ALTER TABLE VYUCUJUCI 
    ADD PRIMARY KEY ( osoba_id ) ;

ALTER TABLE PARTNER_MESTO_TRNAVA 
    ADD CONSTRAINT PARTNER_MESTO_TRNAVA_OSOBA_FK FOREIGN KEY 
    ( 
     osoba_id
    ) 
    REFERENCES OSOBA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE POLOZKA_REZERVACIE_PRIESTORU 
    ADD CONSTRAINT POLOZKA_REZERV_PRIESTORU_P_FK FOREIGN KEY 
    ( 
     PRIESTOR_priestor_id
    ) 
    REFERENCES PRIESTOR 
    ( 
     priestor_id
    ) 
;

ALTER TABLE POLOZKA_REZERVACIE_PRIESTORU 
    ADD CONSTRAINT POLOZKA_REZERVACI_P_REZ_P_FK FOREIGN KEY 
    ( 
     REZERVACIA_PRIESTOR_rez_p_id
    ) 
    REFERENCES REZERVACIA_PRIESTORU 
    ( 
     rezervacia_priestoru_id
    ) 
;

ALTER TABLE POLOZKA_REZERVACIE_VYBAVENIA 
    ADD CONSTRAINT POLOZKA_REZERVACI_V_REZ_V_FK FOREIGN KEY 
    ( 
     REZERVACIA_VYBAVENIA_rez_v_id
    ) 
    REFERENCES REZERVACIA_VYBAVENIA 
    ( 
     rezervacia_vybavenia_id
    ) 
;

ALTER TABLE POLOZKA_REZERVACIE_VYBAVENIA 
    ADD CONSTRAINT POLOZKA_REZERVACIE_VYBAV_V_FK FOREIGN KEY 
    ( 
     VYBAVENIE_vybavenie_id
    ) 
    REFERENCES VYBAVENIE 
    ( 
     vybavenie_id
    ) 
;

ALTER TABLE PRIESTOR 
    ADD CONSTRAINT PRIESTOR_SPRAVCA_FK FOREIGN KEY 
    ( 
     SPRAVCA_osoba_id
    ) 
    REFERENCES SPRAVCA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE PRIHLASOVACIE_UCTY 
    ADD CONSTRAINT PRIHLASOVACIE_UCTY_OSOBA_FK FOREIGN KEY 
    ( 
     OSOBA_osoba_id
    ) 
    REFERENCES OSOBA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE REZERVACIA_PRIESTORU 
    ADD CONSTRAINT REZERVACIA_PRIESTO_SPRAVCA_FK FOREIGN KEY 
    ( 
     SPRAVCA_osoba_id
    ) 
    REFERENCES SPRAVCA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE REZERVACIA_PRIESTORU 
    ADD CONSTRAINT REZERVACIA_PRIESTORU_OSOBA_FK FOREIGN KEY 
    ( 
     OSOBA_osoba_id
    ) 
    REFERENCES OSOBA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE REZERVACIA_VYBAVENIA 
    ADD CONSTRAINT REZERVACIA_VYBAVEN_SPRAVCA_FK FOREIGN KEY 
    ( 
     SPRAVCA_osoba_id
    ) 
    REFERENCES SPRAVCA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE REZERVACIA_VYBAVENIA 
    ADD CONSTRAINT REZERVACIA_VYBAVENIA_OSOBA_FK FOREIGN KEY 
    ( 
     OSOBA_osoba_id
    ) 
    REFERENCES OSOBA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE SPRAVCA 
    ADD CONSTRAINT SPRAVCA_OSOBA_FK FOREIGN KEY 
    ( 
     osoba_id
    ) 
    REFERENCES OSOBA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE STUDENT 
    ADD CONSTRAINT STUDENT_OSOBA_FK FOREIGN KEY 
    ( 
     osoba_id
    ) 
    REFERENCES OSOBA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE VYBAVENIE 
    ADD CONSTRAINT VYBAVENIE_SPRAVCA_FK FOREIGN KEY 
    ( 
     SPRAVCA_osoba_id
    ) 
    REFERENCES SPRAVCA 
    ( 
     osoba_id
    ) 
;

ALTER TABLE VYUCUJUCI 
    ADD CONSTRAINT VYUCUJUCI_OSOBA_FK FOREIGN KEY 
    ( 
     osoba_id
    ) 
    REFERENCES OSOBA 
    ( 
     osoba_id
    ) 
;
-- DODATOCNA LOGIKA: 
-- ===============================================================================================================================

DELIMITER $$

CREATE TRIGGER kontrola_rezervacie_priestoru_insert
BEFORE INSERT ON REZERVACIA_PRIESTORU
FOR EACH ROW
BEGIN
    IF NEW.datum_cas_konca <= NEW.datum_cas_zaciatku THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Koniec rezervacie musi byt neskor ako zaciatok!';
    END IF;
END$$

DELIMITER ;

DELIMITER //

CREATE TRIGGER kontrola_rezervacie_priestoru
BEFORE UPDATE ON REZERVACIA_PRIESTORU
FOR EACH ROW
BEGIN

 -- KONTROLA PLATNOSTI CASOVEHO INTERVALU
    IF NEW.datum_cas_konca <= NEW.datum_cas_zaciatku THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Koniec rezervacie musi byt neskor ako zaciatok!';

    END IF;

    -- Kontrola sa vykonava iba pri schvalovani rezervacie
    IF NEW.stav = 'schvalena' AND OLD.stav <> 'schvalena' THEN

        IF EXISTS (
            SELECT 1
            FROM POLOZKA_REZERVACIE_PRIESTORU nova

            JOIN POLOZKA_REZERVACIE_PRIESTORU existujuca
                ON nova.PRIESTOR_priestor_id =
                   existujuca.PRIESTOR_priestor_id

            JOIN REZERVACIA_PRIESTORU r
                ON r.rezervacia_priestoru_id =
                   existujuca.REZERVACIA_PRIESTOR_rez_p_id

            WHERE nova.REZERVACIA_PRIESTOR_rez_p_id =
                  NEW.rezervacia_priestoru_id

              AND r.stav = 'schvalena'

              AND r.rezervacia_priestoru_id <>
                  NEW.rezervacia_priestoru_id

              -- Kontrola casoveho prekryvania
              AND NEW.datum_cas_zaciatku < r.datum_cas_konca
              AND NEW.datum_cas_konca > r.datum_cas_zaciatku
        )
        THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
            'Priestor je uz v tomto termine rezervovany!';
        END IF;

    END IF;

END //

DELIMITER ;


DELIMITER //

CREATE TRIGGER kontrola_rezervacie_vybavenia
BEFORE UPDATE ON REZERVACIA_VYBAVENIA
FOR EACH ROW
BEGIN

    -- KONTROLA PLATNOSTI CASOVEHO INTERVALU
    IF NEW.datum_cas_konca <= NEW.datum_cas_zaciatku THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Koniec rezervacie musi byt neskor ako zaciatok!';

    END IF;


    -- KONTROLA SA VYKONAVA IBA PRI SCHVALOVANI REZERVACIE
    IF NEW.stav = 'schvalena' AND OLD.stav <> 'schvalena' THEN


        IF EXISTS (
            SELECT 1
            FROM POLOZKA_REZERVACIE_VYBAVENIA nova

            JOIN VYBAVENIE v
                ON v.vybavenie_id =
                   nova.VYBAVENIE_vybavenie_id

            WHERE nova.REZERVACIA_VYBAVENIA_rez_v_id =
                  NEW.rezervacia_vybavenia_id

            AND (

                nova.rezervovane_mnozstvo +

                (
                    SELECT COALESCE(
                        SUM(stara.rezervovane_mnozstvo), 0
                    )
                    FROM POLOZKA_REZERVACIE_VYBAVENIA stara

                    JOIN REZERVACIA_VYBAVENIA r
                        ON r.rezervacia_vybavenia_id =
                           stara.REZERVACIA_VYBAVENIA_rez_v_id

                    WHERE stara.VYBAVENIE_vybavenie_id =
                          nova.VYBAVENIE_vybavenie_id

                      AND r.stav = 'schvalena'

                      -- VYLUCENIE AKTUALNEJ REZERVACIE
                      AND r.rezervacia_vybavenia_id <>
                          NEW.rezervacia_vybavenia_id

                      -- KONTROLA CASOVEHO PREKRYVANIA
                      AND NEW.datum_cas_zaciatku < r.datum_cas_konca
                      AND NEW.datum_cas_konca > r.datum_cas_zaciatku
                )

            ) > (v.celkove_mnozstvo - v.poskodene_mnozstvo)

        )
        THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
            'Nie je dostatok volneho vybavenia v tomto termine!';
        END IF;

    END IF;

END //

DELIMITER ;


-- VYTVORENIE ALEBO AKTUALIZACIA POHLADU
-- NA AKTUALNU DOSTUPNOST VYBAVENIA

CREATE OR REPLACE VIEW AKTUALNA_DOSTUPNOST_VYBAVENIA AS

SELECT
    v.vybavenie_id,
    v.nazov,
    v.typ,
    v.celkove_mnozstvo,

    (v.celkove_mnozstvo - v.poskodene_mnozstvo) - COALESCE(
        SUM(
            CASE
                WHEN r.rezervacia_vybavenia_id IS NOT NULL
                THEN p.rezervovane_mnozstvo
                ELSE 0
            END
        ), 0
    ) AS dostupne_mnozstvo

FROM VYBAVENIE v

LEFT JOIN POLOZKA_REZERVACIE_VYBAVENIA p
    ON p.VYBAVENIE_vybavenie_id = v.vybavenie_id

LEFT JOIN REZERVACIA_VYBAVENIA r
    ON r.rezervacia_vybavenia_id =
       p.REZERVACIA_VYBAVENIA_rez_v_id

    AND r.stav = 'schvalena'
    AND NOW() >= r.datum_cas_zaciatku
    AND NOW() < r.datum_cas_konca

GROUP BY
    v.vybavenie_id,
    v.nazov,
    v.typ,
    v.celkove_mnozstvo,
    v.poskodene_mnozstvo;


-- ZOBRAZENIE AKTUALNEJ DOSTUPNOSTI VYBAVENIA

SELECT *
FROM AKTUALNA_DOSTUPNOST_VYBAVENIA;

-- KONTROLA PREKRYVANIA PODTYPOV OSOBY

DELIMITER //

-- PARTNER MESTO TRNAVA

CREATE TRIGGER kontrola_partner_insert
BEFORE INSERT ON PARTNER_MESTO_TRNAVA
FOR EACH ROW
BEGIN

    IF EXISTS (
        SELECT 1 FROM STUDENT
        WHERE osoba_id = NEW.osoba_id
    )
    OR EXISTS (
        SELECT 1 FROM VYUCUJUCI
        WHERE osoba_id = NEW.osoba_id
    )
    OR EXISTS (
        SELECT 1 FROM SPRAVCA
        WHERE osoba_id = NEW.osoba_id
    )
    THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Partner Mesto Trnava nemoze mat prekryv s inym podtypom!';
    END IF;

END //

-- STUDENT

CREATE TRIGGER kontrola_student_insert
BEFORE INSERT ON STUDENT
FOR EACH ROW
BEGIN

    IF EXISTS (
        SELECT 1 FROM PARTNER_MESTO_TRNAVA
        WHERE osoba_id = NEW.osoba_id
    )
    THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Student nemoze byt zaroven Partner Mesto Trnava!';
    END IF;

END //

-- VYUCUJUCI

CREATE TRIGGER kontrola_vyucujuci_insert
BEFORE INSERT ON VYUCUJUCI
FOR EACH ROW
BEGIN

    IF EXISTS (
        SELECT 1 FROM PARTNER_MESTO_TRNAVA
        WHERE osoba_id = NEW.osoba_id
    )
    THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Vyucujuci nemoze byt zaroven Partner Mesto Trnava!';
    END IF;

END //

-- SPRAVCA

CREATE TRIGGER kontrola_spravca_insert
BEFORE INSERT ON SPRAVCA
FOR EACH ROW
BEGIN

    IF EXISTS (
        SELECT 1 FROM PARTNER_MESTO_TRNAVA
        WHERE osoba_id = NEW.osoba_id
    )
    THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Spravca nemoze byt zaroven Partner Mesto Trnava!';
    END IF;

END //

DELIMITER ;

