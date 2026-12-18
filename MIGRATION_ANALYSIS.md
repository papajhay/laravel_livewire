# Migration Analysis: Laravel + Livewire Todo Application

Analysis date: 2026-12-16

Source: `/var/www/laravel_livewire`

Targets: `/var/www/laravel/laravel-go` and `/var/www/laravel/laravel-rust`

This document is read-only analysis. No source or target application code, migrations, schemas, dependencies, or business logic were changed, and no database connection or migration was executed.

## 1. Executive summary

The source is a Laravel 12.55.1 application with Livewire 3.7.11 and a single application feature: a browser-based Todo list. It has a public welcome page and a Livewire Todo page supporting listing, pagination, title search, creation, completion toggling, inline title editing, deletion, and aggregate counts.

The application is intentionally small. Its domain schema contains one application entity, `todos`, and no foreign-key relationships to `users` or other application tables. Laravel's standard users, sessions, cache, and queue tables are present in the skeleton, but the Todo feature currently has no authentication requirement and does not associate todos with users.

The main migration challenge is architectural rather than domain complexity: Livewire combines server-side component state, browser events, validation, URL/session state, and partial DOM updates. Both target projects should reproduce the behavior with ordinary resource-oriented HTTP handlers, typed request/query inputs, server-rendered templates or Inertia-compatible frontend behavior, and explicit client-side state updates. Livewire, Blade, Eloquent, PHP attributes, and PHP validation syntax must not be carried over as assumed APIs.

## 2. Source technology stack

### Verified versions and packages

- PHP requirement: `^8.2` (`composer.json`); the exact installed PHP runtime version was not required to identify the application contract.
- Laravel Framework: `v12.55.1` (`composer.lock` and `php artisan --version`).
- Livewire: `v3.7.11` (`composer.lock`).
- Laravel Tinker: `v2.11.1`.
- Frontend build: Vite `^7.0.7`, `laravel-vite-plugin` `^2.0.0`, Tailwind CSS `^4.0.0`, `@tailwindcss/vite` `^4.0.0`, Axios `^1.11.0`, and Concurrently `^9.0.1`.
- UI styling actually used by the Todo layout: Bootstrap 5.3.3 loaded from jsDelivr CDN. The Vite/Tailwind starter assets remain present, but the inspected Todo layout does not use the compiled CSS/JS entrypoints.
- Development/test packages include PHPUnit `^11.5.50`, Faker, Laravel Sail, Laravel Pint, Laravel Pail, Mockery, and Collision.

### Application structure

- `app/Livewire/`: five Livewire components and their Blade views.
- `app/Models/`: `Todo` and the Laravel starter `User` model.
- `app/Http/Controllers/Controller.php`: empty abstract base controller; no feature controllers.
- `app/Providers/AppServiceProvider.php`: empty registration and boot methods.
- `resources/views/`: welcome page, layout component, and five Livewire views.
- `database/migrations/`: standard Laravel users/cache/jobs migrations plus the Todo migration.
- `database/factories/` and `database/seeders/`: only the starter User factory and a seed user.
- `routes/web.php`: two web routes.
- `routes/console.php`: the default `inspire` Artisan command.
- `tests/`: only starter example tests; no Todo feature tests.

### Configuration and secrets

Configuration is environment-driven. The checked-in `.env.example` exposes keys for application URL/name/debugging, database, session, queue, cache, filesystem, mail, Redis, AWS, and Vite. Secret values were not included in this analysis.

`config/database.php` supports SQLite, MySQL, MariaDB, PostgreSQL, and SQL Server. The Laravel default is SQLite when `DB_CONNECTION` is absent. The actual runtime database selected by the unredacted local `.env` is not recorded here. No production database was contacted.

The default configuration uses database-backed sessions and queues according to the application config defaults. Mail defaults to the log transport, and the default filesystem disk is local. These are configuration capabilities, not evidence that the Todo feature uses those subsystems.

## 3. Complete functional inventory

### User-facing features

1. **Welcome page** (`GET /`): displays a French-language landing page and links to `/todo`.
2. **Todo management page** (`GET /todo`): displays a paginated Todo list with aggregate counts, search, create, inline edit, completion toggle, delete, and filter reset.

### Todo behaviors

