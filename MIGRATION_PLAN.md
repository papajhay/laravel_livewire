# Laravel Livewire Migration Implementation Plan

Source: `/var/www/laravel_livewire`  
Targets: `/var/www/laravel/laravel-go` and `/var/www/laravel/laravel-rust`

This is a planning-only document. It does not modify either target or the source application, generate application code, install dependencies, execute migrations, or create commits.

## 1. Overall migration strategy

Build two independent implementations from one shared behavioral contract. Go and Rust must use their own models, query APIs, validation types, route registration, frontend conventions, and tests; only the business requirements and observable results are shared.

The source scope is a public Todo application:

1. Public welcome page at `GET /`.
2. Public Todo page at `GET /todo`.
3. Todo listing, newest-first ordering, five-row pagination, title search, aggregate counts, creation, completion toggling, inline title editing, cancellation, deletion, and reset.

Livewire state/events must be replaced with ordinary resource-oriented HTTP handlers plus the existing Inertia React TypeScript frontend. Do not introduce Blade, Livewire, Eloquent, PHP attributes, or PHP validation syntax into either target.

### Shared contract to lock

- Canonical database fields: `id`, `title`, `done`, `created_at`, `updated_at`.
- No source `description` column and no `completed` column.
- New title: required, minimum 5, trimmed before persistence; source does not enforce a create maximum.
- Edited title: required/string/minimum 5/maximum 150, trimmed before persistence.
- New rows use `done=false`; completion toggles the current value.
- Search is a title substring equivalent to `LIKE '%search%'`.
- Results are newest first and paginated at 5 per page.
- Current routes and Todo operations are public; no ownership or authorization filter may be invented.
- Missing-record behavior must be explicitly decided because the source silently ignores some missing IDs while target conventions may return 404.

### Non-goals

No new authentication flow, Todo ownership, file uploads, mail, notifications, external APIs, application jobs, application events/listeners, or scheduled work. Standard support tables may remain only where a target deployment needs them. `todos_data.sql` must not be imported without separate review.

## 2. Architecture decisions

### Backend

Use resource handlers rather than emulating Livewire's request protocol. Recommended logical endpoints, subject to exact target router conventions:

| Method | Path | Purpose |
|---|---|---|
| GET | `/` | Welcome page |
| GET | `/todo` | Todo index, rows, counts, search, pagination |
| POST | `/todos` | Create |
| PATCH | `/todos/{todo}` | Update title |
| PATCH | `/todos/{todo}/completion` | Toggle completion |
| DELETE | `/todos/{todo}` | Delete |

The completion action may be folded into a conventional update endpoint if that is native to a target. Observable behavior must remain equivalent.

### Frontend

Use the existing Inertia + React + TypeScript + Tailwind stack in each target. The Todo page owns search/URL state, page, row edit state, draft titles, validation messages, pending/error states, server props, and post-mutation revalidation. Full redirects, Inertia partial reloads, or another documented target-native flow are acceptable; a fake server event bus is not.

Use `search` as the canonical query parameter and reset page to 1 when it changes. Preserve URL behavior from Livewire's `#[Url]`. Session persistence from `#[Session]` is unresolved and should be retained only if explicitly required.

Validation errors must be returned in the target's normal form and displayed beside create/edit title fields. Decide one missing-record policy before mutation work: target-native 404, or compatibility no-op/idempotence. Apply the same policy to both targets and tests.

The source visually uses Bootstrap 5.3.3 from jsDelivr, while targets use Tailwind. Prefer target-native styling unless pixel parity is explicitly required; do not add Bootstrap as an unapproved dependency.

## 3. Unresolved decisions before implementation

1. Confirm `done` is canonical and remove/ignore scaffold-only `description` and `completed`.
2. Confirm whether create remains minimum 5 with no maximum, or receives edit's maximum 150.
3. Decide missing-ID responses for toggle, update, and delete.
4. Decide whether Livewire session persistence of search is user-visible and required.
5. Decide whether Bootstrap visual parity is required or Tailwind parity is sufficient.
6. Review `todos_data.sql`: seed data, migration input, or obsolete fixture is unknown.
7. Confirm each target's deployment database driver. Go currently registers PostgreSQL; Rust currently enables PostgreSQL plus Redis/SQS features.
8. Confirm that public unauthenticated Todo behavior is intentional.

