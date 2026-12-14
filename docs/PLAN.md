# LMS Development Plan

> **Status:** Phase 0 (UI preview) built and browseable — awaiting review before Phase 1
> **Last updated:** 2026-12-14

A simple learning management system: teachers create courses with lessons, students browse and enroll, and an admin oversees the whole system.

## 1. Stack & current state

The project is the Laravel Livewire starter kit, so auth and settings already exist.

| Piece | Version / note |
|---|---|
| PHP | 8.4 |
| Laravel | 13.46 |
| Livewire | 4.4 (single-file page components in `resources/views/pages/`, routed with `Route::livewire()`) |
| Flux UI | 2.22 (free tier) |
| Fortify | 1.45 — registration, login, email verification, 2FA, passkeys |
| Database | SQLite (`database/database.sqlite`) |
| Tests | Pest 5.4 |
| Tooling | Pint, Larastan (PHPStan level 7), Pail |

Built: welcome page, registration/login/password reset, email verification, 2FA + passkey settings, profile and security pages.

Built in Phase 0: the dashboard and all 13 LMS screens (student, teacher, admin), role-aware sidebar, and a preview bar with a session-backed role switcher. Every screen renders from `App\Support\PreviewData` with no persistence.

Not built: every domain model, policy, migration, and controller action for the LMS itself. There is no `.ai/rules` directory in this project.

Email verification is required on app routes. `MAIL_MAILER=log`, so verification mail lands in `storage/logs/laravel.log`; seeded/factory users are pre-verified.

## 2. Scope (v1)

| Capability | Teacher | Student | Admin |
|---|---|---|---|
| Browse all courses | yes | yes | yes |
| Search / filter catalog | yes | yes | yes |
| Create / edit / delete own courses | yes | no | no (manages all, owns none) |
| Add / edit / delete / reorder lessons in own courses | yes | no | no (manages all, owns none) |
| Enroll / leave a course | blocked | yes | blocked |
| Read lesson content | own courses | enrolled courses only | any course |
| "My learning" list | — | yes | — |
| Manage users (roles, delete) | — | — | yes |
| Course oversight (all courses, stats) | — | — | yes |

Not in v1: payments, video/file uploads, quizzes, completion tracking, comments/discussion, guest (logged-out) catalog, draft/publish workflow, impersonation, audit logs, soft deletes, bulk actions, admin-created courses, notification emails.

## 3. Roles & access

One `role` column on `users` cast to `App\Enums\Role`:

```php
enum Role: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';
}
```

- `users.role` is a string, default `'student'`, indexed.
- Helpers: `User::isAdmin()`, `isTeacher()`, `isStudent()`.
- Registration always creates a **student**; the role is never accepted from the signup form.
- The **admin panel is the promotion path**: admins change roles in the UI.
- `role` is deliberately **not** fillable (`#[Fillable(['name', 'email', 'password'])]` on the model); role changes use `forceFill(['role' => ...])->saveQuietly()` or a dedicated action.
- Seeder bootstraps the first admin (`admin@example.com`) in Phase 1 so the system is never locked out and the admin panel is usable before the demo seed exists.
- Rejected for v1: many-to-many roles and "admin who also teaches". Admin is a standalone role; if that changes, add a separate `is_admin` flag rather than reworking `role`.

## 4. Data model

```
users        + role (string, default 'student', indexed)

courses      id, teacher_id → users.id (cascade delete), title, slug (unique),
             description (text, nullable), timestamps
             index (teacher_id)

lessons      id, course_id → courses.id (cascade delete), title,
             body (longText), position (int, default 0), timestamps
             index (course_id, position) — non-unique; contiguity is app-enforced

enrollments  id, user_id → users.id (cascade delete),
             course_id → courses.id (cascade delete), timestamps
             unique (user_id, course_id), index (course_id)
```

**Relationships**