- List todos newest first, five per page.
- Search titles with a case/database-collation-dependent `LIKE '%search%'` filter.
- Reset to page one when search changes or relevant Todo events are received.
- Show total, remaining, and completed counts.
- Add a Todo after validating a minimum title length of five characters; trim the stored title and set `done` to `false`.
- Toggle `done` for an existing Todo.
- Enter inline edit mode and preload the current title.
- Save a trimmed edited title after validating required/string/minimum-five/maximum-150 rules.
- Cancel inline edit without writing.
- Delete a Todo by ID.
- Preserve the search term in the Livewire URL and session state while the component is active.
- Use Livewire browser/server events to refresh related components.

### Explicitly absent or unverified application features

The inspected application contains no custom application controllers, form request classes, authorization policies, gates, custom middleware, events, listeners, jobs, notifications, mailables, file uploads, external API clients, scheduled tasks, or Todo relationships. No additional feature was found outside the files inspected. Whether an operational deployment adds infrastructure outside the repository is unknown.

## 4. Route inventory

| Method | URI | Handler | Middleware/auth | Behavior |
|---|---|---|---|---|
| GET | `/` | Closure in `routes/web.php` | Default web stack; no explicit auth middleware | Renders `welcome` using the app layout. |
| GET | `/todo` | `App\Livewire\TodoList` | Default web stack; no explicit auth middleware | Mounts the Livewire Todo page with layout `components.layouts.app` and title `Ma Todo List`. |

The application also registers Laravel's default health route `/up` through `bootstrap/app.php`; it is framework infrastructure rather than an application feature. The console route registers the default `inspire` command.

Livewire actions are not separate source route declarations. They are invoked through Livewire's component request protocol from the page, so the migration must expose ordinary HTTP endpoints or a deliberately chosen frontend interaction protocol in each target.

## 5. Livewire component inventory

### `TodoList`

- File: `app/Livewire/TodoList.php`.
- View: `resources/views/livewire/todo-list.blade.php`.
- Page metadata: layout `components.layouts.app`; title `Ma Todo List`.
- State: `search` string, pagination state supplied by `WithPagination`.
- Computed data: `todos()` filters by title when search is non-empty, orders latest, and paginates five rows.
- Methods/events:
  - `updatedSearch()`: resets the page.
  - `handleSearchUpdated($search)`: listens for `search-updated`, updates search, and resets the page.
  - `resetFilters()`: dispatches `reset-all-filters` and resets the page.
  - `refreshList()`: listens for `todo-created`, `todo-deleted`, and `todo-updated`; resets the page so computed data is recalculated.
- Child components: `TodoStats`, `TodoSearchForm`, repeated `TodoItem`, and `TodoForm`.
- User interactions: pagination, search propagation, reset, and list refresh.

### `TodoSearchForm`

- File: `app/Livewire/TodoSearchForm.php`.
- View: `resources/views/livewire/todo-search-form.blade.php`.
- State: `search`, synchronized to the URL with `#[Url]` and to Livewire session state with `#[Session]`.
- Methods/events:
  - `updatedSearch()`: dispatches `search-updated` with the current search value.
  - `resetFilters()`: clears search and dispatches `search-updated` with an empty value.
- The imported `#[On]` attribute is not used in this component. The view has a live-bound search field and Reset button.

### `TodoForm`

- File: `app/Livewire/TodoForm.php`.
- View: `resources/views/livewire/todo-form.blade.php`.
- State: `newTodo`, initially empty.
- Validation: `required|min:5` on `newTodo`; `validateOnly` validates only this field.
- `addTodo()`: validates, trims the title, creates `{title, done: false}`, clears the input, and dispatches `todo-created`.
- `resetSearch()`: listens for `todo-created` but is currently a no-op despite its name; it does not reset search.
- User interactions: live debounced input, Enter-to-submit, Add button, and inline error output. Add is visually disabled when trimmed input is empty, but server-side validation remains authoritative.

### `TodoItem`