These are questions, not invented requirements.

## 4. Feature implementation matrix

### Welcome page

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `routes/web.php` closure and `welcome.blade.php`; public landing page linking to `/todo` | Add route in `routes/web.go`, handler in existing handler organization, and Inertia `Welcome` page; use current bootstrap wiring | Add route in `src/routes/web.rs`, handler module under `src/http/handlers`, and existing Inertia page convention | `GET /` is 200 for a guest, contains welcome content and Todo link. Depends only on existing frontend/route shell. |

### Todo index/list

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `TodoList`, `todo-list.blade.php`, child components; display rows, counts, search, pagination and controls | Add resource index handler, typed query input, five-row newest-first pagination, title filter, three counts, `/todo` route, Inertia props and React page | Add index handler/module, typed query input, typed filter/order/pagination, counts, `/todo` route, Inertia props and React page | Guest sees page; empty state works; six records create two pages; rows/counts are correct. Depends on source-compatible model/schema. |

### Search/reset

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `TodoSearchForm`, `updatedSearch`, `handleSearchUpdated`, `resetFilters` | Define documented query struct; normalize empty search; reset page; update URL and request; clear query on Reset | Define documented `#[laravel::query]` input; same behavior with Rust query APIs | Matching substrings appear, nonmatches disappear, empty search restores all, page resets to 1, URL survives reload. Session behavior depends on decision. Depends on index. |

### Statistics

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `TodoStats`: total, `done=false`, `done=true` counts | Use documented count/aggregate queries and expose stable props; revalidate after mutation | Use typed count/aggregate queries and expose stable props; revalidate after mutation | Empty database gives zero; counts exactly match rows after every mutation. Depends on `todos.done`. |

### Create

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `TodoForm::addTodo`; required/min 5, trim, create incomplete row | Dedicated store input; target validation; trim; create `Todo` with `Done=false`; return errors/success; React form and revalidation | Dedicated `#[laravel::input(fills = Todo)]` input with required authorization marker; validate/trim; create `done=false`; React form and revalidation | Short/blank input creates no row and shows field error. Valid input creates one trimmed incomplete row, clears form, appears in list, changes counts. Depends on model/index/validation. |

### Toggle

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `TodoItem::toggleTodo`; checkbox flips `done` | Completion/update handler; route lookup; flip `Done`; save with request context; pending/error UI | Completion/update handler; typed lookup; flip `done`; documented async update API; pending/error UI | False↔true, title unchanged, counts update; stale ID follows agreed policy. Depends on model and revalidation. |

### Inline edit/save/cancel

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `startEdit`, `saveEdit`, `cancelEdit`, `editingTitle`; min 5/max 150 | Separate update input from model; validate/trim/update; return field errors; row-local React edit state, Enter/save/cancel | Separate typed fill/input; documented validation/authorization; update; row-local React state and controls | Start preloads title; invalid draft is unsaved with error; save trims; Enter saves; Cancel leaves DB unchanged. Depends on update endpoint and missing-ID decision. |

### Delete

| Source/purpose | Go tasks | Rust tasks | Acceptance/dependencies |
|---|---|---|---|
| `TodoItem::removeTodo`; delete by ID | Destroy handler; documented delete API; agreed missing behavior; revalidation | Destroy handler; documented delete API; agreed missing behavior; revalidation | Existing row disappears, counts/empty state update, unrelated rows unchanged. Depends on model and route. |

### Livewire event replacement

| Source events | Go | Rust | Acceptance |
|---|---|---|---|
| `search-updated`, `reset-all-filters`, `todo-created`, `todo-updated`, `todo-deleted` coordinate child refreshes | Use response-driven Inertia reload/state update; no local server event subsystem | Same using Rust request/Inertia conventions; no Livewire-like event subsystem | After successful mutation, list, counts, empty state and pagination reflect persisted data without manual browser reload. |

### Auth/uploads/integrations/background work

