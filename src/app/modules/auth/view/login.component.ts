import { Component, inject } from "@angular/core";
import { ActivatedRoute, Router } from "@angular/router";
import { FormControl, FormGroup, Validators } from "@angular/forms";
import { map, tap } from "rxjs";
import { PermissionPolicyService } from "../../../core/auth/permission-policy.service";
import { Store } from "@ngrx/store";
import { PORTAL_CONFIG } from "../../../config/portal.config";
import { UiRole, ROLE_LABELS } from "../../../data/frontend.models";
import {
  chooseDemoRole,
  login,
  selectRole,
  selectSessionBusy,
  selectSessionError,
  selectSessionReady,
} from "../../../store/session/session.store";
import { SeoService } from "../../../core/seo/seo.service";
@Component({
  selector: "sl-login",
  standalone: false,
  templateUrl: "./login.component.html",
})
export class LoginComponent {
  readonly config = inject(PORTAL_CONFIG);
  private readonly store = inject(Store);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  readonly management = this.route.snapshot.data["management"] === true;
  readonly title = this.management ? "Administrácia" : "Prihlásenie študenta";
  readonly roles = ROLE_LABELS;
  readonly choices = this.management
    ? [UiRole.Manager, UiRole.Admin]
    : [UiRole.Student];
  private readonly policy = inject(PermissionPolicyService);
  private readonly area = this.management ? "management" : "student";
  readonly ready$ = this.store.select(selectSessionReady);
  readonly busy$ = this.store.select(selectSessionBusy);
  readonly error$ = this.store.select(selectSessionError);
  readonly formGroup = new FormGroup({
    email: new FormControl("", {
      nonNullable: true,
      validators: [Validators.required, Validators.email],
    }),
    password: new FormControl("", {
      nonNullable: true,
      validators: [Validators.required],
    }),
  });
  readonly denied$ = this.store.select(selectRole).pipe(
    tap((role) => {
      if (!this.config.demo && this.policy.canAccess(role, this.area))
        this.enterWorkspace();
    }),
    map(
      (role) =>
        role !== UiRole.Visitor && !this.policy.canAccess(role, this.area),
    ),
  );
  readonly demoDenied =
    this.config.demo && this.route.snapshot.queryParamMap.has("denied");
  constructor() {
    inject(SeoService).update({
      title: this.title,
      description: "Prístup do chránených častí portálu.",
      path: "/prihlasenie",
      private: true,
    });
  }
  choose(role: UiRole): void {
    if (!this.config.demo || !this.choices.includes(role)) return;
    this.store.dispatch(chooseDemoRole({ role }));
    this.enterWorkspace();
  }
  submit(): void {
    this.formGroup.markAllAsTouched();
    if (this.formGroup.invalid) return;
    this.store.dispatch(login(this.formGroup.getRawValue()));
  }
  private enterWorkspace(): void {
    const target = this.route.snapshot.queryParamMap.get("returnUrl");
    const studentArea = this.config.demo
      ? /^\/(rezervacie|ziadosti-o-pristup)(\/|\?|$)/
      : /^\/rezervacie(\/|\?|$)/;
    const allowed = this.management
      ? target &&
        /^\/administracia(\/|\?|$)/.test(target) &&
        !target.startsWith("/administracia/prihlasenie")
      : target && studentArea.test(target);
    let destination = this.management ? "/administracia" : "/rezervacie";
    if (allowed && target) destination = target;
    void this.router.navigateByUrl(destination);
  }
}