- File: `app/Livewire/TodoItem.php`.
- View: `resources/views/livewire/todo-item.blade.php`.
- Input/state: `todoId`; locked nullable `editingId`; `editingTitle`.
- Validation: `required|string|min:5|max:150` on `editingTitle`.
- `mount($todoId)`: stores the row ID passed by the parent.
- `toggleTodo()`: finds the Todo, flips `done`, saves, and dispatches `todo-updated`; missing rows are silently ignored.
- `removeTodo()`: calls `Todo::destroy($todoId)` and dispatches `todo-deleted`; missing rows are not reported.
- `startEdit()`: loads the Todo and copies its ID/title into edit state when found.
- `saveEdit()`: validates, reloads the Todo, trims and saves the title when found, cancels edit state, then dispatches `todo-updated`.
- `cancelEdit()`: clears edit state.
- `render()`: reloads the Todo and passes it to the view. The view assumes `$todo` is present; behavior after deletion or a stale ID is not explicitly handled and should be tested during migration.
- User interactions: checkbox toggle, edit/save/cancel, delete, Enter-to-save, and inline validation errors.

### `TodoStats`

- File: `app/Livewire/TodoStats.php`.
- View: `resources/views/livewire/todo-stats.blade.php`.
- Computed values: `totalTodos`, `remaining` (`done = false`), and `completedCount` (`done = true`).
- No actions, events, validation, or external interactions.
- It is expected to refresh when its parent Livewire tree re-renders, but the exact refresh timing should be covered by target integration tests.

### Livewire event graph

| Event | Dispatched by | Listened to by | Effect |
|---|---|---|---|
| `search-updated` | `TodoSearchForm` | `TodoList` | Copies search to list and resets pagination. |
| `reset-all-filters` | `TodoList` | No listener found in source | Intended filter-reset broadcast; currently has no observed consumer. |
| `todo-created` | `TodoForm` | `TodoList`, `TodoForm` | List resets page; form handler is a no-op. |
| `todo-updated` | `TodoItem` | `TodoList` | List resets page/recomputes data. |
| `todo-deleted` | `TodoItem` | `TodoList` | List resets page/recomputes data. |

## 6. Views, layout, and frontend behavior

- `components.layouts.app`: French HTML document, Bootstrap 5.3.3 CSS/JS from jsDelivr, Livewire styles/scripts, and support for both component slots and Blade sections.
- `welcome.blade.php`: centered landing page with a link to `/todo`.
- Todo views use Bootstrap classes and Livewire directives (`wire:model.live`, debounce modifiers, `wire:click`, `wire:keydown.enter`).
- `resources/css/app.css` and `resources/js/app.js` are Vite/Tailwind starter assets. The inspected layout uses CDN Bootstrap directly and does not include `@vite`, so the Todo screen's visible styling is CDN-dependent.
- `resources/js/bootstrap.js` configures Axios's `X-Requested-With` header. No application JavaScript behavior was found beyond this bootstrap.
- The target projects have frontend conventions based on Inertia and React starter assets, not Blade or Livewire. The interaction model should therefore be represented by server-rendered/Inertia page data plus explicit client-side form, search, pagination, and optimistic/non-optimistic update behavior.

## 7. Database schema and relationships

No database was connected. This section is derived only from migrations, models, configuration, and the checked-in SQL fixture file.

### Application table: `todos`

Migration: `database/migrations/2026_03_26_094730_create_todos_table.php`.

| Column | Laravel definition | Nullability/default | Key/index |
|---|---|---|---|
| `id` | `$table->id()` | Not nullable; auto-incrementing unsigned big integer | Primary key |
| `title` | `$table->string('title')` | Not nullable; default string length | None declared |
| `done` | `$table->boolean('done')->default(false)` | Not nullable; default `false` | None declared |
| `created_at` | `$table->timestamps()` | Not nullable in the normal Laravel timestamp definition | None declared |
| `updated_at` | `$table->timestamps()` | Not nullable in the normal Laravel timestamp definition | None declared |

Important schema facts:

- There is no `description` column in the source Todo migration.
- There is no user/owner foreign key, soft-delete column, unique title constraint, search index, or custom database check constraint.
- The database default for `done` is the only Todo field default declared in the migration.
- `Todo::$fillable` permits only `title` and `done` for mass assignment.
- `Todo` has no declared Eloquent relationships, casts, accessors, scopes, or events.

### Framework/support tables

The standard migrations also define:

