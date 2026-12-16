import {
  FrontendContentEntry,
  FrontendResource,
  UiContentKind,
} from "./frontend.models";
// Schválené záznamy sa pridávajú sem a publikujú novým statickým buildom.
//
// Zdroj obsahu: pôvodný web SmartLab UCM & Trnava (smartlab.fpvucm.sk, stav
// 15. 12. 2026), doplnený o správy Mesta Trnava a FPV UCM. Texty sú skrátené
// a preformulované; mená, dátumy a miesta zodpovedajú zdroju. Dátum bez času
// (YYYY-MM-DD) znamená, že zdroj neuvádza hodinu. Časy podujatí sú v UTC.
// Študentská ponuka „Test“ z pôvodného webu sa zámerne nepreberá.

const news: readonly FrontendContentEntry[] = [
  {
    id: "news-vianoce-2026",
    slug: "smartlab-sa-naladil-na-vianoce",
    title: "Stromček, punč a dobrá nálada: SmartLab sa naladil na Vianoce",
    summary:
      "Predvianočné stretnutie SmartLab komunity so zdobením stromčeka, vianočným punčom a medovníkmi.",
    body: `V piatok 4. decembra 2026 sa v priestoroch SmartLab UCM & Trnava stretla SmartLab komunita na predvianočnom posedení. Spoločne sme ozdobili vianočný stromček, uvarili punč a ochutnali medové perníky.

Do zdobenia sa mohol zapojiť každý, kto prišiel. Stromček odvtedy dotvára priestory SmartLabu pre všetkých, ktorí sem prídu pracovať na projekte, študovať alebo na návštevu.

Stretnutie bolo aj príležitosťou porozprávať sa mimo zadaní, spoznať ďalších študentov a zažiť SmartLab v uvoľnenejšej atmosfére. Ďakujeme všetkým, ktorí pomohli so zdobením a varením.`,
    category: "Komunita",
    date: "2026-12-04",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-talks-od-studia-k-praxi",
    slug: "smartlab-talks-od-studia-k-praxi",
    title: "SmartLab Talks: Od štúdia k praxi",
    summary:
      "Bc. Adam Balala porozprával, ako skĺbiť vysokoškolské štúdium s prácou v IT a čo študentom prax prináša.",
    body: `Ďalšie stretnutie série SmartLab Talks sa konalo 12. novembra 2026 v SmartLab UCM & Trnava. Hosťom bol Bc. Adam Balala, študent Ústavu počítačových technológií a informatiky FPV UCM, ktorý zároveň pracuje na pozícii technickej podpory v spoločnosti YMS.

Na vlastnom príklade ukázal, že štúdium a zamestnanie si nemusia konkurovať. Práca vo firme mu pomohla lepšie pochopiť, na čo sa poznatky zo školy v praxi používajú, a dala učeniu jasnejší zmysel. Škola podľa neho dáva základy, prax ich preverí – a najviac získa ten, kto využije oboje.

V otvorenej diskusii sa študenti pýtali, kedy začať hľadať prvú prácu v odbore, ako sa pripraviť na pohovor a aké zručnosti firmy u absolventov oceňujú. Aktuality zo SmartLabu nájdete aj na Instagrame @smartlab_ucm_trnava.`,
    category: "SmartLab Talks",
    date: "2026-11-13",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-talks-prezentuj",
    slug: "smartlab-talks-prezentuj-tak-aby-ta-poculi",
    title: "SmartLab Talks: Prezentuj tak, aby ťa počuli",
    summary:
      "Druhé stretnutie SmartLab Talks s Ing. Oliverom Bubelínym, PhD., prinieslo praktické rady k prezentovaniu a zvládaniu trémy.",
    body: `Druhé stretnutie diskusného formátu SmartLab Talks sa uskutočnilo 29. októbra 2026. Ing. Oliver Bubelíny, PhD., sa s účastníkmi podelil o skúsenosti a osvedčené postupy z oblasti prezentačných a komunikačných zručností.

Hovorilo sa o príprave a štruktúre prezentácie, o tom, prečo rozhodujú prvé sekundy vystúpenia, ako udržať pozornosť publika a ako pomáha neverbálna komunikácia, práca s hlasom a gestá. Samostatnou témou bola tréma – cieľom nie je zbaviť sa jej úplne, ale naučiť sa s ňou pracovať.

Súčasťou stretnutia bola otvorená diskusia, v ktorej účastníci kládli otázky a zdieľali vlastné skúsenosti. Tieto zručnosti študenti využijú pri obhajobách záverečných prác, prezentácii projektov aj na pracovných pohovoroch.`,
    category: "SmartLab Talks",
    date: "2026-10-31",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-talks-start",
    slug: "smartlab-talks-novy-format-diskusii",
    title: "SmartLab Talks: Nový formát diskusií odštartoval",
    summary:
      "Úvodné stretnutie SmartLab Talks s názvom „SmartLab zvnútra“ predstavilo študentom možnosti zapojenia sa do projektov SmartLabu.",
    body: `SmartLab UCM & Trnava spustil nový diskusný formát SmartLab Talks. Jeho cieľom je vytvárať priestor na otvorené rozhovory a prepájať študentov s odborníkmi z akademického prostredia aj z praxe.

Úvodné stretnutie „SmartLab zvnútra“ viedli koordinátori SmartLabu Ing. Patrik Boršoš, PhD., DSc., a Radoslav Drobný. Priblížili, ako SmartLab funguje, na akých projektoch sa pracuje a ako sa do nich môžu študenti zapojiť – od tímovej spolupráce a projektového riadenia až po komunikáciu so zadávateľmi.

Stretnutie prebehlo v neformálnej atmosfére a otvorilo priestor na spoznávanie sa a hľadanie tém pre budúce študentské projekty. SmartLab je otvorený všetkým študentom, ktorí chcú získať skúsenosti, zapojiť sa do projektov alebo prísť s vlastným nápadom.`,
    category: "SmartLab Talks",
    date: "2026-10-18",
    author: "Ing. Patrik Boršoš, PhD., DSc.",
  },
  {
    id: "news-gent-klubovne",
    slug: "studenti-vytvorili-aplikaciu-pre-trnavske-klubovne",
    title: "Študenti v SmartLabe vytvorili aplikáciu pre Trnavské klubovne",
    summary:
      "Študenti aplikovanej informatiky Martin Záhorák a Ivan Borec vyvinuli v spolupráci s organizáciou GenT aplikáciu pre Trnavské klubovne.",
    body: `Martin Záhorák a Ivan Borec, študenti aplikovanej informatiky FPV UCM, sa už v druhom ročníku zapojili cez SmartLab do vývoja aplikácie pre Trnavské klubovne. Projekt vznikol v spolupráci s mestskou príspevkovou organizáciou GenT, ktorá sa venuje práci s mládežou.

Najprv sa oboznámili s fungovaním klubovní a požiadavkami ich tímu, potom navrhli riešenie a priebežne ho konzultovali so zástupcami GenT. Prešli celým cyklom vývoja – od analýzy požiadaviek cez návrh a programovanie až po zapracovanie pripomienok. Popri technických zručnostiach si vyskúšali aj komunikáciu so zadávateľom.

Riaditeľ GenT Lukáš Hrošovský ocenil záujem študentov pochopiť každodennú prax klubovní a ich priebežnú komunikáciu. Spolupráca je podľa neho dobrým základom pre ďalšie projekty s fakultou a SmartLabom.`,
    category: "Študentské projekty",
    date: "2026-10-17",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-tyzden-ucenia",
    slug: "smartlab-na-tyzdni-ucenia",
    title: "SmartLab predstavil svoje inovácie počas Týždňa učenia",
    summary:
      "V rámci Týždňa učenia v Trnave otvoril SmartLab svoje priestory verejnosti a predstavil projekty a možnosti spolupráce.",
    body: `Týždeň učenia sa v Trnave konal od 12. do 18. októbra 2026. SmartLab UCM & Trnava sa doň zapojil podujatím „SmartLab: miesto pre technológie, nápady a inovácie“, ktoré sa uskutočnilo 12. októbra 2026 v priestoroch na Hlavnej 5.

Návštevníci sa dozvedeli, ako SmartLab funguje, na akých riešeniach sa v ňom pracuje a ako vznikajú projekty v spolupráci študentov, odborníkov a partnerov. Prezentácia ukázala, že inovácia môže vzniknúť aj z konkrétneho problému, dobrého nápadu a tímu, ktorý ho dokáže riešiť.

Účasť na Týždni učenia bola príležitosťou priblížiť SmartLab širšej verejnosti ako otvorený priestor, kde sa teoretické poznatky menia na praktické skúsenosti a spolupráca na konkrétne výsledky.`,
    category: "Podujatia",
    date: "2026-10-14",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-vizualna-identita",
    slug: "smartlab-buduje-vizualnu-identitu",
    title: "SmartLab buduje svoju vizuálnu identitu",
    summary:
      "Nové logo, svetelné logo v priestoroch a jednotné propagačné materiály posilňujú rozpoznateľnosť SmartLabu.",
    body: `SmartLab UCM & Trnava postupne získava vlastnú vizuálnu podobu. Základom je nové logo, ktoré spája štylizovanú univerzitnú vežu s líniami a uzlami evokujúcimi technologické siete a digitálnu komunikáciu.

Nová identita sa objavila aj priamo v priestoroch na Hlavnej 5 – súčasťou ich vybavenia je svetelné logo SmartLab UCM & Trnava. Jednotnú grafiku SmartLab používa aj na pozvánkach, plagátoch, prezentáciách a propagačných predmetoch.

Vizuálna identita pomáha spájať rôznorodé projekty, podujatia a partnerstvá pod spoločnou značkou a robí zo SmartLabu ľahko rozpoznateľné miesto pre študentov, odborníkov aj partnerov.`,
    category: "Zo SmartLabu",
    date: "2026-06-30",
    author: "Ing. Patrik Boršoš, PhD., DSc.",
  },
  {
    id: "news-workshop-smart-technologie",
    slug: "smartlab-hostil-workshop-o-inteligentnych-technologiach",
    title: "SmartLab hostil workshop o inteligentných technológiách",
    summary:
      "Workshop „Smart technológie“ spojil akademickú obec, samosprávu a prax pri téme digitálnej transformácie miest.",
    body: `Dňa 25. júna 2026 sa v SmartLab UCM & Trnava uskutočnil odborný workshop „Smart technológie“ zameraný na inovácie, digitálnu transformáciu a praktické využitie inteligentných technológií pri rozvoji miest a regiónov.

Podujatie otvorili dekanka FPV UCM doc. RNDr. Daniela Ondrejovič Chmelová, PhD., Ing. Patrik Boršoš, PhD., DSc., za univerzitu a Radoslav Drobný za mesto Trnava. Mgr. Pavol Jelemenský (KIRA) predstavil projekt inovačnej platformy a výstupy zo stretnutí v okresoch, Heliodor Macko zo spoločnosti SEAK riešenia inteligentného osvetlenia, Dr. Boršoš procesné riadenie vo verejnej správe a Radoslav Drobný pripravovaný zámer digitálneho dvojčaťa mesta Trnava.

Workshop uzavrela diskusia a networking. Na jeseň 2026 plánujeme nadviazať stretnutím, na ktorom predstavíme konkrétne projekty a skúsenosti z ich realizácie.`,
    category: "Podujatia",
    date: "2026-06-27",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-skolenie-adoit",
    slug: "skolenie-adoit",
    title: "Školenie ADOIT: využitie podnikovej architektúry v praxi",
    summary:
      "Študenti informatiky si v SmartLabe vyskúšali nástroj ADOIT a modelovanie podnikovej architektúry v jazyku ArchiMate.",
    body: `Študenti informatiky FPV UCM absolvovali v SmartLab UCM & Trnava odborné školenie zamerané na podnikovú architektúru, modelovací jazyk ArchiMate a profesionálny nástroj ADOIT.

Naučili sa, ako spolu súvisia podnikové procesy, informačné systémy a technologická infraštruktúra organizácie. Pozornosť sa venovala podnikovej, aplikačnej a technologickej vrstve architektúry a ich vzájomným väzbám – teda tomu, akú úlohu má architektúra pri plánovaní digitálnej transformácie.

Školenie vzniklo vďaka dlhodobej spolupráci so spoločnosťou BOC Group, ktorá podporuje vzdelávanie študentov svojimi nástrojmi ADOIT a ADONIS. Ďakujeme za podporu.`,
    category: "Vzdelávanie",
    date: "2026-06-01",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-workshop-smart-city",
    slug: "odbornici-diskutovali-o-buducnosti-inteligentnych-miest",
    title: "Odborníci diskutovali o budúcnosti inteligentných miest",
    summary:
      "Workshop SMART CITY spojil zástupcov univerzít, samosprávy a praxe v diskusii o digitalizácii a dátach v mestách.",
    body: `Odborný workshop SMART CITY sa uskutočnil 23. apríla 2026 v SmartLab UCM & Trnava na Hlavnej 5. Témou bolo, ako môžu moderné technológie a efektívna práca s dátami zlepšiť fungovanie miest a kvalitu života obyvateľov.

V panelovej diskusii vystúpili rektorka UCM doc. RNDr. Iveta Dirgová Luptáková, PhD., Radoslav Drobný (referent pre Smart City mesta Trnava), Ing. Oliver Bubelíny, PhD. (Bubeline, s. r. o.), Tatiana Šeriková (BOC Group) a doc. Ing. Gabriel Koman, PhD. (Fakulta riadenia a informatiky Žilinskej univerzity).

Diskusia sa venovala dátami podloženému rozhodovaniu samospráv, modernizácii mestských procesov a prenosu odborných poznatkov do praxe. Hlavným posolstvom bolo, že inteligentné mestá vznikajú najmä spoluprácou univerzít, samospráv a firiem – nie len zavádzaním technológií.`,
    category: "Podujatia",
    date: "2026-04-24",
    author: "Roberta Šelestiaková",
  },
  {
    id: "news-ai-hackathon",
    slug: "ai-hackathon-riesenia-pre-lepsi-studentsky-zivot",
    title: "AI Hackathon: Študenti hľadali riešenia pre lepší študentský život",
    summary:
      "Na AI Hackathone navrhovali študenti v tímoch riešenia s umelou inteligenciou pre štúdium, každodenný život a psychickú pohodu.",
    body: `AI Hackathon sa konal 24. marca 2026 v SmartLab UCM & Trnava. Pripravila ho Krajská inovačná a rozvojová agentúra (KIRA) spolu s Fakultou prírodných vied UCM.

Študenti v tímoch hľadali, ako môže umelá inteligencia pomôcť v troch oblastiach študentského života: v každodennom fungovaní na univerzite, pri učení a pri psychickej pohode. Dôležité nebolo len použiť AI, ale pomenovať konkrétny problém a navrhnúť realizovateľné riešenie. Počas celého dopoludnia im pomáhali mentori z praxe.

Výsledkom boli návrhy aplikácií a digitálnych služieb pre študentov. Hackathon bol jedným z prvých podujatí SmartLabu a ukázal, že študenti môžu byť nielen používateľmi technológií, ale aj tvorcami riešení.`,
    category: "Podujatia",
    date: "2026-03-29",
    author: "Ing. Patrik Boršoš, PhD., DSc.",
  },
  {
    id: "news-prednasky-z-praxe",
    slug: "prednasky-z-praxe-pre-studentov-upti",
    title: "Prednášky z praxe pre študentov ÚPTI",
    summary:
      "Odborníci zo spoločností Netropolis a U-system priblížili študentom projektové riadenie a kybernetickú bezpečnosť v praxi.",
    body: `Na Ústave počítačových technológií a informatiky FPV UCM sa uskutočnili dve odborné prednášky s hosťami z praxe.

V prednáške „Riadenie projektov – nutnosť či zbytočnosť“ predstavil Ing. Michal Porubčan (Netropolis, s. r. o.) moderné prístupy k plánovaniu a realizácii projektov, najčastejšie chyby a príklady zo slovenskej praxe.

Prednáška „Kybernetická a riadená bezpečnosť v praxi“ vznikla v spolupráci so spoločnosťou U-system. Ing. Milan Antalík hovoril o regulačných požiadavkách, rámci NIST, modeloch vyspelosti a vyhláške č. 227/2025 Z. z.; Ing. Peter Činák, PhD., o riadení kybernetickej bezpečnosti a bezpečnostných rizík. Ďakujeme prednášajúcim aj spoločnostiam za spoluprácu.`,
    category: "Vzdelávanie",
    date: "2025-12-19",
    author: "Ing. Patrik Boršoš, PhD., DSc.",
  },
];

