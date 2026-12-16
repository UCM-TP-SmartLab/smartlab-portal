import { Component, inject } from "@angular/core";
import { Store } from "@ngrx/store";
import { PORTAL_CONFIG } from "./config/portal.config";
import { NAVIGATION } from "./config/navigation";
import { ROLE_LABELS, UiRole } from "./data/frontend.models";
import {
  logout,
  selectRole,
  selectSession,
  selectSessionBusy,
  selectSessionError,
} from "./store/session/session.store";
@Component({
  selector: "app-root",
  standalone: false,
  templateUrl: "./app.component.html",
})
export class AppComponent {
  readonly config = inject(PORTAL_CONFIG);
  readonly navigation = NAVIGATION;
  private readonly store = inject(Store);
  readonly role$ = this.store.select(selectRole);
  readonly session$ = this.store.select(selectSession);
  readonly busy$ = this.store.select(selectSessionBusy);
  readonly error$ = this.store.select(selectSessionError);
  readonly student = UiRole.Student;
  readonly roles = ROLE_LABELS;
  menuOpen = false;
  signOut(): void {
    this.store.dispatch(logout());
  }
  closeMenu(): void {
    this.menuOpen = false;
  }
}