- `users`: `id`, `name`, unique `email`, nullable `email_verified_at`, `password`, nullable `remember_token`, timestamps.
- `password_reset_tokens`: primary `email`, `token`, nullable `created_at`.
- `sessions`: primary string `id`, nullable indexed `user_id`, nullable `ip_address` (length 45), nullable `user_agent`, `payload`, indexed integer `last_activity`. The migration does not declare a foreign key to `users`.
- `cache`: primary string `key`, `value`, indexed `expiration`.
- `cache_locks`: primary `key`, `owner`, indexed `expiration`.
- `jobs`: auto-incrementing `id`, indexed `queue`, `payload`, `attempts`, nullable `reserved_at`, `available_at`, `created_at`.
- `job_batches`: primary string `id`, batch counters/timestamps, and nullable `options`.
- `failed_jobs`: auto-incrementing `id`, unique `uuid`, connection/queue/payload/exception, current `failed_at`.

These support tables are relevant only if the target deployment retains database-backed sessions, cache, queues, or Laravel-compatible authentication behavior. They are not Todo domain entities.

### Data fixture

`todos_data.sql` is present in the source repository and should be inspected before data migration. Its contents were not used as a production connection or executed. The exact row count and fixture semantics should be recorded in a later data-migration plan after separately reviewing that file.

### Relationships

No application relationships were identified. `Todo` is standalone. `User` is the configured authenticatable model, but no Todo ownership relationship exists in the source schema or model.

## 8. Business rules and validations

### Enforced in application code

- New Todo title: required, minimum length 5; value is trimmed before persistence.
- Edited Todo title: required, string, minimum length 5, maximum length 150; value is trimmed before persistence.
- New Todo completion: always initialized to `false` by `TodoForm`; database also defaults it to `false`.
- Toggle: flips the current boolean value.
- Search: title substring match using SQL `LIKE`; empty search means no title predicate.
- Ordering/pagination: newest first, five per page.
- Pagination resets after search changes and Todo create/update/delete events.
- Missing IDs in toggle/edit are silently ignored; delete uses `destroy` and does not report a missing row.

### Not enforced or unknown

- No authorization or ownership rule exists for Todo operations.
- No maximum title rule is applied when creating a Todo, despite the edit rule having `max:150`.
- No database constraint enforces title length, title non-empty, or valid boolean values beyond the column type.
- No concurrency/version check exists for simultaneous edits.
- Search case sensitivity depends on the selected database and collation.
- Whether the application is intended to become authenticated or multi-user is unknown; the current code gives no evidence of that requirement.

## 9. Authentication and authorization

The source includes the standard `User` model, session guard, user factory, seed user, and user/session tables. However:

- No route uses `auth` middleware.
- `/` and `/todo` are publicly accessible according to the route declarations.
- No Todo-to-User relationship or user ID exists.
- No policy, gate, role, permission, or authorization check was found.
- The seed user is `test@example.com` by source code, but this is seed data rather than evidence of a login flow.

Migration requirement: preserve the current public behavior unless the product owner confirms a new authentication boundary. If authentication is later required, add explicit ownership and authorization requirements before implementing either target; do not invent per-user filtering during a mechanical migration.

## 10. File uploads and external integrations

- File uploads: none found in routes, components, views, models, or application code.
- External HTTP/API integrations: none found. Axios is a starter dependency/configuration only.
- Mail/notifications: no application mailables, notifications, or sends found.
- Queues/jobs: standard queue configuration and migrations exist, but no application job or dispatch was found.
- Events/listeners: only Livewire component events described above; no Laravel event/listener classes were found.
- Storage: standard local/public/S3 configuration exists, but no feature uses storage.
- CDN dependency: Bootstrap 5.3.3 CSS/JS is loaded from jsDelivr in the layout. The migration should decide whether to retain CDN loading or bundle an equivalent supported frontend dependency.

## 11. Go migration mapping

The Go target's installed project guidance requires explicit application wiring in `bootstrap/app.go`, plain models in `models/`, resource-oriented handlers, typed request/query input, and Inertia or server-rendered frontend conventions. It does not provide Livewire or Blade equivalents.

