import { Component, inject } from "@angular/core";
import { SeoService } from "../../../core/seo/seo.service";
@Component({
  selector: "sl-contact",
  standalone: false,
  templateUrl: "./contact.component.html",
})
export class ContactComponent {
  readonly steps = [
    {
      title: "Hlavný vstup z ulice",
      text: "z Hlavnej ulice vojdite hlavným vchodom do pasáže.",
    },
    {
      title: "Prejdite celou chodbou",
      text: "pokračujte až na koniec chodby k posledným dverám napravo.",
    },
    {
      title: "Dvere SmartLabu",
      text: "na konci chodby sú dvere do priestorov SmartLabu.",
    },
    {
      title: "Zvonček SmartLab",
      text: "ak sú dvere zatvorené, zazvoňte na zvonček SmartLab.",
    },
    {
      title: "Po schodoch hore",
      text: "učebňa je na 1. poschodí, kancelárie na 2. poschodí.",
    },
    {
      title: "Sledujte označenie",
      text: "k správnym priestorom vás navedie označenie SmartLab.",
    },
  ];
  constructor() {
    inject(SeoService).update({
      title: "Kontakt",
      description:
        "SmartLab UCM & Trnava nájdete na Hlavnej 5 v Trnave. Kontakt a návod, ako sa dostať ku vstupu.",
      path: "/kontakt",
    });
  }
}
