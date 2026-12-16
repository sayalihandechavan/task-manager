# Code walkthrough & design decisions

Use this as a script for the face-to-face code walkthrough. Each section says **what**, **where** and **why**.

---

## 1. Big picture

```
Browser (Angular, :4200 or nginx :8080)
   │  same-origin /api/* calls, session cookie + X-XSRF-TOKEN header
   ▼
public/index.php  ──►  Session::start()  ──►  Router::dispatch()
                                              │
                       middleware chain: AuthMiddleware → CsrfMiddleware → RoleMiddleware
                                              │
                                        Controller (HTTP only: validate input, build Response)
                                              │
                                        Service (business rules: ownership, roles, audit)
                                              │
                                        Repository (SQL via PDO prepared statements)
                                              │
                                            MySQL
```

Why same-origin: in development Angular's proxy forwards `/api` to PHP, in Docker nginx does it. The browser
thinks everything comes from one origin, so the session cookie works with `SameSite=Lax` and no CORS setup is needed.

---

## 2. Backend: OOP structure

| Layer | Classes | Responsibility |
|---|---|---|
| Entry | `public/index.php` | create container, start session, dispatch, turn exceptions into JSON |
| Core | `Router`, `Request`, `Response`, `Validator`, `Session`, `Database`, `Container`, `Env` | small framework pieces |
| Middleware | `MiddlewareInterface` → `AuthMiddleware`, `RoleMiddleware`, `CsrfMiddleware` | cross-cutting checks before a controller runs |
| Controllers | `AuthController`, `TaskController`, `AdminController`, `AiController` | HTTP in/out only |
| Services | `AuthService`, `TaskService`, `Ai\*` | business rules |
| Repositories | `BaseRepository` → `UserRepository`, `TaskRepository`, `AuditLogRepository` | all SQL |
| Models | `User`, `Task` | typed, immutable data objects (`readonly` properties) with `fromRow()` / `toArray()` |

OOP principles you can point at:

* **Encapsulation** – `Session` hides `$_SESSION`, cookie flags and expiry logic behind `login()`, `userId()`, `destroy()`.
* **Inheritance** – every repository extends `BaseRepository` to share the PDO connection.
* **Interfaces + polymorphism** – `MiddlewareInterface` (router calls `handle()` on any middleware);
  `TaskSuggesterInterface` with two implementations, `ClaudeTaskSuggester` and `KeywordTaskSuggester`.
  The controller doesn't know which one it got.
* **Dependency injection** – constructors receive their dependencies; `src/bootstrap.php` wires them in a tiny
  `Container` (lazy singletons). This makes classes testable with fakes.
* **Single responsibility** – controllers never write SQL, repositories never check roles.
* **Decorator-like fallback** – `ClaudeTaskSuggester` wraps a fallback suggester and delegates to it on failure.
* **Custom exceptions** – `HttpException` carries the status code; `ValidationException` (422) carries field errors.
  One `try/catch` in `index.php` converts them to JSON, so controllers just `throw`.

### Request lifecycle example: `PATCH /api/tasks/7/status`

1. `index.php` starts the session (`Session::start`) – checks idle/absolute timeout, ensures CSRF token.
2. `Router` matches `/api/tasks/{id}/status` (regex `(?P<id>\d+)`), sets `id = 7`.
3. `AuthMiddleware` loads the user from `$_SESSION['user_id']` → **401** if missing.
4. `CsrfMiddleware` compares header `X-XSRF-TOKEN` with the session token → **403** if wrong.
5. `TaskController::updateStatus` validates `status` (`required|in:todo,in-progress,done`) → **422** if invalid.
6. `TaskService::updateStatus` → `find()` returns **404** if no task, **403** if not owner and not admin.
7. `TaskRepository::updateStatus` runs a prepared `UPDATE`; admin changes on someone else's task are written to `audit_logs`.
8. Controller returns `Response::json([...], 200)`.

---

## 3. Authentication & authorization (most likely interview topic)

### Why sessions and not JWT

