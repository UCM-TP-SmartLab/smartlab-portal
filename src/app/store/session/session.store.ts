import {
  createAction,
  createFeatureSelector,
  createReducer,
  createSelector,
  on,
  props,
} from "@ngrx/store";
import { FrontendSession, UiRole } from "../../data/frontend.models";

export const chooseDemoRole = createAction(
  "[Demo relácia] Vybrať rolu",
  props<{ role: UiRole }>(),
);
export const login = createAction(
  "[Relácia] Prihlásiť",
  props<{ email: string; password: string }>(),
);
export const logout = createAction("[Relácia] Odhlásiť");
export const loggedOut = createAction("[Relácia] Odhlásená");
export const sessionRestored = createAction("[Relácia] Obnova ukončená");
export const sessionAuthenticated = createAction(
  "[Relácia] Prihlásená",
  props<{ session: FrontendSession }>(),
);
export const sessionFailed = createAction(
  "[Relácia] Operácia zlyhala",
  props<{ error: string }>(),
);

export const sessionInitial: FrontendSession = {
  id: "",
  role: UiRole.Visitor,
  name: "Návštevník",
};

const initialState = {
  session: sessionInitial,
  ready: false,
  busy: false,
  error: null as string | null,
};

export const sessionReducer = createReducer(
  initialState,
  on(chooseDemoRole, (state, { role }) => ({
    ...state,
    ready: true,
    session: {
      id: role === UiRole.Visitor ? "" : `demo-${role}`,
      role,
      name: `Demo ${role}`,
    },
  })),
  on(login, logout, (state) => ({ ...state, busy: true, error: null })),
  on(sessionRestored, loggedOut, () => ({ ...initialState, ready: true })),
  on(sessionAuthenticated, (_state, { session }) => ({
    ...initialState,
    session,
    ready: true,
  })),
  on(sessionFailed, (state, { error }) => ({ ...state, busy: false, error })),
);
const state = createFeatureSelector<typeof initialState>("session");
export const selectSession = createSelector(state, (value) => value.session);
export const selectRole = createSelector(
  selectSession,
  (session) => session.role,
);
export const selectSessionReady = createSelector(state, (value) => value.ready);
export const selectSessionBusy = createSelector(state, (value) => value.busy);
export const selectSessionError = createSelector(state, (value) => value.error);
