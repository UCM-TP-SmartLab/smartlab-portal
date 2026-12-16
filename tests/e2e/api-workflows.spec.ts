import { expect, Page, test } from "@playwright/test";

const origin = "http://127.0.0.1:4300";
const date = "2030-07-15";
const interval = { start: `${date} 12:00:00`, end: `${date} 13:00:00` };
const room = "Zasadacka A";
const camera = "Kamera Canon EOS";

async function login(page: Page, role: "student" | "manager") {
  await page.getByLabel("E-mail").fill(`${role}@example.test`);
  await page.getByLabel("Heslo").fill("mock-password");
  await page.getByRole("button", { name: "Prihlásiť sa" }).click();
}

async function createBooking(page: Page, resource: string, purpose: string) {
  await page.getByRole("link", { name: "Nová rezervácia ↗" }).click();
  await page
    .getByRole("combobox", { name: "Miestnosť alebo vybavenie" })
    .click();
  await page.getByRole("option", { name: resource }).click();
  await page.getByLabel("Dátum", { exact: true }).fill(date);
  await page.getByLabel("Začiatok", { exact: true }).fill("12:00");
  await page.getByLabel("Koniec", { exact: true }).fill("13:00");
  await page.getByLabel("Účel rezervácie").fill(purpose);
  await page.getByRole("button", { name: "Skontrolovať rezerváciu" }).click();
  await page.getByRole("button", { name: "Vytvoriť rezerváciu" }).click();
}