const projects: readonly FrontendContentEntry[] = [
  {
    id: "project-gent",
    slug: "gent-evidencny-system",
    title: "GenT evidenčný systém",
    summary:
      "Aplikácia na evidenciu aktivít a návštevnosti v klubovniach a študovni mestskej organizácie GenT s reportmi pre rozhodovanie.",
    body: `GenT je mestská organizácia, ktorá podporuje aktívne občianstvo mladých ľudí a prevádzkuje klubovne a študovňu. Na riadenie ich činnosti a plánovanie podujatí potrebovala aplikáciu na evidenciu a štatistiky.

Aplikáciu na mieru vytvorili postupne dvaja študenti FPV UCM s podporou SmartLabu, ktorý zabezpečil zázemie, koordinátora projektu a mentorov. Aplikácia eviduje aktivity a návštevnosť klubovní a študovne, pomáha analyzovať preferencie návštevníkov a obsahuje reporty ako podklad pre plánovanie.

Ciele: zjednodušiť a automatizovať evidenciu, vytvoriť elektronickú databázu ako podklad pre rozhodovanie a základné analytické nástroje. Riešenie vzniklo v dvoch krokoch – prvý návrh sa nerealizoval, druhý bol úspešne doručený. Aplikácia je v rutinnej prevádzke.

Partneri: GenT, Fakulta prírodných vied UCM.`,
    category: "Dáta",
    partner: "GenT",
  },
  {
    id: "project-iot-teplomery",
    slug: "iot-teplomery",
    title: "IoT teplomery",
    summary:
      "Vlastné IoT teplomery na báze ESP32 sledujú teplotu v serverovniach mesta Trnava a upozorňujú správcov na kritické hodnoty.",
    body: `Problémy s chladením serverovní sa často zistia až vtedy, keď sa prehrievajú samotné servery. Projekt preto priniesol lacné a spoľahlivé monitorovanie prostredia serverovne.

Jadrom zariadenia je vývojová doska ESP32 osadená na navrhnutom plošnom spoji s LAN modulom; napájanie aj sieť zabezpečuje ethernet. Krabičky s pasívnym vetraním z nehorľavého plastu vznikli na 3D tlačiarni. Dáta spracúva workflow v Node-RED: posiela ich do monitorovacieho systému Zabbix, ukladá do časozbernej databázy InfluxDB a upozorňuje administrátora na anomálie.

Výstupy: funkčné teplomery nainštalované v serverovniach mesta Trnava v rutinnej prevádzke, automatické varovania pri prekročení kritických hodnôt a dáta o vývoji podmienok v serverovniach.

Partneri: Fakulta prírodných vied UCM, Mesto Trnava.`,
    category: "IoT",
    partner: "Mesto Trnava",
  },
  {
    id: "project-obstaravanie",
    slug: "portal-pre-obstaravanie-potravin",
    title: "Portál pre obstarávanie potravín",
    summary:
      "Platforma na opakované nákupy potravín a tovarov s premenlivou cenou, ktorá prepája verejné inštitúcie s dodávateľmi.",
    body: `Portál umožňuje verejnému obstarávateľovi alebo inej organizácii s opakovanými nákupmi vytvoriť nákupný katalóg a pozvať dodávateľov, aby predložili ceny. Dodávatelia ich môžu priebežne aktualizovať podľa nastavení odberateľa.

Systém rozdelí nákupný zoznam medzi dodávateľov tak, aby bola výsledná cena čo najnižšia. Ak dodávateľ dodanie odmietne, automaticky osloví ďalšieho v poradí. Portál sleduje stav objednávok a umožňuje komunikáciu s dodávateľmi.

Zadanie vzniklo v spolupráci FPV UCM, mesta Trnava a KIRA. Študent overil realizovateľnosť v semestrálnom projekte a vzniknutý prototyp SmartLab otestoval a pomohol dotiahnuť do finálnej podoby.

Partneri: Fakulta prírodných vied UCM, Mesto Trnava, KIRA.`,
    category: "Inovatívne obstarávanie",
    partner: "Krajská inovačná a rozvojová agentúra (KIRA)",
  },
  {
    id: "project-lokal",
    slug: "lokal-app",
    title: "Lokál App",
    summary:
      "Mobilná aplikácia a web, ktoré zbierajú podujatia a voľnočasové aktivity v Trnave na jednom mieste.",
    body: `Informácie o podujatiach, vzdelávaní a občianskych aktivitách v meste sú roztrúsené v mnohých zdrojoch. Lokál ich zbiera a prehľadne ponúka obyvateľom aj návštevníkom Trnavy.

Projekt vznikol ako samostatná iniciatíva študenta FMK UCM a zaujal mesto Trnava aj mestské organizácie. SmartLab prevzal nad jeho ďalším vývojom patronát a podporuje jeho udržateľnosť a rozvoj.

Výstupy: mobilná aplikácia pre Android a iOS a webový portál.

Partneri: Mesto Trnava, GenT.`,
    category: "Dáta",
    partner: "Mesto Trnava",
  },
  {
    id: "project-iot-ekosystem",
    slug: "aplikacia-pre-spravu-mestskeho-ekosystemu-iot",
    title: "Aplikácia pre podporu správy mestského ekosystému IoT",
    summary:
      "Pripravovaná aplikácia na evidenciu mestských IoT senzorov pre správcov a na ich jednoduchú identifikáciu pre verejnosť.",
    body: `Počet IoT senzorov, ktoré mesto prevádzkuje, sa každý rok zdvojnásobuje a udržať prehľad o ich účele, stave, pripojení a umiestnení je čoraz ťažšie. Zariadenia vo verejnom priestore zároveň vzbudzujú otázky obyvateľov.

Cieľom sú dve aplikácie: pre autorizovaných používateľov mesta Trnava a TT-IT na evidenciu a správu zariadení (použiteľná v mobile aj na počítači, aby technik na mieste rýchlo zistil stav senzora) a jednoduché rozhranie pre verejnosť, ktoré vysvetlí účel zariadenia, podmienky spracovania údajov, prípadne sprístupní namerané hodnoty.

Stav: projekt je vo fáze návrhu.

Partneri: Fakulta prírodných vied UCM, Mesto Trnava.`,
    category: "IoT",
    partner: "Mesto Trnava",
  },
  {
    id: "project-minitrnava",
    slug: "portal-minitrnava",
    title: "Portál miniTrnava",
    summary:
      "Pripravovaný portál na registráciu detí na prázdninové podujatie miniTrnava a na priebežné informovanie rodičov.",
    body: `Prázdninové podujatie miniTrnava, ktoré organizuje GenT, má každý rok viac záujemcov. Registrácia stoviek detí zaťažuje organizátorov najmä v prvý deň dvojtýždňového programu a rodičia nemajú priebežné informácie o dianí.

Portál má zjednodušiť registráciu, informovať rodičov o priebehu akcie a zároveň deťom v simulácii mesta sprostredkovať moderné digitálne nástroje z každodenného života.

Stav: prebieha výber realizačného tímu zo študentov aplikovanej informatiky FPV UCM.

Partneri: GenT, Fakulta prírodných vied UCM.`,
    category: "Dáta",
    partner: "GenT",
  },
  {
    id: "project-lorawan",
    slug: "metropolitna-lorawan-siet",
    title: "Metropolitná LoRaWAN sieť",
    summary:
      "Pripravovaná spoločná sieť na prenos a zdieľanie dát z IoT senzorov, otvorená školám, firmám, inštitúciám aj obyvateľom.",
    body: `Mesto Trnava zbiera dáta zo stoviek senzorov, ktoré sú pripojené k metropolitnej optickej sieti alebo cez LoRaWAN. Samospráva chce zlepšiť prístup k dátam a viac zapájať obyvateľov, firmy a akademickú obec do plánovania a využívania verejného priestoru.

SmartLab preto pripravil projekt spoločnej LoRaWAN siete, do ktorej sa po schválení žiadosti bude môcť pripojiť a zdieľať dáta ktokoľvek z komunity – mesto, škola, inštitúcia či občan.

Stav: pripravuje sa návrh technického riešenia.

Partneri: Fakulta prírodných vied UCM, Mesto Trnava.`,
    category: "Siete",
    partner: "Mesto Trnava",
  },
];

