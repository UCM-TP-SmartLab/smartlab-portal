import { isPlatformBrowser } from "@angular/common";
import { HttpClient } from "@angular/common/http";
import { inject, Injectable, PLATFORM_ID } from "@angular/core";
import { defer, forkJoin, map, of } from "rxjs";
import {
  FrontendDecision,
  FrontendReservationDraft,
  UiRequestStatus,
} from "../../data/frontend.models";
import { ProductionPortalProvider } from "./production-portal.provider";
import { FrontendOperationError } from "./portal-provider";
import {
  API,
  ApiEquipment,
  ApiReservation,
  ApiReservationResult,
  ApiResponse,
  ApiSpace,
  apiInstant,
  mapEquipment,
  mapReservation,
  mapSpace,
  parseApiId,
  requireData,
  reservationPayload,
} from "./portal-api";

const reservationsUrl = `${API}/reservations`;

@Injectable()
export class ApiPortalProvider extends ProductionPortalProvider {
  private readonly http = inject(HttpClient);
  private readonly browser = isPlatformBrowser(inject(PLATFORM_ID));

  override resources() {
    if (!this.browser) return of([]);
    return forkJoin({
      spaces: this.get<ApiSpace[]>(`${API}/spaces`),
      equipment: this.get<ApiEquipment[]>(`${API}/equipment`),
    }).pipe(
      map(({ spaces, equipment }) => [
        ...spaces.map(mapSpace),
        ...equipment.map(mapEquipment),
      ]),
    );
  }

  override reservations(ownerId?: string) {
    if (!this.browser) return of([]);
    const scope = ownerId === undefined ? "assigned" : "my";
    return this.get<ApiReservation[]>(`${reservationsUrl}/${scope}`).pipe(
      map((items) => items.map((item) => mapReservation(item, ownerId))),
    );
  }

  override accessRequests() {
    return of([]);
  }

  override createReservation(draft: FrontendReservationDraft, ownerId: string) {
    if (!this.browser) return this.unavailable();
    return defer(() => {
      const { endpoint, type, body, interval } = reservationPayload(draft);
      return this.post(`${reservationsUrl}/${endpoint}`, body).pipe(
        map((result) => ({
          ...draft,
          purpose: interval.purpose,
          id: `${type}-${result.id}`,
          ownerId,
          status: result.status,
          startUtc: apiInstant(interval.start),
          endUtc: apiInstant(interval.end),
          history: [{ status: result.status, at: new Date().toISOString() }],
        })),
      );
    });
  }

  override cancelReservation(id: string, _ownerId: string, reason: string) {
    return this.update(id, "cancel", reason);
  }

  override decide(decision: FrontendDecision) {
    if (decision.kind === "access") return this.unavailable();
    return decision.status === UiRequestStatus.Approved
      ? this.update(decision.id, "approve")
      : this.update(decision.id, "reject", decision.reason);
  }

  private update(
    id: string,
    action: "cancel" | "approve" | "reject",
    reason = "",
  ) {
    if (!this.browser) return this.unavailable();
    return defer(() => {
      const { endpoint, id: backendId } = parseApiId(id);
      const trimmedReason = reason.trim();
      if (action !== "approve" && !trimmedReason)
        throw new FrontendOperationError("invalid");
      const body = action === "approve" ? {} : { reason: trimmedReason };
      return this.post(
        `${reservationsUrl}/${endpoint}/${backendId}/${action}`,
        body,
      ).pipe(
        map(({ status }) => ({
          id,
          status,
          reason: trimmedReason || undefined,
          historyEntry: {
            status,
            at: new Date().toISOString(),
            reason: trimmedReason || undefined,
          },
        })),
      );
    });
  }

  private get<T>(url: string) {
    return this.http.get<ApiResponse<T>>(url).pipe(map(requireData));
  }

  private post(url: string, body: object) {
    return this.http.post<ApiResponse<ApiReservationResult>>(url, body).pipe(
      map(requireData),
      map((result) => {
        if (
          !Number.isSafeInteger(result.id) ||
          result.id < 1 ||
          !Object.values(UiRequestStatus).includes(result.status)
        )
          throw new FrontendOperationError("invalid-response");
        return result;
      }),
    );
  }
}