- `User`: `taughtCourses()` (hasMany `Course`, `teacher_id`), `enrollments()` (hasMany), `enrolledCourses()` (`belongsToMany(Course::class, 'enrollments')->using(Enrollment::class)`).
- `Course`: `teacher()`, `lessons()` (hasMany, ordered by `position`), `enrollments()`, `students()` (belongsToMany).
- `Lesson`: `course()`.
- `Enrollment`: `user()`, `course()`.

**Invariants**

- Course routes bind by `slug`; the route parameter uses the explicit binding field (`{course:slug}`), not `getRouteKeyName()`.
- Slugs are **fixed at creation**. Editing the title does not change the URL. Collisions get a numeric suffix (`foo`, `foo-2`); rely on the unique index and retry on a unique violation rather than check-then-insert.
- Lessons are ordered by `position` (tie-break `id`); new lessons get `max(position) + 1`; reordering rewrites positions in one transaction.
- Enrollment is idempotent: `firstOrCreate` plus the unique index.
- Only students may be enrolled (enforced in the action, not just the UI).
- Deleting a course removes its lessons and enrollments; deleting a user removes their enrollments and (if a teacher) their courses.
- Lesson `body` is plain text in v1 (no rich text editor) and renders escaped (`{{ }}` with `whitespace-pre-line`), never `{!! !!}`.

## 5. Routes & screens

All app routes sit behind `middleware(['auth', 'verified'])`. The `/admin` group adds the `admin` middleware.

| # | Route | Name | Access | Page component |
|---|---|---|---|---|
| 1 | `GET /dashboard` | `dashboard` | all (admins redirect to `/admin`) | `pages::dashboard` |
| 2 | `GET /courses` | `courses.index` | all | `pages::courses.index` |
| 3 | `GET /courses/{course:slug}` | `courses.show` | all | `pages::courses.show` |
| 4 | `GET /courses/{course:slug}/lessons/{lesson}` | `lessons.show` | owner, enrolled, or admin | `pages::courses.lessons.show` |
| 5 | `GET /my-learning` | `learning.index` | students | `pages::learning.index` |
| 6 | `GET /teach/courses` | `teach.courses.index` | teachers (admins use `/admin/courses`) | `pages::teach.courses.index` |
| 7 | `GET /teach/courses/create` | `teach.courses.create` | teachers (admins blocked) | `pages::teach.courses.create` |
| 8 | `GET /teach/courses/{course:slug}/edit` | `teach.courses.edit` | owner or admin | `pages::teach.courses.edit` |
| 9 | `GET /teach/courses/{course:slug}/lessons` | `teach.courses.lessons.index` | owner or admin | `pages::teach.courses.lessons.index` |
| 10 | `GET /teach/courses/{course:slug}/lessons/create` | `teach.courses.lessons.create` | owner or admin | `pages::teach.courses.lessons.create` |
| 11 | `GET /admin` | `admin.index` | admins | `pages::admin.index` |
| 12 | `GET /admin/users` | `admin.users.index` | admins | `pages::admin.users.index` |
| 13 | `GET /admin/courses` | `admin.courses.index` | admins | `pages::admin.courses.index` |

Route 4 must call `->scopeBindings()`: `Route::livewire()` is a thin wrapper over `Route::get()` and does not scope nested bindings by default, so a lesson belonging to a different course would otherwise load. Admins reach routes 8–10 from `/admin/courses`; admin-created courses are out of v1.

All 13 routes and page components already exist in `routes/web.php` and `resources/views/pages/` from Phase 0. In the preview build every LMS route only requires `auth` + `verified`; the access column above is what the policies and `admin` middleware enforce from Phase 1 onward.

**Navigation** (sidebar groups; items shown per role):

- **Platform:** Dashboard
- **Learning:** Courses *(all roles)*, My learning *(students)*
- **Teaching:** My courses, Create course *(teachers)*
- **Admin:** Overview, Users, Courses *(admins)*
- Settings/user menu: existing profile, security, appearance, logout.

**Screen behavior**

