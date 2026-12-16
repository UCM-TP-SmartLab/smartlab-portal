import { HttpClient, HttpErrorResponse } from "@angular/common/http";
import {
  createEnvironmentInjector,
  EnvironmentInjector,
  Injector,
  PLATFORM_ID,
} from "@angular/core";
import { Router } from "@angular/router";
import { Actions, ROOT_EFFECTS_INIT } from "@ngrx/effects";
import { firstValueFrom, of, throwError } from "rxjs";
import { describe, expect, it, vi } from "vitest";
import { PORTAL_CONFIG } from "../../config/portal.config";
import { CsrfToken } from "../../core/auth/csrf.interceptor";
import { PortalErrorService } from "../../core/errors/portal-error.service";
import { UiRole } from "../../data/frontend.models";
import { mapRole, SessionEffects } from "./session.effects";
import * as S from "./session.store";

const user = { id: 8, firstName: "Ján", lastName: "Novák", roles: ["teacher"] };
const response = { user, csrfToken: "restored-token" };

function setup(action: { type: string }, platform = "browser", demo = false) {
  const csrf = new CsrfToken();
  const http = {
    get: vi.fn(() => of(response)),
    post: vi.fn(() => of(response)),
  };
  const injector = createEnvironmentInjector(
    [
      { provide: PLATFORM_ID, useValue: platform },
      { provide: PORTAL_CONFIG, useValue: { demo } },
      { provide: Actions, useValue: new Actions(of(action)) },
      { provide: HttpClient, useValue: http },
      { provide: CsrfToken, useValue: csrf },
      { provide: PortalErrorService, useValue: new PortalErrorService() },
      { provide: Router, useValue: { navigateByUrl: vi.fn() } },
      SessionEffects,
    ],
    Injector.NULL as EnvironmentInjector,
  );
  return { injector, csrf, http, effects: injector.get(SessionEffects) };
}

describe("SessionEffects", () => {
  it.each([
    ["server", false],
    ["browser", true],
  ] as const)("ukončí obnovu bez API (%s, demo %s)", async (platform, demo) => {
    const { injector, effects, http } = setup(
      { type: ROOT_EFFECTS_INIT },
      platform,
      demo,
    );
    try {
      expect(await firstValueFrom(effects.restore$)).toEqual(
        S.sessionRestored(),
      );
      expect(http.get).not.toHaveBeenCalled();
    } finally {
      injector.destroy();
    }
  });

  it("obnoví rolu a CSRF cez /me", async () => {
    const { injector, effects, http, csrf } = setup({
      type: ROOT_EFFECTS_INIT,
    });
    try {
      expect(await firstValueFrom(effects.restore$)).toEqual(
        S.sessionAuthenticated({
          session: { id: "8", name: "Ján Novák", role: UiRole.Student },
        }),
      );
      expect(http.get).toHaveBeenCalledExactlyOnceWith("/api/auth/me");
      expect(csrf.value).toBe(response.csrfToken);
    } finally {
      injector.destroy();
    }
  });

  it("po 401 z /me uvoľní guard aj bez relácie", async () => {
    const { injector, effects, http } = setup({ type: ROOT_EFFECTS_INIT });
    try {
      http.get.mockReturnValueOnce(
        throwError(() => new HttpErrorResponse({ status: 401 })),
      );
      const result = await firstValueFrom(effects.restore$);
      const state = S.sessionReducer(undefined, result);
      expect(S.selectSessionReady.projector(state)).toBe(true);
      expect(S.selectSession.projector(state).role).toBe(UiRole.Visitor);
    } finally {
      injector.destroy();
    }
  });

  it("prihlási používateľa e-mailom a heslom", async () => {
    const credentials = { email: "student@example.test", password: "example" };
    const { injector, effects, http, csrf } = setup(S.login(credentials));
    try {
      expect((await firstValueFrom(effects.login$)).type).toBe(
        S.sessionAuthenticated.type,
      );
      expect(http.post).toHaveBeenCalledExactlyOnceWith(
        "/api/auth/login",
        credentials,
      );
      expect(csrf.value).toBe(response.csrfToken);
    } finally {
      injector.destroy();
    }
  });

  it("zobrazí správu API pri chybnom prihlásení", async () => {
    const { injector, effects, http } = setup(
      S.login({ email: "student@example.test", password: "example" }),
    );
    try {
      const message = "Neplatné prihlasovacie údaje.";
      http.post.mockReturnValueOnce(
        throwError(
          () =>
            new HttpErrorResponse({
              status: 401,
              error: { error: { code: "LOGIN_FAILED", message } },
            }),
        ),
      );
      expect(await firstValueFrom(effects.login$)).toEqual(
        S.sessionFailed({ error: message }),
      );
    } finally {
      injector.destroy();
    }
  });

  it("zruší lokálnu reláciu až po úspešnom odhlásení", async () => {
    const { injector, effects, http, csrf } = setup(S.logout());
    try {
      csrf.value = response.csrfToken;
      expect(await firstValueFrom(effects.logout$)).toEqual(S.loggedOut());
      expect(http.post).toHaveBeenCalledExactlyOnceWith("/api/auth/logout", {});
      expect(csrf.value).toBeNull();
    } finally {
      injector.destroy();
    }
  });

  it.each([
    [["admin", "manager"], UiRole.Admin],
    [["student", "manager"], UiRole.Manager],
    [["student"], UiRole.Student],
    [["teacher"], UiRole.Student],
    [["trnava_partner"], UiRole.Student],
    [["unknown"], UiRole.Visitor],
  ] as const)("mapuje roly %j", (roles, expected) => {
    expect(mapRole(roles)).toBe(expected);
  });
});
