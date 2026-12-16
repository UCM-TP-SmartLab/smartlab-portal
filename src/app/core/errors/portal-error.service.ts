import { HttpErrorResponse } from "@angular/common/http";
import { Injectable } from "@angular/core";
import { FrontendOperationError } from "../data/portal-provider";
@Injectable({ providedIn: "root" })
export class PortalErrorService {
  message(error: unknown): string {
    if (error instanceof FrontendOperationError) {
      const messages = {
        unavailable:
          "Táto funkcia zatiaľ nie je dostupná. Vyžaduje pripojenie schváleného backendu.",
        conflict:
          "Vybraný termín je už obsadený. Zvoľte iný čas; vaše údaje zostali zachované.",
        forbidden: "Na túto operáciu nemáte oprávnenie.",
        "invalid-response":
          "Operácia nevrátila platný výsledok. Skúste to znova.",
        invalid: "Skontrolujte zadané údaje a aktuálny stav žiadosti.",
      };
      return messages[error.code];
    }
    if (error instanceof HttpErrorResponse) {
      const message: unknown = error.error?.error?.message;
      if (typeof message === "string" && message.trim()) return message;
      if (error.status === 401) return "Prihláste sa a skúste to znova.";
      if (error.status === 403) return "Na túto operáciu nemáte oprávnenie.";
      if (error.status === 0 || error.status >= 500)
        return "Spojenie so serverom nie je dostupné. Skúste to znova.";
    }
    return "Údaje sa nepodarilo spracovať. Skúste to znova.";
  }
}