const events: readonly FrontendContentEntry[] = [
  {
    id: "event-vianoce-2026",
    slug: "predvianocne-stretnutie-2026",
    title: "Predvianočné stretnutie SmartLab komunity",
    summary:
      "Neformálne stretnutie so zdobením stromčeka a vianočným punčom.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava.

Stretnutie študentov a SmartLab komunity pred Vianocami.`,
    date: "2026-12-04",
    form: "Networking a spolupráca",
    audience: "Študenti",
  },
  {
    id: "event-kyberneticka-bezpecnost",
    slug: "kyberneticka-bezpecnost-a-dalsie-rozpravky",
    title: "Kybernetická bezpečnosť a ďalšie rozprávky, ktorým stále veríme",
    summary:
      "Prednáška o rozšírených mýtoch v kybernetickej bezpečnosti a o rozpoznávaní phishingu.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava. Vstup voľný.

Prednášal RNDr. Dominik Hrinkino, doktorand FPV UCM. Témou boli digitálne mýty – napríklad či silné heslo alebo moderné bezpečnostné nástroje zaručia bezpečnosť – a rozpoznávanie podvodných správ. Prednáška bola určená študentom, pedagógom aj širokej verejnosti.`,
    date: "2026-11-30T15:00:00Z",
    form: "Popularizačné a verejné aktivity",
    audience: "Verejnosť",
  },
  {
    id: "event-talks-od-studia-k-praxi",
    slug: "smartlab-talks-od-studia-k-praxi",
    title: "SmartLab Talks: Od štúdia k praxi",
    summary:
      "Ako začať kariéru v IT už počas štúdia – rozhovor s Bc. Adamom Balalom.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava.

Študent ÚPTI FPV UCM Bc. Adam Balala, ktorý pracuje v technickej podpore spoločnosti YMS, hovoril o spájaní štúdia a práce v IT. Nasledovali otázky z publika.`,
    date: "2026-11-12",
    form: "Vzdelávacie aktivity",
    audience: "Študenti",
  },
  {
    id: "event-talks-prezentuj",
    slug: "smartlab-talks-prezentuj-tak-aby-ta-poculi",
    title: "SmartLab Talks: Prezentuj tak, aby ťa počuli",
    summary:
      "Diskusia s Ing. Oliverom Bubelínym, PhD., o prezentovaní, práci s publikom a tréme.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava.

Praktická diskusia o vystupovaní pred publikom, štruktúre prezentácie a práci s pozornosťou poslucháčov. Po programe nasledovalo neformálne stretnutie pri káve.`,
    date: "2026-10-29T15:00:00Z",
    form: "Vzdelávacie aktivity",
    audience: "Študenti",
  },
  {
    id: "event-tyzden-ucenia",
    slug: "smartlab-miesto-pre-technologie-napady-a-inovacie",
    title: "SmartLab: miesto pre technológie, nápady a inovácie",
    summary:
      "Deň otvorených dverí SmartLabu v rámci celomestského Týždňa učenia v Trnave.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava.

SmartLab predstavil verejnosti svoje fungovanie, projekty a možnosti zapojenia sa. Podujatie bolo súčasťou programu Týždeň učenia (12. – 18. 10. 2026).`,
    date: "2026-10-12",
    form: "Popularizačné a verejné aktivity",
    audience: "Verejnosť",
  },
  {
    id: "event-smart-technologie",
    slug: "workshop-smart-technologie",
    title: "Workshop Smart technológie",
    summary:
      "Odborné stretnutie o umelej inteligencii, digitálnych technológiách a digitálnom dvojčati mesta Trnava.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava. Vstup bol bezplatný s registráciou.

Program: inovačná platforma KIRA, inteligentné osvetlenie (SEAK), procesné riadenie vo verejnej správe (UCM) a zámer digitálneho dvojčaťa mesta Trnava. Určené študentom, pedagógom, odborníkom z praxe, verejnej správe, podnikateľom aj verejnosti.`,
    date: "2026-06-25T08:00:00Z",
    form: "Výskum a odborné aktivity",
    audience: "Verejnosť",
    partner: "Mesto Trnava",
  },
  {
    id: "event-smart-city",
    slug: "workshop-smart-city",
    title: "Workshop SMART CITY",
    summary:
      "Odborný workshop a panelová diskusia o inteligentných mestách, dátach a digitalizácii samospráv.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava.

Stretnutie akademickej obce, samosprávy a odborníkov z praxe o digitálnych technológiách, rozhodovaní podloženom dátami a inovatívnych riešeniach pre mestá a regióny.`,
    date: "2026-04-23T07:00:00Z",
    end: "2026-04-23T12:00:00Z",
    form: "Vzdelávacie aktivity",
    audience: "Verejnosť",
  },
  {
    id: "event-ai-hackathon",
    slug: "ai-hackathon-na-ucm",
    title: "AI Hackathon na UCM",
    summary:
      "Tímový hackathon, v ktorom študenti navrhovali AI riešenia pre študentský život.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava.

Hackathon pripravili KIRA a FPV UCM. Študenti informatiky v tímoch a s podporou mentorov z praxe navrhovali riešenia pre učenie, organizáciu štúdia a psychickú pohodu.`,
    date: "2026-03-24",
    form: "Inovačné a aplikačné aktivity",
    audience: "Študenti",
    partner: "Krajská inovačná a rozvojová agentúra (KIRA)",
  },
  {
    id: "event-global-game-jam",
    slug: "global-game-jam-slovakia",
    title: "Global Game Jam Slovakia",
    summary: "Víkendový game jam v priestoroch SmartLabu.",
    body: `Miesto: SmartLab UCM & Trnava, Hlavná 5, Trnava.

Trojdňové podujatie od piatka 30. januára do nedele 1. februára 2026.`,
    date: "2026-01-30T07:00:00Z",
    end: "2026-02-01T16:15:00Z",
    form: "Práca s mladými talentmi",
    audience: "Verejnosť",
  },
];