| Source behavior | Laravel for Go mapping | Notes/decisions |
|---|---|---|
| `GET /` welcome closure | Web route and handler rendering a welcome page, likely via the target's existing frontend convention | Preserve public access and link to `/todo`. |
| `GET /todo` Livewire page | Web route to a Todo index handler | Return initial todos, counts, search state, and pagination data. Use the target's Inertia middleware/frontend if the application UI is migrated as an SPA-like page. |
| `Todo` Eloquent model | Plain `models.Todo` struct in `models/todo.go` | Source fields are `ID`, `Title`, `Done`, `CreatedAt`, `UpdatedAt`; do not copy the target scaffold's `Description`/`Completed` names without resolving the schema contract. Use `db:",default"` for `Done` only if the target migration preserves the database default; use JSON tags. |
| Computed `todos()` | `model.Query[models.Todo]()` with a typed/validated search input, `WhereLike`-equivalent documented API, newest ordering, and pagination | Verify exact query/pagination APIs in installed Go docs. Bind search values; do not interpolate SQL. |
| `TodoStats` computed counts | One handler query path or dedicated stats query returning total, remaining, completed | Prefer efficient aggregate/count queries; ensure counts and list are consistent enough for the response contract. |
| `TodoForm.addTodo` | `POST /todos` or a documented resource endpoint with a dedicated validated input struct | Validate minimum title 5, trim before create, set `done=false`, redirect or return Inertia partial/page data. Never validate directly into the model. |
| `TodoItem.toggleTodo` | `PATCH /todos/{todo}/completion` or a resource update endpoint | Load by route model binding, flip `Done`, save with request context, and return redirect/JSON/Inertia response. Missing model behavior should be chosen explicitly rather than silently ignored if the target handler conventions return 404. |
| `startEdit` | Client-side edit state; no server request needed | The current title comes from page data. |
| `saveEdit` | `PATCH /todos/{todo}` with dedicated input validation | Preserve required/string/min 5/max 150 and trim. Decide whether create should also receive max 150; the source currently does not enforce it. |
| `cancelEdit` | Client-side state reset | No server endpoint needed. |
| `removeTodo` | `DELETE /todos/{todo}` | Use route binding and explicit not-found semantics. Return updated page/redirect or a frontend response. |
| Livewire `search-updated` and URL/session state | Query parameter such as `?search=...`; optionally session persistence only if product behavior requires it | There is no Livewire event bus. Search changes should request/re-render the index page, with pagination reset when search changes. URL state is the most portable behavior. |
| Livewire refresh events | Response-driven page refresh or targeted frontend state update | Use Inertia partial reloads or ordinary form redirects, depending on the target frontend architecture. Do not create a fake server event bus for local component refreshes. |
| Bootstrap layout | Target frontend/layout system | The Go target's frontend should explicitly include Bootstrap-equivalent styling or migrate to its existing frontend styling; CDN use is a deployment decision. |

### Go-specific risks

- The Go target currently has a `Todo` model/migration using `description` and `completed`, while the source uses `done` and no `description`. This must be resolved before implementation or the two target projects will not reproduce source behavior.
- Go model/database APIs require a request context for database operations and explicit pagination/query methods; Livewire's implicit component lifecycle does not translate directly.
- The target has starter Inertia/frontend infrastructure, while the source is Blade/Livewire. The page contract and JavaScript interaction strategy must be designed before handlers are written.

## 12. Rust migration mapping

The Rust target's installed project guidance requires routes, middleware, migrations, and providers to be registered in `src/app.rs`, models under `src/models/`, resource handlers under `src/http/handlers/`, typed `#[laravel::input]`/`#[laravel::query]` inputs, and Inertia-compatible frontend conventions. It does not provide Livewire, Blade, or Eloquent equivalents.