* The browser app and API are same-origin, so a cookie is the simplest secure transport.
* The session ID cookie is **HttpOnly** – JavaScript (and so XSS) cannot read it. A JWT in localStorage can be stolen by XSS.
* Logout is real: `session_destroy()` invalidates it on the server immediately. A JWT stays valid until it expires unless you add a blacklist.
* Trade-off: sessions are server state. For multiple PHP servers you'd move sessions to Redis or the DB (`session_set_save_handler`).

### Login flow

1. App start: Angular calls `GET /api/auth/me`. 401 → not logged in; it then calls `/api/auth/csrf` to get the `XSRF-TOKEN` cookie.
2. `POST /api/auth/login` with header `X-XSRF-TOKEN` (Angular adds it automatically from the cookie).
3. `AuthService::login` → `password_verify()`. Unknown email still runs `password_verify` against a dummy hash (timing-safe; no user enumeration). Same error message for both cases.
4. `Session::login()` → `session_regenerate_id(true)` (**prevents session fixation**), stores `user_id`, `created_at`, rotates the CSRF token.
5. Response contains the user (id, name, email, role). Angular stores it in a signal (`AuthService.user`).

### Expiry

* **Idle timeout** (`SESSION_IDLE_TIMEOUT`, 30 min): `last_activity` updated each request; too old → session destroyed.
* **Absolute timeout** (`SESSION_ABSOLUTE_TIMEOUT`, 8 h): forces re-login even for active users.
* Angular `authInterceptor`: any 401 while logged in → toast "session expired", clear user, redirect to `/login`.

### CSRF

Cookies are sent automatically by the browser, so a malicious site could submit a form to our API.
Defence = **synchronizer token, sent via double-submit cookie**: the token lives in the session; a non-HttpOnly
`XSRF-TOKEN` cookie lets our own JavaScript read it and send it in a header. Another origin can't read our
cookies, so it can't set the header. `SameSite=Lax` is a second layer. Comparison uses `hash_equals` (constant time).

### Roles (RBAC)

* Schema: `roles` table + `users.role_id` FK (new roles without `ALTER TABLE`).
* `RoleMiddleware:admin` protects `/api/admin/*` → **403** for normal users.
* Ownership rule in **one place**: `TaskService::find()` – admins pass, owners pass, others get 403.
  `list()` forces `userId = current user` for non-admins, so a user can't list others' tasks even by sending `?userId=`.
* Frontend: `adminGuard` on `/admin`, admin nav link and owner column only rendered when `auth.isAdmin()`.
  This is **UX only**; security is always enforced by the API.

Why 403 and not 404 for someone else's task: the brief asks for 403. (Some APIs return 404 to hide that the id exists; that's a valid alternative to mention.)

---

## 4. Validation

* Server (`Core/Validator`): rule strings like `required|string|min:3|max:150`, `in:…`, `date` (strict `Y-m-d` round-trip), `email`, `password` (letter + digit). Returns only whitelisted fields → no mass assignment. 422 with per-field messages.
* Client: reactive forms with the same rules so users get instant feedback; the server is still the source of truth and its 422 messages are displayed.
* DB: `NOT NULL`, `ENUM`, `UNIQUE(email)`, FKs – last line of defence.

---

## 5. Database design

* `roles (id, name UNIQUE)` → `users (role_id FK, email UNIQUE, password_hash, is_active, last_login_at)` → `tasks (user_id FK ON DELETE CASCADE)`; `audit_logs (actor_id FK)`.
* `status`/`priority` as `ENUM`: 1 byte, self-documenting, DB rejects bad values. Trade-off: adding a value needs `ALTER TABLE` (fine for a fixed workflow).
* `utf8mb4` for full Unicode; `VARCHAR(190)` email fits the old 767-byte index limit.
* Timestamps `created_at` / `updated_at ON UPDATE CURRENT_TIMESTAMP` – automatic.
* Indexes and EXPLAIN proof: see `database/EXPLAIN.md`. Key points to say:
  * Composite `(user_id, status, created_at)` = equality columns first, then sort column → no filesort, `LIMIT` stops early, also serves the FK.
  * **Deferred join** for pagination: inner query reads only ids from a covering index, outer query joins 10 rows. Admin list went from ~33,000 rows read + temp table to 30 index entries.
  * Counts per user in **one** `GROUP BY` with `SUM(status = 'x')` instead of N+1 queries; index-only on the tasks side.
  * No `due_date` index because nothing filters by it yet – every index costs on writes.

