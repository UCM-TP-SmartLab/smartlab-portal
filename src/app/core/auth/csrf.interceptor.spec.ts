import { HttpRequest } from "@angular/common/http";
import { Injector, runInInjectionContext } from "@angular/core";
import { EMPTY } from "rxjs";
import { expect, it } from "vitest";
import { CsrfToken, csrfInterceptor } from "./csrf.interceptor";

it.each([
  ["POST", "/api/auth/logout", "token", "token"],
  ["POST", "/api/reservations/spaces", "token", "token"],
  ["POST", "/api/auth/login", "token", null],
  ["GET", "/api/auth/me", "token", null],
  ["HEAD", "/api/spaces", "token", null],
  ["OPTIONS", "/api/spaces", "token", null],
  ["POST", "https://other.example/api/spaces", "token", null],
  ["POST", "//other.example/api/spaces", "token", null],
  ["POST", "/apix/test", "token", null],
  ["POST", "/api/reservations/spaces", null, null],
])("CSRF pre %s %s s tokenom %s", (method, url, token, expected) => {
  const injector = Injector.create({
    providers: [{ provide: CsrfToken, useValue: { value: token } }],
  });
  const request = new HttpRequest(method, url, null);
  try {
    runInInjectionContext(injector, () =>
      csrfInterceptor(request, (outgoing) => {
        expect(outgoing.headers.get("X-CSRF-Token")).toBe(expected);
        expect(request.headers.has("X-CSRF-Token")).toBe(false);
        return EMPTY;
      }),
    );
  } finally {
    injector.destroy();
  }
});