The source has standard User/session/cache/queue infrastructure but no feature use. Go and Rust should preserve public routes, retain only required runtime infrastructure, and verify that no upload, external integration, application job, notification, policy, or ownership implementation is needed. Acceptance: guests can use `/` and `/todo`, and no unsupported behavior is introduced.

## 5. Database migration sequence

This sequence is for implementation only; no migration is executed by this plan.

### D0 — contract lock

Confirm `todos(id, title, done, created_at, updated_at)`, driver, integer/timestamp mappings, support-table needs, and `todos_data.sql` status. Resolve target `description`/`completed` before changing models or migrations.

### D1 — support schema review

Retain/adapt users, sessions, cache, and jobs only if target configuration requires them. Do not add password reset, ownership, or queue domain behavior. Verify registration:

- Go: migration function plus `database/migrations/migrations.go` `All`.
- Rust: existing `src/app.rs` migration macro/discovery setup.

### D2 — Todo schema

Create source-compatible tables independently: auto-increment primary ID, non-null title, non-null `done` default false, and timestamps. Do not add description, completed, user ID, soft delete, unique title, or extra index without an approved requirement.

### D3 — model/schema verification

Verify one-to-one field mapping, native default handling (`db:",default"` in Go only when required; Rust `#[default]` only after exact crate-doc verification), and round-trip persistence/schema tests.

## 6. Go implementation roadmap

Current target facts: `go.laravel.com v0.3.0`, PostgreSQL driver registered in `bootstrap/app.go`, routes in `routes/`, handlers in resource packages, plain models in `models/`, Inertia React frontend, typed request/query conventions, and `go test ./...`/`go vet ./...`/frontend checks.

### Go-G0 — foundation audit

- Locate/read exact installed Go docs.
- Confirm driver, auth middleware, Inertia middleware, resources embedding, route registration, and Welcome page.
- Record any required config decision; do not add auth restrictions.

Done when API and driver assumptions are documented and backed by current docs.

### Go-G1 — schema/model

- Align migration/model to `done`, remove scaffold-only fields if approved, and register normally.
- Add model/database tests for default false, timestamps, and round trips.

Prerequisite: D0. Verify with `go test ./...` and `go vet ./...`. Done when persisted columns match source.

### Go-G2 — read path

- Add Todo index handler and `/todo` route.
- Add typed search/page input, bound title filtering, newest-first order, five-row pagination and counts.
- Add Inertia props/page and preserve `/`.

Prerequisite: G1. Test empty state, order, search, page size/reset, counts, and guest access. Done when read-only Todo works.

### Go-G3 — mutations

- Add store/update/completion/destroy handlers and dedicated inputs.
- Apply trim/validation/context rules and missing-ID policy.
- Test create, toggle, update, delete, invalid input, stale IDs independent of React.

Prerequisite: G2 and missing-ID decision. Done when all server mutations pass.

### Go-G4 — frontend

- Add typed Todo React page/forms under `resources/js/pages/`.
- Implement URL search, pagination, row edit state, Enter/save/cancel, reset, pending/errors, and revalidation.
- Typecheck, lint/check, and build.

Prerequisite: G2/G3. Done when guest completes the workflow without manual refresh.

### Go-G5 — hardening

Run backend tests/vet, frontend typecheck/check/build, and the common equivalence matrix, including empty, boundary, whitespace, search, pagination, stale-ID, and repeated-mutation cases. Document only intentional target-native differences.

## 7. Rust implementation roadmap

Current target facts: `laravel-rust` crate `0.3`, PostgreSQL/Redis/SQS features, registration in `src/app.rs`, routes in `src/routes/`, handlers in `src/http/handlers/`, models in `src/models/`, Inertia React frontend, and `cargo check/test/clippy/fmt` plus frontend checks.

### Rust-R0 — foundation audit

- Re-run `node .agents/skills/writing-laravel-rust-apps/scripts/docs-path.mjs` where `rustc`/`cargo` are available.
- Verify exact crate docs for model macros, typed queries, pagination, validation, errors, and Inertia forms.
- Confirm PostgreSQL, auth/middleware, route/module registration, and Welcome behavior.

