import { FrontendOperationError } from "./portal-provider";
import {
  FrontendReservation,
  FrontendReservationDraft,
  FrontendResource,
  UiRequestStatus,
} from "../../data/frontend.models";
import { resolveBratislavaTime } from "../../shared/utils/bratislava-time";

export const API = "/api";
export interface ApiResponse<T> {
  data: T;
}

interface CatalogItem {
  id: number;
  name: string;
  description: string | null;
}

export interface ApiSpace extends CatalogItem {
  capacity: number;
}

export interface ApiEquipment extends CatalogItem {
  totalQuantity: number;
  damagedQuantity: number;
}

export interface ApiReservationResult {
  id: number;
  status: UiRequestStatus;
}

export interface ApiReservation extends ApiReservationResult {
  type: "space" | "equipment";
  purpose: string;
  start: string;
  end: string;
  createdAt: string;
  decidedAt: string | null;
  reason: string | null;
  items: { resourceId: number; name: string; quantity: number }[];
  requester?: { id: number };
}

export function mapSpace({
  id,
  name,
  description,
  capacity,
}: ApiSpace): FrontendResource {
  return {
    id: `space-${id}`,
    name,
    description: description ?? "",
    type: "room",
    capacity,
  };
}

export function mapEquipment(item: ApiEquipment): FrontendResource {
  return {
    id: `equipment-${item.id}`,
    name: item.name,
    description: item.description ?? "",
    type: "equipment",
    quantity: item.totalQuantity - item.damagedQuantity,
  };
}

export function apiDateTime(date: string, time: string): string {
  if (resolveBratislavaTime(date, time).kind !== "valid")
    throw new FrontendOperationError("invalid");
  return `${date} ${time}:00`;
}

export function apiInstant(value: string): string {
  if (!/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:[0-5]\d$/.test(value))
    throw new FrontendOperationError("invalid-response");
  const date = value.slice(0, 10);
  const time = value.slice(11, 16);
  const resolved = resolveBratislavaTime(date, time);
  if (resolved.kind === "valid")
    return new Date(
      Date.parse(resolved.utc) + Number(value.slice(-2)) * 1000,
    ).toISOString();
  // Čas z databázy nemá offset. Pri opakovanej hodine zachováme miestny čas
  // a pre zobrazenie použijeme prvý výskyt (letný čas).
  if (resolved.kind === "ambiguous") {
    const utc = Date.parse(`${date}T${value.slice(11)}Z`) - 2 * 3600000;
    return new Date(utc).toISOString();
  }
  throw new FrontendOperationError("invalid-response");
}

export function parseApiId(value: string) {
  const match = /^(space|equipment)-([1-9]\d*)$/.exec(value);
  const id = Number(match?.[2]);
  if (!match || !Number.isSafeInteger(id))
    throw new FrontendOperationError("invalid");
  return {
    id,
    endpoint: match[1] === "space" ? "spaces" : "equipment",
    type: match[1],
  };
}

export function mapReservation(
  item: ApiReservation,
  ownerId?: string,
): FrontendReservation {
  const items = item.items.map(({ resourceId, name, quantity }) => ({
    resourceId: `${item.type}-${resourceId}`,
    name,
    quantity,
  }));
  const first = items[0];
  if (!first) throw new FrontendOperationError("invalid-response");
  const reason = item.reason ?? undefined;
  const history: FrontendReservation["history"] = [
    { status: UiRequestStatus.Pending, at: apiInstant(item.createdAt) },
  ];
  if (item.decidedAt)
    history.push({
      status: item.status,
      at: apiInstant(item.decidedAt),
      reason,
    });
  return {
    id: `${item.type}-${item.id}`,
    ownerId: ownerId ?? String(item.requester?.id ?? ""),
    resourceId: first.resourceId,
    quantity: first.quantity,
    items,
    purpose: item.purpose,
    status: item.status,
    date: item.start.slice(0, 10),
    start: item.start.slice(11, 16),
    end: item.end.slice(11, 16),
    startUtc: apiInstant(item.start),
    endUtc: apiInstant(item.end),
    history,
    reason,
  };
}

export function reservationPayload(draft: FrontendReservationDraft) {
  const resource = parseApiId(draft.resourceId);
  const interval = {
    purpose: draft.purpose.trim(),
    start: apiDateTime(draft.date, draft.start),
    end: apiDateTime(draft.date, draft.end),
  };
  return {
    ...resource,
    interval,
    body:
      resource.endpoint === "spaces"
        ? { ...interval, spaceIds: [resource.id] }
        : {
            ...interval,
            items: [{ equipmentId: resource.id, quantity: draft.quantity }],
          },
  };
}

export function requireData<T>(response: ApiResponse<T> | null): T {
  if (response?.data == null)
    throw new FrontendOperationError("invalid-response");
  return response.data;
}
