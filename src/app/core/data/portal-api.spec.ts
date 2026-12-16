import { expect, it } from "vitest";
import {
  apiDateTime,
  apiInstant,
  mapEquipment,
  mapReservation,
  mapSpace,
  reservationPayload,
} from "./portal-api";
import { UiRequestStatus } from "../../data/frontend.models";

it("mapuje číselné ID a typ zasadacka na katalógový priestor", () => {
  const space = {
    id: 1,
    name: "Zasadacka A",
    description: null,
    capacity: 14,
    type: "zasadacka",
  };
  expect(mapSpace(space)).toEqual({
    id: "space-1",
    name: space.name,
    description: "",
    capacity: 14,
    type: "room",
  });
  expect(
    mapEquipment({
      id: 1,
      name: "Kamera",
      description: "",
      totalQuantity: 5,
      damagedQuantity: 2,
    }),
  ).toMatchObject({ id: "equipment-1", type: "equipment", quantity: 3 });
});

it.each([
  ["2026-03-29 01:45:59", "2026-03-29T00:45:59.000Z"],
  ["2026-03-29 03:15:30", "2026-03-29T01:15:30.000Z"],
  ["2026-10-25 02:15:00", "2026-10-25T00:15:00.000Z"],
  ["2026-10-25 03:15:00", "2026-10-25T02:15:00.000Z"],
])("prevedie čas API %s na %s", (local, instant) => {
  expect(apiInstant(local)).toBe(instant);
});

it("posiela lokálny čas a odmieta neexistujúce alebo nejednoznačné časy", () => {
  expect(apiDateTime("2026-03-29", "03:15")).toBe("2026-03-29 03:15:00");
  expect(() => apiDateTime("2026-03-29", "02:15")).toThrow("invalid");
  expect(() => apiDateTime("2026-10-25", "02:15")).toThrow("invalid");
});

it("zostavuje samostatné telá pre priestor a vybavenie", () => {
  const draft = {
    resourceId: "space-7",
    date: "2026-07-14",
    start: "09:00",
    end: "10:00",
    quantity: 2,
    purpose: " Projekt ",
  };
  const interval = {
    purpose: "Projekt",
    start: "2026-07-14 09:00:00",
    end: "2026-07-14 10:00:00",
  };
  expect(reservationPayload(draft).body).toEqual({
    ...interval,
    spaceIds: [7],
  });
  expect(
    reservationPayload({ ...draft, resourceId: "equipment-7" }).body,
  ).toEqual({ ...interval, items: [{ equipmentId: 7, quantity: 2 }] });
});

it("mapuje samostatné ID rezervácie, položky a dostupnú históriu", () => {
  const start = "2026-07-15 09:00:00";
  const end = "2026-07-15 10:00:00";
  expect(
    mapReservation({
      id: 2,
      type: "equipment",
      status: UiRequestStatus.Rejected,
      purpose: "Projekt",
      start,
      end,
      createdAt: start,
      decidedAt: end,
      reason: "Dôvod",
      items: [
        { resourceId: 7, name: "Kamera", quantity: 2 },
        { resourceId: 8, name: "Statív", quantity: 1 },
      ],
      requester: { id: 10 },
    }),
  ).toMatchObject({
    id: "equipment-2",
    ownerId: "10",
    date: "2026-07-15",
    resourceId: "equipment-7",
    items: [
      { resourceId: "equipment-7", name: "Kamera", quantity: 2 },
      { resourceId: "equipment-8", name: "Statív", quantity: 1 },
    ],
    startUtc: "2026-07-15T07:00:00.000Z",
    endUtc: "2026-07-15T08:00:00.000Z",
    history: [
      { status: UiRequestStatus.Pending },
      { status: UiRequestStatus.Rejected, reason: "Dôvod" },
    ],
  });
});
