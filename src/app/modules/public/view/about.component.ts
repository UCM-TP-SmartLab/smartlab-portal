import { Component, inject } from "@angular/core";
import { SeoService } from "../../../core/seo/seo.service";
@Component({
  selector: "sl-about",
  standalone: false,
  templateUrl: "./about.component.html",
})
export class AboutComponent {
  readonly focus = [
    {
      title: "Inovácie",
      text: "Podporujeme tvorivé nápady a riešenia v digitálnych technológiách.",
    },
    {
      title: "Spolupráca",
      text: "Spájame študentov, akademikov, firmy a samosprávu pri spoločných projektoch.",
    },
    {
      title: "Vzdelávanie",
      text: "Ponúkame praktické vzdelávanie a workshopy podľa reálnych potrieb trhu.",
    },
    {
      title: "Rozvoj",
      text: "Prispievame k udržateľnému rozvoju a digitálnej transformácii regiónu.",
    },
  ];
  readonly values = [
    {
      title: "Otvorenosť",
      text: "Transparentné fungovanie, výmena poznatkov naprieč odbormi a aktivity prístupné cieľovým skupinám.",
    },
    {
      title: "Partnerstvo",
      text: "Dlhodobá spolupráca na rovnocennom základe s jasne určenými úlohami a zodpovednosťami.",
    },
    {
      title: "Kvalita",
      text: "Odborná úroveň, vecná presnosť a dlhodobý prínos aktivít aj ich výsledkov.",
    },
    {
      title: "Spoločenská zodpovednosť",
      text: "Verejný záujem, potreby regiónu a zodpovedné využívanie technológií.",
    },
  ];
  readonly goals = [
    "Systematická spolupráca študijných programov, pracovísk univerzity a externých partnerov.",
    "Výučba a výskum, ktoré reagujú na potreby mesta Trnava, KIRA, verejného sektora a regiónu.",
    "Uplatnenie poznatkov v praxi cez projekty, pilotné iniciatívy a spoločné riešenia.",
    "Rozvoj odborných, digitálnych a analytických zručností vrátane zodpovedného využívania AI.",
    "Dlhodobé partnerstvá založené na dôvere a jasných cieľoch.",
  ];
  readonly areas = [
    {
      title: "Vzdelávanie a rozvoj kompetencií",
      text: "interdisciplinárne a projektovo orientované formy výučby.",
    },
    {
      title: "Výskum",
      text: "tvorba a overovanie poznatkov pre verejné, mestské a regionálne prostredie.",
    },
    {
      title: "Vývoj aplikačných riešení",
      text: "návrh a pilotné overovanie riešení s partnermi z verejného sektora.",
    },
    {
      title: "Popularizácia vedy a technológií",
      text: "sprístupňovanie poznatkov verejnosti a podpora digitálnej gramotnosti.",
    },
    {
      title: "Práca s mladými talentmi",
      text: "podpora záujmu žiakov a študentov o vedu a technológie v spolupráci so školami.",
    },
  ];
  constructor() {
    inject(SeoService).update({
      title: "O SmartLabe",
      description:
        "Poslanie, hodnoty, ciele a priestory SmartLab UCM & Trnava – spoločného projektu UCM a mesta Trnava.",
      path: "/o-smartlabe",
    });
  }
}
