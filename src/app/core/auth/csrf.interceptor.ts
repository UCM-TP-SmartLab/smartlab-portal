import { HttpInterceptorFn } from "@angular/common/http";
import { inject, Injectable } from "@angular/core";
import { API } from "../data/portal-api";

@Injectable({ providedIn: "root" })
export class CsrfToken {
  value: string | null = null;
}

export const csrfInterceptor: HttpInterceptorFn = (request, next) => {
  if (
    !request.url.startsWith(`${API}/`) ||
    ["GET", "HEAD", "OPTIONS"].includes(request.method) ||
    request.url === `${API}/auth/login`
  )
    return next(request);

  const token = inject(CsrfToken).value;
  return next(
    token ? request.clone({ setHeaders: { "X-CSRF-Token": token } }) : request,
  );
};
