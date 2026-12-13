-- SmartLab portál – testovacie údaje (MySQL)
--
-- Nahrávajte do čerstvo naimportovanej schémy (database/mysql/schema.sql).
-- Identifikátory prideľuje AUTO_INCREMENT od 1 a údaje sa na ne odvolávajú,
-- napr. správca s osoba_id 6. Testy kolízií sú v tests.sql.
--
-- Heslá testovacích účtov (prihlásenie e-mailom a heslom):
--   novak1@ucm.sk heslo123      horvath2@ucm.sk heslo456
--   kovacova4@trnava.sk heslo789   mrazova5@ucm.sk heslo124
--   kovacova3@trnava.sk heslo345   javorova1@ucm.sk heslo908
--   petras1@ucm.sk heslo877
-- V hash_hesla sú hashe SHA-512 crypt ($6$, openssl passwd -6), ktoré
-- PHP password_verify() overí. Backend ukladá nové heslá cez password_hash().

SET NAMES utf8mb4;

-- Osoby (osoba_id sa pri AUTO_INCREMENT nevypĺňa)
INSERT INTO osoba (meno, priezvisko, email, telefonne_cislo)
VALUES
    ('Martin', 'Novák',    'novak1@ucm.sk',       '0904191117'),  -- 1 študent
    ('Peter',  'Horváth',  'horvath2@ucm.sk',     '0903245622'),  -- 2 študent
    ('Anna',   'Kováčová', 'kovacova4@trnava.sk', '0903333275'),  -- 3 partner Mesto Trnava
    ('Lucia',  'Mrázová',  'mrazova5@ucm.sk',     '0904448524'),  -- 4 vyučujúci
    ('Viera',  'Kováčová', 'kovacova3@trnava.sk', '0903167311'),  -- 5 partner Mesto Trnava
    ('Lucia',  'Javorová', 'javorova1@ucm.sk',    '0904885441'),  -- 6 správca
    ('Michal', 'Petráš',   'petras1@ucm.sk',      '0904191767');  -- 7 správca

INSERT INTO student (osoba_id) VALUES (1), (2);
INSERT INTO partner_mesto_trnava (osoba_id) VALUES (3), (5);
INSERT INTO vyucujuci (osoba_id) VALUES (4);
INSERT INTO spravca (osoba_id) VALUES (6), (7);

-- Prihlasovacie účty. Pri vytvorení účtu nastaví backend stav 'aktivny',
-- zmenu na blokovaný/neaktívny bude riešiť backend cez UPDATE.
INSERT INTO prihlasovacie_ucty (hash_hesla, stav_uctu, osoba_osoba_id)
VALUES
    ('$6$I7gmtyHolbMrLpKt$uHIFA/4l.Tlulj1UnYqo19NGvG/EsWg2uBNmJ6pc4./eTQmZJbHKEowakiyrgS3eYnedPxKLsyEOFXQnXHS6c1', 'aktivny', 1),
    ('$6$1DiASpP1rLKIE4UX$ovZKA.YlByQ9Wffb5QTwj8aH9CXSEGTafCje.0mM5dqO0/jPNGSfunQMQUmAHLK0lwLcSnkwepElY9HK5XGDC.', 'aktivny', 2),
    ('$6$JRE4ttdxrE/Goxt2$i8lUbeFzOClp/vWC5JHymZ3j1gkAwRzV.S/3n8OLNEhkyYhF6AgfNCfMTH38xlHQVCr.NQfjZUspObkw9/SWI.', 'aktivny', 3),
    ('$6$wAMC0wEL5VKOM55i$Zv12gHAKmgzbDuONAc7/DSNQyZuNaI2NRH/fNX3Lmlj5D63IZ0cbVjEZlpysetP6B2S8eYu/sc3MxY2JPHT4m0', 'aktivny', 4),
    ('$6$DsOTTlXe6RExw/VD$plpB.qtHX5xuJcO1kH6ZL9UTOwHrjPaW6bgtAlNBboH2jSoWSP0WmRqld4sLvvIc1n8AIK8AI7vuc49S219.81', 'aktivny', 5),
    ('$6$fpHXtuLeMLXWjzzR$Hs8y/uA6EWhYRY09YhA7UDFaS9EustGaodaQM6TkS6YycYB4AMoHl7heE8stu/QMlBDXJs69cqDGOTzBfeHa3.', 'aktivny', 6),
    ('$6$tUZPcoiFdmdMGmzr$VnitufIFyPDOSQCiPC/jeMppDvCr9EPj0lQE5BOBBw8M9TQb5cKpUro5klz7qMSzeBWaHiwk5zdnnjC8d3jt6.', 'aktivny', 7);

