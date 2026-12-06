-- NAPLNENIE TABULKY OSOBA, /pri AUTO_INCREMENT sa nevyplna osoba_id/
INSERT INTO OSOBA
(meno, priezvisko, email, telefonne_cislo)
VALUES
('Martin','Novák','novak1@ucm.sk','0904191117'),
('Peter','Horváth','horvath2@ucm.sk','0903245622'),
('Anna','Kováčová','kovacova4@trnava.sk','0903333275'),
('Lucia','Mrázová','mrazova5@ucm.sk','0904448524'),
 ('Viera','Kováčová','kovacova3@trnava.sk','0903167311'),
('Lucia','Javorová','javorova1@ucm.sk','0904885441'),
('Michal','Petráš','petras1@ucm.sk','0904191767');

INSERT INTO STUDENT
(osoba_id)
VALUES (1);

INSERT INTO STUDENT
(osoba_id)
VALUES (2);

INSERT INTO PARTNER_MESTO_TRNAVA
(osoba_id)
VALUES (3);

INSERT INTO VYUCUJUCI
(osoba_id)
VALUES (4);

INSERT INTO PARTNER_MESTO_TRNAVA
(osoba_id)
VALUES (5);

INSERT INTO SPRAVCA
(osoba_id)
VALUES (6);

INSERT INTO SPRAVCA
(osoba_id)
VALUES (7);

/*
NAPLNENIE TABULKY PRIHLASOVACIE UCTY (pri vytvorení účtu sa stav účtu nastaví na aktivny, nastavuje aplikačná logika backendu, 
zmenu stavu na blokovany/neaktivny bude riesit backend aplikacie pomocou UPDATE. Prihlasovanie bude prebiehať pomocou emailu a hesla. 
*/
INSERT INTO PRIHLASOVACIE_UCTY
(hash_hesla, stav_uctu, OSOBA_osoba_id)
VALUES
('heslo123','aktivny',1),
('heslo456','aktivny',2),
('heslo789','aktivny',3),
('heslo124','aktivny',4),
('heslo345','aktivny',5),
('heslo908','aktivny',6),
('heslo877','aktivny',7);

/* NAPLNENIE TABULKY PRIESTOR */

INSERT INTO PRIESTOR
(
    nazov,
    typ,
    umiestnenie,
    kapacita,
    popis,
    SPRAVCA_osoba_id,
    pondelok,
    utorok,
    streda,
    stvrtok,
    piatok,
    sobota,
    nedela
)
VALUES
(
    'Zasadacka A',
    'zasadacka',
    '1. poschodie',
    14,
    'Zasadacka urcena na porady, stretnutia a skupinove aktivity.',
    6,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
),
(
    'Ucebna A',
    'ucebna',
    '1. poschodie',
    32,
    'Ucebna urcena na vyucbu, workshopy a skolenia.',
    7,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
),
(
    'Kancelarsky priestor A',
    'kancelaria',
    '1. poschodie',
    15,
    'Nezariadeny kancelarsky priestor pre projektove a skupinove aktivity.',
    6,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
),
(
    'Kancelarsky priestor B',
    'kancelaria',
    '1. poschodie',
    15,
    'Nezariadeny kancelarsky priestor pre projektove a skupinove aktivity.',
    7,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
),
(
    'Zasadacka B',
    'zasadacka',
    '2. poschodie',
    8,
    'Zasadacka SmartLabu pre vyskumne a projektove stretnutia.',
    6,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
),
(
    'Zasadacka C',
    'zasadacka',
    '2. poschodie',
    9,
    'Zasadacka SmartLabu pre porady a spolupracu timov.',
    7,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
),
(
    'Ucebna B',
    'ucebna',
    '2. poschodie',
    10,
    'Miestnost vhodna na skolenia, prezentacie a pracu v mensich skupinach.',
    6,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
),
(
    'Ucebna C',
    'ucebna',
    '2. poschodie',
    5,
    'Mensia ucebna vhodna pre konzultacie a projektove stretnutia.',
    7,
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-19:00',
    '08:00-17:00',
    'zatvorene'
);

/*
keďže v databáze sa dostupne_mnozstvo bude neskôr odvodzovať od rezervácií, pri počiatočnom     
naplnení dostupne_mnozstvo = celkove_mnozstvo, pretože zatiaľ neexistujú žiadne rezervácie */

/* NAPLNENIE TABULKY VYBAVENIE, nebude atribut stav, ale atribut poskodene_mnozstvo */

INSERT INTO VYBAVENIE
(
    nazov,
    typ,
    moznosti_pouzitia,
    popis,
    SPRAVCA_osoba_id,
    celkove_mnozstvo,
    poskodene_mnozstvo,
    dostupne_mnozstvo
)
VALUES