---

## 6. Frontend (Angular)

* **Standalone components** (no NgModules), lazy-loaded via `loadComponent` in `app.routes.ts`.
* **Signals** for state (`signal`, `computed`) – works with Angular's zoneless change detection.
* `provideAppInitializer` restores the session before the first route renders, so guards know the user.
* `provideHttpClient(withXsrfConfiguration(...), withInterceptors([authInterceptor]))`.
* Feature folders: `auth`, `tasks`, `admin`; shared UI in `shared`; API access only through services in `core/services`.
* `TaskListComponent`: filters (chips), debounced search (`Subject` + `debounceTime` + `takeUntilDestroyed`), pagination, optimistic status change (update UI first, roll back if the API fails), skeleton loading, error + retry, empty state.
* `TaskFormComponent`: one component for create and edit (`input<Task | null>`), emits `saved` / `closed` outputs.

---

## 7. AI feature

* Endpoint `POST /api/ai/suggest` → `TaskSuggesterInterface`.
* `ClaudeTaskSuggester` uses the official Anthropic PHP SDK, model `claude-opus-5-5`, **structured outputs** (JSON schema with enums), low effort (simple classification), server-side refusal fallback.
* Prompt-injection hygiene: task text is wrapped in tags and the system prompt says to treat it as data.
* Output is validated again in PHP; any failure → `KeywordTaskSuggester` (offline rules). Result has `source` so the UI is honest about where it came from.
* The suggestion only **pre-fills** the form – the user decides.
* API key only from environment (`ANTHROPIC_API_KEY`), never in code or images.

---

## 8. Docker

* `backend/Dockerfile`: multi-stage – `composer` image installs vendor, `php:8.3-apache` runs it with `pdo_mysql`, `mod_rewrite`, document root `public/`.
* `frontend/Dockerfile`: multi-stage – Node builds Angular, `nginx` serves static files and proxies `/api/` to `backend`.
* `docker-compose.yml`: `db` (MySQL 8.4, auto-imports schema + seed, healthcheck), `backend` waits for healthy DB, `frontend`, `phpmyadmin`. All config from `.env`.

---

## 9. Likely questions — short answers

* **How do you stop a user editing another user's task?** `TaskService::find()` checks `isAdmin() || isOwnedBy()` before every read/update/delete → 403.
* **Where is the password stored?** Only the bcrypt hash from `password_hash()`; `PASSWORD_DEFAULT` lets PHP upgrade the algorithm, and we rehash on login if needed.
* **What happens if the session cookie is stolen?** HttpOnly blocks JS theft; `Secure` (on HTTPS) blocks sniffing; idle/absolute timeout limits the window; regeneration on login stops fixation. Further: bind session to user agent, or store sessions server-side in Redis with revocation.
* **SQL injection?** Every query uses PDO prepared statements with real server-side prepares (`ATTR_EMULATE_PREPARES = false`). `LIKE` input is escaped for `%` and `_`.
* **Why not a framework like Laravel?** To show the underlying concepts (routing, middleware, DI). In production I'd use Laravel/Symfony for the same patterns with less code.
* **How would you scale the list endpoint?** Keyset pagination for deep pages, FULLTEXT index for search, cache the summary counts, read replicas.
* **Why PUT and PATCH?** PUT replaces the editable fields (edit form), PATCH changes only the status (inline dropdown).
* **Why 422 not 400 for validation?** 400 = malformed request (bad JSON); 422 = well-formed but semantically invalid data.
* **What would you test first?** `TaskService` authorization rules and `Validator` (PHPUnit), then the guards and task form in Angular.