- **Dashboard** renders per role: student → enrolled course cards and a "continue learning" link to the next lesson by position; teacher → own course count and enrollment totals. Admins are redirected to `/admin` (which owns the stats).
- **Catalog** — grid of course cards (title, teacher, lesson count, enrollment state), search/filter UI, empty state.
- **Course page** — title, description, teacher, lesson list. Non-enrolled students see locked lesson titles and an **Enroll** button; enrolled students see lesson links and a **Leave course** action; non-owner teachers see locked titles with no enroll action; admins see lesson links (they can read any course) but no enroll action; the owner teacher sees management links instead.
- **Lesson reader** — lesson body, course lesson list, prev/next navigation. Locked lessons return 403 (policy), and the course page provides the Enroll CTA; locked titles are not linked.
- **My learning** — enrolled courses in a neutral "Not started" state (progress is not stored in v1, so no fake progress bars).
- **Teaching: My courses** — table of own courses with lesson/student counts and edit/manage actions.
- **Teaching: Create/Edit** — course form (title, description) with inline field errors.
- **Teaching: Lessons** — ordered lesson list with edit/delete and move-up/move-down controls; lesson edits happen in a modal.
- **Teaching: Add lesson** — dedicated form page (title + plain-text content) reached from the lesson list; states the position the lesson will take.
- **Admin: Overview** — stat cards (users by role, courses, enrollments) and recent signups/courses.
- **Admin: Users** — searchable, role-filterable, paginated table; inline role dropdown (save + toast); delete with confirm modal.
- **Admin: Courses** — all courses with owner, lesson/student counts; links to the edit and lessons pages (admins pass the owner policies via `Gate::before`); delete with confirm.

**Shared UI**

- Flux components throughout (`flux:sidebar`, `flux:card`, `flux:table`, `flux:modal`, `flux:input`, `flux:select`, `flux:badge`, `flux:breadcrumbs`), matching existing starter-kit markup.
- Consistent page header pattern (breadcrumbs + heading + primary action).
- Empty states for: no courses, no search results, no enrollments, no lessons, no users.
- Delete/leave actions use Flux confirm modals. Destructive actions surface what will be removed (e.g. "Deletes 3 lessons and 12 enrollments").

## 6. Authorization

- `CoursePolicy`: `viewAny` → teacher; `create` → teacher (admins pass via `Gate::before`, so the create page/action must also require `isTeacher()` — admin-created courses are out of v1); `update` / `delete` / `manageLessons` → user is a teacher and owns the course (admins pass via `Gate::before`); `view` → any authenticated user.
- `LessonPolicy`: `view` → course owner, enrolled student, or admin (the admin branch is redundant with `Gate::before`, kept for readability); `create` / `update` / `delete` → course owner.
- `Gate::before` in `AppServiceProvider`: returns `true` for admins, `null` otherwise, so admins pass every policy without special cases. Note this short-circuits **all** abilities, which is why the enrollment and course-create guards are explicit.
- `EnsureUserIsAdmin` middleware (alias `admin` in `bootstrap/app.php`) protects the entire `/admin` group.
- Every management page calls `$this->authorize(...)` in `mount()` **and** in its actions — never only in the UI.
- Enrollment action checks `isStudent()` explicitly so `Gate::before` cannot let an admin enroll.

**Safeguards (server-side, not just hidden controls)**

- An admin cannot change their own role or delete themselves.
- The last admin cannot be demoted or deleted.
- A teacher who still owns courses cannot be demoted (the courses would be orphaned and only admins could manage them).
- Promoting a user out of the student role removes their enrollments, keeping the "only students are enrolled" invariant.
- Deleting a user cascades their courses and enrollments, confirmed in the modal.
- Teachers cannot edit or delete another teacher's course; students get 403 on all `/teach/*` and `/admin/*` routes.

## 7. Seed data & factories

- `UserFactory` states: `admin()`, `teacher()`, `student()`, plus existing `unverified()` / `withTwoFactor()`.
- New factories: `CourseFactory`, `LessonFactory`, `EnrollmentFactory`.
- `DatabaseSeeder` creates verified demo accounts (password `password`; accounts added in Phase 1):
  - `admin@example.com` — admin
  - `teacher@example.com` — teacher
  - `student@example.com` — student
  - one demo course with 3 lessons owned by the teacher, plus one enrollment for the student (added in Phase 6, once lessons and enrollment exist).
