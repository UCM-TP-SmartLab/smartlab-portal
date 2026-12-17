---
marp: true
theme: default
size: 16:9
paginate: true
---

# Andrej Horáček

**Frontend a testovanie · 90 % splnených úloh (19 z 21)**

- **Hotové (100 %).** Architektúra Angularu, prezentačné stránky a obsah, prihlásenie, katalóg a rezervácie cez API, obrazovka správcu, testovacie scenáre, opravy a responzivita.
- **Rozpracované.** Žiadosti o prístup a kalendár obsadenosti.
- **Ukážka.** Študent si na testovacej verzii rezervuje priestor alebo vybavenie. Správca rezerváciu schváli alebo zamietne. [Napojenie na API](https://github.com/UCM-TP-SmartLab/smartlab-portal/pull/21)

*Stav k 18. 12. 2026. Percento vychádza z [harmonogramu](https://github.com/UCM-TP-SmartLab/smartlab-projekt/blob/e6b4ade13f5bbb031cd6b6557f283b6bfeee830f/projektovy_web/index.html#L218-L480) a aktualizácie úloh Andreja. Pri technických položkách je rozhodujúca vetva `deploy`.*

<!--
- 1. / Individuálne vstupné materiály (100 %)
- 2. / Výber frontendových technológií (100 %)
- 3. / Plán vlastných úloh (100 %)
- 3. / Kostra aplikácie a hlavný layout (100 %)
- 4. / Návrh architektúry frontendu (100 %)
- 4. / Dátové modely a služby (100 %)
- 5. / Zvyšné prezentačné stránky (100 %)
- 5. / Katalóg priestorov a vybavenia (100 %)
- 6. / Prezentačná časť s obsahom zo súčasného webu (100 %)
- 6. / Prihlasovací formulár napojený na backend (100 %)
- 6. / Napojenie katalógu na API (mimo plánu) (100 %)
- 7. / Prihlásenie a katalóg na API (100 %)
- 7. / Testovacie scenáre (100 %, dokument docs/testovacie-scenare.md)
- 7. / Zoznam endpointov pre frontend (mimo plánu) (100 %)
- 8. / Prihlásenie a katalóg na API vo vetve deploy (100 %)
- 8. / Rezervácia priestoru vo frontende (100 %)
- 8. / Obrazovka správcu (100 %)
- 9. / Žiadosť o prístup vo frontende (Rozpracované)
- 9. / Rezervácia vybavenia vo frontende (100 %)
- 9. / Kalendár obsadenosti (Rozpracované)
- 9. / Opravy a responzivita (100 %, potvrdené Andrejom)
-->

---

# Marián Brestovanský

**Backend a databázy · 65 % splnených úloh (15 z 23)**

- **Hotové (100 %).** PHP router, pripojenie cez PDO, API kontrakt, prihlásenie a roly, katalóg z MySQL, rezervácie a ich schvaľovanie, registrácia a schvaľovanie účtov.
- **Rozpracované.** Skoršie míľniky návrhu API, prihlásenia a katalógu sú v harmonograme stále otvorené. Zostávajú aj opravy a návod na nasadenie.
- **Naplánované (0 %).** Skorší míľnik rezervácií s kontrolou kolízie, API žiadostí o prístup a ICS feed pre Outlook.
- **Ukážka.** API načíta katalóg z MySQL a pri rezervácii kontroluje časovú kolíziu alebo dostupné množstvo vybavenia. [Rezervačné API](https://github.com/UCM-TP-SmartLab/smartlab-portal/pull/20)

<!--
- 1. / Individuálne vstupné materiály (100 %)
- 2. / Výber backendových technológií (100 %)
- 3. / Plán vlastných úloh (100 %)
- 3. / Kostra API (100 %)
- 4. / Návrh API kontraktu (Rozpracované)
- 4. / Router API (100 %)
- 5. / Prihlásenie a roly (Rozpracované)
- 5. / Priestory a vybavenie (API) (Rozpracované)
- 6. / Rezervácie s kontrolou kolízie (0 %)
- 6. / Žiadosti o prístup (API) (0 %)
- 7. / Zlúčenie rozpracovaných vetiev (100 %)
- 7. / Prihlásenie a roly nad DB (100 %)
- 7. / Priestory a vybavenie z DB (100 %)
- 8. / API kontrakt (100 %)
- 8. / Prihlásenie a roly v dev (100 %)
- 8. / Katalóg z databázy (100 %)
- 8. / Rezervácia priestoru (100 %)
- 8. / Schvaľovanie rezervácií (100 %)
- 9. / Žiadosti o prístup (API) (0 %)
- 9. / Rezervácia vybavenia (100 %)
- 9. / Kalendár Outlook (ICS feed) (0 %)
- 9. / Opravy a návod na nasadenie (Rozpracované)
- 9. / Registrácia a schvaľovanie účtov (mimo plánu) (100 %)
-->

---

# Simona Kurucová

**Databázy a testovanie · 71 % splnených úloh (17 z 24)**

- **Hotové (100 %).** Analýza IS, ER diagram, relačný model, Oracle a MySQL skripty, pravidlá proti kolíziám, testovacie dáta a 12 databázových testov v CI.
- **Rozpracované.** Zmeny modelu pred prevodom a tabuľka žiadostí o prístup.
- **Naplánované (0 %).** Jednotkové testy prihlásenia a rolí, testovacie scenáre, testovací protokol a overenie opráv.
- **Ukážka.** Databázové testy overujú kolízie a dostupnosť vybavenia. E2E test priradený Simone vypracoval Andrej so simulovaným API. [Databázové testy](https://github.com/UCM-TP-SmartLab/smartlab-portal/pull/14)

<!--
- 1. / Individuálne vstupné materiály (100 %)
- 2. / Výber databázy a nástroja na návrh schémy (100 %)
- 3. / Plán vlastných úloh (100 %)
- 3. / Analýza funkcií informačného systému (100 %)
- 3. / Entity, atribúty, vzťahy a náčrt ER diagramu (100 %)
- 4. / Finálny ER diagram (100 %)
- 4. / Relačný model (100 %)
- 5. / Logická schéma a SQL skript (100 %)
- 5. / Testovacie dáta (100 %)
- 5. / Návrh ochrany proti double-bookingu (100 %)
- 6. / Unit testy prihlásenia a rolí (0 %)
- 6. / Testovacie scenáre (0 %)
- 6. / Úprava modelu podľa pripomienok (mimo plánu) (100 %)
- 6. / Oracle SQL skript v repozitári (mimo plánu) (100 %)
- 7. / Zmeny modelu pred prevodom (Rozpracované)
- 7. / Obmedzenia a testovacie dáta (100 %)
- 7. / Prevod do MySQL s doplnkovou logikou (mimo plánu) (100 %)
- 8. / Tabuľka žiadostí o prístup (Rozpracované)
- 8. / Testy databázy v CI (100 %)
- 8. / Testovacie scenáre hlavného toku (0 %)
- 8. / Aktualizácia analýzy a ER diagramu (mimo plánu) (100 %)
- 9. / Testovací protokol (0 %)
- 9. / E2E test hlavného toku (100 %)
- 9. / Overenie opráv (0 %)
-->

---

# Ľubomír Balla

**Vedúci tímu, dokumentácia a frontend · 61 % splnených úloh (19 z 31)**

- **Hotové (100 %).** Repozitáre, projektový web a dizajn, analýza pôvodného webu, hosting, testovacie nasadenie, CI, dokumentácia a prevzatý verejný obsah.
- **Rozpracované.** Otázky pre objednávateľa, špecifikácia požiadaviek, vývojové prostredie, skorší míľnik nasadenia, testovacie účty, zápisnice a uzavretie projektového webu.
- **Naplánované (0 %).** Skorší míľnik testovacieho účtu, finálne nasadenie a zverejnenie finálnej prezentácie.
- **Ukážka.** CI overuje build a databázu a pripravuje balík na nasadenie na WebSupport. [Návod na nasadenie](https://github.com/UCM-TP-SmartLab/smartlab-portal/blob/deploy/docs/websupport-nasadenie.md)

<!--
- 1. / GitHub organizácia a repozitáre (100 %)
- 1. / Kostra projektovej stránky a Design System (100 %)
- 2. / Projektový web, logo a dokumenty (100 %)
- 2. / Prehľad hostingov pre portál SmartLab (100 %)
- 3. / Analýza súčasného webu smartlab.fpvucm.sk (100 %)
- 3. / Príprava stretnutia a aktualizácia webu (100 %)
- 4. / Otázky pre objednávateľa (Rozpracované)
- 4. / Špecifikácia požiadaviek (Rozpracované)
- 4. / Zápisnica, harmonogram a termín stretnutí (100 %)
- 5. / Hosting portálu (100 %)
- 5. / Vývojové prostredie (Rozpracované)
- 5. / Zápisnica a stav plnenia (100 %)
- 6. / Nasadenie prvej verzie (Rozpracované)
- 6. / Testovací účet (0 %)
- 6. / Zápisnica a stav plnenia (100 %)
- 6. / CI pre portál (mimo plánu) (100 %)
- 7. / Prevod schémy do MySQL (100 %)
- 7. / Dokončenie špecifikácie požiadaviek (Rozpracované)
- 7. / Zápisnica a stav plnenia (Rozpracované)
- 7. / Technický návrh portálu (mimo plánu) (100 %)
- 8. / Prvé nasadenie portálu (100 %)
- 8. / Testovacie účty (Rozpracované)
- 8. / Dokumentácia modulov I (100 %)
- 9. / Zápisnica a stav plnenia (Rozpracované)
- 9. / Dokumentácia modulov II (100 %)
- 9. / Finálne nasadenie (0 %)
- 9. / Finálna prezentácia (0 %)
- 9. / Uzavretie projektového webu (Rozpracované)
- 9. / Nasadenie na WebSupport a návod (mimo plánu) (100 %)
- 9. / Verejný obsah z pôvodného webu (mimo plánu) (100 %)
- 9. / Návrh napojenia frontendu na API (mimo plánu) (100 %)
-->
