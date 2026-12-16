import { isPlatformBrowser } from "@angular/common";
import { HttpClient, HttpErrorResponse } from "@angular/common/http";
import { inject, Injectable, PLATFORM_ID } from "@angular/core";
import { Router } from "@angular/router";
import {
  Actions,
  createEffect,
  ofType,
  ROOT_EFFECTS_INIT,
} from "@ngrx/effects";
import { catchError, exhaustMap, map, of, tap } from "rxjs";
import { PORTAL_CONFIG } from "../../config/portal.config";
import { UiRole } from "../../data/frontend.models";
import { CsrfToken } from "../../core/auth/csrf.interceptor";
import { API } from "../../core/data/portal-api";
import { FrontendOperationError } from "../../core/data/portal-provider";
import { PortalErrorService } from "../../core/errors/portal-error.service";
import * as S from "./session.store";

interface AuthResponse {
  user: { id: number; firstName: string; lastName: string; roles: string[] };
  csrfToken: string;
}

const authUrl = `${API}/auth`;
const studentRoles = ["student", "teacher", "trnava_partner"];

export function mapRole(roles: readonly string[]): UiRole {
  if (roles.includes("admin")) return UiRole.Admin;
  if (roles.includes("manager")) return UiRole.Manager;
  if (roles.some((role) => studentRoles.includes(role))) return UiRole.Student;
  return UiRole.Visitor;
}

@Injectable()
export class SessionEffects {
  private readonly actions$ = inject(Actions);
  private readonly http = inject(HttpClient);
  private readonly csrf = inject(CsrfToken);
  private readonly errors = inject(PortalErrorService);
  private readonly router = inject(Router);
  private readonly enabled =
    isPlatformBrowser(inject(PLATFORM_ID)) && !inject(PORTAL_CONFIG).demo;

  readonly restore$ = createEffect(() =>
    this.actions$.pipe(
      ofType(ROOT_EFFECTS_INIT),
      exhaustMap(() =>
        this.enabled
          ? this.http.get<AuthResponse>(`${authUrl}/me`).pipe(
              map((response) => this.authenticated(response)),
              catchError(() => of(S.sessionRestored())),
            )
          : of(S.sessionRestored()),
      ),
    ),
  );

  readonly login$ = createEffect(() =>
    this.actions$.pipe(
      ofType(S.login),
      exhaustMap(({ email, password }) => {
        if (!this.enabled)
          return of(
            S.sessionFailed({
              error: this.errors.message(
                new FrontendOperationError("unavailable"),
              ),
            }),
          );
        return this.http
          .post<AuthResponse>(`${authUrl}/login`, { email, password })
          .pipe(
            map((response) => this.authenticated(response)),
            catchError((error) =>
              of(S.sessionFailed({ error: this.errors.message(error) })),
            ),
          );
      }),
    ),
  );

  readonly logout$ = createEffect(() =>
    this.actions$.pipe(
      ofType(S.logout),
      exhaustMap(() => {
        if (!this.enabled) return of(S.sessionRestored());
        return this.http.post(`${authUrl}/logout`, {}).pipe(
          map(() => this.signedOut()),
          catchError((error) =>
            of(
              error instanceof HttpErrorResponse && error.status === 401
                ? this.signedOut()
                : S.sessionFailed({ error: this.errors.message(error) }),
            ),
          ),
        );
      }),
    ),
  );

  readonly leaveWorkspace$ = createEffect(
    () =>
      this.actions$.pipe(
        ofType(S.loggedOut),
        tap(() => void this.router.navigateByUrl("/domov")),
      ),
    { dispatch: false },
  );

  private signedOut() {
    this.csrf.value = null;
    return S.loggedOut();
  }

  private authenticated(response: AuthResponse | null) {
    if (
      !response?.user ||
      !Number.isSafeInteger(response.user.id) ||
      response.user.id < 1 ||
      !Array.isArray(response.user.roles) ||
      !response.csrfToken
    )
      throw new FrontendOperationError("invalid-response");
    const { user, csrfToken } = response;
    const role = mapRole(user.roles);
    this.csrf.value = csrfToken;
    return S.sessionAuthenticated({
      session: {
        id: String(user.id),
        role,
        name: `${user.firstName} ${user.lastName}`,
      },
    });
  }
}