-- Kamery
(
    'Kamera Canon EOS',
    'kamera',
    'video produkcia, fotografovanie, livestream',
    'Digitalna kamera urcena na tvorbu multimedialneho obsahu.',
    6,
    5,
    0,
    5
),

-- Headsety
(
    'Logitech Headset',
    'headset',
    'online vyucba, videokonferencie, komunikacia',
    'Headset s mikrofonom pre pracu a vzdelavanie.',
    7,
    20,
    0,
    20
),

-- Virtualna realita
(
    'Meta Quest 3',
    'VR headset',
    'virtualna realita, vyucba, simulacie',
    'Samostatny headset pre virtualnu realitu.',
    6,
    5,
    0,
    5
),

(
    'HTC Vive Pro',
    'VR headset',
    'virtualna realita, vyskum, simulacie',
    'Profesionalny VR headset na pokrocile aplikacie.',
    7,
    5,
    0,
    5
),

(
    'Leap Motion Controller',
    'VR ovladac',
    'ovladanie vo virtualnej realite, sledovanie pohybu ruk',
    'Zariadenie na snimanie pohybov ruk vo VR prostredi.',
    6,
    5,
    0,
    5
),

-- Stolne pocitace
(
    'Dell OptiPlex',
    'stolny pocitac',
    'programovanie, vyucba, administrativna praca',
    'Stolny pocitac urceny pre laboratoria a ucebne.',
    7,
    20,
    0,
    20
),

-- Tablety
(
    'Samsung Galaxy Tab',
    'tablet',
    'prezentacie, mobilna praca, vzdelavanie',
    'Tablet vhodny na pracu a studium.',
    6,
    10,
    0,
    10
),

-- Premietacky
(
    'Epson Projector',
    'premietacka',
    'prezentacie, vyucba, workshopy',
    'Datovy projektor pre prezentacne priestory.',
    7,
    3,
    0,
    3
),

-- Notebooky
(
    'Lenovo ThinkPad',
    'notebook',
    'programovanie, administrativna praca, vyucba',
    'Prenosny pocitac urceny pre studentov a zamestnancov.',
    6,
    10,
    0,
    10
),

-- Dalsie vybavenie IT laboratoria

(
    'Raspberry Pi 5',
    'mikropocitac',
    'IoT projekty, programovanie, experimenty',
    'Jednodeskovy pocitac pre vzdelavanie a vyskum.',
    7,
    10,
    1,
    9
),

(
    'Arduino Uno',
    'vyvojova doska',
    'elektronika, robotika, IoT',
    'Vyvojova doska pre navrh a testovanie elektronickych projektov.',
    6,
    10,
    0,
    10
),

(
    '3D Tlaciaren Prusa MK4',
    '3D tlaciaren',
    '3D modelovanie, prototypovanie, vyucba',
    'Zariadenie na aditivnu vyrobu a tvorbu prototypov.',
    7,
    10,
    0,
    10
),

(
    'Mikrokontroler ESP32',
    'mikrokontroler',
    'IoT projekty, bezdrotova komunikacia',
    'Programovatelny mikrokontroler s WiFi a Bluetooth.',
    6,
    10,
    0,
    10
),

(
    'Roboticka stavebnica LEGO Mindstorms',
    'roboticka sada',
    'robotika, programovanie, vzdelavanie',
    'Vzdelavacia sada na stavbu a programovanie robotov.',
    7,
    10,
    0,
    10
);

/* NAPLNENIE TABULKY REZERVACIA_PRIESTORU */

INSERT INTO REZERVACIA_PRIESTORU
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    datum_rozhodnutia,
    dovod_zamietnutia_zrusenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES

(
    'Semestralny projekt studentov',
    '2026-12-10 09:00:00',
    '2026-12-10 12:00:00',
    'schvalena',
    '2026-12-02 10:00:00',
    '2026-12-03 08:30:00',
    NULL,
    1,
    6
),

(
    'Workshop programovania',
    '2026-12-12 13:00:00',
    '2026-12-12 16:00:00',
    'schvalena',
    '2026-12-02 10:15:00',
    '2026-12-03 09:00:00',
    NULL,
    4,
    7
),

(
    'Skupinova praca studentov',
    '2026-12-15 10:00:00',
    '2026-12-15 13:00:00',
    'caka_na_schvalenie',
    '2026-12-02 11:00:00',
    NULL,
    NULL,
    2,
    NULL
),

(
    'Porada zamestnancov mesta',
    '2026-12-18 14:00:00',
    '2026-12-18 16:00:00',
    'schvalena',
    '2026-12-02 11:20:00',
    '2026-12-03 10:00:00',
    NULL,
    3,
    6
),