- The starter-kit `test@example.com` user is kept as a student (the default role). Auth tests create their own users via factories, so this account is not test data.
- The local database currently contains only the starter-kit `admin@admin.com` account; the demo accounts above are created in Phase 1.

## 8. Testing strategy

Feature tests are the safety net; no custom verification scripts.

**Roles & admin (Phase 1 / 5)**

- `isAdmin` / `isTeacher` / `isStudent` helpers and `Gate::before` behavior.
- `/admin/*` → 200 for admin, 403 for teacher and student, redirect for guests; unverified users are redirected from every app route.
- Admin changes another user's role; cannot change own; cannot demote or delete the last admin; cannot demote a teacher who owns courses; promotion clears enrollments.
- Deleting a user removes their courses and enrollments.

**Courses (Phase 2)**

- Teacher creates, updates, deletes own course; slug generated uniquely and does not change when the title does.
- Non-owner teacher cannot edit/delete (403); student cannot reach `/teach/*` (403); admins reach the edit/lessons pages but cannot create.
- Deleting a course cascades its lessons and enrollments.
- Course page renders teacher, description, lesson count.

**Lessons (Phase 3)**

- Owner adds, edits, deletes, reorders lessons; new lessons append; positions stay contiguous.
- Non-owner cannot manage lessons.
- `/courses/{course}/lessons/{lesson}` 404s when the lesson belongs to a different course (scoped bindings).

**Catalog & enrollment (Phase 4)**

- Catalog lists all courses; guests redirected to login; listings avoid N+1 (counts/enrollment state eager-loaded).
- Enroll creates exactly one row; enrolling twice stays one row; leave removes it; teacher/admin blocked.
- Lesson access: enrolled 200, non-enrolled 403, owner 200, admin 200.
- "My learning" lists only the student's enrollments.

**UI preview (Phase 0)**

- Route smoke test: all 13 page routes return 200 and contain their key content.
- Each screen also returns 200 in all three preview roles (student, teacher, admin).
- Locked lesson variant and the 404s for unknown courses/lessons.
- Preview role switcher writes the session role; `ui_preview = false` hides the bar and demo variants.
- Add lesson: owner editable, student/other teacher read-only (asserts the rendered `disabled` attribute), unknown course 404.
- `tests/Feature/DashboardTest.php` (starter kit) must keep passing.

Commands per phase:

```bash
vendor/bin/pint --format agent        # add --dirty once the project is a Git repo
php artisan test --compact
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
```

`composer types:check` covers `app/`, `bootstrap/`, `config/`, `database/`, and `routes/` (PHPStan level 7), **not** the Livewire page components under `resources/views/`. Keep new models/actions green at level 7 with generics/docblocks; page components are covered by feature tests.

On this machine PHPStan's default 128M memory limit crashes parallel workers; run it as `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` (or `composer types:check -- --memory-limit=1G`). Pint's `--dirty` flag needs a Git repository, and this workspace is not one, so pass explicit paths or run it without `--dirty`.

## 9. Phase 0 — Clickable UI preview (no backend) — BUILT

**Goal:** the entire navigation and every screen exist with demo data, so the UI can be reviewed before any schema, policy, or persistence is written.

Ground rules that were followed:

- No migrations, models, policies, validation, form requests, or database writes.
- Forms, modals, dropdowns, and buttons are fully rendered and clickable; submit actions are no-op handlers that show a "UI preview — nothing saved" style toast.
- Real routes, route names, and file locations from day one, so links survive the backend work.
- Deterministic demo data from one temporary file so all pages tell a consistent story.

### 9.1 What ships

| Area | Screens (route names) |
|---|---|
| Shell | role-aware sidebar groups, amber preview bar with role switcher, page header + breadcrumbs pattern |
| Student | `dashboard`, `courses.index`, `courses.show`, `lessons.show`, `learning.index` |
| Teacher | `teach.courses.index`, `teach.courses.create`, `teach.courses.edit`, `teach.courses.lessons.index`, `teach.courses.lessons.create` |
| Admin | `admin.index`, `admin.users.index`, `admin.courses.index` |