test("študent a správca pracujú s rezerváciami cez API", async ({ page }) => {
  let role: "student" | "manager" | undefined;
  const typeNames = { space: room, equipment: camera };
  const reservations: {
    id: number;
    type: keyof typeof typeNames;
    purpose: string;
    status: string;
    reason: string | null;
    items: { resourceId: number; quantity: number; name: string }[];
  }[] = [];
  const requester = { id: 1, firstName: "Ján", lastName: "Novák" };
  const createdAt = "2029-12-01 10:00:00";

  await page.route("**/api/**", async (route) => {
    const request = route.request();
    const path = new URL(request.url()).pathname;
    const token = () => `csrf-${role}`;
    const auth = () => ({
      user: { ...requester, id: role === "student" ? 1 : 2, roles: [role] },
      csrfToken: token(),
    });
    if (path === "/api/auth/me") {
      expect(request.method()).toBe("GET");
      await route.fulfill(
        role
          ? { json: auth() }
          : { status: 401, json: { error: { code: "UNAUTHENTICATED" } } },
      );
      return;
    }
    if (path === "/api/auth/login") {
      const body = request.postDataJSON();
      expect(request.method()).toBe("POST");
      expect(body.password).toBe("mock-password");
      expect(request.headers()["x-csrf-token"]).toBeUndefined();
      role = body.email === "student@example.test" ? "student" : "manager";
      expect(body.email).toBe(`${role}@example.test`);
      await route.fulfill({ json: auth() });
      return;
    }
    if (request.method() === "POST") {
      expect(role).toBeDefined();
      expect(request.headers()["x-csrf-token"]).toBe(token());
    }
    if (path === "/api/auth/logout") {
      role = undefined;
      await route.fulfill({ json: { message: "OK" } });
      return;
    }
    if (path === "/api/spaces") {
      await route.fulfill({
        json: {
          data: [
            {
              id: 1,
              name: room,
              type: "zasadacka",
              capacity: 14,
              description: "Priestor na stretnutia",
            },
          ],
        },
      });
      return;
    }
    if (path === "/api/equipment") {
      await route.fulfill({
        json: {
          data: [
            {
              id: 1,
              name: camera,
              type: "kamera",
              totalQuantity: 5,
              damagedQuantity: 2,
              description: "Kamera na tvorbu videa",
            },
          ],
        },
      });
      return;
    }
    if (
      path === "/api/reservations/my" ||
      path === "/api/reservations/assigned"
    ) {
      expect(request.method()).toBe("GET");
      expect(role).toBe(path.endsWith("/my") ? "student" : "manager");
      await route.fulfill({
        json: {
          data: reservations.map((item) => ({
            ...item,
            ...interval,
            createdAt,
            decidedAt: item.status === "pending" ? null : createdAt,
            ...(path.endsWith("/assigned") ? { requester } : {}),
          })),
        },
      });
      return;
    }
    const match =
      /^\/api\/reservations\/(spaces|equipment)(?:\/(\d+)\/(cancel|approve|reject))?$/.exec(
        path,
      );
    expect(match, path).not.toBeNull();
    const [, resource, id, action] = match!;
    const type = resource === "spaces" ? "space" : "equipment";
    const body = request.postDataJSON();
    if (!action) {
      expect(role).toBe("student");
      const items = [{ equipmentId: 1, quantity: 1 }];
      expect(body).toEqual({
        purpose: body.purpose,
        ...interval,
        ...(type === "space" ? { spaceIds: [1] } : { items }),
      });
      if (body.purpose === "Kolízia") {
        await route.fulfill({
          status: 400,
          json: {
            error: {
              code: "INVALID_INPUT",
              message: "Termín koliduje s potvrdenou rezerváciou.",
            },
          },
        });
        return;
      }
      const reservation = {
        id: reservations.filter((item) => item.type === type).length + 1,
        type,
        purpose: body.purpose,
        status: "pending",
        reason: null,
        items: [{ resourceId: 1, quantity: 1, name: typeNames[type] }],
      };
      reservations.push(reservation);
      await route.fulfill({
        status: 201,
        json: { data: { id: reservation.id, status: reservation.status } },
      });
      return;
    }
    const reservation = reservations.find(
      (item) => item.type === type && item.id === Number(id),
    )!;
    expect(role).toBe(action === "cancel" ? "student" : "manager");
    expect(body).toEqual(
      action === "approve"
        ? {}
        : { reason: action === "cancel" ? "Zmena plánu" : "Nevhodný termín" },
    );
    reservation.status = {
      cancel: "cancelled",
      approve: "approved",
      reject: "rejected",
    }[action as "cancel" | "approve" | "reject"];
    reservation.reason = body.reason ?? null;
    await route.fulfill({
      json: { data: { id: reservation.id, type, status: reservation.status } },
    });
  });

  expect(
    (await page.goto(`${origin}/priestory-a-vybavenie/equipment-1`))?.status(),
  ).toBe(200);
  await expect(
    page.getByRole("heading", { name: camera, level: 1 }),
  ).toBeVisible();
  await page.goto(`${origin}/rezervacie`);
  await expect(page).toHaveURL(/prihlasenie/);
  await login(page, "student");
  await expect(page).toHaveURL(/\/rezervacie$/);

  await createBooking(page, room, "Na schválenie");
  await expect(page.getByText("Rezervácia bola vytvorená.")).toBeVisible();
  await page.getByRole("link", { name: "Moje rezervácie →" }).click();
  await createBooking(page, camera, "Na zamietnutie");
  await expect(page.getByText("Rezervácia bola vytvorená.")).toBeVisible();
  await page.getByRole("link", { name: "Moje rezervácie →" }).click();
  await createBooking(page, camera, "Na zrušenie");
  await expect(page.getByText("Rezervácia bola vytvorená.")).toBeVisible();

  await page.goto(`${origin}/rezervacie/equipment-2`);
  await expect(
    page.getByRole("heading", { name: "Na zrušenie" }),
  ).toBeVisible();
  await page.getByRole("button", { name: "Zrušiť rezerváciu" }).click();
  const confirm = page.getByRole("button", { name: "Potvrdiť", exact: true });
  await expect(confirm).toBeDisabled();
  await page.getByLabel("Dôvod zrušenia").fill("Zmena plánu");
  await confirm.click();
  await expect(page.getByText("Rezervácia bola zrušená.")).toBeVisible();

  await page.goto(`${origin}/rezervacie`);
  await createBooking(page, room, "Kolízia");
  await expect(
    page.getByText("Termín koliduje s potvrdenou rezerváciou."),
  ).toBeVisible();
  await expect(page.getByLabel("Účel rezervácie")).toHaveValue("Kolízia");

  await page.getByRole("button", { name: "Odhlásiť sa" }).click();
  await expect(page).toHaveURL(/domov/);
  await page.goto(`${origin}/administracia/prihlasenie`);
  await login(page, "manager");
  await page.getByRole("link", { name: "Na schválenie" }).click();
  await page.getByRole("button", { name: "Potvrdiť rozhodnutie" }).click();
  await confirm.click();
  await expect(page.getByText("Rozhodnutie bolo uložené.")).toBeVisible();
  await page.getByRole("link", { name: "Fronta žiadostí" }).click();
  await page.getByRole("link", { name: "Na zamietnutie" }).click();
  await page.getByRole("combobox", { name: "Rozhodnutie" }).click();
  await page.getByRole("option", { name: "Zamietnuť" }).click();
  await page.getByRole("button", { name: "Potvrdiť rozhodnutie" }).click();
  await expect(confirm).toHaveCount(0);
  await page
    .getByLabel("Dôvod (povinný pri zamietnutí)")
    .fill("Nevhodný termín");
  await page.getByRole("button", { name: "Potvrdiť rozhodnutie" }).click();
  await confirm.click();
  await expect(page.getByText("Rozhodnutie bolo uložené.")).toBeVisible();
  expect(reservations.map((item) => item.status)).toEqual([
    "approved",
    "rejected",
    "cancelled",
  ]);
});
