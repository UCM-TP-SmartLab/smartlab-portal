CREATE TABLE osoba (
    osoba_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    meno VARCHAR(50) NOT NULL,
    priezvisko VARCHAR(50) NOT NULL,
    email VARCHAR(254) COLLATE utf8mb4_0900_as_ci NOT NULL UNIQUE,
    telefonne_cislo VARCHAR(30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prihlasovacie_ucty (
    osoba_id BIGINT UNSIGNED PRIMARY KEY,
    hash_hesla VARCHAR(255) NOT NULL,
    stav_uctu BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (osoba_id) REFERENCES osoba(osoba_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE roly_uctov (
    osoba_id BIGINT UNSIGNED NOT NULL,
    rola ENUM('student', 'manager', 'admin') NOT NULL,
    PRIMARY KEY (osoba_id, rola),
    FOREIGN KEY (osoba_id) REFERENCES prihlasovacie_ucty(osoba_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pokusy_o_prihlasenie (
    kluc_pokusu BINARY(32) PRIMARY KEY,
    pocet_neuspechov INT UNSIGNED NOT NULL,
    zaciatok_intervalu DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE zdroj (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    typ ENUM('room', 'equipment') NOT NULL,
    nazov VARCHAR(100) NOT NULL,
    popis VARCHAR(500) NOT NULL,
    kapacita INT UNSIGNED,
    celkove_mnozstvo INT UNSIGNED,
    umiestnenie VARCHAR(100),
    spravca_osoba_id BIGINT UNSIGNED,
    otvaracie_hodiny JSON,
    datum_archivacie DATETIME,
    FOREIGN KEY (spravca_osoba_id) REFERENCES osoba(osoba_id),
    CHECK (
        (typ = 'room' AND kapacita IS NOT NULL AND kapacita > 0 AND celkove_mnozstvo IS NULL) OR
        (typ = 'equipment' AND celkove_mnozstvo IS NOT NULL AND celkove_mnozstvo > 0 AND kapacita IS NULL)
    ),
    INDEX zdroj_katalog (typ, datum_archivacie, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE obrazky_zdrojov (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zdroj_id BIGINT UNSIGNED NOT NULL,
    nazov_suboru VARCHAR(100) NOT NULL UNIQUE,
    typ_media VARCHAR(50) NOT NULL,
    FOREIGN KEY (zdroj_id) REFERENCES zdroj(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rezervacia (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zdroj_id BIGINT UNSIGNED NOT NULL,
    ziadatel_osoba_id BIGINT UNSIGNED NOT NULL,
    datum_cas_zaciatku DATETIME NOT NULL,
    datum_cas_konca DATETIME NOT NULL,
    rezervovane_mnozstvo INT UNSIGNED NOT NULL,
    ucel VARCHAR(1000) NOT NULL,
    stav ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    datum_vytvorenia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (zdroj_id) REFERENCES zdroj(id),
    FOREIGN KEY (ziadatel_osoba_id) REFERENCES prihlasovacie_ucty(osoba_id),
    CHECK (datum_cas_zaciatku < datum_cas_konca AND rezervovane_mnozstvo > 0),
    INDEX rezervacia_zdroj_interval (zdroj_id, stav, datum_cas_zaciatku, datum_cas_konca),
    INDEX rezervacia_ziadatel (ziadatel_osoba_id, datum_vytvorenia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE historia_rezervacii (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rezervacia_id BIGINT UNSIGNED NOT NULL,
    rozhodujuca_osoba_id BIGINT UNSIGNED NOT NULL,
    stav ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL,
    dovod VARCHAR(1000),
    datum_rozhodnutia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rezervacia_id) REFERENCES rezervacia(id),
    FOREIGN KEY (rozhodujuca_osoba_id) REFERENCES prihlasovacie_ucty(osoba_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ziadosti_o_pristup (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ziadatel_osoba_id BIGINT UNSIGNED NOT NULL,
    ucel VARCHAR(1000) NOT NULL,
    stav ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    datum_vytvorenia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ziadatel_osoba_id) REFERENCES prihlasovacie_ucty(osoba_id),
    INDEX ziadosti_o_pristup_ziadatel (ziadatel_osoba_id, datum_vytvorenia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE historia_ziadosti_o_pristup (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ziadost_o_pristup_id BIGINT UNSIGNED NOT NULL,
    rozhodujuca_osoba_id BIGINT UNSIGNED NOT NULL,
    stav ENUM('pending', 'approved', 'rejected') NOT NULL,
    dovod VARCHAR(1000),
    datum_rozhodnutia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ziadost_o_pristup_id) REFERENCES ziadosti_o_pristup(id),
    FOREIGN KEY (rozhodujuca_osoba_id) REFERENCES prihlasovacie_ucty(osoba_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE verejny_obsah (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    typ ENUM('news', 'projects', 'events', 'partners', 'student-opportunities') NOT NULL,
    slug VARCHAR(160) NOT NULL,
    titulok VARCHAR(250) NOT NULL,
    zhrnutie TEXT NOT NULL,
    text_obsahu TEXT NOT NULL,
    metaudaje JSON,
    datum_zverejnenia DATETIME,
    UNIQUE (typ, slug),
    INDEX verejny_obsah_zverejnenie (typ, datum_zverejnenia, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifikacie (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ziadatel_osoba_id BIGINT UNSIGNED NOT NULL,
    rezervacia_id BIGINT UNSIGNED,
    ziadost_o_pristup_id BIGINT UNSIGNED,
    sprava VARCHAR(500) NOT NULL,
    datum_vytvorenia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    datum_precitania DATETIME,
    FOREIGN KEY (ziadatel_osoba_id) REFERENCES prihlasovacie_ucty(osoba_id),
    FOREIGN KEY (rezervacia_id) REFERENCES rezervacia(id),
    FOREIGN KEY (ziadost_o_pristup_id) REFERENCES ziadosti_o_pristup(id),
    INDEX notifikacie_ziadatel (ziadatel_osoba_id, datum_vytvorenia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