Shared components added: `x-page-header` (breadcrumbs + heading + actions), `x-empty-state`, `x-stat-card`, `x-course-card`, `x-admin-overview`.

### 9.2 Temporary artifacts and files touched (temporary parts deleted in Phase 1)

- `app/Support/PreviewData.php`
  - `enabled()` — `config('app.ui_preview')` **and** (`app()->isLocal()` or running tests)
  - `role()` / `setRole()` — session-backed preview role (`preview_role`)
  - demo users, courses, lessons, enrollment state, durations and stats
- `resources/views/components/⚡preview-bar.blade.php` — Livewire component: the amber "UI preview — nothing is saved" bar plus the role `<select>`; writes the session and redirects on change.
- `config/app.php` — `ui_preview` key (`UI_PREVIEW` env, default `true`). Deliberately not added to `.env.example`; it is removed in Phase 1.
- `resources/views/layouts/app.blade.php` — renders `<livewire:preview-bar />` on Phase 0 routes only.
- `resources/views/layouts/app/sidebar.blade.php` — role-aware nav groups.
- `resources/css/app.css` — `[x-cloak] { display: none !important; }` for Alpine empty states.
- `tests/Feature/PreviewPagesTest.php` — route smoke tests and preview-behavior tests.

Permanent files created for the LMS UI (kept through the backend phases):

- `routes/web.php` — all 13 LMS routes under `['auth', 'verified']`.
- `resources/views/pages/⚡dashboard.blade.php`, `pages/courses/{⚡index,⚡show}.blade.php`, `pages/courses/lessons/⚡show.blade.php`, `pages/learning/⚡index.blade.php`.
- `resources/views/pages/teach/courses/{⚡index,⚡create,⚡edit}.blade.php`, `pages/teach/courses/lessons/{⚡index,⚡create}.blade.php`.
- `resources/views/pages/admin/{⚡index}.blade.php`, `pages/admin/users/⚡index.blade.php`, `pages/admin/courses/⚡index.blade.php`.

**Untouched:** `database/`, `app/Models`, `app/Policies`, Fortify config, dependencies, and the existing auth/settings screens.

### 9.3 Implementation notes (carry into Phase 1+)

- `Route::livewire()` is a `Route::get()` macro. Route names are real, but nested bindings are **not** scoped — add `->scopeBindings()` to route 4 in Phase 3.
- The preview role lives in the session, not a query string, because `wire:navigate` would drop `?as=`.
- The preview switcher is a Livewire component (session write + redirect), not an Alpine cookie.
- Toasts: `$flux.toast({ text, variant })` from an Alpine `x-on:click`. Modals: `$flux.modal('name').show()` / `.close()`.
- **Blaze gotcha:** Blaze folds Flux component tags, so inline PHP inside a tag (`@disabled(...)`, `{{ ... }}`) compiles into garbage attributes such as `canmanage="canManage"` and silently disables fields. Use bound attributes instead: `:disabled="! $canManage"`, `:value="$lesson['title']"`, `:color="$course['color']"`. `tests/Feature/PreviewPagesTest.php` asserts the rendered `disabled="disabled"` so this cannot regress.
- Search/filter boxes on the catalog, users, and admin-courses screens are Alpine (client-side) only. Phase 2/4/5 replace them with server-side queries.
- Multiline `flux:textarea` content goes in the slot (`<flux:textarea>{{ $body }}</flux:textarea>`), not `:value`.
- The account menu still shows the **real** logged-in user; page content shows the demo persona for the selected preview role. That is intentional.

### 9.4 Known preview gaps (intentional, closed in backend phases)

- Locked lessons render a locked screen instead of returning 403; Phase 4 enforces 403 through `LessonPolicy`.
- "Continue learning" points at a fixed lesson (Getting Started, lesson 4); Phase 4 picks the next lesson by position.
- Teacher and admin pages are reachable by any logged-in user while previewing; the `admin` middleware and policies land in Phases 1–5.
- Admin tables show demo users/courses; pagination and server-side search are placeholders.
- Forms, invite, role change, delete, leave, and enroll actions only show a toast.
- No progress state is stored, so "My learning" shows a neutral "Not started" framing.