| Source behavior | Laravel for Rust mapping | Notes/decisions |
|---|---|---|
| `GET /` welcome closure | Public route and handler rendering the target's page/HTML/Inertia view | Preserve public access and link to `/todo`. |
| `GET /todo` Livewire page | Public Todo index handler returning todos, counts, search, and pagination props | Use the target's Inertia middleware and frontend conventions where applicable. |
| `Todo` Eloquent model | `#[model]` Rust struct in `src/models/todo.rs`, exported through `src/models/mod.rs` | Source schema maps to `id: u64`, `title: String`, `done: bool`, and `Timestamp` fields. Resolve the current target scaffold's `completed`/`description` mismatch first. |
| `done` default | Rust `#[default]` only if the target migration declares `default(false)` and the installed framework docs confirm the create behavior | Do not add it merely because the Rust field has a natural boolean value. |
| Computed `todos()` | Typed `Todo::query()` with a query input struct, title filter, newest ordering, and pagination | Verify exact Rust query/pagination APIs in the installed crate docs; use typed columns and bound values. |
| `TodoStats` computed counts | Handler-level count queries or a focused domain query returning aggregate props | Avoid loading all rows solely to count them. |
| `TodoForm.addTodo` | Resource `store` handler with `#[laravel::input(fills = Todo)]` input and validation | Validate minimum 5, trim via the supported input behavior or explicit normalization, create with `done=false`, and return redirect/page data. |
| `TodoItem.toggleTodo` | Resource update/completion handler, for example `PATCH /todos/{todo}/completion` | Choose a typed route parameter/model lookup and explicit 404 behavior for absent records. |
| `startEdit`/`cancelEdit` | Client-side component state | No server endpoint required. |
| `saveEdit` | Resource update handler with a separate fill/input struct | Preserve required/string/min 5/max 150 and trimming; decide whether create also gets max 150. |
| `removeTodo` | Resource destroy handler, for example `DELETE /todos/{todo}` | Use framework-native delete behavior and explicit response semantics. |
| Livewire URL/session search | Query parameter `search`; session persistence only if explicitly required | Replace Livewire URL/session attributes with ordinary request/query and session mechanisms supported by the target. |
| Livewire events | Frontend request/revalidation or Inertia partial reload | Do not invent Livewire-like server component events. Revalidate list/stats after mutations. |
| Bootstrap layout | Target React/Inertia or supported view/frontend layer | Decide whether Bootstrap remains a CDN asset or is replaced with the target's existing frontend styling. |

### Rust-specific risks

- The Rust target currently uses `completed` and includes `description`, while the source schema uses `done` and has no `description`; this is a blocking contract discrepancy.
- Rust macro-generated model behavior, typed query syntax, and pagination must be checked against the exact installed crate documentation rather than inferred from Go or PHP.
- The target's default frontend architecture is Inertia/React-oriented, so the Livewire event/component tree needs a deliberate client-state design.

## 13. Functional test scenarios

The source has only starter example tests, so these scenarios are proposed acceptance coverage for both target projects.

### Routing and access

1. `GET /` returns 200, renders the welcome content, and links to `/todo`.
2. `GET /todo` returns 200 for a guest and renders the Todo page.
3. No authentication is required for the current behavior.

### Listing, search, and pagination

4. Empty database shows the empty-state message and zero counts.
5. Todos are ordered newest first.
6. Six or more records produce five records on the first page and a second page.
7. Search matches a title substring and excludes non-matching rows.
8. Empty search returns all rows.
9. Changing search resets pagination to page one.
10. Total, remaining, and completed counts agree with persisted `done` values.
11. Search URL state survives a page reload if that behavior is retained; session persistence should be tested only if deliberately retained.

### Create, update, and delete

12. A title shorter than five characters is rejected and no row is created.
13. A valid title is trimmed, stored with `done=false`, and appears in the list.
14. A title containing leading/trailing whitespace is validated/stored according to the source's trim-before-persist behavior.
15. A valid completion toggle changes false to true and true to false.
16. Editing rejects empty, non-string/invalid, shorter-than-five, and longer-than-150 titles.
17. Editing trims the saved title.
18. Canceling an edit does not change the persisted title.
19. Deleting removes the selected Todo and updates list/count behavior.
20. Requests for a missing Todo have explicitly documented 404/idempotent semantics in the target.
21. Repeated or concurrent mutation requests do not corrupt the boolean/title state beyond the source's last-write-wins behavior.

### Contract and migration regression tests

22. The persisted column is named `done`, not `completed`.
23. No `description` column or required description input is introduced unless the product scope changes.
24. Public routes remain public unless authentication is separately approved.
25. Counts and list data are refreshed after create, update, and delete.

## 14. Dependencies and migration risks

### Dependencies