Done when all Rust API choices are documentation-backed, not inferred from PHP or Go.

### Rust-R1 — schema/model

- Align migration/model/export to `done`, remove scaffold-only fields if approved.
- Use `#[model]`, native ID/string/bool/Timestamp types, and `#[default]` only when exact behavior is verified.
- Add database/model round-trip tests.

Prerequisite: D0 and Rust docs. Verify with `cargo check` and `cargo test`. Done when persisted columns match source.

### Rust-R2 — read path

- Add Todo index handler/module and `/todo` route.
- Add typed query input, typed title filter/order, five-row pagination and counts.
- Return typed Inertia props and preserve `/`.

Prerequisite: R1. Test empty state, order, search, page size/reset, counts, and guest access. Done when read-only Todo works.

### Rust-R3 — mutations

- Add store/update/completion/destroy handlers and typed fill/input structs.
- Apply source trim/validation/authorization-marker rules and missing-ID policy.
- Test create, toggle, update, delete, invalid input, stale IDs independently of React.

Prerequisite: R2 and missing-ID decision. Done when all server mutations pass.

### Rust-R4 — frontend

- Add typed Todo React page/forms under `resources/js/pages/`.
- Implement URL search, pagination, row edit state, Enter/save/cancel, reset, pending/errors, and revalidation.
- Typecheck, lint/check, and build.

Prerequisite: R2/R3. Done when guest completes the workflow without manual refresh.

### Rust-R5 — hardening

Run `cargo fmt --check`, `cargo check`, `cargo clippy --all-targets`, `cargo test`, frontend typecheck/check/build, and the common equivalence matrix. Document only intentional target-native differences.

## 8. Functional equivalence strategy

Run the same black-box scenarios against both targets. Internal architecture may differ; observable results may not.

| Scenario | Input | Expected output | Database effect | Auth/error |
|---|---|---|---|---|
| Welcome | GET `/` | 200 page with `/todo` link | None | Guest allowed |
| Empty index | GET `/todo` | 200, empty state, zero counts | None | Guest allowed |
| List | GET `/todo` with records | Newest five plus pagination | None | Guest allowed |
| Search | GET `/todo?search=abc` | Matching titles, page 1 | None | Empty means no filter |
| Invalid create | POST blank/under-5 title | Field error, no row | None | Guest allowed |
| Valid create | POST title length >=5 | Success, cleared form, visible row | Trimmed row, `done=false` | Guest allowed |
| Toggle | PATCH completion existing ID | Flipped row/counts | `done` flips | Policy-defined stale ID |
| Invalid edit | PATCH title under 5/over 150 | Field error, old title retained | None | Policy-defined stale ID |
| Valid edit | PATCH valid title | Trimmed title visible | Title changes only | Guest allowed |
| Cancel | Client cancel | Original title visible | None | No request required |
| Delete | DELETE existing ID | Row disappears/counts update | Row removed | Policy-defined stale ID |
| Reset | Clear search | Unfiltered page 1 | None | URL cleared |

Equivalence requires identical column names/values, filtering/order/page size/counts, validation boundaries, public access, and post-mutation refresh. Bootstrap-versus-Tailwind visual differences are acceptable only if visual parity is not separately mandated.

## 9. Testing strategy

### Layers

1. Schema/model tests: fields, `done=false`, timestamps, create/update/delete round trips.
2. Handler tests: routes, query filtering, pagination, counts, validation, mutation effects, stale records.
3. Frontend type/build checks.
4. Feature/integration tests using each framework's real test database/request helpers.
5. Separate Go/Rust implementations of one shared scenario matrix.
6. Manual parity review of labels, empty/errors, pagination, URL state, and pending states.

### Required fixtures

Zero rows; incomplete and completed rows; six+ distinct timestamp/title rows; matching/nonmatching search; title lengths 0, 4, 5, 150, 151; whitespace; stale ID; repeated toggle/delete.

### Implementation-phase commands

Go: `go test ./...`, `go vet ./...`, `npm run types:check`, `npm run check`, `npm run build`.