### 9.5 Verification (as of this build)

- `php artisan test --compact` — 66 tests / 192 assertions, all passing.
- `vendor/bin/phpstan analyse --memory-limit=1G` — level 7 clean.
- `vendor/bin/pint` — clean.
- `npm run build` — succeeds.
- Manually checked in the browser in all three preview roles, including the add-lesson screen at `/teach/courses/getting-started-with-laravel/lessons/create`.

### 9.6 Review checkpoints

Phase 0 was built in one pass so the whole UI can be browsed before backend work. The per-step sequence below remains the build order if a screen needs to be reworked.

| Step | Deliverable | Screens |
|---|---|---|
| 0.1 | App shell, sidebar groups, page-header pattern, preview bar, role switcher | layout + nav |
| 0.2 | Student flow | dashboard, catalog, course page (enrolled + not), lesson reader, my learning |
| 0.3 | Teacher flow | my courses, create, edit, lessons manager, add lesson |
| 0.4 | Admin flow | overview, users, courses |
| 0.5 | States & polish | empty states, locked state, confirm modals, responsive pass, smoke tests |

No backend work starts until the UI is approved.

## 10. Backend phases

Screens already exist from Phase 0; these phases swap demo data for real queries and add persistence, policies, and tests.

### Phase 1 — Roles & authorization foundation

- Add `Role` enum, `users.role` migration + index, `User` helpers and casts.
- Add `UserFactory` role states.
- Add `Gate::before` for admins; add `admin` middleware alias.
- Seed the bootstrap admin (`admin@example.com`) and demo teacher/student accounts.
- Wire role-aware navigation and dashboard variants to `auth()->user()->role` instead of `PreviewData::role()`; redirect admins to `/admin`.
- Remove the preview artifacts: `⚡preview-bar`, the `ui_preview` key, `PreviewData`, the preview block in `layouts/app.blade.php`, and `PreviewPagesTest` (replace it with real access-matrix tests as phases land). Keep `x-page-header`, `x-empty-state`, `x-stat-card`, `x-course-card`, and `x-admin-overview`.
- Tests: role helpers, admin gate, nav visibility, unverified redirects.

### Phase 2 — Courses (teacher)

- `courses` migration (with `teacher_id` index), `Course` model, `CourseFactory`, fixed-slug handling with collision retry, `CoursePolicy` (`viewAny`, `view`, `create`, `update`, `delete`, `manageLessons`).
- Wire teaching list/create/edit pages and the catalog/course page to Eloquent; require `isTeacher()` on create; confirm modals for delete.
- Replace the Alpine client-side catalog search/filter with server-side filtering.
- Tests: ownership, CRUD, student 403, admin create blocked, unique/stable slugs, cascade delete.

### Phase 3 — Lessons (teacher)

- `lessons` migration, `Lesson` model, `LessonFactory`, `LessonPolicy`.
- Wire the lesson manager list and the dedicated add-lesson page (`lessons.create`) to Eloquent; create appends at `max(position) + 1`; edit/delete/reorder in a transaction.
- Add `->scopeBindings()` to the lesson route.
- Tests: CRUD, ordering, ownership, cross-course lesson 404.

### Phase 4 — Catalog & enrollment (student)

- Wire catalog, course page, lesson reader, my learning to real queries (eager-load counts/enrollment state).
- `enrollments` migration, `Enrollment` model, `EnrollmentFactory`; enroll/leave actions with `firstOrCreate` and `isStudent()` guard.
- Locked-lesson gating and enrolled/unenrolled variants; locked lessons return 403 instead of the preview locked screen.
- Dashboard "continue learning" resolves the next lesson by position per enrollment.
- Tests: catalog, idempotent enrollment, leave, lesson access matrix (locked → 403), no N+1.

### Phase 5 — Admin panel

