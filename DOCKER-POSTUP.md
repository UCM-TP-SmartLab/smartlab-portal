# Ako si spustiť SmartLab lokálne v Dockeri

Docker spustí celú stránku naraz: frontend, PHP API aj MySQL databázu s testovacími údajmi. Netreba inštalovať Node, PHP, XAMPP ani MySQL. Prostredie je nastavené rovnako ako hosting, takže čo funguje tu, malo by fungovať aj na WebSupporte.

## Jednorazová príprava

1. Nainštalujte si [Docker Desktop](https://www.docker.com/products/docker-desktop/) a spustite ho. Na Windows sa pri inštalácii nechajte zapnuté WSL 2. Po inštalácii môže chcieť reštart.
2. Majte naklonovaný repozitár (postup je v `GIT-POSTUP.md`) a buďte na vetve, ktorú chcete skúšať.

Ak ste mali repozitár naklonovaný ešte pred pridaním Dockera, po `git pull` spustite raz v priečinku projektu:

```bash
rm scripts/package-hosting.sh
git checkout -- scripts/package-hosting.sh
```

Skript sa tým znovu stiahne s linuxovými koncami riadkov. Inak build spadne na chybe `set: pipefail: invalid option name`.

## Spustenie

V priečinku projektu:

```bash
docker compose up --build
```

Prvý štart trvá pár minút (sťahujú sa image a builduje sa frontend). Keď sa v termináli objaví riadok s `apache2 -D FOREGROUND`, otvorte:

- **web:** http://localhost:8080
- **databáza:** `localhost:3307`, používateľ `root`, heslo `root`, databáza `smartlab` (napr. pre MySQL Workbench)

Terminál nechajte otvorený, zastavíte to cez `Ctrl+C`. Ak ho chcete mať voľný, spustite to na pozadí s `docker compose up --build -d`.

## Prihlásenie

Testovacie účty a heslá sú na začiatku `database/mysql/seed.sql`. Napríklad:

- študent: `novak1@ucm.sk` / `heslo123` na http://localhost:8080/prihlasenie
- správca: `javorova1@ucm.sk` / `heslo908` na http://localhost:8080/administracia/prihlasenie

## Bežné príkazy

| Čo chcem | Príkaz |
|---|---|
| zastaviť | `docker compose down` |
| vrátiť databázu do pôvodného stavu (zmaže všetky zmeny v DB) | `docker compose down -v` a potom znovu `up` |
| po zmene frontendu (`src/`) | `docker compose up --build` |
| po zmene PHP (`backend/app`) | nič, prejaví sa hneď |
| po zmene `schema.sql` alebo `seed.sql` | `docker compose down -v` a `docker compose up --build` |
| pozrieť chyby PHP/Apache | `docker compose logs web` |
| prezerať databázu v prehliadači (Adminer) | `docker compose --profile tools up -d`, potom http://localhost:8081 (server `db`, root/`root`) |

## Keď niečo nejde

- **`port is already allocated`:** port 8080, 8081 alebo 3307 už používa iný program (napr. XAMPP). Vypnite ho, alebo v `docker-compose.yml` zmeňte ľavé číslo pri `ports`, napr. `"8090:80"`. Pri zmene portu webu pridajte novú adresu aj do `ALLOWED_ORIGINS` v `docker/backend.env`.
- **`Cannot connect to the Docker daemon` / `pipe ... not found`:** Docker Desktop nebeží. Spustite ho a počkajte, kým v ňom svieti „Engine running“.
- **Stránka sa načíta, ale prihlásenie alebo katalóg nefunguje:** pozrite `docker compose logs web` a `docker compose logs db`. Pri chybe v databáze pomôže `docker compose down -v` a nový štart.

Konfigurácia API pre Docker je v `docker/backend.env`. Sú tam iba heslá lokálneho kontajnera, skutočné prístupy k hostingu sem nepatria.