const partners: readonly FrontendContentEntry[] = [
  {
    id: "partner-ucm",
    slug: "univerzita-sv-cyrila-a-metoda-v-trnave",
    title: "Univerzita sv. Cyrila a Metoda v Trnave",
    summary:
      "Verejná vysoká škola so sídlom v Trnave, spoluzakladateľ SmartLabu.",
    body: `Univerzita sv. Cyrila a Metoda v Trnave (UCM) je verejná vysoká škola založená v roku 1997. Poskytuje vzdelávanie vo všetkých troch stupňoch štúdia a venuje sa výskumu v spoločenských, prírodných a mediálnych vedách.

SmartLab UCM & Trnava je spoločným projektom univerzity a mesta Trnava.`,
    category: "Verejná vysoká škola",
    url: "https://www.ucm.sk",
  },
  {
    id: "partner-fpv",
    slug: "fakulta-prirodnych-vied-ucm",
    title: "Fakulta prírodných vied UCM",
    summary:
      "Fakulta s programami z informatiky, biológie, biotechnológií, chémie a environmentálnych vied.",
    body: `Fakulta prírodných vied UCM v Trnave ponúka bakalárske, magisterské aj doktorandské štúdium, napríklad Aplikovanú informatiku, Aplikovanú biológiu, Biotechnológie, Chémiu či Ekosystémové vedy a environmentálne zmeny.

SmartLab vznikol ako iniciatíva Ústavu počítačových technológií a informatiky FPV UCM a mesta Trnava.`,
    category: "Akademický partner",
    url: "https://fpv.ucm.sk",
  },
  {
    id: "partner-trnava",
    slug: "mesto-trnava",
    title: "Mesto Trnava",
    summary: "Krajské mesto a spoluzakladateľ SmartLabu.",
    body: `Trnava je historické krajské mesto na západe Slovenska, známe ako „Malý Rím“. Dnes je významným centrom vzdelávania, kultúry a regionálneho rozvoja.

Mesto je spoluzakladateľom SmartLabu a partnerom viacerých jeho projektov v oblasti IoT, dát a inteligentného mesta.`,
    category: "Územná samospráva",
    url: "https://www.trnava.sk",
  },
  {
    id: "partner-kira",
    slug: "krajska-inovacna-a-rozvojova-agentura-kira",
    title: "Krajská inovačná a rozvojová agentúra (KIRA)",
    summary:
      "Regionálna agentúra pre inovácie a rozvoj spolupráce v Trnavskom kraji.",
    body: `KIRA podporuje inovácie a spoluprácu medzi verejným sektorom, podnikmi a akademickým prostredím v Trnavskom kraji, najmä v oblasti digitalizácie a inteligentných riešení.

So SmartLabom spoluorganizovala AI Hackathon a podieľala sa na zadaní portálu pre obstarávanie potravín.`,
    category: "Regionálna agentúra",
    url: "https://kira.sk",
  },
  {
    id: "partner-govtech-laboratories",
    slug: "govtech-laboratories",
    title: "GovTech Laboratories",
    summary:
      "Technologická spoločnosť zameraná na digitálne riešenia pre mestá, regióny a verejnú správu.",
    body: `GovTech Laboratories, s. r. o., vyvíja digitálne riešenia pre verejný sektor – v oblasti inteligentných miest, interoperability informačných systémov, digitálnych dvojčiat a dátových priestorov. Riešenia overuje v reálnych podmienkach samospráv.`,
    category: "Technologická spoločnosť",
  },
  {
    id: "partner-gent",
    slug: "gent",
    title: "GenT",
    summary:
      "Mestská organizácia pre prácu s mládežou, prevádzkovateľ Trnavských klubovní.",
    body: `GenT je mestská príspevková organizácia, ktorá podporuje aktívne občianstvo a participáciu mladých ľudí, koordinuje mládežnícky parlament, organizuje aktivity pre mládež a prevádzkuje klubovne a ďalšie priestory pre mladých.

So SmartLabom spolupracuje na projektoch GenT evidenčný systém, Lokál App a Portál miniTrnava.`,
    category: "Verejná správa",
    url: "https://www.trnava.sk/registre/449/gent-mestska-prispevkova-organizacia",
  },
  {
    id: "partner-yms",
    slug: "yms",
    title: "YMS",
    summary:
      "Jedna z najstarších slovenských IT spoločností, partner Európskej vesmírnej agentúry.",
    body: `YMS už viac ako 30 rokov vyvíja a implementuje informačné systémy pre významné firmy a verejný sektor. Je certifikovaným výskumným pracoviskom a partnerom Európskej vesmírnej agentúry; získala aj ocenenie Inovatívny čin roka.`,
    category: "Súkromný sektor",
    url: "https://yms.sk",
  },
  {
    id: "partner-boc-group",
    slug: "boc-group",
    title: "BOC Group",
    summary:
      "Autor nástrojov ADONIS a ADOIT na procesný manažment a podnikovú architektúru.",
    body: `BOC Group vyvíja nástroje na podnikové riadenie, najmä procesný manažment (ADONIS) a enterprise architektúru (ADOIT).

Spoločnosť dlhodobo podporuje vzdelávanie študentov – v SmartLabe napríklad školením ADOIT.`,
    category: "Súkromný sektor",
    url: "https://www.boc-group.com/en/",
  },
  {
    id: "partner-itaps",
    slug: "itaps",
    title: "ITAPS",
    summary:
      "Softvérová spoločnosť zameraná na vývoj aplikácií, AI, RPA a testovanie.",
    body: `ITAPS je slovenská technologická spoločnosť, ktorá sa venuje vývoju aplikácií, umelej inteligencii, robotickej automatizácii procesov (RPA) a testovaniu softvéru. Podporuje rozvoj IT talentov a zapájanie študentov do reálnych projektov.`,
    category: "Technologická spoločnosť",
    url: "https://www.itaps.sk",
  },
  {
    id: "partner-esense",
    slug: "esense",
    title: "eSense",
    summary:
      "Technologická spoločnosť za projektom AMBULANCIA.AI – umelá inteligencia v zdravotníctve.",
    body: `eSense, s. r. o., stojí za projektom AMBULANCIA.AI, ktorý pomocou umelej inteligencie automatizuje administratívu v ambulanciách a odbremeňuje zdravotnícky personál.`,
    category: "Technologická spoločnosť",
    url: "https://ambulancia.ai",
  },
  {
    id: "partner-osinski-capital",
    slug: "osinski-capital",
    title: "Osinski Capital",
    summary: "Súkromná investičná spoločnosť so sídlom v Trnave.",
    body: `Osinski Capital, a. s., je trnavská investičná spoločnosť zameraná na nehnuteľnosti, obnoviteľné zdroje energie a pozemky.`,
    category: "Investičná spoločnosť",
  },
  {
    id: "partner-tvoriva-dimenzia",
    slug: "tvoriva-dimenzia",
    title: "Tvorivá dimenzia",
    summary:
      "Občianske združenie zamerané na technické vzdelávanie, najmä 3D tlač.",
    body: `Tvorivá dimenzia je občianske združenie, ktoré rozvíja praktické a technické zručnosti a tvorivosť. Významnou časťou jeho činnosti sú kurzy a aktivity zamerané na 3D tlač.`,
    category: "Občianske združenie",
    url: "https://tvorivadimenzia.sk",
  },
];

export const PUBLIC_CONTENT: Record<
  UiContentKind,
  readonly FrontendContentEntry[]
> = { news, projects, events, partners, opportunities: [] };
// Pôvodný web nemá katalóg miestností ani vybavenia; kapacity sa nevymýšľajú.
export const PUBLIC_RESOURCES: readonly FrontendResource[] = [];
