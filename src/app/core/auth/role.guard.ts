import { inject } from "@angular/core";
import { CanActivateFn, Router } from "@angular/router";
import { Store } from "@ngrx/store";
import { combineLatest, filter, map, take } from "rxjs";
import { UiArea, UiRole } from "../../data/frontend.models";
import {
  selectRole,
  selectSessionReady,
} from "../../store/session/session.store";
import { PermissionPolicyService } from "./permission-policy.service";
export function roleGuard(area: UiArea): CanActivateFn {
  return (_route, state) => {
    const store = inject(Store);
    const router = inject(Router);
    const policy = inject(PermissionPolicyService);
    const login =
      area === "student" ? "/prihlasenie" : "/administracia/prihlasenie";
    return combineLatest([
      store.select(selectSessionReady),
      store.select(selectRole),
    ]).pipe(
      filter(([ready]) => ready),
      take(1),
      map(
        ([, role]) =>
          policy.canAccess(role, area) ||
          router.createUrlTree([login], {
            queryParams: {
              returnUrl: state.url,
              denied: role === UiRole.Visitor ? null : "1",
            },
          }),
      ),
    );
  };
}