- Runtime: PHP/Laravel/Livewire in source; Go Laravel and Rust Laravel in targets.
- Database: source supports configured Laravel drivers, with SQLite as the framework default; target driver selection must be explicit and compatible with migrations.
- Frontend: Bootstrap CDN is functionally relevant to the current appearance; Vite/Tailwind/Axios are present as starter tooling.
- Data: `todos_data.sql` may contain seed/import data and needs a separate reviewed data migration plan.

### Risks

1. **Schema naming mismatch (high):** source `done` versus both target Todo scaffolds' `completed`; source has no `description` but target scaffolds do.
2. **Livewire replacement (high):** server-side component state, event listeners, URL/session attributes, and partial updates need explicit HTTP/frontend equivalents.
3. **Unspecified UI architecture (medium/high):** source uses Blade + Livewire + Bootstrap CDN; targets are guided toward Inertia/frontend patterns. Visual and interaction parity requires a frontend decision.
4. **Validation asymmetry (medium):** create has no max length, edit has max 150. Harmonizing them would change behavior and needs product approval.
5. **Silent missing-record behavior (medium):** source toggle/edit silently ignore missing rows and delete does not report absence; target handlers need a deliberate contract.
6. **Database-specific search (medium):** `LIKE` case sensitivity and pagination behavior vary by database.
7. **No ownership model (medium):** adding authentication or per-user Todo isolation would be a new feature, not a direct migration.
8. **Insufficient source tests (high):** only starter tests exist, so behavior must be locked down before or alongside target implementation.
9. **Fixture uncertainty (medium):** `todos_data.sql` was not treated as an executable migration and its intended status must be confirmed.
10. **Tool/API availability:** target framework documentation and toolchains must be available during implementation; target APIs should not be guessed from PHP/Livewire.

## 15. Recommended implementation order

1. Resolve the target schema contract: rename/use `done`, decide whether to remove target-only `description`/`completed`, and agree on any intended data compatibility.
2. Decide the shared product contract for public access, create max length, missing-record responses, search case sensitivity, and URL/session search persistence.
3. Add source-equivalent schema/migrations and model tests independently in Go and Rust, without sharing language-specific implementation details.
4. Implement Todo read paths first: public `/todo`, newest-first pagination, search, and aggregate counts.
5. Implement mutations independently: create, toggle, edit/cancel client state, and delete.
6. Implement the frontend interaction layer and refresh/revalidation behavior for each target's native frontend architecture.
7. Add route, validation, mutation, pagination, count, and regression tests from the scenarios above.
8. Compare behavior against the source manually using representative data, including empty, boundary-length, whitespace, search, pagination, stale-ID, and concurrent-edit cases.
9. Review whether standard users/session/cache/queue tables are needed in each deployment; do not migrate unused infrastructure solely because it exists in the Laravel skeleton.

### Recommended first milestone

Deliver a vertical slice in each target consisting of the public `/todo` route, the source-compatible `todos` schema/model, newest-first five-row pagination, title search, aggregate counts, and automated read-path tests. This milestone resolves the highest-risk schema mismatch and establishes the frontend response contract before implementing Livewire-like mutations.

## 16. Documentation and evidence consulted

Source evidence reviewed:

- `composer.json`, `composer.lock`, `package.json`, `vite.config.js`, and `php artisan --version`.
- `routes/web.php`, `routes/console.php`, `bootstrap/app.php`, and `bootstrap/providers.php`.
- All files under `app/Livewire/`, `app/Models/`, `app/Http/`, `app/Providers/`, `resources/views/`, `database/migrations/`, `database/factories/`, `database/seeders/`, and `tests/`.
- Relevant configuration files under `config/`, with secret values excluded.
- `resources/css/app.css`, `resources/js/`, and the layout view.

Target evidence reviewed:

- Existing Go/Rust project `AGENTS.md` and `.agents/skills/` guidance for writing applications, database/models, validation/input, authentication, testing, and frontend conventions.
- Existing target Todo models and migrations.
- Installed Laravel for Go documentation under the local module cache for models, relationships, migrations, schema, and queries.
- The Rust documentation-discovery script and existing Rust project guidance. The discovery script requires `rustc`/`cargo`, which are not available in the analysis environment; exact Rust crate docs should therefore be re-checked before implementation.

Unknowns are intentionally marked above rather than inferred.