(
    'Interna porada SmartLabu',
    '2026-12-20 09:00:00',
    '2026-12-20 11:00:00',
    'zamietnuta',
    '2026-12-02 12:00:00',
    '2026-12-03 10:30:00',
    'V pozadovanom termine je priestor uz rezervovany pre inu aktivitu.',
    7,
    6
);
/* NAPLNENIE TABULKY REZERVACIA_VYBAVENIA */

INSERT INTO REZERVACIA_VYBAVENIA
(
    ucel,
    datum_cas_zaciatku,
    datum_cas_konca,
    stav,
    datum_vytvorenia,
    datum_rozhodnutia,
    dovod_zamietnutia_zrusenia,
    OSOBA_osoba_id,
    SPRAVCA_osoba_id
)
VALUES

(
    'Natacanie prezentacneho videa SmartLabu',
    '2026-12-11 08:00:00',
    '2026-12-11 15:00:00',
    'schvalena',
    '2026-12-02 09:00:00',
    '2026-12-03 08:00:00',
    NULL,
    1,
    6
),

(
    'Workshop virtualnej reality',
    '2026-12-12 09:00:00',
    '2026-12-12 16:00:00',
    'schvalena',
    '2026-12-02 09:15:00',
    '2026-12-03 08:15:00',
    NULL,
    4,
    7
),

(
    'Studentsky IoT projekt',
    '2026-12-14 10:00:00',
    '2026-12-14 18:00:00',
    'caka_na_schvalenie',
    '2026-12-02 10:00:00',
    NULL,
    NULL,
    2,
    NULL
),

(
    'Prezentacia projektu Mesto Trnava',
    '2026-12-16 09:00:00',
    '2026-12-16 12:00:00',
    'schvalena',
    '2026-12-02 10:30:00',
    '2026-12-03 09:00:00',
    NULL,
    3,
    6
),

(
    'Multimedialne natacanie podujatia',
    '2026-12-21 08:00:00',
    '2026-12-21 12:00:00',
    'zamietnuta',
    '2026-12-02 11:00:00',
    '2026-12-03 09:30:00',
    'V pozadovanom termine nie je dostupne pozadovane mnozstvo vybavenia.',
    7,
    6
);

/* NAPLNENIE TABULKY POLOZKA_REZERVACIE_PRIESTORU */

INSERT INTO POLOZKA_REZERVACIE_PRIESTORU
(
    REZERVACIA_PRIESTOR_rez_p_id,
    poradie,
    PRIESTOR_priestor_id
)
VALUES

-- Rezervacia 1: Semestralny projekt studentov
(1, 1, 2),

-- Rezervacia 2: Workshop programovania
(2, 1, 7),

-- Rezervacia 3: Skupinova praca studentov
(3, 1, 3),

-- Rezervacia 4: Porada zamestnancov mesta
(4, 1, 1),

-- Rezervacia 5: Interna porada SmartLabu
(5, 1, 5);


/* NAPLNENIE TABULKY POLOZKA_REZERVACIE_VYBAVENIA */

INSERT INTO POLOZKA_REZERVACIE_VYBAVENIA
(
    REZERVACIA_VYBAVENIA_rez_v_id,
    poradie,
    VYBAVENIE_vybavenie_id,
    rezervovane_mnozstvo
)
VALUES

-- Rezervacia 1: Natacanie prezentacneho videa SmartLabu
-- 11.12.2026
(1, 1, 1, 2),  -- Kamera Canon EOS
(1, 2, 2, 3),  -- Logitech Headset
(1, 3, 9, 2),  -- Lenovo ThinkPad
(1, 4, 8, 1),  -- Epson Projector

-- Rezervacia 2: Workshop virtualnej reality
-- 12.12.2026
(2, 1, 3, 3),  -- Meta Quest 3
(2, 2, 4, 2),  -- HTC Vive Pro
(2, 3, 5, 3),  -- Leap Motion Controller
(2, 4, 6, 5),  -- Dell OptiPlex

-- Rezervacia 3: Studentsky IoT projekt
-- 14.12.2026
(3, 1, 10, 4), -- Raspberry Pi 5
(3, 2, 11, 5), -- Arduino Uno
(3, 3, 13, 4), -- Mikrokontroler ESP32
(3, 4, 14, 2), -- Roboticka stavebnica LEGO Mindstorms

-- Rezervacia 4: Prezentacia projektu Mesto Trnava
-- 16.12.2026
(4, 1, 7, 5),  -- Samsung Galaxy Tab
(4, 2, 8, 1),  -- Epson Projector
(4, 3, 2, 4),  -- Logitech Headset
(4, 4, 9, 3),  -- Lenovo ThinkPad

-- Rezervacia 5: Multimedialne natacanie podujatia
-- 21.12.2026
(5, 1, 1, 5),  -- Kamera Canon EOS
(5, 2, 2, 10), -- Logitech Headset
(5, 3, 9, 6),  -- Lenovo ThinkPad
(5, 4, 8, 2);  -- Epson Projector