-- Priestory
INSERT INTO priestor
    (nazov, typ, umiestnenie, kapacita, popis, spravca_osoba_id,
     pondelok, utorok, streda, stvrtok, piatok, sobota, nedela)
VALUES
    ('Zasadacka A', 'zasadacka', '1. poschodie', 14,
     'Zasadacka urcena na porady, stretnutia a skupinove aktivity.', 6,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene'),
    ('Ucebna A', 'ucebna', '1. poschodie', 32,
     'Ucebna urcena na vyucbu, workshopy a skolenia.', 7,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene'),
    ('Kancelarsky priestor A', 'kancelaria', '1. poschodie', 15,
     'Nezariadeny kancelarsky priestor pre projektove a skupinove aktivity.', 6,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene'),
    ('Kancelarsky priestor B', 'kancelaria', '1. poschodie', 15,
     'Nezariadeny kancelarsky priestor pre projektove a skupinove aktivity.', 7,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene'),
    ('Zasadacka B', 'zasadacka', '2. poschodie', 8,
     'Zasadacka SmartLabu pre vyskumne a projektove stretnutia.', 6,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene'),
    ('Zasadacka C', 'zasadacka', '2. poschodie', 9,
     'Zasadacka SmartLabu pre porady a spolupracu timov.', 7,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene'),
    ('Ucebna B', 'ucebna', '2. poschodie', 10,
     'Miestnost vhodna na skolenia, prezentacie a pracu v mensich skupinach.', 6,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene'),
    ('Ucebna C', 'ucebna', '2. poschodie', 5,
     'Mensia ucebna vhodna pre konzultacie a projektove stretnutia.', 7,
     '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-19:00', '08:00-17:00', 'zatvorene');

-- Vybavenie. Namiesto stavu sa eviduje počet poškodených kusov. Aktuálne voľné
-- množstvo ukazuje pohľad aktualna_dostupnost_vybavenia; pri počiatočnom
-- naplnení je dostupne_mnozstvo = celkove_mnozstvo - poskodene_mnozstvo.
INSERT INTO vybavenie
    (nazov, typ, moznosti_pouzitia, popis, spravca_osoba_id,
     celkove_mnozstvo, poskodene_mnozstvo, dostupne_mnozstvo)
VALUES
    -- 1 Kamery
    ('Kamera Canon EOS', 'kamera', 'video produkcia, fotografovanie, livestream',
     'Digitalna kamera urcena na tvorbu multimedialneho obsahu.', 6, 5, 0, 5),
    -- 2 Headsety
    ('Logitech Headset', 'headset', 'online vyucba, videokonferencie, komunikacia',
     'Headset s mikrofonom pre pracu a vzdelavanie.', 7, 20, 0, 20),
    -- 3–5 Virtuálna realita
    ('Meta Quest 3', 'VR headset', 'virtualna realita, vyucba, simulacie',
     'Samostatny headset pre virtualnu realitu.', 6, 5, 0, 5),
    ('HTC Vive Pro', 'VR headset', 'virtualna realita, vyskum, simulacie',
     'Profesionalny VR headset na pokrocile aplikacie.', 7, 5, 0, 5),
    ('Leap Motion Controller', 'VR ovladac', 'ovladanie vo virtualnej realite, sledovanie pohybu ruk',
     'Zariadenie na snimanie pohybov ruk vo VR prostredi.', 6, 5, 0, 5),
    -- 6 Stolné počítače
    ('Dell OptiPlex', 'stolny pocitac', 'programovanie, vyucba, administrativna praca',
     'Stolny pocitac urceny pre laboratoria a ucebne.', 7, 20, 0, 20),
    -- 7 Tablety
    ('Samsung Galaxy Tab', 'tablet', 'prezentacie, mobilna praca, vzdelavanie',
     'Tablet vhodny na pracu a studium.', 6, 10, 0, 10),
    -- 8 Premietačky
    ('Epson Projector', 'premietacka', 'prezentacie, vyucba, workshopy',
     'Datovy projektor pre prezentacne priestory.', 7, 3, 0, 3),
    -- 9 Notebooky
    ('Lenovo ThinkPad', 'notebook', 'programovanie, administrativna praca, vyucba',
     'Prenosny pocitac urceny pre studentov a zamestnancov.', 6, 10, 0, 10),
    -- 10–14 Ďalšie vybavenie IT laboratória
    ('Raspberry Pi 5', 'mikropocitac', 'IoT projekty, programovanie, experimenty',
     'Jednodeskovy pocitac pre vzdelavanie a vyskum.', 7, 10, 1, 9),
    ('Arduino Uno', 'vyvojova doska', 'elektronika, robotika, IoT',
     'Vyvojova doska pre navrh a testovanie elektronickych projektov.', 6, 10, 0, 10),
    ('3D Tlaciaren Prusa MK4', '3D tlaciaren', '3D modelovanie, prototypovanie, vyucba',
     'Zariadenie na aditivnu vyrobu a tvorbu prototypov.', 7, 10, 0, 10),
    ('Mikrokontroler ESP32', 'mikrokontroler', 'IoT projekty, bezdrotova komunikacia',
     'Programovatelny mikrokontroler s WiFi a Bluetooth.', 6, 10, 0, 10),
    ('Roboticka stavebnica LEGO Mindstorms', 'roboticka sada', 'robotika, programovanie, vzdelavanie',
     'Vzdelavacia sada na stavbu a programovanie robotov.', 7, 10, 0, 10);

-- Rezervácie priestorov. Schválené rezervácie možno vložiť rovno ako 'approved',
-- triggery skontrolujú kolíziu pri vkladaní ich položiek.
INSERT INTO rezervacia_priestoru
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia,
     datum_rozhodnutia, dovod_zamietnutia_zrusenia, osoba_osoba_id, spravca_osoba_id)
VALUES
    -- 1
    ('Semestralny projekt studentov', '2026-12-10 09:00:00', '2026-12-10 12:00:00', 'approved',
     '2026-12-02 10:00:00', '2026-12-03 08:30:00', NULL, 1, 6),
    -- 2
    ('Workshop programovania', '2026-12-12 13:00:00', '2026-12-12 16:00:00', 'approved',
     '2026-12-02 10:15:00', '2026-12-03 09:00:00', NULL, 4, 7),
    -- 3
    ('Skupinova praca studentov', '2026-12-15 10:00:00', '2026-12-15 13:00:00', 'pending',
     '2026-12-02 11:00:00', NULL, NULL, 2, NULL),
    -- 4
    ('Porada zamestnancov mesta', '2026-12-18 14:00:00', '2026-12-18 16:00:00', 'approved',
     '2026-12-02 11:20:00', '2026-12-03 10:00:00', NULL, 3, 6),
    -- 5
    ('Interna porada SmartLabu', '2026-12-20 09:00:00', '2026-12-20 11:00:00', 'rejected',
     '2026-12-02 12:00:00', '2026-12-03 10:30:00',
     'V pozadovanom termine je priestor uz rezervovany pre inu aktivitu.', 7, 6);

-- Rezervácie vybavenia
INSERT INTO rezervacia_vybavenia
    (ucel, datum_cas_zaciatku, datum_cas_konca, stav, datum_vytvorenia,
     datum_rozhodnutia, dovod_zamietnutia_zrusenia, osoba_osoba_id, spravca_osoba_id)
VALUES
    -- 1
    ('Natacanie prezentacneho videa SmartLabu', '2026-12-11 08:00:00', '2026-12-11 15:00:00', 'approved',
     '2026-12-02 09:00:00', '2026-12-03 08:00:00', NULL, 1, 6),
    -- 2
    ('Workshop virtualnej reality', '2026-12-12 09:00:00', '2026-12-12 16:00:00', 'approved',
     '2026-12-02 09:15:00', '2026-12-03 08:15:00', NULL, 4, 7),
    -- 3
    ('Studentsky IoT projekt', '2026-12-14 10:00:00', '2026-12-14 18:00:00', 'pending',
     '2026-12-02 10:00:00', NULL, NULL, 2, NULL),
    -- 4
    ('Prezentacia projektu Mesto Trnava', '2026-12-16 09:00:00', '2026-12-16 12:00:00', 'approved',
     '2026-12-02 10:30:00', '2026-12-03 09:00:00', NULL, 3, 6),
    -- 5
    ('Multimedialne natacanie podujatia', '2026-12-21 08:00:00', '2026-12-21 12:00:00', 'rejected',
     '2026-12-02 11:00:00', '2026-12-03 09:30:00',
     'V pozadovanom termine nie je dostupne pozadovane mnozstvo vybavenia.', 7, 6);

-- Položky rezervácií priestorov
INSERT INTO polozka_rezervacie_priestoru
    (rezervacia_priestoru_rezervacia_priestoru_id, poradie, priestor_priestor_id)
VALUES
    (1, 1, 2),  -- Semestralny projekt studentov: Ucebna A
    (2, 1, 7),  -- Workshop programovania: Ucebna B
    (3, 1, 3),  -- Skupinova praca studentov: Kancelarsky priestor A
    (4, 1, 1),  -- Porada zamestnancov mesta: Zasadacka A
    (5, 1, 5);  -- Interna porada SmartLabu: Zasadacka B

-- Položky rezervácií vybavenia
INSERT INTO polozka_rezervacie_vybavenia
    (rezervacia_vybavenia_rezervacia_vybavenia_id, poradie, vybavenie_vybavenie_id, rezervovane_mnozstvo)
VALUES
    -- 1: Natacanie prezentacneho videa SmartLabu, 11. 12. 2026
    (1, 1, 1, 2),   -- Kamera Canon EOS
    (1, 2, 2, 3),   -- Logitech Headset
    (1, 3, 9, 2),   -- Lenovo ThinkPad
    (1, 4, 8, 1),   -- Epson Projector
    -- 2: Workshop virtualnej reality, 12. 12. 2026
    (2, 1, 3, 3),   -- Meta Quest 3
    (2, 2, 4, 2),   -- HTC Vive Pro
    (2, 3, 5, 3),   -- Leap Motion Controller
    (2, 4, 6, 5),   -- Dell OptiPlex
    -- 3: Studentsky IoT projekt, 14. 12. 2026
    (3, 1, 10, 4),  -- Raspberry Pi 5
    (3, 2, 11, 5),  -- Arduino Uno
    (3, 3, 13, 4),  -- Mikrokontroler ESP32
    (3, 4, 14, 2),  -- Roboticka stavebnica LEGO Mindstorms
    -- 4: Prezentacia projektu Mesto Trnava, 16. 12. 2026
    (4, 1, 7, 5),   -- Samsung Galaxy Tab
    (4, 2, 8, 1),   -- Epson Projector
    (4, 3, 2, 4),   -- Logitech Headset
    (4, 4, 9, 3),   -- Lenovo ThinkPad
    -- 5: Multimedialne natacanie podujatia, 21. 12. 2026
    (5, 1, 1, 5),   -- Kamera Canon EOS
    (5, 2, 2, 10),  -- Logitech Headset
    (5, 3, 9, 6),   -- Lenovo ThinkPad
    (5, 4, 8, 2);   -- Epson Projector