Rust: `cargo fmt --check`, `cargo check`, `cargo clippy --all-targets`, `cargo test`, `npm run types:check`, `npm run check`, `npm run build`.

These commands are not run by this planning-only task.

## 10. Milestones and acceptance criteria

### M0 — contract/environment lock

Go/Rust: verify exact docs, driver, registrations, frontend contract. Shared: decide schema names, validation asymmetry, missing IDs, session search, styling, fixture status, auth intent. No application tests required. Done when blockers are resolved or explicitly approved defaults are recorded.

### M1 — source-compatible schema/model

Go: migration/model/registration/model tests. Rust: migration/model/export/registration/model tests. Prerequisite M0. Done when both persist the same Todo columns and values.

### M2 — read-only vertical slice

Go/Rust: public `/todo`, index handler, newest-first five-row pagination, search, counts, Inertia page, read tests. Prerequisite M1. Done when both render equivalent read-only pages.

### M3 — create and refresh

Go/Rust: store input/handler, React form, errors, trimming, `done=false`, list/count revalidation. Tests for invalid/valid create. Prerequisite M2. Done when a guest can create equivalent rows.

### M4 — update and completion

Go/Rust: title update, completion handler, row UI state. Tests for boundaries, trim, Enter, cancel, toggle, stale IDs. Prerequisite M3 and missing-ID decision. Done when behavior/errors match.

### M5 — delete and filter reset

Go/Rust: destroy handler, reset/search URL behavior, revalidation. Tests for delete, empty state, counts, reset, pagination, stale IDs. Prerequisite M4. Done when full workflow works without manual reload.

### M6 — hardening/parity

Go/Rust: full backend/frontend checks; shared fixture scenarios; accessibility/error/pending review; document intentional differences. Done when both pass the mandatory equivalence matrix.

## 11. Risks, dependencies, and mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| `done` versus `completed` and extra `description` | High: wrong schema/data contract | Lock source schema in M0; explicit column regression tests. |
| Livewire event/state replacement | High: stale UI | Use response/revalidation contract; test after each mutation. |
| Rust docs/toolchain availability | High: guessed APIs | Re-run docs discovery before R1; compile early. |
| Create/edit validation asymmetry | Medium | Preserve source by default; decide before inputs. |
| Missing IDs differ by framework | Medium | One policy, applied and tested in both. |
| Database-specific LIKE/timestamps/pagination | Medium | Confirm drivers; use native bound queries and integration tests. |
| No source feature tests | High | Create shared acceptance matrix before M2. |
| URL/session search ambiguity | Medium | URL required; session behavior explicitly decided. |
| Bootstrap versus Tailwind | Medium | Decide functional versus pixel parity; avoid unapproved dependency. |
| `todos_data.sql` unknown | Medium | Review separately; never auto-import. |
| Unused auth/queue/storage scaffolding | Low/medium | Retain only what runtime needs; do not expand scope. |

## 12. First recommended development task

Start with **M0 — Contract and environment lock**:

1. Confirm `done` is canonical and remove the target scaffold mismatch from the implementation backlog.
2. Decide missing-record responses and whether search session persistence is required.
3. Re-run exact Go and Rust documentation discovery where the toolchains are available.
4. Record the shared acceptance fixtures/scenarios.

The first independently testable development milestone after those decisions is **M1 plus the read-only part of M2**: source-compatible Todo schema/model, public `/todo`, newest-first five-row pagination, title search, aggregate counts, and read-path tests in each target.

## 13. Evidence reviewed

Source: complete `MIGRATION_ANALYSIS.md` and the source routes, Livewire components/views, models, migrations, configuration, manifests, and tests it inventories.

Go: `AGENTS.md`, `go.mod`, `bootstrap/app.go`, route/handler/model/migration/schema/resource files, package manifest, and existing `.agents/skills/` plus installed framework documentation.

Rust: `AGENTS.md`, `Cargo.toml`, `src/app.rs`, route/handler/model/migration/config files, package manifest, and existing `.agents/skills/`. Exact crate docs must be re-checked with available `rustc`/`cargo` before implementation because those tools were unavailable during analysis.

Unknowns are retained as questions rather than guessed requirements.