- Wire overview stats, users table (search/filter/paginate, role changes via `forceFill`, delete), courses table.
- Enforce safeguards: no self-demotion/self-delete, last admin protected, teacher with courses cannot be demoted, promotion clears enrollments.
- Tests: access matrix, role changes, protected admin rules, cascade deletes.

### Phase 6 — Polish & seed

- Extend `DatabaseSeeder` (accounts seeded in Phase 1) with one demo course with lessons and one enrollment.
- Empty states verified against real data, responsive pass, accessibility pass on forms.
- Update `.env.example` if any new config survives.
- Final `pint`, `phpstan analyse --memory-limit=1G`, and full `php artisan test`.

## 11. Decisions log

| Date | Decision | Rationale |
|---|---|---|
| 2026-12-14 | Single `role` column (Admin / Teacher / Student) | Simplest model; no dual roles in v1 |
| 2026-12-14 | Admin is a standalone role, not a flag on top of teacher | Matches v1 needs; an `is_admin` flag can be added later |
| 2026-12-14 | Signups always create students; admin panel promotes | Avoids privilege escalation via the registration form |
| 2026-12-14 | Admins pass all policies via `Gate::before` | Keeps ownership policies focused on teachers |
| 2026-12-14 | Course contents modeled as ordered `Lesson` records, plain text | Room for ordering and progress later; no rich text in v1 |
| 2026-12-14 | Enrollment is an `Enrollment` model with a unique index | Idempotent joins; a place for progress later |
| 2026-12-14 | Catalog is behind login | Students are authenticated; no guest handling in v1 |
| 2026-12-14 | UI-first: Phase 0 builds all screens with demo data, no persistence | Review the whole flow before committing to schema |
| 2026-12-14 | No new dependencies; one temporary `app/Support` class in Phase 0 | Stay on the starter-kit stack |
| 2026-12-14 | Slugs are fixed after creation; collisions retried against the unique index | Stable URLs; no check-then-insert race |
| 2026-12-14 | Lesson route uses `->scopeBindings()`; locked lessons return 403 | Manual `Route::livewire()` routes do not scope nested bindings; keep the access matrix unambiguous |
| 2026-12-14 | Admins reach course management via `/admin/courses`; cannot create courses | Matches "admin owns none" and keeps admin-created courses out of v1 |
| 2026-12-14 | Role updates use `forceFill`; demotion blocked for teachers with courses; promotion clears enrollments | `role` is not fillable; avoids orphaned courses and non-student enrollments |
| 2026-12-14 | Preview role lives in the session and is local-only | `wire:navigate` drops query strings; prevent deploying preview admin pages |
| 2026-12-14 | Build all of Phase 0 in one pass, then review | The whole UI should be browseable before backend work; per-step checkpoints were unnecessary overhead |
| 2026-12-14 | Preview switcher is a Livewire component that writes the session and redirects | Cookie/JS approach fought `wire:navigate`; the component also keeps the role server-side for nav and page variants |
| 2026-12-14 | Lesson creation gets its own page (`teach.courses.lessons.create`); lesson editing stays a modal | A long title + body form does not fit a small modal; matches the create-course page pattern |
| 2026-12-14 | Flux component tags use bound attributes (`:disabled`, `:value`), never inline `@disabled`/`{{ }}` | Blaze folds the tag and mangles inline PHP into bogus attributes, silently disabling fields |
| 2026-12-14 | Preview search/filter boxes are Alpine-only until their backend phase | Keeps Phase 0 static and makes the client-side placeholder states reviewable |
| 2026-12-14 | Preview `ui_preview` also requires `isLocal()` or the test environment | The flag alone would still expose demo data if a deployed copy forgot to set it |

## 12. Next step

Phase 0 is built and browseable: log in, then use the amber bar to switch between Student, Teacher, and Admin. Review the screens and report changes.

After approval, start Phase 1: add the `Role` enum and `users.role`, seed the bootstrap admin, wire `Gate::before` + the `admin` middleware, and replace `PreviewData::role()` with the authenticated user's role before deleting the preview bar and `PreviewData`.
