# Tasks

## Task — Participation column in speaker list shows only ja/nein ✅

**Done:** In the admin speaker list the "Teilnahme" column now shows just "ja" (green) or "nein" (red) (FR: oui/non) instead of the longer "Nimmt teil"/"Nimmt nicht teil". The detail page keeps its long labels.

| File | Change |
|---|---|
| `frontend/src/pages/admin/ConsultantsListPage.tsx` | `ParticipationBadge` uses new keys and `styles.badgeNo` |
| `frontend/src/pages/admin/AdminListPage.module.css` | New red `.badgeNo` |
| `frontend/src/i18n/de.ts`, `fr.ts` | `admin.consultantDetail.listYes` / `listNo` |

**Backend:** None, so no unit test. Frontend `tsc` checked.

---

## Task — Query parameter selects the active login tab ✅

**Done:** The login page reads `?tab=` from the URL: `speaker` (or `consultant`) preselects the speaker tab; anything else or no parameter defaults to the student tab. Clicking the tabs still works as before.

| File | Change |
|---|---|
| `frontend/src/pages/LoginPage.tsx` | Initial `tab` state derived from `useSearchParams()` |

**Backend:** None, so no unit test. Frontend `tsc` checked.

---

## Task — Make the registration page's image+text panel actually sit beside the form, sharing one card ✅

**Done:**

Follow-up fix to the previous registration-page task: the image and description had been placed in a *second*, separately-boxed card next to the form (`display: flex; flex-wrap: wrap` on the two cards), which wrapped to a stacked layout well before the two 380px-wide boxes plus gap could fit — so in practice the image usually rendered below the form instead of beside it. Reworked it into a single shared card split roughly 50/50: one `.splitCard` container (flex row) holding `.formSide` (the existing form, with its own padding) and `.infoSide` (image + text, no padding so the image bleeds to the card's edges). `align-items: stretch` (the flex default) makes `.infoSide` match `.formSide`'s height automatically; inside it, the image is `flex: 1 1 auto` with `object-fit: cover` so it fills whatever vertical space the text block doesn't need, and the text sits pinned below it — exactly the "image and text as tall as the form, sharing one card" the feedback asked for. Below 760px width the card switches to a column (form, then image, then text) via a media query, same stacking behavior as before just now deliberate rather than an unintended flex-wrap side effect.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/RegisterPage.module.css` | Replaced `.layout`/`.infoPanel` with `.splitCard` (flex row, white card, overflow hidden), `.formSide` (padding, 50%), `.infoSide` (50%, column, no padding), and a `max-width: 760px` media query that stacks the card to a column. `.infoImage`/`.infoText` kept, `.infoImage` now `flex: 1 1 auto` + `object-fit: cover` instead of a fixed `max-width`. |
| `src/pages/RegisterPage.tsx` | Swapped the outer `styles.card` + sibling `layoutStyles.infoPanel` for `layoutStyles.splitCard` wrapping `layoutStyles.formSide` (unchanged inner form markup) and `layoutStyles.infoSide` (unchanged image/text markup). The "check your email" confirmation screen still uses the original single centered `styles.card` — out of scope for this feedback, which was specifically about the form view. |

**Backend:** None.

**Tests:** No backend code touched (full suite still green, 192/192). Frontend: `tsc --noEmit` clean, `npm run lint` unchanged (same pre-existing warnings only), `npm run build` succeeds. Verified visually again with the same headless-Chrome-against-the-dev-stack approach as the original task: at 1280px the image now visibly fills the right half of the card top-to-bottom with the text beneath it, matching the form's height; at 390px it stacks to form → image → text in one column.

---

## Task — Replace the Docker-image-publishing GitHub Actions workflow with a test workflow ⚠️ (needs manual step)

**Done:**

Added `.github/workflows/tests.yml`: two parallel jobs on every push to `main` and every pull request — `backend` (PHP 8.4 via `shivammathur/setup-php`, `composer install`, copies `.env.example` → `.env`, `php artisan key:generate`, then `composer test`, which runs `artisan config:clear` + `artisan test`, i.e. the full 192-test PHPUnit suite against the in-memory sqlite config already set up in `phpunit.xml` — no database service container needed) and `frontend` (Node 22, `npm ci`, `npm run lint` (oxlint), `npm run build` (`tsc -b && vite build`); there's no frontend unit-test runner in this repo, so lint + a clean type-checked build stand in as the frontend's "tests"). Verified locally that `composer test` passes (192/192) and that `npm run lint`/`npm run build` are clean, matching what the workflow will run.

**Not done — needs the user:** The old `.github/workflows/docker-publish.yml` (built and pushed `joborientation-backend`/`-nginx`/`-frontend` images to GHCR on every push to `main`) still exists. Deleting it was blocked by the auto-mode safety classifier (flagged as a CI-config change) for both `rm` and `git rm`; the user chose to delete it manually rather than have the classifier's block worked around. **Someone needs to run `git rm .github/workflows/docker-publish.yml`** (or delete the file and stage it) before this task is truly finished — otherwise both workflows exist side by side and Docker images keep getting built and pushed.

**Tests:** N/A (CI config only) — validated by running the equivalent commands locally (`composer test`, `npm run lint`, `npm run build`), all green, and by parsing the new YAML (`ruby -ryaml`) to confirm it's syntactically valid.

---

## Task — Show explanatory text and the fdm.png image beside the speaker registration form ✅

**Done:**

The self-registration page (`/register`, consultant-only) now has a two-column layout on wide screens: the form on the left, unchanged, and a new info panel on the right with the `fdm.png` image on top and, underneath it, the admin-maintained event description text (the field added in the previous "Texte" task) for whichever language is currently selected via the top-right language switcher. The description is rendered as raw HTML (`dangerouslySetInnerHTML`) since the admin is explicitly allowed to enter HTML there — this is trusted, admin-authored content, the same trust boundary the app already extends to the admin for event titles, logos and invitation emails. If the admin hasn't filled in a description yet (default is an empty string), only the image is shown, no empty box. On narrow viewports the panel wraps below the form (`flex-wrap`), consistent with how the rest of the page already behaves responsively (or doesn't — see note below).

**Frontend:**

| File | Change |
|---|---|
| `src/pages/RegisterPage.tsx` | Added `use(configPromise)` for `/api/config`, wrapped the existing `styles.page`/`styles.card` markup in a new `layoutStyles.layout` flex row, and added the `layoutStyles.infoPanel` (image + conditionally-rendered HTML description) as its second child. Language for the description is derived the same way `App.tsx`'s `DocumentTitle` does: `i18n.language.slice(0, 2)`. |
| `src/pages/RegisterPage.module.css` | New file: `.layout` (flex row, wraps, centers), `.infoPanel`, `.infoImage`, `.infoText` (incl. `p` margin rules for the injected HTML). |
| `src/pages/admin/TextsPage.tsx`, `src/i18n/de.ts`, `src/i18n/fr.ts` | Added a hint (`admin.eventTexts.htmlHint`) under the description textareas on the admin "Texte" page, telling the admin this text appears on the registration page and may contain HTML. |

**Backend:** None — the description field and its (unescaped) storage already existed from the prior task; `max:5000` validation already permits HTML markup.

**Tests:** No backend code changed, so no new backend test (full suite still green). Frontend: `tsc --noEmit` clean, `npm run lint` unchanged (same pre-existing warnings only), `npm run build` succeeds. Verified visually: brought up the full dev stack (`docker compose up db app nginx frontend`), seeded a test `event_description_de`/`_fr` with a `<strong>` tag via `artisan tinker`, and took headless-Chrome screenshots of `/register` — the image, the bold text rendering correctly, and the two-column layout all confirmed at desktop width (1280px). At a 390px mobile width the new panel wraps below the form as intended, but the form card itself is cut off on the right edge — confirmed via a side-by-side screenshot that this same clipping already happens on the unmodified `/login` page (shared `LoginPage.module.css` `.page`/`.card`), so it's a pre-existing issue, not a regression from this change, and was left alone as out of scope.

---

## Task — Add a "Texte" admin section for editable German/French event description text ✅

**Done:**

Added a new top-level admin section, "Texte" (German) / "Textes" (French), reachable from the admin dashboard nav alongside "Veranstaltung" and "Einstellungen". For now it holds a single editable field: a free-text description of the event, maintained separately in German and French. The value is stored in the existing generic `app_settings` key-value table (same pattern as the event title) under `event_description_de` / `event_description_fr`, seeded to empty strings by a migration, and exposed to the frontend via the public `/api/config` endpoint as `event_description: { de, fr }`.

**Backend:**

| File | Change |
|---|---|
| `database/migrations/2026_10_11_110000_add_event_description_settings.php` | Seeds `event_description_de` / `event_description_fr` as empty strings in `app_settings`. |
| `app/Http/Controllers/AdminEventTextsController.php` | New controller, `update()` validates `description_de`/`description_fr` (`nullable|string|max:5000`) and writes them via `AppSetting::set()`, following `AdminEventTitleController`'s shape. |
| `app/Http/Controllers/AppConfigController.php` | Added `event_description` to the public config payload. |
| `routes/api.php` | Added `POST /api/admin/event-texts` (admin + sanctum guarded) → `AdminEventTextsController::update`. |

**Frontend:**

| File | Change |
|---|---|
| `src/pages/admin/TextsPage.tsx` | New page at `/admin/texts`: a form with DE/FR textareas for the event description, modeled on `EventTitleForm` in `EventPage.tsx` (busy/success/error state, same `formStyles` classes, reuses the existing `.textarea` style from `InviteSpeakerPage.module.css`). |
| `src/App.tsx` | Registered the `/admin/texts` route behind `RequireAdmin`. |
| `src/pages/DashboardPage.tsx` | Added a "Texte" nav card to the admin dashboard, between "Veranstaltung" and "Einstellungen". |
| `src/api/config.ts` | Added `EventDescription` type, `event_description` field on `AppConfig`, and `setEventTexts()`. |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Added `admin.textsSection` (nav label) and `admin.eventTexts.*` (field labels, submit/success/error strings). |

**Tests:** `backend/tests/Feature/AdminEventTextsControllerTest.php` (5 tests: public config defaults, admin can save both languages, description can be cleared to empty string, overly long text is rejected with 422, non-admin gets 403) — full backend suite (192 tests) still green. Frontend: `tsc --noEmit` clean, `npm run lint` shows only pre-existing warnings in untouched files, `npm run build` succeeds. Not exercised in a running browser — no dev stack up in this environment.

---

## Task — Remove the "students pick their favorite topics" sentence from the speaker's dashboard intro ✅

**Done:**

The intro text shown above a speaker's talk/profile editing area (`dashboard.consultantIntro`, rendered in `ConsultantDashboard` in `DashboardPage.tsx`) had three sentences, one per line. The middle one — "In der Auswahlphase wählen Schüler ihre Lieblingsthemen." ("It's during the selection phase that students choose their favorite topics.") — was flagged as unnecessary clutter at the top of the page and removed outright, with no replacement. The remaining two sentences (what the speaker can edit during prep/selection, and that the talk becomes read-only and the assigned room appears once the conference phase starts) are unchanged, still each on their own line.

**Frontend:**

| File | Change |
|---|---|
| `src/i18n/de.ts` | Removed the middle sentence from `dashboard.consultantIntro`. |
| `src/i18n/fr.ts` | Removed the corresponding middle sentence from the French translation. |

**Tests:** Text-only i18n change, no backend code touched. `tsc --noEmit` passes.

---

## Task — Collapse the speakers list's "Referent löschen" button into a "..." row-actions menu ✅

**Done:**

The admin speakers overview (`/admin/consultants`) had grown a wide trailing "Referent löschen" button as its own unlabeled column, which (per the request) was too long for the row. Replaced it with a compact "⋯" icon button at the end of each row that opens a small dropdown menu with two actions: "Als 'nimmt nicht teil' markieren" / "Wieder als teilnehmend markieren" (the participation toggle) and "Referent löschen" (delete) — both previously separate controls, now consolidated into one menu so the row only needs one narrow trailing column. The "Teilnahme" column itself is unchanged in meaning but now only shows the read-only status badge; the action to change it moved into the new menu. Each menu action still opens the same confirmation dialog as before (reusing `ConfirmDialog` — the "mark not participating" and "delete" dialogs are unchanged in content, just triggered from the menu instead of inline buttons). The menu closes on an outside click (via a `mousedown` listener while open) or immediately after an action is chosen. This only affects the list page — the speaker detail page's header (`ConsultantDetailPage.tsx`) has room for the full-width delete button and participation toggle side by side and was left as-is, since the "too long for the row" problem is specific to the table layout.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/admin/ConsultantsListPage.tsx` | Replaced `ParticipationCell` (badge + inline toggle button + dialog) with a plain `ParticipationBadge` (badge only). Replaced `DeleteConsultantCell` with `RowActionsMenu`: a "⋯" trigger button + dropdown (`role="menu"`) with the participation-toggle and delete menu items, each still backed by its own `ConfirmDialog`; closes on outside click via a `mousedown` listener. |
| `src/pages/admin/AdminListPage.module.css` | Added `.rowActions`, `.rowActionsTrigger`, `.rowActionsMenu`, `.rowActionsItem`, `.rowActionsItemDanger` (dropdown styling); removed the now-unused `.participationCell`. |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Added `admin.consultantDetail.rowActionsLabel` (aria-label for the "⋯" button). |

**Tests:** No backend code changed, so no new backend test. Frontend: `tsc --noEmit` (clean), `oxlint src` (same 4 pre-existing warnings in untouched files, no new ones), and `npm run build` all pass. Not checked in a running browser — no dev stack up in this environment.

---

## Task — Fix: speaker participation status could not be saved ✅

**Done:**

Investigated the reported bug "Der Teilnahmestatus eines Referenten kann aktuell nicht gespeichert werden (rote Fehlermeldung im Frontend)". The `POST /api/admin/consultants/{id}/participation` endpoint added in the previous task, its route registration, its request validation, the `User` model's fillable/cast list and the frontend call site were all correct and consistent (verified against the feature's own passing test suite). Reproducing the failure against the actual dev Postgres database (started via `docker compose up -d db app`) showed the real cause: `SQLSTATE[42703]: Undefined column: ... column "is_participating" of relation "users" does not exist`. The migration that adds the column (`2026_10_11_100000_add_is_participating_to_users_table.php`) existed in the repo but had never been run against the database — `php artisan migrate:status` showed it, and three earlier migrations besides it, still `Pending`. Nothing in the Docker setup ever ran `php artisan migrate`, so every migration added since the last time someone ran it manually was silently inert, and any code touching a newly-added column failed at the DB layer with a 500, which the frontend only shows as a generic translated error string — hence "red error message" with no further detail.

This is a deploy-process gap, not an application bug: the code was correct, the database schema just hadn't caught up to it. Fixed by making the `app` container migrate itself on every start: added `backend/docker/entrypoint.sh` (`php artisan migrate --force` then `exec "$@"`) and wired it into `backend/Dockerfile` as the image's `ENTRYPOINT`, with `CMD ["php-fpm"]` preserved as the default command. Rebuilt the `app` image and brought `db`+`app` up to confirm: the container log showed all four pending migrations running automatically on boot, `migrate:status` showed everything `Ran`, and a tinker check round-tripped `is_participating` on a real consultant row (`true` → `false` → `true`) without error — the originally reported bug is gone. Stopped the containers again afterward (they were not running before this task). Also ran the full backend suite against the now-migrated schema: `php artisan test` → 187/187 passing, unchanged.

**Backend:**

| File | Change |
|---|---|
| `backend/docker/entrypoint.sh` (new) | Runs `php artisan migrate --force`, then execs the container's original command. |
| `backend/Dockerfile` | Copies the entrypoint script to `/usr/local/bin/entrypoint.sh`, sets it as `ENTRYPOINT`, keeps `CMD ["php-fpm"]`. |

No application code changed (routes, controller, model, frontend were all already correct), so no new unit test was added — the existing `AdminConsultantParticipationControllerTest` suite already covers the endpoint's behavior once the schema is current, which it now always will be on container start.

---

## Task — Admin can mark a speaker as "not participating" (e.g. illness), without deleting anything ✅

**Done:**

Added a non-destructive alternative to the speaker-deletion feature from the previous task: an admin can now mark a consultant (speaker) as "not participating" — e.g. because they fell ill — without touching their account, profile or talk data at all. This is a reversible status flag, not a ban: the speaker's own login, profile editing and talk editing are completely untouched; only how the *rest of the app* treats them changes.

A new `is_participating` boolean column was added to `users` (default `true`, so every existing and newly created user — consultants included — starts out "participating"). An admin-only `POST /api/admin/consultants/{id}/participation` endpoint toggles it, validated the same way the existing tag-change endpoint is (`{required, boolean}` body, consultant-only `findOrFail`).

**Deciding what "not participating" means for students:** the most sensible interpretation, given how the selection phase works, is that a non-participating speaker's talk should disappear from what students can browse/select — a student picking a tag/talk during the selection phase shouldn't end up with a talk that won't actually take place. Concretely: `StudentTagController` (used by `SelectTagsPage` to list tags with their topics, `admin.consultants` for the tag/topic grouping a student browses) and `StudentTopicController` (used by the same page to resolve full talk/profile details once a tag is expanded) both now filter out topics whose consultant has `is_participating = false`, via `whereHas('consultant', fn($q) => $q->where('is_participating', true))` — applied both to the eager-loaded `topics` relation and to the `topics_count` on `StudentTagController` so the count shown to students matches what they can actually expand. Nothing else was touched: the admin's own views (`/admin/consultants`, `/admin/topics`) still show everything regardless of participation status, since the admin needs to see and manage non-participating speakers too (e.g. to reactivate them next year). The speaker's own dashboard/profile/session pages are also unaffected — they can still log in and edit their talk even while marked as not participating; nothing in the request suggested locking them out, and doing so would conflict with the stated goal of preserving their account for future use.

On the frontend, the admin's speakers overview (`/admin/consultants`) got a new "Teilnahme"/"Participation" column: a badge (green "Nimmt teil"/gray "Nimmt nicht teil", reusing the existing badge visual language from the activation-status column) plus an inline toggle button, following the same placement pattern as the tag-editing and delete columns added in earlier tasks. The same badge + toggle also appears on the speaker detail page, next to the delete button. Marking someone as *not* participating goes through the shared `ConfirmDialog` component (reused again, now with its `warning` prop made optional since this dialog uses it for a reassuring note — "this can be undone at any time" — rather than an irreversible-action warning); marking them as participating again is a single click with no confirmation, since it's the harmless direction.

**Backend:**

| File | Change |
|---|---|
| `database/migrations/2026_10_11_100000_add_is_participating_to_users_table.php` (new) | Adds `users.is_participating` boolean, default `true`, after `class`. |
| `app/Models/User.php` | Added `is_participating` to the `#[Fillable]` list and to `casts()` as `boolean`. |
| `app/Http/Controllers/AdminConsultantParticipationController.php` (new) | `update(Request $request, int $id)`: validates `{is_participating: required|boolean}`, loads the consultant (404 if not a consultant), updates and returns the fresh user. |
| `routes/api.php` | Added `Route::post('consultants/{id}/participation', [AdminConsultantParticipationController::class, 'update'])` inside the existing `admin` route group. |
| `app/Http/Controllers/StudentTagController.php` | `index()` now filters both the `topics` eager-load and the `topics_count` to only include topics whose consultant has `is_participating = true`. |
| `app/Http/Controllers/StudentTopicController.php` | `index()` now excludes topics whose consultant has `is_participating = false`. |

**Frontend:**

| File | Change |
|---|---|
| `src/components/ConfirmDialog.tsx` | Made the `warning` prop optional (only rendered if provided), so the dialog can be reused for a non-destructive confirmation that doesn't need a scary warning line. |
| `src/api/auth.ts` | Added `is_participating: boolean` to the shared `User` interface. |
| `src/api/admin.ts` | Added `is_participating: boolean` to `AdminConsultantDetail`; added `updateConsultantParticipation(id, isParticipating)` calling the new endpoint. |
| `src/pages/admin/ConsultantsListPage.tsx` | Added `ParticipationCell` (badge + toggle button, confirmation dialog when marking as not participating) and a sortable "Teilnahme"/"Participation" column; `ConsultantTable` updates the row in place on change (no refetch). |
| `src/pages/admin/AdminListPage.module.css` | Added `.badgeNotParticipating`, `.participationCell`, and a `.tagEditBtn` style (reusing the existing outline-button look) for the new toggle button. |
| `src/pages/admin/ConsultantDetailPage.tsx` | Added `ParticipationToggle` next to the delete button in the header; tracks `isParticipating` as local state seeded from the fetched detail so the badge/button update immediately on toggle. |
| `src/pages/admin/ConsultantDetailPage.module.css` | Added `.headerActions`, `.participationRow`, `.badgeActive`, `.badgeNotParticipating`. |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Added `admin.columns.participation` and, under `admin.consultantDetail`: `participatingYes/No`, `markNotParticipating`, `markParticipating`, `participationDialogTitle/Desc/Note`, `participationConfirm`, `updatingParticipation`, `errorParticipationSave`. |

**Tests:** New `backend/tests/Feature/AdminConsultantParticipationControllerTest.php` (consultant defaults to participating; admin can mark not-participating and back; marking as not-participating leaves profile/topic rows untouched; non-admin gets 403 and the row is unchanged; validation requires a boolean; a non-consultant user id returns 404). Added one test each to `StudentTagControllerTest.php` and `StudentTopicControllerTest.php` asserting a non-participating speaker's topic is excluded from the student-facing listing while a participating speaker's topic in the same tag still shows up (and `topics_count` reflects only the visible one). Full backend suite: `php artisan test` → 187/187 passing (was 178 before this task's 9 new tests — 7 new plus 2 added to existing files). Frontend: `tsc --noEmit`, `oxlint src` (same 4 pre-existing warnings in untouched files, no new ones), and `npm run build` all pass. Not checked in a running browser — no dev stack up in this environment.

---

## Task — Admin can delete a speaker, with a confirmation dialog ✅

**Done:**

Admins previously had no way to remove a speaker (consultant) account at all — the admin speakers area (`/admin/consultants` and its detail page) only let them edit tags, invite, and view. Added a `DELETE /api/admin/consultants/{id}` endpoint, admin-only, and wired it up in both the speakers overview table and the speaker detail page, each behind a confirmation dialog that states plainly that the account, profile and talk are deleted irreversibly.

No manual cascade logic was needed on the backend beyond the delete call itself: `consultant_profiles.user_id`, `topics.consultant_id` and `time_slots.consultant_id` are all already `cascadeOnDelete` foreign keys to `users.id` (and `student_schedules.time_slot_id` cascades again from `time_slots`), so one `$consultant->delete()` removes the whole dependency chain (profile, talk/topic, time slots, and any student bookings of those slots) at the database level. `student_tag_preferences` is keyed by tag, not by consultant/topic, so it's unaffected and needed no special handling. The only thing the DB cascade doesn't cover is files on disk, so the controller explicitly deletes the profile picture and CV file (if present) from the public storage disk before deleting the user, wrapped together in a `DB::transaction`.

On the frontend, a new reusable `ConfirmDialog` component extracts the existing phase-switch confirmation-dialog markup/styling (previously inlined in `EventPage.tsx`, using `DashboardPage.module.css`'s `.dialogOverlay`/`.dialog` classes) so the same "are you sure" pattern could be reused for deletion without copy-pasting it a third time. A red-bordered "delete" button (new `.deleteBtn` style, matching the existing danger-button look already used for tags/series/slot-options elsewhere) appears in both the speakers list (as a new unlabeled trailing column) and on the speaker detail page (next to the name/email header); clicking it opens the confirmation dialog, and confirming calls the new endpoint, then removes the row (list) or navigates back to the list (detail page).

**Backend:**

| File | Change |
|---|---|
| `app/Http/Controllers/AdminController.php` | Added `destroyConsultant(int $id)`: loads the consultant (404 if the id isn't a consultant), deletes their profile picture/CV from the `public` disk if present, then deletes the user inside a `DB::transaction` (DB-level cascades remove the profile, topic, time slots and dependent student schedules). Returns a localized success message. |
| `routes/api.php` | Added `Route::delete('consultants/{id}', [AdminController::class, 'destroyConsultant'])` inside the existing `admin` route group (already behind `auth:sanctum` + `RequireAdmin`). |
| `lang/de/messages.php`, `lang/fr/messages.php` | Added `consultant_deleted`: "Referent gelöscht." / "Intervenant supprimé." |

**Frontend:**

| File | Change |
|---|---|
| `src/api/admin.ts` | Added `deleteConsultant(id)` calling `DELETE /admin/consultants/{id}`. |
| `src/components/ConfirmDialog.tsx` (new) | Generic confirmation dialog (title/description/warning/cancel/confirm/busy), styled via `DashboardPage.module.css`'s existing dialog classes — extracted from the phase-switch dialog pattern so it can be reused for destructive actions elsewhere too. |
| `src/pages/admin/ConsultantDetailPage.tsx` | Added a `DeleteConsultantButton` next to the speaker's name/email, opening the shared `ConfirmDialog`; on confirm, calls `deleteConsultant` and navigates back to `/admin/consultants` on success, or shows an inline error. |
| `src/pages/admin/ConsultantDetailPage.module.css` | Added `.titleRow`, `.deleteBtn`, `.deleteError` to lay out the new header row and style the delete button/error text. |
| `src/pages/admin/ConsultantsListPage.tsx` | Added a trailing unlabeled column with a `DeleteConsultantCell` per row (same dialog pattern); on success, removes the row from the table's local state. |
| `src/pages/admin/AdminListPage.module.css` | Added `.deleteBtn` (red-outline danger button, matching the equivalent class already used for tag/series/slot-option deletes in `UsersPage.module.css`). |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Added to `admin.consultantDetail`: `deleteButton`, `deleteDialogTitle` (interpolates the speaker's name), `deleteDialogDesc`, `deleteDialogWarning`, `deleteConfirm`, `deleting`, `errorDelete`. Reused the existing `admin.phase.cancel` key for the dialog's cancel button. |

**Tests:** `backend/tests/Feature/AdminControllerTest.php` — added `test_admin_can_delete_a_consultant_and_its_profile_topic_and_time_slots_are_removed` (creates a consultant with a profile, topic and time slot, deletes it, asserts all four rows are gone but the unrelated tag survives), `test_deleting_a_consultant_without_a_profile_or_topic_still_succeeds`, `test_non_admin_cannot_delete_a_consultant` (403, row untouched), and `test_deleting_a_non_consultant_user_via_the_consultant_endpoint_returns_404`. Full backend suite: `php artisan test` → 178/178 passing (was 174 before this task's 4 new tests). Frontend: `tsc --noEmit`, `oxlint src` (same 4 pre-existing warnings in untouched files, no new ones), and `npm run build` all pass. Not checked in a running browser — no dev stack up in this environment.

---

## Task — Placeholder example text on the "current situation" profile field ✅

**Done:**

Added the requested placeholder text to the "Meine aktuelle Situation" / "Ma situation actuelle" textarea on the speaker's own profile form, giving examples of what to write there. Scoped narrowly to just this field, since it's the only one the task named explicitly — the career-path and why-this-career fields right next to it were left untouched rather than guessing at example text for them too.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/ConsultantProfilePage.tsx` | `current-situation` textarea now has a `placeholder` using the new `profile.fieldCurrentSituationPlaceholder` key. |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Added `profile.fieldCurrentSituationPlaceholder`: DE "z.B. 3. Semester Humanmedizin / In Ausbildung bei Firma X / angestellt bei Y" (exact wording from the request); FR "p.ex. 3e semestre de médecine / en apprentissage chez l'entreprise X / employé·e chez Y". |

**Verification:** `tsc --noEmit`, `oxlint`, and `npm run build` all pass. Copy-only change, not checked in a running browser.

---

## Task — In-place tag editing in the admin speakers overview ✅

**Done:**

The admin's speakers overview (`/admin/consultants`) showed each speaker's talk tag as plain read-only text. The topics overview (`/admin/topics`) already had an in-place editor for this — a pencil-icon button that expands into a select + save/cancel row — added in an earlier task. Reused that exact pattern here so admins can change a speaker's tag directly from the speakers list, without navigating to the topics page or the speaker's own detail page.

Speakers without a topic yet (haven't filled in their talk) show a plain "—", since there's no topic id to attach a tag to.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/admin/ConsultantsListPage.tsx` | Added `TagCell`/`EditableTagCell` (mirroring `TopicsListPage.tsx`'s `TagCell`, adapted for `AdminConsultantTopic`'s nullable `tag` and the fact that a speaker may have zero topics — split into a thin wrapper that renders "—" for `undefined` and an inner component that only ever receives a defined topic, since TypeScript doesn't narrow an optional parameter across the nested `handleSave`/`handleCancel` closures). Fetches tags via the already-existing `fetchAdminTags()`; saves via the already-existing `updateTopicTag()`. `ConsultantTable` now holds its own `consultants` state (was a direct `use(dataPromise)` read) so a tag change can update the row in place without a refetch. |

No backend changes — `/admin/tags` and `POST /admin/topics/{id}/tag` already existed and are reused as-is.

**Verification:** `tsc --noEmit`, `oxlint`, and `npm run build` all pass (no new warnings). Not checked in a running browser.

---

## Task — Fix Du/Sie inconsistency in the slot-selection hint; reposition the in-person-only hint ✅

**Done:**

Two follow-up fixes to the previous task's new slot-selection hint, reported directly by the user:

1. The German text added for `session.sectionSlotsHint` ("Bitte geben Sie an, zu welchen Zeiten Sie anwesend sein werden. Wählen Sie dazu mindestens ein Zeitfenster aus.") used the formal "Sie" address, while every other speaker-facing German string in this app (`inPersonOnlyHint`, `noSessionConfigured`, `consultantIntro`, etc.) consistently uses informal "du"/"dein". Reworded to "Bitte gib an, zu welchen Zeiten du anwesend sein wirst. Wähle dazu mindestens ein Zeitfenster aus." — lowercase "du", matching the casing already used in the neighboring `inPersonOnlyHint` string. (The French version was checked too: `consultantIntro`/`sectionSlotsHint` and friends consistently use formal "vous" in French, so no French change was needed — it was already consistent.)
2. The in-person-only hint (`inPersonOnlyHint`/`inPersonOnlyHintContact`) sat above the time-slot checkboxes; moved it to sit between the slot selection and the Save button in `SessionForm` (and, for visual consistency between the editable and read-only variants, to the equivalent position — after the slot list — in `SessionReadOnly`, which has no Save button but otherwise mirrors the same layout).

**Frontend:**

| File | Change |
|---|---|
| `src/i18n/de.ts` | `session.sectionSlotsHint` reworded to use "du" instead of "Sie". |
| `src/pages/ConsultantSessionPage.tsx` | In both `SessionForm` and `SessionReadOnly`, moved the in-person-only hint paragraph from before the slot-group list to after it. |

**Verification:** `tsc --noEmit`, `oxlint` (same pre-existing warnings elsewhere, nothing new), and `npm run build` all pass. Copy/layout-only change, not checked in a running browser.

---

## Task — Drop subheadings from the speaker's own talk/profile form; reword the slot-selection hint ✅

**Done:**

To make the speaker's own talk ("Mein Vortrag") and profile ("Mein Profil") forms more compact vertically, removed the subheadings separating their sections ("Vortragsdetails", "Zeitfenster", "Profilfoto", "Persönliche Informationen", "Laufbahn", "Einwilligungen") — the fields now follow each other directly, grouped only by spacing, no heading text. Also replaced the terse "Mindestens eines auswählen." hint above the time-slot checkboxes with a fuller explanation of what the field is for.

Scope: only the speaker's own pages (`ConsultantSessionPage.tsx`'s `SessionForm`/`SessionReadOnly`, embedded in the speaker's dashboard, and `ConsultantProfilePage.tsx`'s `ProfileForm`). The admin's view of a speaker (`src/pages/admin/ConsultantDetailPage.tsx`) has its own independent markup using the same section/hint translation keys and was deliberately left untouched — the TODO specifically asked for the "Referenten-Ansicht" (the speaker's own view), matching how an earlier task in this same session also scoped a UI change to the speaker's own dashboard rather than the admin's view of them.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/ConsultantSessionPage.tsx` | Removed the `{t('session.sectionDetails')}` and `{t('session.sectionSlots')}` heading `<p>`s from both `SessionForm` and `SessionReadOnly`. |
| `src/pages/ConsultantProfilePage.tsx` | Removed the `{t('profile.sectionPhoto')}`, `{t('profile.sectionPersonal')}`, `{t('profile.sectionCareer')}`, `{t('profile.sectionConsent')}` heading `<p>`s from `ProfileForm`. |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | `session.sectionSlotsHint` reworded from "Mindestens eines auswählen."/"Sélectionner au moins un." to the fuller "Bitte geben Sie an, zu welchen Zeiten Sie anwesend sein werden. Wählen Sie dazu mindestens ein Zeitfenster aus."/"Veuillez indiquer à quels moments vous serez présent. Sélectionnez pour cela au moins un créneau horaire." The `section*` title keys themselves were left in place — `ConsultantDetailPage.tsx` (admin) still renders them. |

**Verification:** `tsc --noEmit`, `oxlint` (same 4 pre-existing warnings elsewhere, nothing new), and `npm run build` all pass. Layout-only change, not checked in a running browser.

---

## Task — Remove "request invitation" mailto link from the speaker login page ✅

**Done:**

Now that speakers can self-register (previous task), the "Einladung anfragen" mailto link on the login page's consultant tab is redundant — per the user, an admin asked for an invitation would just send back the self-registration link anyway. Removed it; the footer now only shows the existing "Noch keine Zugangsdaten?" lead-in followed directly by the "Jetzt registrieren" self-registration link, with no dependency on whether `event_manager_email` is configured.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/LoginPage.tsx` | Consultant-tab footer simplified: dropped the `config.event_manager_email`-gated mailto link and the "Oder:" connector text; now always renders `{t('login.invitationOnly')} <Link to="/register">{t('login.selfRegisterLink')}</Link>`. |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Removed the now-unused `login.requestInvitation` and `login.selfRegisterPrompt` keys (only consumer was the removed markup). |

**Verification:** `tsc --noEmit`, `oxlint` (same 4 pre-existing warnings elsewhere, nothing new), and `npm run build` all pass. Not checked in a running browser.

---

## Task — Style the salutation/language select boxes on the self-registration form ✅

**Done:**

The salutation ("Anrede") and native-language ("Muttersprache") dropdowns on the speaker self-registration page were unstyled raw `<select>` elements — the shared auth-page stylesheet only had rules for `input`, not `select`, so they looked out of place next to the styled text fields.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/LoginPage.module.css` | `.field input` / `.field input:focus` rules extended to also match `.field select`, giving dropdowns the same border, radius, padding, focus ring, background and font as the text inputs. This stylesheet is shared by `LoginPage.tsx`, `AdminLoginPage.tsx`, `EmailVerifiedPage.tsx` and `RegisterPage.tsx`, so the fix applies consistently everywhere, not just on the registration form. |

**Verification:** `tsc --noEmit`, `oxlint`, and `npm run build` all pass. CSS-only change, not verified in a running browser (no dev stack up in this environment).

---

## Task — Self-registration for speakers, linked from the login page ✅

**Done:**

Speaker (consultant) accounts could previously only be created by an admin invitation (single or bulk CSV) — there was no way for a speaker to sign themselves up. A dormant, unlinked self-registration backend route (`POST /api/auth/register`) and frontend page (`/register`) already existed in the codebase from earlier scaffolding, but they only captured a single `name` field (no salutation/first name/last name/language) and created no `ConsultantProfile`, so a self-registered account looked structurally different from an invited one, and the page wasn't reachable from anywhere in the UI. This task finishes that flow and wires it up: the registration form now captures the same fields the admin's invitation form does (salutation, first name, last name, email, language, password), creates a matching `ConsultantProfile` row immediately (so the account looks identical to an invited-and-activated speaker from the moment of registration), sends a language-sensitive verification email (German or French, depending on what the registrant picked — previously hard-coded to German), and the login page's speaker tab now links to `/register` as well as the pre-existing "request invitation" mailto link.

No approval step was added — per the task wording ("allow general registration", no mention of admin approval) a self-registered account becomes active as soon as the registrant clicks the verification link in their email, exactly like an invited speaker becomes active by setting their password. This also means the existing admin "status" column (derived purely from `email_verified_at IS NOT NULL`, no separate flag) needed no changes — self-registered accounts show up as pending/activated the same way invited ones do.

**Backend:**

| File | Change |
|---|---|
| `backend/app/Http/Controllers/Auth/RegisterController.php` | Validation extended from `name`/`role` to `salutation` (`Rule::in(AdminInviteController::SALUTATIONS)`), `first_name`, `last_name`, `email` (unique), `password` (confirmed, min:8), `language` (`Rule::in(AdminInviteController::LANGUAGES)`) — mirrors the admin invite form's fields. Role is now hard-coded to `consultant` (this endpoint is consultant-only; the `role` input was dropped). Creates the `User` and a matching `ConsultantProfile` (salutation, language, first/last name) inside a `DB::transaction`, then sends the verification email in the registrant's chosen language. |
| `backend/app/Notifications/VerifyEmailNotification.php` | Now takes a `$language` constructor argument (default `'de'`) and renders a French verification email (subject/greeting/line/action/footer) when `language === 'fr'`, instead of always German. |
| `backend/app/Models/User.php` | `sendEmailVerificationNotification()` gained an optional `?string $language = null` parameter, falling back to `$this->consultantProfile?->language ?? 'de'` when not passed explicitly (e.g. `ResendVerificationController`'s call site, unchanged, still works and now picks up the user's actual saved language instead of always German). |

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/api/auth.ts` | `register()` now takes a single `RegisterPayload` object (`salutation`, `first_name`, `last_name`, `email`, `password`, `password_confirmation`, `language`) instead of positional `name`/`role` args. |
| `frontend/src/pages/RegisterPage.tsx` | Form fields changed from a single "full name" input to `salutation` (dropdown, reusing `SALUTATION_OPTIONS` from `api/invite.ts`), `first_name`, `last_name`, `email`, `language` (dropdown, reusing `LANGUAGE_OPTIONS`), `password`, `password_confirmation` — the same set of fields (and the same dropdown option source) the admin's single-invite form uses. Added a `register.subtitle` line under the page title. |
| `frontend/src/pages/LoginPage.tsx` | The consultant tab's footer (previously only shown when an `event_manager_email` was configured, with just the "request invitation" mailto link) now always renders, keeping the existing mailto link when `event_manager_email` is set and adding a new `<Link to="/register">` ("Jetzt registrieren" / "S'inscrire maintenant") right next to it — so self-registration is discoverable even on installs that haven't configured an event manager email. |
| `frontend/src/i18n/de.ts`, `frontend/src/i18n/fr.ts` | `register.*`: replaced the unused `labelName` with `labelSalutation`, `labelSalutationPlaceholder`, `labelFirstName`, `labelLastName`, `labelLanguage`; added `register.subtitle`. `login.*`: added `selfRegisterPrompt` ("Oder:" / "Ou :") and `selfRegisterLink` ("Jetzt registrieren" / "S'inscrire maintenant"). |

No new route was needed on the frontend — `/register` already existed in `App.tsx` from the dormant feature, just unlinked; it's now the self-registration URL referenced by this task.

**Tests:** `backend/tests/Feature/RegisterControllerTest.php` rewritten/extended for the new payload shape: creating a consultant also creates a matching `ConsultantProfile` with the submitted salutation/language/names (and the account stays unverified until the email link is clicked); the verification email is German by default and French when `language: 'fr'` is submitted; duplicate email, password-confirmation mismatch, invalid `language`, and invalid `salutation` are all rejected with 422s. Full backend suite: `php artisan test` → 174/174 passing. Frontend: `tsc --noEmit`, `oxlint src` (same 4 pre-existing warnings in untouched files, no new ones), and `npm run build` all pass. Not checked against a live/running dev stack — the docker stack wasn't up in this environment — so the new registration form and login-page link were verified via the type checker and build output, not a browser screenshot.

---

## Task — Video-conference participation removed; in-person only, with organizer contact hint ✅

**Done:**

Speakers (consultants) could previously offer their talk either "in person" or "via video conference" — each admin-defined presentation time slot produced two selectable checkbox options, `in_person_{id}` and `video_{id}`. Per request, video conference participation is no longer allowed: only the in-person option remains selectable, both for new submissions (backend validation) and in the UI (the "Per Videokonferenz"/"Par visioconférence" checkbox group is gone). A hint now tells speakers that if in-person attendance isn't possible, they should contact the organizing team — reusing the existing "event manager" email address (`event_manager_email`, already configured by the admin and used for invitation replies) when one is set, falling back to a generic "contact the organizing team" sentence otherwise.

There was no dedicated DB column for the participation mode — it was encoded purely as a string prefix inside the `topics.selected_slots` JSON array, with `SlotOption::validSlotIds()` (backend) and `buildSlotGroups()` (frontend) as the two places generating/validating `in_person_*`/`video_*`/`reception_*` ids. Removing the choice there was the smaller, safer change compared to any schema change — no column to drop. A one-off data migration converts any already-persisted `video_{id}` entries in `topics.selected_slots` to the matching `in_person_{id}` (deduplicating if that slot was already separately selected), so existing speakers who had picked "video" keep that time slot instead of silently losing it.

**Backend:**

| File | Change |
|---|---|
| `app/Models/SlotOption.php` | `validSlotIds()` no longer emits `video_{id}` for presentation slots — only `in_person_{id}` (and `reception_{id}` for reception slots, unchanged). This alone makes the existing `Rule::in(SlotOption::validSlotIds())` validation in `ConsultantSessionController::update` reject any `video_*` id with a 422, no controller change needed. |
| `database/migrations/2026_10_09_100000_remove_video_slot_selections_from_topics.php` | New data migration — rewrites any `video_{id}` string inside every topic's `selected_slots` to `in_person_{id}`, deduplicating. `down()` is a documented no-op (the video/in-person distinction isn't recoverable). |
| `database/seeders/SpeakerSeeder.php`, `database/seeders/TestDataSeeder.php` | Their `slotTimes()` helpers (used to generate realistic seed data) no longer produce `video_{id}` entries, matching the new `validSlotIds()` scheme. |
| `tests/Feature/AdminSlotOptionControllerTest.php` | Updated `test_valid_slot_ids_cover_presentation_slots_twice_and_reception_slots_once` (renamed to `..._once_in_person_only_and_reception_slots_once`) to assert `video_{id}` is **not** in the valid id list and the count dropped from 3 to 2. |

**Frontend:**

| File | Change |
|---|---|
| `src/api/session.ts` | `buildSlotGroups()` no longer builds the `video` group — only `in_person` and `reception` remain. Updated the function's doc comment accordingly. |
| `src/pages/ConsultantSessionPage.tsx` | `SessionForm` and `SessionReadOnly` both take a new optional `eventManagerEmail` prop and render a hint line (`session.inPersonOnlyHint` / `session.inPersonOnlyHintContact`) above the slot groups, explaining participation is in-person only and naming the organizer contact email when configured. `SessionPageContent` now passes `config.event_manager_email` through to both. |
| `src/pages/DashboardPage.tsx` | `SessionTabContent` (the embedded version of the same form/read-only view on the speaker's own dashboard) gained the same `eventManagerEmail` prop, threaded from the already-fetched `config.event_manager_email`. |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Removed the now-unused `session.slotGroupVideo` key ("Per Videokonferenz um" / "Par visioconférence à"). Added `session.inPersonOnlyHint` and `session.inPersonOnlyHintContact` (the latter interpolates `{{email}}`) in both languages. |

The admin's own per-speaker detail view (`src/pages/admin/ConsultantDetailPage.tsx`) and the student's expanded-talk view (`src/pages/SelectTagsPage.tsx`) both call the same `buildSlotGroups()` and so automatically stopped offering/showing the video option too; neither needed the contact hint since it's only actionable by the speaker themselves, so that prop was left unset there (it's optional).

**Tests:** Added `test_video_participation_slots_are_no_longer_accepted` to `tests/Feature/ConsultantSessionControllerTest.php` (posting `selected_slots: ["video_{id}"]` now 422s and nothing is persisted), and a new `tests/Feature/RemoveVideoSlotSelectionsMigrationTest.php` verifying the data migration rewrites a legacy `video_{id}` selection to `in_person_{id}` and deduplicates against an already-selected `in_person_{id}` for the same slot. Full backend suite: `php artisan test` → 168/168 passing (was 166 before the two new tests, net of the one renamed/adjusted assertion). Frontend: `tsc --noEmit`, `oxlint src` (no new warnings — all four pre-existing warnings are untouched files/lines), and `npm run build` all pass. Not checked against a live/running dev stack — the docker stack wasn't up in this environment — so the migration was only exercised against the PHPUnit sqlite test database, not the real dev DB.

---

## Task — Speaker dashboard: single-page view replaces session/profile tabs ✅

**Done:**

On their own dashboard, speakers (consultants) previously saw their talk ("Mein Vortrag") and profile ("Mein Profil") behind a clickable tab switcher, one hidden at a time. Per request, this is now a single scrollable page showing both sections at once, each under its own heading — no tab state, nothing hidden.

**Frontend:**

| File | Change |
|---|---|
| `src/pages/DashboardPage.tsx` | `ConsultantTabs` (tab-bar state, click handlers) replaced with `ConsultantSections`, which renders both `SessionTabContent` (under an `{t('session.title')}` heading, "Mein Vortrag"/"Ma session") and `ProfileTabContent` (under `{t('profile.title')}`, "Mein Profil"/"Mon profil") one after another, each in its own `Suspense` boundary so one section's data fetch doesn't block the other's render. The `ConsultantTab` union type and `activeTab` state are gone. During the conference phase the talk section still renders read-only (`SessionReadOnly`) exactly as before — only the tab switching went away. |
| `src/pages/DashboardPage.module.css` | Removed the now-unused `.tabs`/`.tab`/`.tabActive` rules (only consumer was the removed tab bar); added `.sectionHeading` (bordered section title, used for both "Mein Vortrag" and "Mein Profil") with `:first-of-type` getting a smaller top margin to sit closer to the intro text above it. |

The admin's own view of a speaker (`src/pages/admin/ConsultantDetailPage.tsx`) still uses tabs — the TODO only asked to change the speaker's *own* dashboard, not the admin detail page, so that one was left as-is.

**Verification:** `tsc --noEmit`, `oxlint`, and `npm run build` all pass. Not visually checked in a running browser — this is a layout-only change with no backend involved, and starting the full docker stack (DB, LDAP, backend) felt disproportionate for it; worth a quick look next time the dev server is up.

---

## Task — Design change: students now prioritize tags instead of individual talks ✅

**Done:**

Students no longer pick their top 4–6 talks directly. Instead they pick and prioritize up to 6 **tags** (the same categories consultants tag their talks with, e.g. "L", "ES"); the list + two-column drag-and-drop selection view works exactly as before, just with tags as the item type instead of talks. The talk-level pick is deferred to a later assignment step (not part of this task).

This reuses the `student_tag_preferences` table (`tag_id`, `priority`, `is_assigned`) and `User::tagPreferences()` relation, which already existed unused in the codebase from earlier scaffolding — no new schema was needed for the preference data itself.

**Backend:**

| File | Change |
|---|---|
| `app/Http/Controllers/StudentSelectionController.php` | Now reads/writes `tag_ids` (was `topic_ids`) against `$user->tagPreferences()` (was `$user->talkSelections()`); validates against `exists:tags,id` (was `exists:topics,id`); saves 1-indexed `priority` (was 0-indexed `position`) |
| `app/Http/Controllers/StudentTagController.php` | New — `GET /api/student/tags`, lists all tags with `topics_count` and the nested `topics` (id, title, consultant name) so the selection page can show what's behind each tag |
| `app/Models/StudentSelection.php` | Deleted — superseded by the existing `StudentTagPreference` model |
| `app/Models/User.php` | Removed the now-unused `talkSelections()` relation |
| `routes/api.php` | Added `GET /api/student/tags`; updated the group comment |
| `database/migrations/2026_08_16_100000_drop_student_selections_table.php` | Drops the now-unused `student_selections` table (data was talk picks, no longer meaningful under the new design) |
| `lang/{de,fr}/messages.php` | `selection_only_during_selection_phase` wording now refers to tags |

**Frontend:**

| File | Change |
|---|---|
| `src/api/studentSelection.ts` | `StudentSelectionData.tag_ids` (was `topic_ids`); `MIN_TAG_SELECTIONS`/`MAX_TAG_SELECTIONS` (was `..._TALK_...`; dropped the already-unused `RECOMMENDED_TALK_SELECTIONS`) |
| `src/api/studentTags.ts` | New — `fetchStudentTags()`, `StudentTag` type |
| `src/pages/SelectTagsPage.tsx` (was `SelectTalksPage.tsx`) | Same two-column layout, expand-to-see-detail, drag-and-drop-to-reorder interaction as before, now built on tags: the available/selected rows show the tag name and its talk count; expanding a row shows the tag's description (if any) and the list of talks currently filed under it. **Follow-up (same task, caught by the user during review):** the initial version only showed each talk's title + consultant name inside the expanded tag, with no way to see the talk itself — clicking a talk there now opens the same Vortrag/Profil tab detail view (description, time slots, room, consultant profile) that existed on the old talk-first page, so browsing a talk's full detail still works, just reached by expanding its tag first. Needed `fetchStudentTopics()` and `fetchSlotOptions()` back on this page (fetched alongside the tags) purely to resolve that nested detail view; the tag list/selection itself is unaffected |
| `src/pages/SelectTagsPage.module.css` (was `SelectTalksPage.module.css`) | Same styles; reuses the existing `.topicRow`/`.topicDetail`/tab/profile classes for the nested talk-detail view, no new classes needed |
| `src/App.tsx`, `src/pages/DashboardPage.tsx` | Route `/select-talks` → `/select-tags`; `selection.topic_ids` → `selection.tag_ids` |
| `src/i18n/{de,fr}.ts` | Renamed/reworded the selection-page and dashboard-summary strings from talk wording to tag wording (`selectTagsButton`, `availableTagsTitle`, `selectedTagsHint`, `selectionNoTags`, etc.); added `tagTopicsCount` (pluralized) and `tagNoTopicsYet` |

**Tests:** `tests/Feature/StudentSelectionControllerTest.php` rewritten for tags (`makeTags()` instead of `makeTopics()`, asserts against `student_tag_preferences`); new `tests/Feature/StudentTagControllerTest.php` covers the listing endpoint (topic count/nesting, non-student access denied). Full backend suite (155 tests) passes. Frontend: `tsc --noEmit` and `oxlint` clean, `npm run build` succeeds.

---

## Task — Selection-phase hint targets a recommended 4, not the save-minimum of 1; French wording fixed ✅

**Done:**

Two fixes reported directly by the user after trying the previous selection-phase dashboard change:

1. The "still need N more talks" hint on the dashboard used `MIN_TALK_SELECTIONS` (1 — the actual hard save-minimum, lowered from 4 in an earlier task) to decide when to show/hide itself, so it disappeared the moment a student picked even one talk. Confirmed with the user this was wrong: the hint should keep nudging students toward a recommended 4 picks, independent of the lower technical save-minimum (which stays at 1 — you can still save with fewer, the hint just keeps encouraging more).
2. The French text I'd added in the previous task used "conférence(s)" for individual talks (e.g. "tu choisis tes conférences préférées", "sélectionné {{count}} conférences"). Per the user: the whole event is the "conference"/"forum", its individual components are "talks" — in this app's established French vocabulary, that's "exposé(s)" (already used everywhere else: "Sélectionner les exposés", "Exposés disponibles", etc.), not "conférence(s)" or "session(s)". Fixed all of the newly-added strings, plus two pre-existing ones with the same mismatch (`prepIntro`'s "Des conférences passionnantes…", `selectionMissingHint`'s "sessions", `selectionNoTopics`'s "session") to consistently say "exposé(s)". Left every other use of "conférence" alone — those correctly refer to the event/phase itself (`phaseConference`, `prepConferenceInfo`, `consultantPhaseConference`, etc.), not individual talks.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/api/studentSelection.ts` | New `RECOMMENDED_TALK_SELECTIONS = 4`, alongside the existing `MIN_TALK_SELECTIONS`/`MAX_TALK_SELECTIONS` |
| `frontend/src/pages/DashboardPage.tsx` | `StudentSelectionSummary`'s `missing` calculation now uses `RECOMMENDED_TALK_SELECTIONS` instead of `MIN_TALK_SELECTIONS` |
| `frontend/src/i18n/fr.ts` | `selectionPhaseInfo`/`selectionPhaseInfoNoEnd`/`selectionPhaseInfoUnknown`/`selectionCount`/`selectionCountNone`/`prepIntro`/`prepSelectionInfo`/`selectionMissingHint`/`selectionNoTopics`: "conférence(s)"/"session(s)" → "exposé(s)" wherever referring to an individual talk |

Noted but out of scope for this fix (flagged to the user, not changed): the `session.*` i18n namespace (used on the consultant's own talk-management page, e.g. `session.title: 'Ma session'`) is itself named after "session" in French while the German equivalent says "Vortrag" ("Mein Vortrag") — a similar terminology mismatch, but a much larger rename touching `ConsultantSessionPage.tsx` and several admin pages, and not what was reported here.

No backend changes. Verified with `tsc --noEmit` and `oxlint` (clean, no new warnings). Verified live against the running dev stack with scripted Playwright runs: temporarily flipped `current_phase` to `selection` via `php artisan tinker`, confirmed `student1`/`student123` (Anna Weber, 3 pre-existing selections) now sees "Noch 1 Vorträge bis zur Mindestauswahl." (previously hidden entirely, since 3 ≥ the old threshold of 1); confirmed `student2`/`student123` (Lukas Frei, 0 selections) in French sees "exposés" throughout ("tu choisis tes exposés préférés…", "Tu n'as encore sélectionné aucun exposé.", "Encore 4 exposés jusqu'au minimum requis."). Flipped `current_phase` back to `preparation` afterward to restore the dev DB's original state; no student selection data was modified.

---

## Task — Student dashboard banner now shows on every phase, not just preparation ✅

**Done:**

The full-width banner image at the top of the student dashboard card only rendered in the preparation-phase branch (added back when the card only had one visual design). It's now rendered identically at the top of all three phase branches (preparation, selection, conference).

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/DashboardPage.tsx` | Added `<img className={styles.banner} src={mainImage} alt="" />` as the first element in the selection-phase and conference-phase `StudentDashboard` branches, matching the existing preparation-phase markup |

No backend/CSS changes — `.banner` already handled full-bleed sizing generically. Verified with `tsc --noEmit` and `oxlint` (clean, no new warnings). Verified live against the running dev stack with scripted Playwright runs: temporarily flipped `current_phase` to `selection` then `conference` via `php artisan tinker`, confirmed via screenshot that the banner renders identically above the greeting in both phases for a seeded LDAP student (`student3`/`student123`). Flipped the phase back to `preparation` afterward to restore the dev DB's original state.

---

## Task — Selection-phase dashboard card: phase dates, selection count, wider card ✅

**Done:**

The selection-phase dashboard card previously showed only a terse one-line label ("Auswahlphase — wähle deine Lieblingsthemen") with no context. It now explains, in one paragraph, that the selection phase started on `selection_phase_start` and runs until `conference_phase_start` (both admin-configured, falling back to date-less phrasing if either is unset — mirroring the existing preparation-phase pattern), followed by a line stating how many talks the student has already picked, and — unchanged in substance — the existing "still need N more" hint while under the minimum. The card itself (shared by all three student phases, plus the admin dashboard) is also about a third wider (480px → 640px) to comfortably fit this longer explanatory text.

**Bug found and fixed along the way:** verifying this live in a real browser (via a scripted Playwright session — something prior tasks touching this exact card note wasn't available to them, e.g. the original "Hint for remaining talk picks" task explicitly says "No browser available in this environment to visually confirm rendering") surfaced a pre-existing infinite-refetch loop: `GET /api/student/selection` fired continuously, 50+ times per second, the entire time the selection-phase card was mounted. Root cause: the old `StudentSelectionMissingHint` component both created its data promise via `useState(fetchStudentSelection)` *and* was itself the direct child of the `<Suspense>` boundary it suspended. Every time that promise resolved, React's retry remounted the same component fresh, re-running the `useState` initializer, creating a new promise, suspending again — forever. This is exactly the failure mode the "promise-in-parent/`use()`-in-child" convention (already used correctly elsewhere in this file, e.g. `ConsultantTabs` → `SessionTabContent`) exists to avoid, but this one component predated/missed that convention. Fixed by hoisting the `useState(fetchStudentSelection)` call up into `StudentDashboard` (which sits outside the inner Suspense and is never itself remounted by it) and passing the resulting promise down as a prop.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/DashboardPage.tsx` | `StudentDashboard` now creates `selectionPromise` via `useState(fetchStudentSelection)` at its own top level (alongside the existing `configPromise` `use()`) and passes it into `StudentSelectionSummary` (renamed from `StudentSelectionMissingHint`) as a prop; that component no longer creates its own promise, only consumes it via `use()` — fixing the refetch loop. It now also renders the phase-dates paragraph and the "already selected" count line, in addition to the pre-existing missing-count hint |
| `frontend/src/pages/DashboardPage.module.css` | `.card` widened from `max-width: 480px` to `640px` |
| `frontend/src/i18n/de.ts`, `fr.ts` | Removed unused `dashboard.phaseSelection`; added `selectionPhaseInfo`/`selectionPhaseInfoNoEnd`/`selectionPhaseInfoUnknown` (date-aware phase explanation, bolded dates via `Trans`) and `selectionCount`/`selectionCountNone` (already-selected count) |

No backend changes — `selection_phase_start`/`conference_phase_start`/`GET /api/student/selection` were already available. Note: the TODO text says "if it's still less than 4, add a hint" — the actual configured minimum (`MIN_TALK_SELECTIONS`) is 1, not 4 (lowered in an earlier task); used the live constant rather than hardcoding a stale "4" to avoid contradicting the app's actual save-eligibility rule. Verified with `tsc --noEmit` and `oxlint` (clean, no new warnings). Verified live against the running dev stack with scripted Playwright runs: temporarily flipped `current_phase` to `selection` via `php artisan tinker`, confirmed via screenshot that `student3`/`student123` (0 selections) sees the dated explanation, "Du hast noch keine Vorträge ausgewählt.", and the "Noch 1 Vorträge…" hint; confirmed `student1`/`student123` (3 selections, seeded from earlier testing) sees "Du hast bereits 3 Vorträge ausgewählt." with no hint pill; confirmed via response-counting that `GET /api/student/selection` now fires exactly twice per load (React StrictMode's expected double-invoke) instead of looping. Flipped `current_phase` back to `preparation` afterward to restore the dev DB's original state; made no changes to any student's actual selection rows.

---

## Task — Student dashboard greeting: first-name-only, time-of-day salutation, no role badge ✅

**Done:**

Three related greeting-area cleanups on the dashboard cards:

1. Students are now greeted by only their first given name instead of their full `name` (which, depending on LDAP `displayName`/`cn` or CSV import, can be a multi-part string like "Christian Peter Müller"). Extraction splits on whitespace only, so hyphenated names (e.g. "Anna-Lena") stay intact as a single token.
2. The student greeting no longer duplicates "welcome"/"willkommen"/"bienvenue" against `dashboard.prepIntro` (which already opens with "Willkommen beim Forum der Berufe!" / "Bienvenue au Forum des métiers !"). The greeting heading is now a time-of-day salutation (Guten Morgen/Tag/Abend in German; Bonjour/Bonsoir in French — French doesn't distinguish morning from midday in common usage) followed by the first name, used across all three student dashboard phases (preparation, selection, conference), not just the preparation card.
3. The small uppercase role badge ("Schüler"/"Referent"/"Administrator") in the top-left of every dashboard card is removed for all three roles — it was purely decorative and the surrounding heading already makes the context clear.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/utils/getFirstName.ts` (new) | `getFirstName(fullName)` — trims and returns the first whitespace-delimited token |
| `frontend/src/utils/timeOfDay.ts` (new) | `getTimeOfDay(date?)` — returns `'morning' \| 'day' \| 'evening'` from the hour (`<12`/`<18`/else) |
| `frontend/src/pages/DashboardPage.tsx` | `StudentDashboard` now computes one `greeting` string (via a `STUDENT_GREETING_KEYS` lookup + `getFirstName`) shared by all three phase branches instead of three separate `t('dashboard.greetingStudent', { name })` calls; all `roleTag` divs removed from `StudentDashboard`, `ConsultantDashboard`, and `AdminDashboard` |
| `frontend/src/pages/DashboardPage.module.css` | `.roleTag` and its `[data-role=...]` variants removed |
| `frontend/src/i18n/de.ts`, `fr.ts` | `dashboard.greetingStudent` replaced with `greetingStudentMorning`/`greetingStudentDay`/`greetingStudentEvening`; `dashboard.roleStudent`/`roleConsultant`/`roleAdmin` removed (no longer referenced); `prepIntro`'s opening line de-duplicated ("Herzlich willkommen…" → "Willkommen…" in German; French already said "Bienvenue…" only once) |

No backend changes. Verified with `tsc --noEmit` and `oxlint` (both clean, no new warnings). Verified live against the running dev stack with a scripted Playwright run: logged in as seeded LDAP students (`student1` = "Anna Weber", `student2` = "Lukas Frei") and confirmed via screenshot the German dashboard reads "Guten Morgen, Anna!" and, after switching the language, the French one reads "Bonjour, Lukas !" (both correctly first-name-only, no residual role badge, no console errors); also logged in as `admin@example.com`/`password` and confirmed "Hallo, Administrator." renders cleanly with the badge gone and no layout regression. The multi-given-name/hyphenation logic itself (no seeded student has one) was additionally verified directly against `getFirstName`'s exact logic: `"Christian Peter Müller"` → `"Christian"`, `"Anna-Lena Müller"` → `"Anna-Lena"`.

---

## Task — `/select-talks` redirects to the dashboard when visited during the preparation phase ✅

**Done:**

Nothing previously stopped a student from navigating straight to `/select-talks` by URL during the preparation phase — the dashboard just didn't link there yet (only the selection-phase branch renders that button), but the route itself had no phase guard, only `RequireAuth`. Saving would still correctly 403 server-side (`StudentSelectionController::update()` already gates on `AppSetting::isSelectionPhase()`), but the page itself — topic list, expandable talk/profile details — was fully visible and interactive. It now redirects to `/dashboard` before rendering anything if the app is still in the preparation phase.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` | `SelectTalksPage` now fetches `AppConfig` first (`useState(fetchConfig)` in the parent, `use()` in a new child `SelectTalksPageContent`, mirroring the established promise-in-parent/`use()`-in-child pattern used elsewhere in this codebase to avoid the StrictMode double-fetch bug); `SelectTalksPageContent` renders `<Navigate to="/dashboard" replace />` when `config.current_phase === 'preparation'` instead of the page shell/topic browser |

No backend changes — this is a frontend-routing gap only (the underlying `GET`/`POST` endpoints were already correctly gated or harmless to read). Verified with `tsc -b`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with a scripted Playwright run: logged in as the seeded LDAP student (`student1`/`student123`) while the dev DB was in the `preparation` phase, navigated directly to `/select-talks`, and confirmed the browser lands on `/dashboard` instead with no console errors. Then temporarily flipped `current_phase` to `selection` via `php artisan tinker` and confirmed `/select-talks` renders normally (screenshotted, showing the existing seeded selection intact) — no regression — before flipping the phase back to `preparation` to restore the dev DB's original state.

---

## Task — Student dashboard: full-width banner placeholder at the top of the preparation-phase card ✅

**Done:**

A generic, full-bleed banner image (no card padding around it) now sits above the role tag on the student dashboard's preparation-phase card, ready for the real event banner to be dropped in later.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/assets/dashboard-banner-placeholder.svg` (new) | Placeholder gradient SVG with a "Banner placeholder" label — swap this file for the real banner asset later |
| `frontend/src/pages/DashboardPage.tsx` | `StudentDashboard`'s preparation-phase branch renders `<img className={styles.banner} src={bannerPlaceholder} />` as the first element inside the card |
| `frontend/src/pages/DashboardPage.module.css` | `.card`/`.cardWide` gained `overflow: hidden` (so the banner's square corners get clipped to the card's own border-radius); new `.banner` (negative margins matching the card's `2.5rem 2rem` padding to bleed edge-to-edge, fixed `160px` height, `object-fit: cover`) |

Scoped to the student preparation-phase card specifically (not every dashboard card) since that's the card under discussion in the TODO list. Verified with `tsc -b`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with a scripted Playwright run: logged in as the seeded LDAP student (`student1`/`student123`), confirmed via screenshot that the banner spans the full card width with no padding and rounded top corners; also screenshotted the admin dashboard (`admin@example.com`/`password`) to confirm the shared `.card`/`overflow: hidden` change didn't clip or otherwise affect its unrelated content.

---

## Task — Student dashboard: preparation-phase greeting now explains the process, grounded in the actual phase dates ✅

**Done:**

The preparation-phase card previously showed a static one-line phase label plus a "selection phase hasn't started yet" note. It's replaced with a welcome message and a medium-length, plain-language walkthrough of the three-phase process (preparation → selection → conference), with the admin-configured `selection_phase_start`/`conference_phase_start` dates woven into the explanation of when each phase begins and what the student will do then — falling back to date-less phrasing if either date hasn't been configured yet.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/utils/formatPhaseDate.ts` (new) | `formatPhaseDate()` extracted out of `admin/EventPage.tsx` (which used it only for the phase-switcher's duration labels) so `DashboardPage.tsx` can reuse the same `D.M.YYYY H:MM` formatting for the student-facing text |
| `frontend/src/pages/admin/EventPage.tsx` | Local `formatPhaseDate` removed in favor of the shared import; behavior unchanged |
| `frontend/src/pages/DashboardPage.tsx` | `StudentDashboard`'s preparation branch builds `selectionInfo`/`conferenceInfo` (each phase's date-bearing sentence, or an "unknown date" fallback when the corresponding `AppConfig` field is `null`) and interpolates them into a new `dashboard.prepIntro` string, replacing the old `phasePreparation`/`soonToCome` lines |
| `frontend/src/i18n/de.ts`, `fr.ts` | Removed now-unused `dashboard.phasePreparation`/`soonToCome`; added `dashboard.prepIntro` (multi-line, `white-space: pre-line` via the existing `.subtitle` class) plus `prepSelectionInfo`/`prepSelectionInfoUnknown`/`prepConferenceInfo`/`prepConferenceInfoUnknown` |

No backend changes — `selection_phase_start`/`conference_phase_start` were already exposed on `GET /api/config`. Verified with `tsc -b`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with a scripted Playwright run: logged in as the seeded LDAP student (`student1`/`student123`) during the seeded `preparation` phase (which has both phase-start dates configured), confirmed via screenshot in both German and French that the welcome text renders with both dates correctly formatted and phrased in context (e.g. "Ab dem 27.7.2026 8:20 beginnt die Auswahlphase…" / "À partir du 27.7.2026 8:20 commence la phase de sélection…").

---

## Task — Language switcher and logout button now stay fixed on every page, with back buttons to their left ✅

**Done:**

Previously only `DashboardPage` rendered the language switcher and a logout button — every other page (12 admin/consultant/student pages) only had a "back to dashboard"/"back to list" link, each with its own copy-pasted header markup and CSS duplicated across five different `*.module.css` files. There was also no shared, persistent header: the bar scrolled away with the page content on every screen. This introduces one shared `TopBar` component used by all pages, rendered `position: sticky; top: 0` so it never scrolls out of view, with the (optional) back link on the left of the language switcher and logout button, matching the existing dashboard layout.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/components/TopBar.tsx` | New — renders `AppTitle`, an optional `backTo`/`backLabel` link, `LanguageSwitcher`, and a logout button (handles `useAuth().logout()` + redirect to `/login` itself) |
| `frontend/src/components/TopBar.module.css` | New — consolidates the header/appName/headerRight/backBtn/logoutBtn styles previously duplicated per page; `.header` is `position: sticky; top: 0; z-index: 100` |
| `frontend/src/pages/DashboardPage.tsx` | Header markup replaced with `<TopBar />` (no back link, since it's the home page) |
| `frontend/src/pages/admin/{ConsultantsListPage,StudentsListPage,TopicsListPage,EventPage,UsersPage,ConsultantDetailPage,InviteSpeakerPage,BulkInviteSpeakersPage,StudentImportPage}.tsx`, `frontend/src/pages/{ConsultantSessionPage,ConsultantProfilePage,SelectTalksPage}.tsx` | Header markup replaced with `<TopBar backTo="..." backLabel={t(...)} />`; now also gained the language switcher and logout button, which they lacked before |
| `frontend/src/pages/admin/AdminListPage.module.css`, `ConsultantDetailPage.module.css`, `frontend/src/pages/{DashboardPage,ConsultantSessionPage,ConsultantProfilePage,SelectTalksPage}.module.css` | Removed the now-dead `.header`/`.appName`/`.headerRight`/`.backBtn`/`.logoutBtn` rules (superseded by `TopBar.module.css`) |

Verified with `tsc -b && vite build` (clean, no errors/warnings) against the running dev stack. Verified live with a scripted Playwright run logged in as `admin@example.com`/`password`: screenshotted every admin page (`/admin/consultants`, `/admin/students`, `/admin/topics`, `/admin/event`, `/admin/users`, `/admin/invite`, `/admin/invite/bulk`, `/admin/students/import`) confirming the "← Dashboard" (or list) back link sits left of the flag switcher and logout button on all of them, collected zero console errors, and confirmed by scrolling `/admin/consultants` that the bar stays pinned to the top while the table scrolls underneath it.

---

## Task — Talk-selection page: save-status message moved back underneath the save button ✅

**Done:**

The previous round moved "Auswahl gespeichert."/error text inline next to the save button inside the flex `.footer` row to fix it sitting too close underneath. That traded one problem for another: on the narrow (360px) selection column, button + message together were too wide for the row and the button itself started wrapping onto two lines whenever the message was showing. The message now goes back to being its own line below the button — but with real vertical spacing this time (`margin-top: 0.75rem`), rather than the near-zero gap from the original complaint.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` | `successMsg`/`errorMsg` moved back out of `.footer` (now only contains the save button, so it can never wrap) to their own `<p>` elements below it |
| `frontend/src/pages/SelectTalksPage.module.css` | `.successMsg`/`.errorMsg` gained `margin: 0.75rem 0 0` for the vertical gap under the button |

Verified with `tsc --noEmit`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with a scripted Playwright run as the seeded LDAP student (`student4`/`student123`): selected a talk, clicked "Auswahl speichern", and confirmed via screenshot that the button stays on one line and "Auswahl gespeichert." appears underneath with clear spacing. Cleaned up the resulting test selection afterward via `php artisan tinker` (no "clear selection" endpoint exists given the 1-minimum).

---

## Task — Talk-selection page: tag now stacks above the title in the selection list ✅

**Done:**

One more refinement on the same row: the tag was leading the row but still sat on the same line as the title/consultant name, which meant long titles wrapped awkwardly around the fixed-width tag pill. The tag is now the first line of the info block, with the title and consultant name stacked underneath it — a proper label-then-detail layout instead of a squeezed single line.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` | `SelectedSlotRow`: tag badge moved inside `topicRowInfo`, as its first child (above title/consultant), instead of being a sibling before it |
| `frontend/src/pages/SelectTalksPage.module.css` | `.topicRowInfo` gained `align-items: flex-start` (so the tag pill hugs its own content instead of stretching to the column's full width) and `gap: 0.25rem` between its stacked children |

Verified with `tsc --noEmit`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with a scripted Playwright run as the seeded LDAP student (`student4`/`student123`): screenshotted the selection column with a long-titled talk ("Ingénieur logiciel dans une start-up") and confirmed the tag now sits on its own top line with the title wrapping cleanly beneath it, no longer squeezed. Did not click save during this check, and confirmed via `GET /api/student/selection` that no test data was left behind.

---

## Task — Talk-selection page: live UI feedback round (tag placement, save-message spacing, hint wording) ✅

**Done:**

Three quick fixes given as direct feedback while reviewing the previous round's changes on `/select-talks`:

1. In "your selection", the tag badge (just added) sat after the variable-width title/consultant block, so its horizontal position drifted row to row. It now renders right after the avatar — before the title block — so it's a fixed, left-aligned column across every row.
2. The "Auswahl gespeichert." success message rendered as its own line directly under the save button, reading as cramped. It now sits inline next to the button inside the same flex `.footer` row.
3. The available-talks hint spelled the add-icon out as the words "Plus-Symbol" — replaced with the actual "⊕" character inline, so the hint shows the real symbol instead of describing it.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` | `SelectedSlotRow`: tag badge moved to right after the avatar/placeholder, before `topicRowInfo`. Save footer: `successMsg`/`errorMsg` moved inside `.footer` (next to the button) instead of as trailing siblings below it |
| `frontend/src/i18n/de.ts`, `fr.ts` | `dashboard.availableTalksHint` now embeds "⊕" directly instead of the words "Plus-Symbol"/"icône ronde" |

No backend/CSS changes needed — `.footer` was already `display: flex; align-items: center; gap: 1rem`, so moving the message spans inside it was enough to place them beside the button.

Verified with `tsc --noEmit`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with scripted Playwright runs as a seeded LDAP student (`student4`/`student123`): screenshotted the selection column with two differently-titled talks and confirmed their tags line up in the same column; clicked "Auswahl speichern" and confirmed the success message appears beside the button rather than stacked underneath; confirmed the hint text renders the literal ⊕ character. These runs (unlike the previous round's) did click save, leaving real selections on `student4` — cleaned up afterward via `php artisan tinker` (`StudentSelection::where('student_id', 25)->delete()`, no "clear selection" endpoint exists given the 1-minimum), confirmed back to `{"topic_ids":[]}` via `GET /api/student/selection`.

---

## Task — Talk-selection page: tag shown in the selection list, "+" replaced by a circle-plus icon ✅

**Done:**

Two more small follow-ups to the same page:

1. The "your selection" column's rows showed avatar/title/consultant but not the topic's tag — only the "available talks" column did. The tag badge now renders in both.
2. The available-talks "add" button was a circular `<button>` with a literal `+` text glyph inside, and the new column hint literally quoted that character ("Mit „+" fügst du..."). Replaced with an actual circle-plus SVG icon (a stroked circle with a plus inside, sized to the button) and reworded the hint to describe it ("Über das runde Plus-Symbol...") instead of quoting a character that doesn't reliably read as an icon.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` | New `AddCircleIcon()` (inline SVG: stroked circle + plus), used inside the available-talks add button instead of a `+` text node; `SelectedSlotRow` now renders `topic.tag` (same badge markup already used in `TopicRow`) between the title/consultant block and the remove button |
| `frontend/src/pages/SelectTalksPage.module.css` | `.addBtn` no longer draws its own border/background circle (that was redundant with the icon's own circle) — now a plain transparial button that centers the icon and gets an indigo hover fill; sizing/hover-disabled rules unchanged |
| `frontend/src/i18n/de.ts`, `fr.ts` | `dashboard.availableTalksHint` reworded to reference the round plus icon instead of quoting `"+"` |

No backend changes. Verified with `tsc --noEmit`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with a scripted headless-browser run (Playwright), logged in as a seeded LDAP student (`student4`/`student123`): confirmed the reworded hint renders, the add button shows the new circular icon instead of a `+` character, and moving a topic into the selection column shows its tag badge next to the title. Never clicked "save"; confirmed via `GET /api/student/selection` afterward that the student's selection is still empty.

---

## Task — Talk-selection page polish: collapse on select, column hints instead of a raw count ✅

**Done:**

Three small follow-ups to the two-column drag-and-drop talk picker:

1. **Bug:** expanding a talk (to see its detail tabs) and then clicking "+" moved it into the "your selection" column still expanded, leaving its detail panel open in the new column. Selecting a talk now collapses it: `selectTopic()` resets `expandedId` back to `null` when the topic being moved was the expanded one.
2. The "available talks" column had no explanation of the row interactions (click to expand, "+" to add). A short hint (`dashboard.availableTalksHint`) now sits under the column title.
3. The "your selection" column's top line (`dashboard.selectionCount`/`selectionMissingHint`, a raw "X of min–max selected" count) was removed — the numbered slots already make the count obvious — and replaced with a short hint pointing out that rows are draggable to reorder (`dashboard.selectedTalksHint`).

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` | `selectTopic()` now clears `expandedId` when the newly-selected topic was the expanded one; both columns' `selectionCount`/missing-hint paragraph replaced by a static `columnHint` paragraph per column (`availableTalksHint` on the left, `selectedTalksHint` on the right); removed the now-unused `missing` calculation |
| `frontend/src/pages/SelectTalksPage.module.css` | `.selectionCount` renamed/repurposed to `.columnHint` (lighter, smaller helper text under each column title) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `dashboard.availableTalksHint`/`selectedTalksHint`; removed the now-unused `dashboard.selectionCount` key (`selectionMissingHint` is kept — it's still used standalone on the dashboard's `StudentSelectionMissingHint`) |

No backend changes — purely a frontend interaction/copy fix on an already-shipped page.

Verified with `tsc --noEmit`, `oxlint`, and `vite build` (all clean, no new warnings). Verified live against the running dev stack with a scripted headless-browser run (Playwright) logged in as a seeded LDAP student (`student4`/`student123`): confirmed both new hint texts render in their respective columns; expanded a topic's detail panel, clicked "+", and confirmed the detail panel is no longer present afterward (collapsed) while the topic now appears in the selection column. Never clicked "save" during the test, and confirmed via `GET /api/student/selection` afterward that the student's selection is still empty — no test data was left behind.

---

## Task — Talk selection is now a two-column, drag-and-drop priority picker; saving works from a single pick ✅

**Done:**

The talk-selection screen was a single checkbox list capped to "pick 4–6, order doesn't matter." Two related requests changed the model to a prioritized pick: the page is now two columns — available talks on the left, up to 6 numbered "your selection" slots on the right — with talks moved between them by clicking (add) or removing, and the right-hand selection list reordered by dragging rows to change their priority. Separately, the save-eligibility floor dropped from 4 to 1: a student can now save as soon as they've picked a single talk, rather than being blocked until they reach the old minimum.

**Backend:**

| File | Change |
|---|---|
| `backend/database/migrations/2026_07_28_110000_add_position_to_student_selections_table.php` (new) | Adds an `unsignedTinyInteger('position')` column (default 0) to `student_selections` — the array order a student submits is now meaningful (their priority ranking) and needs to be persisted, not just the set of chosen topics |
| `backend/app/Models/StudentSelection.php` | `position` added to `$fillable` |
| `backend/app/Http/Controllers/StudentSelectionController.php` | `MIN_SELECTIONS` dropped from `4` to `1` (`MAX_SELECTIONS` stays `6`, matching the 6 fixed slots). `update()` now writes each row's `position` from its index in the submitted `topic_ids` array. `show()` and `update()`'s response both `orderBy('position')` before plucking, so the saved priority round-trips correctly |
| `backend/tests/Feature/StudentSelectionControllerTest.php` | Replaced the now-obsolete "fewer than four fails" test with `test_selecting_zero_talks_fails_validation` (empty array still rejected — `required` treats an empty array as absent) and `test_a_single_talk_selection_is_allowed` (the new floor); added `test_selection_order_reflects_the_saved_priority`, asserting a reversed-order submission round-trips through `GET` in that exact order rather than being re-sorted |

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/api/studentSelection.ts` | `MIN_TALK_SELECTIONS`: `4` → `1` |
| `frontend/src/pages/SelectTalksPage.tsx` | Rewritten around an ordered `selectedIds: number[]` (replacing the old unordered `Set`) instead of per-topic checkboxes: an "available talks" column (topics not yet picked, each with a `+` button) and a "your selection" column rendering exactly `MAX_TALK_SELECTIONS` (6) slots — filled ones show the topic (rank badge, drag handle, remove button) in priority order, unfilled ones are dashed placeholders. Rows use the native HTML5 Drag and Drop API (`draggable`, `onDragStart`/`onDragOver`/`onDrop`) to reorder the filled slots — no new dependency, since drag semantics here are just "remove from index, reinsert at index" (`reorder()` helper); dropping on a trailing empty slot clamps to the end of the list. Expand-to-detail (the tabbed session/profile view) still works identically in both columns, reusing the existing `TopicDetail`/`StudentProfileView` from before. The top-of-list hint (`dashboard.selectionMissingHint`) now only ever needs to cover the gap to 1, not 4 |
| `frontend/src/pages/SelectTalksPage.module.css` | New `.selectionLayout` (two-column grid, single-column under 720px), `.column`/`.columnTitle`, `.addBtn`/`.removeBtn` (small circular controls), `.dragHandle`/`.slotRank`/`.slotRowFilled`/`.slotRowDragging` (drag affordances), `.emptySlot` (dashed placeholder row); removed the now-unused `.topicRowCheckbox` |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `dashboard.availableTalksTitle`, `selectedTalksTitle`, `selectionEmptySlot`, `selectionAddAria`, `selectionRemoveAria`, `selectionAllSelected` |

Verified with `php artisan test` (153/153 passing) and `tsc --noEmit`/`oxlint`/`vite build` (all clean, no new warnings). Ran the new migration against the live dev database. Verified live against the running dev stack via curl: saved a single-topic selection for a seeded LDAP student (`student3`/`student123`) and confirmed it's accepted (previously would have 422'd below the old 4-minimum); saved a 3-topic selection in a deliberately shuffled order and confirmed `GET /api/student/selection` echoes back that exact order rather than sorting by ID, proving the priority round-trips. Removed the test selection rows afterward (via `php artisan tinker`, since there's no "clear selection" endpoint given the new 1-minimum) to leave the student's selection empty as it was before testing. No browser available in this environment to visually confirm the drag-and-drop interaction itself — the underlying reorder logic was verified through the same API contract the UI drives.

---

## Task — Hint for remaining talk picks, on the select-talks list and on the dashboard ✅

**Done:**

Students previously had no indication of how many more talks they still needed to pick to reach the 4-talk minimum — the select-talks page only showed a running count (e.g. "2 von 4–6 Vorträgen ausgewählt"), and the dashboard's selection-phase card showed no progress information at all. Saving a partial selection was already possible at any time once within the 4–6 range (the backend's `min:4|max:6` validation and the frontend's existing `canSave` check already allowed this — no change needed there); what was missing was surfacing the gap to the student.

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` | The count line above the topic list now shows `dashboard.selectionMissingHint` ("Noch {{count}} Vorträge bis zur Mindestauswahl.") while the student is still below the 4-talk minimum, falling back to the existing `dashboard.selectionCount` line once the minimum is reached |
| `frontend/src/pages/DashboardPage.tsx` | `StudentDashboard`'s selection-phase branch gained a new `StudentSelectionMissingHint` component (fetches `GET /student/selection` via its own `useState`-created promise + `use()`, following the same promise-in-parent/`use()`-in-child pattern already established elsewhere in this file to avoid the StrictMode double-fetch bug fixed earlier for `StudentTopicBrowser`) rendered between the phase subtitle and the "select talks" button; renders nothing once the student has reached the 4-talk minimum |
| `frontend/src/pages/DashboardPage.module.css` | New `.selectionMissingHint` (small indigo pill, matching the existing role-tag color scheme) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `dashboard.selectionMissingHint` key, reused on both pages |

No backend changes — `GET /api/student/selection` already returns the student's current `topic_ids` regardless of phase, which is all both hints need.

Verified with `tsc --noEmit` (clean, no new errors) and `oxlint` (clean, no new warnings beyond pre-existing unrelated ones). Verified live against the running dev stack: confirmed `GET /api/config` reports the `selection` phase; confirmed via `GET /api/student/selection` that a freshly-seeded LDAP student (`student2`/`student123`) has an empty selection (`topic_ids: []`, so the dashboard hint would read "Noch 4 Vorträge…") while another (`student1`/`student123`) already has 5 selected (past the minimum, so the hint would not render); confirmed the Vite dev server serves both updated `DashboardPage.tsx` and `SelectTalksPage.tsx` modules without error. No browser available in this environment to visually confirm rendering.

---

## Task — Speaker-seeder that fills the DB with ~30 speakers ✅

**Done:**

A standalone seeder, separate from `TestDataSeeder` (which already seeds ~20 hardcoded consultants alongside tags/series/students), for filling the database with a larger, more realistic set of speakers — useful for exercising the admin speakers overview (sorting, pagination-scale data) and the new `/select-talks` page with a bigger list. About a fifth of the generated speakers are left in the "invited but not yet activated" state (mirroring exactly what `AdminInviteController::createAndInviteSpeaker` produces: `email_verified_at` null, a sparse `ConsultantProfile` with only salutation/language/name, no talk yet) so the pending/activated sort and status column have real variety to show, not just a uniform "all activated" set.

**Backend:**

| File | Change |
|---|---|
| `backend/database/seeders/SpeakerSeeder.php` (new) | Runnable via `php artisan db:seed --class=SpeakerSeeder`. 30 title/tag templates (bilingual DE/FR, mirroring the app's audience) across the existing tag categories; each speaker gets a random salutation/language from `AdminInviteController::SALUTATIONS`/`LANGUAGES`. Every 5th speaker (6 of 30) is left pending (no `Topic`); the rest get a full `ConsultantProfile` plus a `Topic` with 1–3 randomly selected time slots and matching `TimeSlot` rows, reusing the same slot-derivation logic as `TestDataSeeder`. Tags/series are `firstOrCreate`d so running it alongside or after `TestDataSeeder` doesn't duplicate them |
| `backend/tests/Feature/SpeakerSeederTest.php` (new) | Asserts the seeder produces 25–35 consultants; that pending speakers have a profile but zero topics; that activated speakers have a full profile (`career_path` populated) and exactly one topic; and that running it twice leaves shared tags/series untouched while still adding a fresh batch of consultants each time (idempotent for shared lookup data, intentionally not idempotent for the speakers themselves — same philosophy as `TestDataSeeder`) |

Verified with `php artisan test` (151/151 passing, including the 4 new seeder tests), and by actually running `php artisan db:seed --class=SpeakerSeeder` against the live dev database and confirming via tinker that consultant/topic counts increased as expected, with a realistic pending/activated mix.

---

## Task — Student dashboard now shows phase text + a single primary action, talk selection moved to its own page ✅

**Done:**

Previously the student dashboard rendered the full speaker/talk browser inline during the selection phase, mixed in with the phase greeting and subtitle. Per the reordered UX, the dashboard now only shows a short phase explanation, plus (only when there's something to do) a single primary button leading to that action — during the selection phase this is "Vorträge auswählen" / "Sélectionner les exposés", linking to a new standalone page. The preparation and conference phases were unchanged (still text-only / informational, no action needed).

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/pages/SelectTalksPage.tsx` (new) | The former inline browser (`StudentTopicBrowser`/`Content`, `TopicRow`, `TopicDetail`, `Field`, `StudentProfileView`), moved verbatim out of `DashboardPage.tsx` into its own routed page with a header (`AppTitle` + "back to dashboard" link) and title |
| `frontend/src/pages/SelectTalksPage.module.css` (new) | Page/header/main/title layout (copied from the established per-page pattern, e.g. `ConsultantProfilePage.module.css`) plus the topic-list/detail/profile-view styles, moved out of `DashboardPage.module.css` |
| `frontend/src/pages/DashboardPage.tsx` | `StudentDashboard`'s selection-phase branch is now just role tag + greeting + subtitle + a `<Link to="/select-talks">` primary button; removed all the now-relocated topic-browser components and their now-unused imports |
| `frontend/src/pages/DashboardPage.module.css` | Removed the topic-browser/profile-view classes that moved to `SelectTalksPage.module.css`; added a small reusable `.primaryBtn` (filled indigo button/link) |
| `frontend/src/App.tsx` | New route `/select-talks`, guarded by `RequireAuth` (same guard as `/profile`/`/session` — there's no student-specific route guard component in the frontend; the backend's `RequireStudent` middleware already gates the underlying API calls) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `dashboard.selectTalksButton`/`dashboard.selectTalksTitle` keys — placeholder wording, to be refined |

No backend changes — this was a pure frontend restructuring; the existing `student/topics` and `student/selection` endpoints/tests are unaffected.

Verified with `tsc --noEmit` and `vite build` (both clean). Also smoke-tested the underlying API against the live dev stack: logged in as the seeded LDAP student (`student2`/`student123`) via `POST /api/auth/student/login`, confirmed `GET /api/config` reports the `selection` phase and `GET /api/student/topics`/`GET /api/student/selection` return data correctly, and confirmed the Vite dev server serves the new `SelectTalksPage.tsx` module and route.

---

## Task — Students can browse speakers and select 4–6 talks during the selection phase ✅

**Done:**

The student dashboard's selection-phase view was a static bullet-point list describing a tag-priority mechanic (pick up to 6 tags, get your top 4 assigned) that nothing in the backend ever implemented — `StudentTagPreference`/`StudentSchedule` existed as fully unused tables. This replaces it with the real feature: students browse a compact list of speakers (photo, talk title, tag), can expand any row into the same tabbed view the speaker sees of their own talk/profile (minus the consent checkboxes, which aren't relevant to a browsing student), and pick between 4 and 6 talks to attend, saved via a new endpoint. Selection is keyed on the `Topic` (the talk itself), not a specific `TimeSlot` occurrence — the requirement is "select talks," and most topics only have one bookable slot in practice; no capacity or time-conflict enforcement was added, matching the fact that neither exists anywhere else in the app today.

**Backend:**

| File | Change |
|---|---|
| `backend/database/migrations/2026_07_28_100000_create_student_selections_table.php` | New `student_selections` table (`student_id`, `topic_id`, unique pair) — a fresh table rather than repurposing the unused `StudentSchedule` (keyed to `TimeSlot`, not `Topic`) or `StudentTagPreference` (models a different, never-built tag-lottery mechanic) |
| `backend/app/Models/StudentSelection.php` (new) | `student()`/`topic()` belongsTo relations |
| `backend/app/Models/User.php` | New `talkSelections(): HasMany` relation |
| `backend/app/Http/Middleware/RequireStudent.php` (new) | Mirrors `RequireAdmin` — 403s non-students |
| `backend/app/Http/Controllers/StudentTopicController.php` (new) | `GET /student/topics` — all topics with `tag`, `timeSlots`, `consultant.consultantProfile` eager-loaded |
| `backend/app/Http/Controllers/StudentSelectionController.php` (new) | `MIN_SELECTIONS = 4`, `MAX_SELECTIONS = 6` constants. `show()`: returns the student's current `topic_ids`. `update()`: 403s outside `AppSetting::isSelectionPhase()` (mirrors `ConsultantSessionController`'s conference-phase lock); validates `topic_ids` as an array of `min:4|max:6` distinct, existing topic IDs; replaces the student's prior selection wholesale inside a transaction |
| `backend/routes/api.php` | New `student` route group (`auth:sanctum` + `RequireStudent`): `GET topics`, `GET selection`, `POST selection` |
| `backend/lang/de/messages.php`, `fr/messages.php` | New `selection_only_during_selection_phase` message |
| `backend/tests/Feature/StudentTopicControllerTest.php`, `StudentSelectionControllerTest.php` (new) | Topic listing includes nested tag/consultant-profile data and is admin/consultant-forbidden; selection save accepts 4–6, rejects <4/>6/unknown IDs, is blocked outside the selection phase, replaces (not appends to) a prior selection, and is readable back; non-students are forbidden throughout |

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/api/studentTopics.ts` (new) | `StudentTopic` type + `fetchStudentTopics()` |
| `frontend/src/api/studentSelection.ts` (new) | `MIN_TALK_SELECTIONS`/`MAX_TALK_SELECTIONS` constants, `fetchStudentSelection()`, `saveStudentSelection()` |
| `frontend/src/pages/DashboardPage.tsx` | `StudentDashboard`'s selection-phase branch now renders `StudentTopicBrowser`: a compact list (`TopicRow` — avatar, title, consultant name, tag, selection checkbox) that expands into `TopicDetail`, a two-tab view ("Mein Vortrag" left / "Mein Profil" right, matching the speaker's own tab order) reusing the existing `SessionReadOnly` component for the talk tab and a new `StudentProfileView` (mirrors the admin's read-only profile card, consent section omitted) for the profile tab. A running count and a save button (disabled outside the 4–6 range) sit below the list |
| `frontend/src/pages/DashboardPage.module.css` | New classes for the topic list/row/detail (`topicList`, `topicRow`, `topicRowHeader`, `topicRowAvatar`, `tag`, `topicDetail`, etc.) plus the read-only profile card styling (`section`, `field`, `photoRow`, `avatar`, …), copied from the established per-page pattern (`ConsultantDetailPage.module.css`) |
| `frontend/src/i18n/de.ts`, `fr.ts` | Removed the now-dead `dashboard.studentActions` (described the old tag-lottery flow); added `selectionCount`/`selectionSave`/`selectionSaving`/`selectionSaved`/`selectionErrorSave`/`selectionNoTopics`; reworded `admin.phase.selectionDesc` to describe picking 4–6 talks instead of prioritizing tags |

Verified with `php artisan test` (147/147 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings).

**Post-release fix — infinite request loop on the student dashboard:** the first version of `StudentTopicBrowser` created its data promise via `useState(() => Promise.all([...]))` *and* called `use()` on it within the same component. Under `<StrictMode>` (enabled in `main.tsx`), that combination never stabilizes — the component keeps re-suspending and re-fetching indefinitely, hammering `GET /student/topics`/`/student/selection`/`/slot-options` dozens of times per second and leaving the page stuck on its loading fallback forever. Every other page in this codebase avoids this by creating the promise in one component and calling `use()` on it in a separate child component received via props (e.g. `ConsultantTabs` → `SessionTabContent`, `ConsultantDetailPage` → `DetailContent`) — `StudentTopicBrowser` was the one place that collapsed the two into a single component. Fixed by splitting it: `StudentTopicBrowser` now only creates the promise and renders a nested `<Suspense>` around a new `StudentTopicBrowserContent`, which receives the promise as a prop and is the one that calls `use()`.

Confirmed the bug and the fix with a scripted headless-browser run (Playwright) against the live dev stack: logged in as the seeded LDAP student (`student1`/`student123`) and watched `nginx`'s access log — the broken version produced 100+ duplicate requests per endpoint within 6 seconds and the page never left its loading state; after the fix, each endpoint is hit exactly twice (StrictMode's normal dev-only double-invoke) and the dashboard renders real data. Also exercised the row-expand, tab-switch (talk/profile), and checkbox-toggle interactions live and confirmed the selection count updates correctly with no console errors. Separately verified via curl/tinker: `GET /api/student/topics` returns the real topic with nested tag/consultant/profile data; temporarily created 3 extra test topics to exercise the 4-talk minimum, saved a selection of 4, confirmed `GET /api/student/selection` reflects it, confirmed a 2-talk selection is rejected with 422, then deleted the test topics/consultants and cleared the test selection so the dev DB is back to its original state.

---

## Task — Favicon now derives from the uploaded event logo ✅

**Done:**

The browser-tab favicon was a static `frontend/public/favicon.svg`, unrelated to whatever event logo the admin uploads. Now, uploading an event logo also generates a small square favicon from it, which the frontend applies live (and on every subsequent page load) via a dynamic `<link rel="icon">`.

**Backend:**

| File | Change |
|---|---|
| `backend/Dockerfile` | Added GD extension support (`libpng-dev`, `libjpeg-turbo-dev`, `freetype-dev` + `docker-php-ext-configure gd --with-freetype --with-jpeg` + `docker-php-ext-install gd`) — GD wasn't compiled into the base `php:8.4-fpm-alpine` image at all, and is needed to resize the logo. (Side effect: this also fixes the previously-failing `AdminEventLogoControllerTest` image-upload tests, which depend on GD to generate fake test images — the whole suite is back to 100% green.) |
| `backend/app/Http/Controllers/AdminEventLogoController.php` | `update()` now also calls a new `generateFavicon()`: decodes the uploaded image with GD, resizes it (preserving aspect ratio) onto a transparent 64×64 canvas, and stores it as `event-logo/favicon.png` on the public disk; the path is saved to a new `event_favicon_path` `AppSetting`. If GD can't decode the source (a format it wasn't compiled with support for, e.g. WebP in this Alpine build — confirmed via `gd_info()`), the original logo file is used as the favicon unresized rather than failing the upload. `destroy()` also clears `event_favicon_path` |
| `backend/app/Http/Controllers/AppConfigController.php` | Exposes `event_favicon_url` (`/storage/{path}?v={mtime}` — the `?v=` cache-busts the browser's favicon cache across re-uploads, since the filename itself never changes) |
| `backend/tests/Feature/AdminEventLogoControllerTest.php` | New: favicon is generated at exactly 64×64 on upload, is reflected in `/api/config`, is cleared on logo removal, and — using a hand-crafted PNG with a valid magic-byte header but corrupt body (passes Laravel's `image` validation, which content-sniffs via `guessExtension()`, but GD can't decode it) — falls back to using the original logo as-is when GD can't decode it |

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/contexts/EventTitleContext.tsx` | New `applyFavicon()` helper that finds-or-creates the `<link rel="icon">` element and points it at the given URL (falling back to the static `/favicon.svg` when `null`); called on initial config load and exposed as `setEventFaviconUrl` from the context |
| `frontend/src/pages/admin/EventPage.tsx` (`EventLogoForm`) | Calls `setEventFaviconUrl(...)` immediately after a successful upload/removal, so the tab icon updates live without a page reload, mirroring how `setEventLogoUrl` already worked |
| `frontend/src/api/config.ts` | `AppConfig.event_favicon_url` field added; `setEventLogo`/`removeEventLogo` return types include it |

Verified live against the running dev stack: uploaded a hand-built 4×4 PNG through `POST /api/admin/event-logo` as the seeded admin, confirmed `/api/config` returned `event_favicon_url`, downloaded `/storage/event-logo/favicon.png` and verified via the PNG header bytes that it's exactly 64×64. Removed the test upload afterward. Full backend suite: 137/137 passing. `tsc --noEmit` clean.

---

## Task — All backend error messages are now language-sensitive (DE/FR) ✅

**Done:**

Every user-facing error/validation message coming from the Laravel backend (login failures, `$request->validate()` failures, custom 403/422 messages, password-reset status text) was hardcoded in English, since `config('app.locale')` was `en` and no `lang/` override files existed — regardless of which UI language (DE/FR) the admin, speaker, or student had selected on the frontend. The fix adds real backend localization end-to-end: the frontend now tells the backend which language it's in, and the backend actually has German/French translations to respond with.

**Backend:**

| File | Change |
|---|---|
| `backend/app/Http/Middleware/SetLocaleFromRequest.php` | New — reads the `Accept-Language` request header, calls `app()->setLocale('de'\|'fr')`, defaulting to `de` for anything unrecognized (matches the app's existing "default to DE" convention used for CSV language columns etc.) |
| `backend/bootstrap/app.php` | Registers the middleware, prepended to the `api` middleware group so locale is set before any controller/validator runs |
| `backend/lang/de/validation.php`, `backend/lang/fr/validation.php` | New — full German/French translations of Laravel's built-in validation rule messages (required, email, unique, max, min, in, date_format, after, confirmed, mimes, exists, image, etc.), plus an `attributes` map so field names in messages read naturally (e.g. "Das Feld Anrede muss ausgefüllt werden." instead of "The salutation field is required.") |
| `backend/lang/de/passwords.php`, `backend/lang/fr/passwords.php` | New — translations for Laravel's password-broker status strings, used via the existing `__($status)` call in `AcceptInvitationController` |
| `backend/lang/de/messages.php`, `backend/lang/fr/messages.php` | New — translations for every hand-written custom message string found in the app (already-invited warning, login failures, "forbidden", tag/series/slot-option deleted confirmations, session-locked-during-conference, etc.) |
| `AdminLoginController`, `StudentLoginController`, `ConsultantLoginController`, `ForgotPasswordController`, `ResendVerificationController`, `RegisterController`, `VerifyEmailController`, `RequireAdmin` middleware, `AdminInviteController`, `AdminTagController`, `AdminSeriesController`, `AdminSlotOptionController`, `ConsultantSessionController` | Every hardcoded English string literal (`'The provided credentials are incorrect.'`, `'This login is only for admins.'`, `'Forbidden.'`, `'Tag deleted.'`, etc.) replaced with `__('messages.<key>')`. `AdminInviteController::ALREADY_INVITED_MESSAGE` (a class constant, which can't call `__()` at declaration time) was removed in favor of calling `__('messages.already_invited')` directly at each of its 3 use sites |
| `backend/.env`, `backend/.env.example` | `APP_LOCALE`/`APP_FALLBACK_LOCALE` changed from `en` to `de` — the sane default for any code path that runs outside an HTTP request (artisan commands, queued jobs) where the new middleware never runs |

**Frontend:**

| File | Change |
|---|---|
| `frontend/src/api/client.ts` | Axios request interceptor now also sets `Accept-Language: {i18n.language}` on every request (alongside the existing `Authorization` header), so the backend always knows the admin/speaker/student's current UI language |

**Why no frontend error-display rewrite was needed:** the audit that scoped this task found ~14 call sites across the admin/auth pages that display a raw backend `errors`/`message` string straight to the user (e.g. `InviteSpeakerPage.tsx`, `EventPage.tsx`, `UsersPage.tsx`, `BulkInviteSpeakersPage.tsx`, `StudentImportPage.tsx`'s CSV `skipped[].reason` list) — none of them go through `t()`. Rather than touch all 14 (and duplicate a translation-key mapping on the frontend for messages that are inherently backend-authored, like CSV row-validation reasons), the message now arrives from the backend **already in the right language**, because the backend is locale-aware and the frontend tells it which locale to use. Verified live: `curl -H "Accept-Language: fr" .../auth/admin/login` (wrong password) now returns `"Les identifiants fournis sont incorrects."`; without the header (or with an unsupported one) it returns the German default `"Die angegebenen Zugangsdaten sind falsch."`.

**Tests:** `backend/tests/Feature/AdminInviteControllerTest.php` — updated the two duplicate-invite assertions to the new German default text, added `..._is_returned_in_french_when_requested_via_accept_language_header`, and added two new tests proving plain `$request->validate()` failures (not just custom `ValidationException::withMessages()`) are also translated (`test_single_invite_validation_errors_are_german_by_default` / `..._french_...`). `backend/tests/Feature/AdminLoginControllerTest.php` — added `test_admin_login_error_is_german_by_default` / `..._french_when_requested_via_accept_language_header`. Full suite: 132 passing (the only 2 failures, in `AdminEventLogoControllerTest`, are pre-existing and due to the `GD` PHP extension not being installed in this container — unrelated). `tsc --noEmit` clean.

---

## Task — Invitation emails drop the salutation for a logo + language-sensitive heading ✅

**Done:**

The invitation email's `<h1>Hallo {{ $firstName }},</h1>` / `<h1>Bonjour {{ $firstName }},</h1>` greeting was replaced by an event-branded heading — `"Einladung zum {{ eventTitle }} am {{ date }}"` / `"Invitation au {{ eventTitle }} du {{ date }}"` — with the configured event logo shown above it. The personal salutation is now left entirely to the admin's free-text invitation body (where `$NAME` already gets substituted), matching the requirement that greeting the recipient is "the inviting admin's job."

| File | Change |
|---|---|
| `backend/app/Mail/SpeakerInvitation.php` | `content()` now resolves `event_title_de`/`event_title_fr`, `event_datetime` (formatted `d.m.Y` via Carbon), and an absolute logo URL (`url('/storage/' . event_logo_path)` — a relative `/storage/...` path only works in-browser, not in an email client) from `AppSetting`, and passes them to the view |
| `backend/resources/views/emails/speaker-invitation.blade.php` | Removed the `<h1>Hallo/Bonjour {{ $firstName }},</h1>` lines; added an `<img class="logo">` (rendered only when a logo is configured) followed by the new heading; heading omits the date portion when no `event_datetime` is set |
| `backend/tests/Feature/SpeakerInvitationMailTest.php` | New — renders the mailable directly (`(new SpeakerInvitation(...))->render()`) and asserts the DE/FR heading text, date formatting, date omission, logo presence (absolute URL), and logo omission |

Note: `SpeakerPasswordReset`/`password-reset.blade.php` (the "forgot password" email) was intentionally left untouched — the TODO only scoped the *invitation* email, and that mail has no admin-authored body needing a salutation removed.

---

## Task — Duplicate invitations are blocked with a warning instead of failing/re-sending ✅

**Done:**

Previously the only duplicate-email protection was the `unique:users,email` Laravel validation rule, which surfaced as a generic 422 "The email has already been taken." error for the single-invite form and as an English validator message in the bulk CSV's skipped-rows list. Both paths now explicitly check `User::where('email', ...)->exists()` *before* creating a user or sending mail, and report a dedicated, consistent message instead.

| File | Change |
|---|---|
| `backend/app/Http/Controllers/AdminInviteController.php` | Added `ALREADY_INVITED_MESSAGE` constant. `invite()`: dropped `unique:users,email` from the validation rule, added an explicit existence check that returns `200 {"warning": "..."}` (no user created, no mail sent) instead of a 422. `bulkInvite()`: dropped `unique:users,email` from the per-row validator, added the same existence check per row, pushing a `{email, reason: ALREADY_INVITED_MESSAGE}` entry into `skipped` (this also naturally catches duplicates *within* the same CSV, since earlier rows are persisted synchronously before later rows are checked) |
| `backend/tests/Feature/AdminInviteControllerTest.php` | New: `test_single_invite_warns_instead_of_sending_when_the_email_was_already_invited`, `test_bulk_invite_gives_a_warning_reason_for_already_invited_emails_instead_of_sending` |
| `frontend/src/api/invite.ts` | `inviteSpeaker()` now returns the response body (`InviteResult { message?, warning? }`) instead of `void` |
| `frontend/src/pages/admin/InviteSpeakerPage.tsx` | New `warning` state; on a `warning` response, shows an amber warning message instead of the green success message and leaves the form filled in (does not clear/reset) |
| `frontend/src/pages/admin/InviteSpeakerPage.module.css` | New `.warning` style (amber, mirrors `.error`/`.success`) |
| `frontend/src/i18n/{de,fr}.ts` | `admin.invite.alreadyInvited` key added in both languages |

The bulk CSV flow already rendered `skipped` rows with a `reason` string, so no frontend changes were needed there beyond the backend now returning a clearer, uniform reason text.

Verified with `php artisan test` (127 passing; the only 2 failures — `AdminEventLogoControllerTest`'s image-upload tests — are pre-existing and due to the `GD` PHP extension not being installed in this container, unrelated to this change) and `tsc --noEmit` (clean).

---

## Task — Sample CSV for bulk-inviting speakers (3 German, 3 French) ✅

**Done:**

A ready-to-use CSV matching the bulk-invite feature's expected format (`salutation, firstname, lastname, email, language`, see `AdminInviteController::parseCsv()`), with 3 speakers whose `language` column is `de` and 3 whose is `fr` — mirroring the existing `docker/ldap/students-import-sample.csv` precedent for the (separate) student-import feature.

| File | Purpose |
|---|---|
| `docs/bulk-invite-sample.csv` | New — 6 rows. Salutations are drawn only from `AdminInviteController::SALUTATIONS` (`Herr`, `Frau`, `Herr Dr.`, `Frau Dr.`, …) for every row regardless of `language` — that list has no French variants, since it's the person's title/honorific, not a translation of the UI copy |

Verified live: uploaded the file to `POST /api/admin/invite/bulk` as the seeded admin — all 6 rows invited, none skipped; confirmed via `GET /api/admin/consultants` that the 3 `de` and 3 `fr` rows landed with the correct `language`/`salutation` on each new `ConsultantProfile`. Removed the resulting test accounts afterward — the CSV file itself is the deliverable, meant to be uploaded through the Referenten → "Bulk-invite Speakers" page whenever needed.

---

## Task — The set-password page now opens in the invited speaker's own language ✅

**Done:**

`/set-password` (reached via both the invitation link and the forgot-password link) always rendered in whatever language i18next's browser-detector happened to pick (`localStorage` cache or `navigator.language`, falling back to German) — completely independent of the language the speaker was actually invited/emailed in. Since both links are built server-side, where the speaker's `language` is already known, the fix is to carry that language through the link itself and have the page switch to it on load.

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/AdminInviteController.php` | `createAndInviteSpeaker()`'s generated link gains `&lang={language}` |
| `backend/app/Http/Controllers/Auth/ForgotPasswordController.php` | `sendResetLink()`'s generated link gains `&lang={language}` too (moved the existing `$language` lookup — `$user->consultantProfile?->language ?? 'de'` — above the link construction so it's available there) |
| `backend/tests/Feature/AdminInviteControllerTest.php`, `ForgotPasswordControllerTest.php` | Existing link/language assertions extended to also check `&lang=de`/`&lang=fr` is present |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/pages/SetPasswordPage.tsx` | New `useEffect` reads the `lang` query param and calls `i18n.changeLanguage(lang)` when it's `'de'` or `'fr'` (same `i18n.changeLanguage()` call `LanguageSwitcher.tsx` already uses) — the page's own `<LanguageSwitcher />` still lets the speaker override it manually afterward |

Verified with `php artisan test` (122/122 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). Verified live against the running dev stack: sent a French single invitation, confirmed via Mailcatcher's rendered HTML that the emailed link now reads `.../set-password?token=...&email=...&lang=fr`; fetched the updated `SetPasswordPage.tsx` through the Vite dev server to confirm it transforms without error. No browser available in this environment to visually confirm the language actually switches on page load. Removed the test invitee afterward.

---

## Task — Admin-configurable "event manager" email: target for invitation requests and reply-to for sent invitations ✅

**Done:**

Previously `GET /api/config` returned a hardcoded-default `admin_email` (`'admin@example.com'`) that nothing in the admin UI could ever change — it was only used as the `mailto:` target on the login page's "request an invitation" link. This makes that address admin-editable (renamed to `event_manager_email` to avoid confusion with the actual admin login account) and adds a second use: it's now set as the `Reply-To` header on every speaker-invitation email, so a speaker replying to their invitation reaches the event's organizer, not a no-reply address.

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/AdminEventDetailsController.php` | `update()` gains `event_manager_email` (`nullable\|email\|max:255`), stored via the existing `AppSetting::set()` mechanism alongside `event_datetime`/`event_location` (same form, same endpoint) |
| `backend/app/Http/Controllers/AppConfigController.php` | `admin_email` key renamed to `event_manager_email` (same default fallback, `'admin@example.com'`, for when the setting was never touched) |
| `backend/app/Mail/SpeakerInvitation.php` | New constructor param `?string $replyToEmail`; `envelope()` sets `replyTo: [$this->replyToEmail]` when present (named `replyToEmail`, not `replyTo`, since `Mailable` already declares a non-readonly `$replyTo` property for its own fluent builder — reusing that name broke the `readonly` promoted-property declaration) |
| `backend/app/Http/Controllers/AdminInviteController.php` | `createAndInviteSpeaker()` now reads `AppSetting::get('event_manager_email', 'admin@example.com')` and passes it through to `SpeakerInvitation` |
| `backend/tests/Feature/AdminEventDetailsControllerTest.php` | Existing tests extended to also cover `event_manager_email`; new test for rejecting an invalid email |
| `backend/tests/Feature/AdminInviteControllerTest.php` | Two new tests: the invitation's `Reply-To` follows the configured `event_manager_email`, and falls back to `admin@example.com` when nothing was configured |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/api/config.ts` | `AppConfig.admin_email` → `event_manager_email: string \| null`; `setEventDetails()` payload gains the same field |
| `frontend/src/pages/admin/EventPage.tsx` | `EventDetailsForm` gained a third field (email input + hint text), submitted together with datetime/location |
| `frontend/src/pages/LoginPage.tsx` | The "request an invitation" footer link now only renders when `config.event_manager_email` is set (previously always rendered against the old hardcoded default) — avoids a dead `mailto:` link if an admin ever clears the field |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `admin.eventDetails.fieldManagerEmail`/`managerEmailHint` |

Verified with `php artisan test` (122/122 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). Verified live against the running dev stack: set `event_manager_email` to `organizer@example.com` via `POST /api/admin/event-details`, confirmed `GET /api/config` reflected it, sent a real invitation and confirmed via Mailcatcher's raw source that the email carries `Reply-To: organizer@example.com`. Removed the test invitee and the setting row afterward (rather than setting it back to `null`, which would have permanently overridden the hardcoded default for this dev DB) so `GET /api/config` again falls back to `admin@example.com`, matching the pre-existing state.

---

## Task — "Raum: tbd" placeholder shown before a room has been assigned ✅

**Done:**

The conference-phase room badge on a speaker's read-only talk view (added in an earlier task) only rendered when at least one of the speaker's `TimeSlot`s had a `room` set — before a room was assigned, the badge was simply absent rather than saying anything. It's now always shown, falling back to a "Raum: tbd" / "Salle : à définir" placeholder when no room has been assigned yet.

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/pages/ConsultantSessionPage.tsx` | `SessionReadOnly`'s room badge is no longer conditionally rendered on `rooms.length > 0` — it always renders, using a new `roomText` (the joined room list, or `t('session.roomTbd')` when empty) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `session.roomTbd`: `'tbd'` (DE) / `'à définir'` (FR), interpolated into the existing `session.roomLabel` template |

No backend change — this only concerns how already-available `time_slots[].room` data is displayed. Verified with `tsc --noEmit` (clean, no new warnings). No browser available in this environment to visually confirm rendering, and the one real consultant account seeded in the current dev DB belongs to the actual developer, so the conference-phase view wasn't live-toggled for this account to avoid disrupting their session.

---

## Task — Single speaker invitation now has one invitation-text field, not two ✅

**Done:**

The single-speaker invitation form (`InviteSpeakerPage.tsx`) previously showed two full invitation-text textareas (German and French) even though a single invitation always targets one known speaker with one selected language — only one of the two bodies was ever actually used, chosen by the `language` dropdown. This collapses it to one textarea whose content is sent for whichever language was selected. The bulk-invite CSV flow (`BulkInviteSpeakersPage.tsx`) is unchanged and still needs both DE/FR templates, since a single CSV batch can contain rows of either language.

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/AdminInviteController.php` | `invite()`'s validation replaces `invitation_body_de`/`invitation_body_fr` (both previously required) with a single required `invitation_body`; the language-based branch selecting between them is gone — the submitted body is used as-is, whatever language it was written for. `bulkInvite()`/`parseCsv()` are untouched. |
| `backend/tests/Feature/AdminInviteControllerTest.php` | `invitePayload()` helper updated to the single field; the two template-selection tests renamed/rewritten to assert `$NAME`-placeholder substitution and language-correct subject line for a body submitted directly in German/French (no more "template not used" assertions, since there's only one body now) |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/api/invite.ts` | `InvitePayload.invitation_body_de`/`invitation_body_fr` replaced with a single `invitation_body` |
| `frontend/src/pages/admin/InviteSpeakerPage.tsx` | Two textareas + state vars collapsed into one (`invitationBody`) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `admin.invite.fieldBody` ("Einladungsnachricht"/"Message d'invitation") for the single field; `fieldBodyDe`/`fieldBodyFr` kept as-is since `BulkInviteSpeakersPage.tsx` still uses them |

Verified with `php artisan test` (119/119 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). Verified live against the running dev stack: sent a single French invitation with only `invitation_body` set, confirmed via Mailcatcher that `$NAME` was correctly replaced ("Cher Frau Livecheck, merci.") and the French chrome rendered; confirmed the old two-field payload (`invitation_body_de`/`invitation_body_fr`) is now rejected with a 422. Removed the test invitee afterward.

---

## Task — Dashboard subtitle: sentences on their own line instead of semicolon-joined ✅

**Done:**

Of all the dashboard `.subtitle` texts, only `dashboard.consultantIntro` (added earlier this session) combined multiple sentences with a semicolon rather than as separate sentences/lines.

| Change | Details |
|---|---|
| `frontend/src/i18n/de.ts`, `fr.ts` | `dashboard.consultantIntro` rewritten as three separate sentences joined by `\n` instead of a semicolon-joined run-on sentence |
| `frontend/src/pages/DashboardPage.module.css` | `.subtitle` gained `white-space: pre-line` so the embedded `\n`s actually render as line breaks rather than collapsing to a single line |

The other dashboard subtitle strings (`phasePreparation`, `phaseSelection`, `phaseConference`, `adminSubtitle`, `consultantPhaseConference`) were already single short sentences with no semicolons — nothing to change there.

Verified with `tsc --noEmit`/`oxlint` (clean, no new warnings); frontend-only text/CSS change, no backend impact.

---

## Task — Speaker-facing emails now match the speaker's own language ✅

**Done:**

Swept every email sent to a speaker for hardcoded English text and made each one follow the speaker's chosen language (`de`/`fr`) instead:

| Email | Before | After |
|---|---|---|
| Invitation (`SpeakerInvitation`) | English subject/chrome, only the admin-authored body text was already language-aware | Subject and all surrounding chrome (greeting, button, note) now switch on the invited speaker's `language` |
| Forgot-password (`SpeakerPasswordReset`) | English throughout | Subject and chrome now follow the requesting speaker's `ConsultantProfile->language` (defaults to `de` if no profile exists yet) |
| Self-registration verification email | Laravel's built-in English `VerifyEmail` notification | New `App\Notifications\VerifyEmailNotification` (extends Laravel's, overrides `toMail()`) sends German text — this one has no language to key off since it fires *before* a `ConsultantProfile` exists, so it falls back to the app's German default like every other "no preference known yet" case elsewhere in the app |

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Mail/SpeakerInvitation.php`, `SpeakerPasswordReset.php` | New `public readonly string $language = 'de'` constructor param; `envelope()` picks the subject by language |
| `backend/resources/views/emails/speaker-invitation.blade.php`, `password-reset.blade.php` | `<html lang="{{ $language }}">`; the previously English greeting/intro/button/note text now branches on `@if ($language === 'fr') ... @else ... @endif` (the admin-authored `$body` itself was already localized and is unchanged) |
| `backend/app/Http/Controllers/AdminInviteController.php` | `createAndInviteSpeaker()` now passes the invite's `$language` into `SpeakerInvitation` |
| `backend/app/Http/Controllers/Auth/ForgotPasswordController.php` | Eager-loads `consultantProfile`, passes `$user->consultantProfile?->language ?? 'de'` into `SpeakerPasswordReset` |
| `backend/app/Notifications/VerifyEmailNotification.php` (new) | Extends `Illuminate\Auth\Notifications\VerifyEmail`, overrides `toMail()` with German subject/greeting/body/button/note |
| `backend/app/Models/User.php` | `sendEmailVerificationNotification()` overridden to send the new notification instead of Laravel's default |
| `backend/tests/Feature/ForgotPasswordControllerTest.php` | Two new tests: the reset email is sent in French when the speaker's profile says `fr`, and defaults to German when there's no profile at all |
| `backend/tests/Feature/AdminInviteControllerTest.php` | The existing DE/FR body tests now also assert `$mail->language` and the localized subject line |
| `backend/tests/Feature/RegisterControllerTest.php` (new) | Registering a consultant sends the new German-language verification notification |

Verified with `php artisan test` (119/119 passing). Verified live against the running dev stack via Mailcatcher: sent a French invitation and confirmed `lang="fr"`, the French subject, and French chrome text ("Bonjour Marie," "Cliquez sur le bouton…") in the rendered email source; registered a test consultant and confirmed the verification email's subject reads "E-Mail-Adresse bestätigen — Forum der Berufe". Removed both test accounts afterward.

---

## Task — i18n for slot-group labels, conference-phase room number, dashboard subtitle polish ✅

**Done:**

Three small follow-ups from earlier in this session:

1. The three slot-group labels (`buildSlotGroups()` in `frontend/src/api/session.ts`) were hardcoded bilingual strings (e.g. `'Vor Ort im DFG/LFA / sur place um / à'`, mashing both languages into one string regardless of the active locale) rather than real i18n keys.
2. During the conference phase, the read-only talk view had no way to show which room a speaker was assigned to.
3. The dashboard subtitle's `line-height` wasn't set explicitly (inconsistent spacing between short one-line phase texts and longer wrapped ones), and `dashboard.consultantIntro` (added earlier this session) incorrectly implied students pick their topics "once the conference phase begins" — that actually happens during the *selection* phase; the conference phase is when the talk locks and a room gets assigned.

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/ConsultantSessionController.php` | `show()` and `update()`'s `fresh()` call now eager-load the `timeSlots` relation (already existed on `Topic`, used elsewhere for the conference-phase schedule) alongside `tag`, so the room assignment is available to the frontend |
| `backend/tests/Feature/ConsultantSessionControllerTest.php` | New test: `GET /consultant/session` includes the assigned `TimeSlot`'s `room` in the response |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/api/session.ts` | `buildSlotGroups()` now takes a `t` translation function and uses `session.slotGroupInPerson`/`slotGroupVideo`/`slotGroupReception` instead of hardcoded strings; `ConsultantSession` gained `time_slots: { id, room }[]` |
| `frontend/src/pages/ConsultantSessionPage.tsx`, `frontend/src/pages/admin/ConsultantDetailPage.tsx`, `frontend/src/pages/DashboardPage.tsx` | All three `buildSlotGroups()` call sites updated to pass `t` (the `DashboardPage.tsx` one didn't call `useTranslation()` yet, so that hook was added) |
| `frontend/src/pages/ConsultantSessionPage.tsx` | `SessionReadOnly` now shows a prominent `session.roomLabel` badge ("Raum: R101") at the top of the "Vortragsdetails" section, built from the unique, non-null rooms across `session.time_slots` (only appears once a room has actually been assigned) |
| `frontend/src/pages/ConsultantSessionPage.module.css` | New `.roomBadge` (bold, tinted pill, larger than body text) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `session.slotGroupInPerson`/`slotGroupVideo`/`slotGroupReception`, `session.roomLabel`; `dashboard.consultantIntro` reworded to correctly attribute topic selection to the selection phase and describe the conference-phase room instead |
| `frontend/src/pages/DashboardPage.module.css` | `.subtitle` gained an explicit `line-height: 1.5` |

Verified with `php artisan test` (116/116 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). Verified live against the running dev stack: assigned a `TimeSlot` with `room: 'R101'` to the demo consultant's topic, confirmed `GET /api/consultant/session` returns it under `time_slots`, then removed the test time slot afterward. No browser available in this environment to visually confirm the room badge or line-spacing rendering.

---

## Task — Relabeled "Bevorzugte Sprache" to "Muttersprache" ✅

**Done:**

| Change | Details |
|---|---|
| `frontend/src/i18n/de.ts` | `profile.fieldLanguage` and `admin.invite.fieldLanguage`: `'Bevorzugte Sprache'` → `'Muttersprache'` |
| `frontend/src/i18n/fr.ts` | Same two keys: `'Langue préférée'` → `'Langue maternelle'`, for consistency with the German change (the request only named the German string, but this app labels every field bilingually, so the French side was updated to match rather than left saying something different) |

`admin.columns.language` (the short "Sprache"/"Langue" column header elsewhere) was left untouched — it never said "Bevorzugte Sprache" to begin with.

Frontend-only text change, no backend/tests affected. Verified with `tsc --noEmit`/`oxlint` (clean, no new warnings).

---

## Task — During the conference phase, a speaker's talk becomes read-only (profile stays editable); lighter phase-duration hints ✅

**Done:**

Two related small requests bundled together, both refining work from earlier in this session:

1. During the conference phase, editing a speaker's session/talk is now blocked — but profile editing, which was previously blocked too (implicitly, by the dashboard's conference-phase branch having no edit UI at all), stays available.
2. The `(until …)`/`(from …)` duration hints added to the admin's phase-switcher radio items now render in a lighter font weight than the phase name they're attached to, rather than inheriting the same bold weight.

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/ConsultantSessionController.php` | `update()` now returns 403 (`AppSetting::isConferencePhase()`) before validation — the session can no longer be changed once the conference phase starts. `ConsultantProfileController` was already phase-agnostic, so no change was needed there for profile edits to keep working. |
| `backend/tests/Feature/ConsultantSessionControllerTest.php` | Two new tests: a session update is rejected with 403 during the conference phase (and nothing is persisted), and the same request still succeeds during the selection phase |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/pages/ConsultantSessionPage.tsx` | New exported `SessionReadOnly` component (title, tag, description, and only the *active* slot groups, all as plain read-only text/badges — no form controls) |
| `frontend/src/pages/ConsultantSessionPage.module.css` | New `.slotBadgeReadOnly` (non-interactive version of the "checked" slot chip) and `.readOnlyValue` |
| `frontend/src/pages/DashboardPage.tsx` | `ConsultantDashboard`'s two phase branches merged into one: the tabs (added earlier this session) now render in both phases, with a new `sessionReadOnly` flag threaded through `ConsultantTabs` → `SessionTabContent`, which renders `SessionReadOnly` instead of `SessionForm` when true (`sessionReadOnly = phase === 'conference'`); the existing conference-phase action list is kept, shown above the tabs |
| `frontend/src/pages/ConsultantSessionPage.tsx` | The standalone `/session` route (still directly reachable) now also fetches `/config` and switches to `SessionReadOnly` during the conference phase, so it can't show an editable form that the backend would then reject on submit |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `session.noSessionConfigured`; `admin.phase.conferenceDesc` reworded to state that profile editing stays available while the talk no longer can |
| `frontend/src/pages/admin/EventPage.tsx` | The phase-duration text is now wrapped in its own `<span>` (`dashboardStyles.phaseOptionDuration`) instead of being inline text in the bold `phaseOptionName` div |
| `frontend/src/pages/DashboardPage.module.css` | New `.phaseOptionDuration` (`font-weight: 400`, muted gray) |

Verified with `php artisan test` (115/115 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). Verified live against the running dev stack: switched to the conference phase as admin, confirmed a consultant's session-update request now returns 403 while a profile-update request on the same account still succeeds, then switched back to selection and reset the test mutations. No browser available in this environment to visually confirm the read-only tab or the lighter duration-hint styling.

---

## Task — Admin-editable list of session time slots (start/end pairs) replacing the hardcoded ones ✅

**Done:**

The four "13h30/14h30/15h30/16h30" presentation slots and the single "17h45" reception slot a speaker picks from when defining their session were previously a compile-time constant (`SLOT_GROUPS`/`SlotId` in the frontend, `ConsultantSessionController::VALID_SLOTS` in the backend) — completely fixed, not editable anywhere. This introduces a new admin-manageable `slot_options` table (each row: a `kind` — `presentation` or `reception` — plus a `start_time`/`end_time` pair) that both drive the selectable slot list. The previously-hardcoded times were seeded as the starting list (same durations already used by `TestDataSeeder`), which the admin can now freely add to, edit, or delete.

**Data model:** each `presentation` slot option is offered to consultants twice — once "in person" (`in_person_{id}`) and once "via video" (`video_{id}`), mirroring the old duplicated in-person/video lists exactly — while each `reception` option is offered once (`reception_{id}`). This keeps the UI's three-group layout (in-person / video / reception) while making only the underlying times editable, rather than also exposing group management (not requested, and the two "delivery mode" groups aren't really independent lists — they always shared identical times).

**Backend:**

| Change | Details |
|---|---|
| `backend/database/migrations/2026_07_27_100000_create_slot_options_table.php` | New `slot_options` table (`kind`, `start_time`, `end_time`, both `H:i` strings); seeds the 5 previously-hardcoded slots as the starting list, in the migration itself (same pattern as `create_series_table`) |
| `backend/app/Models/SlotOption.php` | New — `KIND_PRESENTATION`/`KIND_RECEPTION` constants; `validSlotIds()` generates the full set of consultant-selectable IDs from the current rows (the `in_person_`/`video_`/`reception_` scheme above) |
| `backend/app/Http/Controllers/SlotOptionController.php` | New — public `GET /slot-options`, ordered by kind then start time |
| `backend/app/Http/Controllers/AdminSlotOptionController.php` | New — admin-only `store`/`update`/`destroy`, `kind` validated via `Rule::in`, `start_time`/`end_time` validated as `date_format:H:i` with `end_time` required `after:start_time` |
| `backend/app/Http/Controllers/ConsultantSessionController.php` | The hardcoded `VALID_SLOTS` const removed; `selected_slots.*` now validated against `SlotOption::validSlotIds()` |
| `backend/routes/api.php` | Public `slot-options`; admin `POST`/`PUT`/`DELETE slot-options[/{slotOption}]` |
| `backend/database/seeders/TestDataSeeder.php` | The hardcoded `SLOT_TIMES` const replaced with a `slotTimes()` helper that derives the same `{id → [start, end]}` map from the live `SlotOption` rows, so demo consultants' `selected_slots` stay consistent with whatever the admin-editable list currently contains |
| `backend/tests/Feature/AdminSlotOptionControllerTest.php` | New — public list is seeded with the 5 defaults, admin can create/update/delete, invalid `kind`/end-before-start are rejected, non-admins are forbidden, and `validSlotIds()` generates presentation IDs twice / reception IDs once |
| `backend/tests/Feature/ConsultantSessionControllerTest.php` | Updated to build its payload's `selected_slots` from a live `SlotOption` row instead of a hardcoded string |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/api/slotOptions.ts` (new) | `SlotOption`/`SlotKind` types, `fetchSlotOptions()`, `createSlotOption()`, `updateSlotOption()`, `deleteSlotOption()` |
| `frontend/src/api/session.ts` | Hardcoded `SLOT_GROUPS`/literal `SlotId` union removed; new `buildSlotGroups(options)` builds the three UI groups from live `SlotOption[]` (times now shown as `13:30–14:20` ranges rather than a single start time); `SlotId` is now a plain `string` |
| `frontend/src/pages/ConsultantSessionPage.tsx`, `frontend/src/pages/admin/ConsultantDetailPage.tsx`, `frontend/src/pages/DashboardPage.tsx` | All three places that rendered the slot picker/viewer (the speaker's own session page, the admin's read-only view of a speaker's session, and the new speaker-dashboard "Mein Vortrag" tab) now fetch `slot-options` and call `buildSlotGroups()` instead of importing the removed constant |
| `frontend/src/pages/admin/UsersPage.tsx` | New `SlotOptionsManager`/`SlotOptionRow` section on "Einstellungen" (kind dropdown + two `time` inputs to add; inline pencil-icon edit, matching the existing `SeriesManager` pattern), placed after "Züge" |
| `frontend/src/pages/admin/UsersPage.module.css` | New `.slotAddForm` (multi-field add row, vs. the single-input `.addForm` used by Series/Tags) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `admin.slotOptions.*` block |

Verified with `php artisan test` (113/113 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). Verified live against the running dev stack: ran the new migration, confirmed the 5 defaults come back from `GET /api/slot-options`, created a 6th option as admin, saved a consultant session using its dynamically-generated ID, confirmed an old hardcoded ID like `in_person_1330` is now correctly rejected with a 422, then removed the test option and restored the one pre-existing demo topic's data (title/description/slot) that the live test had overwritten. No browser available in this environment to visually confirm the new admin management table.

---

## Task — Editable phase start dates shown as durations on the phase switcher ✅

**Done:**

The three event phases (preparation, selection, conference) previously had no notion of *when* they start or end — only the currently-active phase was stored, switched manually by the admin. This adds two admin-editable timestamps (selection phase start, conference phase start — the prep phase is implicitly "from the beginning") that describe the intended phase boundaries, purely as informational duration labels on the existing manual phase switcher. Switching the active phase itself stays 100% manual, as explicitly requested — no automatic transition logic was added.

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/AdminPhaseDatesController.php` | New — `POST /admin/phase-dates`, validates `selection_phase_start`/`conference_phase_start` as `nullable\|date`, stores both via the existing `AppSetting::set()` key/value mechanism (same pattern as `AdminEventDetailsController`) |
| `backend/routes/api.php` | New admin-only route `admin/phase-dates` |
| `backend/app/Http/Controllers/AppConfigController.php` | Public `/config` response now includes `selection_phase_start`/`conference_phase_start` |
| `backend/tests/Feature/AdminPhaseDatesControllerTest.php` | New test file: defaults are `null`, admin can set both, both can be cleared back to `null`, an invalid date is rejected with 422, non-admins are forbidden and leave the settings untouched |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/api/config.ts` | `AppConfig.selection_phase_start`/`conference_phase_start`, plus `setPhaseDates()` |
| `frontend/src/pages/admin/EventPage.tsx` | New `PhaseDatesForm` section (two `datetime-local` inputs), placed directly underneath the event title section, above the logo section — matches the requested placement. `PhaseSwitcher` gained a `formatPhaseDate()` helper (`d.M.yyyy H:mm`, e.g. `4.9.2026 9:00`) and a `durationLabel()` function appending `(until …)` / `(start - end)` / `(from …)` after each phase's name, computed from the two new config dates (falls back to nothing when a date isn't set) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `admin.phaseDates.*` block (labels/success/error) and `admin.phase.durationUntil`/`durationRange`/`durationFrom` |

Verified with `php artisan test` (104/104 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). Verified live against the running dev stack: logged in as the seeded admin, `POST /api/admin/phase-dates` persisted both dates and `GET /api/config` reflected them immediately; reset both back to `null` afterward so the dev DB stays clean. No browser available in this environment to visually confirm the duration-label rendering.

---

## Task — Speaker dashboard: introductory text + "Mein Vortrag"/"Mein Profil" tabs replacing the old link cards ✅

**Done:**

The consultant (speaker) dashboard previously showed a bullet-point action list plus two plain link cards ("Mein Profil bearbeiten" / "Meinen Vortrag bearbeiten") that navigated to separate `/profile` and `/session` pages. This replaces that with an introductory paragraph explaining the forum's workflow, followed by an inline tabbed view — mirroring the tab mechanism already used on the admin's per-speaker detail page (`ConsultantDetailPage.tsx`) — with "Mein Vortrag" on the left and "Mein Profil" on the right, showing the actual editable forms inline rather than linking away. This only applies during the preparation/selection phases (unchanged during the conference phase, which still shows the read-only conference action list — tabs don't make sense there since editing is locked).

| Change | Details |
|---|---|
| `frontend/src/pages/ConsultantSessionPage.tsx` | `SessionForm` exported (previously module-private) so it can be reused |
| `frontend/src/pages/ConsultantProfilePage.tsx` | `ProfileForm` exported (previously module-private) so it can be reused |
| `frontend/src/pages/DashboardPage.tsx` | `ConsultantDashboard`'s prep/selection branch now renders an intro paragraph (`dashboard.consultantIntro`) plus a new `ConsultantTabs` component: a tab bar (`session.title`/`profile.title` — reusing already-existing keys, "Mein Vortrag"/"Mein Profil") switching between `SessionTabContent`/`ProfileTabContent`, which `use()` freshly-fetched session/profile/series promises and render the imported `SessionForm`/`ProfileForm` directly, inline |
| `frontend/src/pages/DashboardPage.module.css` | New `.cardWide` (720px, `composes: card`, used only for the consultant's now-heavier tabbed content instead of the default 480px card) and `.tabs`/`.tab`/`.tabActive` (copied from the same pattern in `ConsultantDetailPage.module.css`) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `dashboard.consultantIntro`; removed the now-unused `dashboard.consultantActions`, `profile.editProfile`, `session.editSession` (nothing else referenced them after the link cards were removed) |

The standalone `/profile` and `/session` routes/pages were intentionally left in place (still directly reachable by URL) — only the dashboard's own entry point changed, per the request.

Verified with `tsc --noEmit`/`oxlint` (clean, no new warnings) and the full backend suite (104/104, unaffected by this frontend-only change). Verified live: fetched all changed files through the Vite dev server without error, logged in as a real seeded consultant and confirmed `GET /api/consultant/session` and `GET /api/consultant/profile` (the two endpoints the new tabs depend on) both return real data. No browser available in this environment to visually confirm the tab-switching interaction itself.

---

## Task — Self-service "forgot password" for speakers ✅

**Done:**

Speakers who log in with email/password (rather than LDAP) had no way to recover a forgotten password — only the admin-initiated invitation flow generated a `Password::createToken()` link. This reuses that exact same mechanism from the speaker's side.

**Backend:**

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/Auth/ForgotPasswordController.php` | New `sendResetLink()`: looks up a **consultant** (speaker) by email; if found, generates a token via the standard `Password::createToken()` broker (same one `AdminInviteController` already uses) and emails a `/set-password?token=...&email=...` link. Always returns a generic success response — whether or not the email exists — following the same anti-enumeration pattern already used by `ResendVerificationController` |
| `backend/app/Mail/SpeakerPasswordReset.php` + `backend/resources/views/emails/password-reset.blade.php` | New Mailable/view, styled like the existing `SpeakerInvitation` mail |
| `backend/routes/api.php` | `POST /auth/consultant/forgot-password` (public, no auth) |
| `backend/config/auth.php` | Clarified the existing `expire` comment — the 7-day window is now explicitly shared by both the invitation and forgot-password flows (a separate short-lived broker was considered but rejected: the token is *consumed* via the existing `AcceptInvitationController`/`Password::reset()`, which always uses the default `users` broker regardless of which broker minted the token, so a second broker's shorter `expire` would silently not be enforced) |
| `backend/tests/Feature/ForgotPasswordControllerTest.php` | New test file: sends mail for an existing speaker, stays silent (no mail, still 200) for an unknown email or a non-speaker (student) account, validates the email format, and an end-to-end test confirming the emailed link's token actually works against the existing `/auth/invitation/accept` endpoint to set a new password |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/api/auth.ts` | `forgotPassword(email)` → `POST /auth/consultant/forgot-password` |
| `frontend/src/pages/ForgotPasswordPage.tsx` (new) + reuses `SetPasswordPage.module.css` | Simple email-entry form; shows a generic "check your email" success message; "back to login" link |
| `frontend/src/pages/SetPasswordPage.module.css` | New `.backLink` class (shared styling for the new back-to-login link) |
| `frontend/src/App.tsx` | New route `/forgot-password` |
| `frontend/src/pages/LoginPage.tsx` | New "Passwort vergessen?"/"Mot de passe oublié ?" link, shown only on the consultant tab and only when NOT using LDAP (`!useLdap`) — matches the fact that LDAP-managed passwords aren't something this app can reset |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `login.forgotPassword` link label and a full `forgotPassword.*` block (title/subtitle/success/submit/submitting/errorGeneric/backToLogin) |

Verified with `php artisan test` (99/99 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings).

---

## Task — Reordered "Einstellungen" sections: "Züge" moved to last, under "Abschlussjahr" ✅

**Done:**

| Change | Details |
|---|---|
| `frontend/src/pages/admin/UsersPage.tsx` | `UsersPageContent` section order changed from Züge → Tags → Abschlussjahr to Tags → Abschlussjahr → Züge |

Purely a render-order change (no new state/props); verified with `tsc --noEmit` (clean).

---

## Task — Speaker preferred language: invite-time selection, per-language invitation templates, CSV column, and display/edit everywhere ✅

**Done:**

Three related TODOs, implemented together as one coherent feature since they share the same DB column and UI surface:
1. Per-language invitation text templates + a CSV "language" column for bulk invite.
2. A "preferred language" selector on the single-speaker invitation form, saved to the DB.
3. That language shown in the admin speakers list and editable on the speaker's own profile page.

**Backend:**

| Change | Details |
|---|---|
| `backend/database/migrations/2026_07_27_090000_add_language_to_consultant_profiles.php` | New `language` column on `consultant_profiles`, `string(5)`, default `'de'` |
| `backend/app/Models/ConsultantProfile.php` | `language` added to `$fillable` |
| `backend/app/Http/Controllers/AdminInviteController.php` | New `LANGUAGES = ['de', 'fr']` const. `invite()` now validates `language` (`Rule::in`) plus **two** invitation-body fields, `invitation_body_de`/`invitation_body_fr`, and sends whichever one matches the selected language. `bulkInvite()` takes the same two template fields; `parseCsv()` reads a 5th CSV column (`language`), lower-cased and defaulted to `'de'` when missing, blank, or not `de`/`fr` — each row picks its own template accordingly. `createAndInviteSpeaker()` now takes/stores `language` on the new `ConsultantProfile` row. |
| `backend/app/Http/Controllers/ConsultantProfileController.php` | `language` added to the speaker's self-service profile validation (`Rule::in(AdminInviteController::LANGUAGES)`), nullable so it doesn't break the existing "partial update" semantics |
| `backend/tests/Feature/AdminInviteControllerTest.php` | Rewritten around the new payload shape: template selection by language (DE default, FR when chosen), CSV column parsing incl. missing/blank → `de` default, per-row template selection, existing salutation/duplicate-email/skip tests updated to the new CSV/body fields |
| `backend/tests/Feature/ConsultantProfileControllerTest.php` | Two new tests: speaker can set `language` to `fr`, invalid language (`en`) fails validation |

**Frontend:**

| Change | Details |
|---|---|
| `frontend/src/api/invite.ts` | `LANGUAGE_OPTIONS`, `InvitePayload.language`, `invitation_body_de`/`invitation_body_fr` (replacing the single `invitation_body`); `bulkInviteSpeakers()` now takes both template strings |
| `frontend/src/pages/admin/InviteSpeakerPage.tsx` | New language `<select>` (DE/FR) next to email; the single "invitation message" textarea replaced by two — DE and FR |
| `frontend/src/pages/admin/BulkInviteSpeakersPage.tsx` | Same DE/FR textarea split; CSV hint text updated to document the new `language` column and its default |
| `frontend/src/api/admin.ts`, `frontend/src/api/auth.ts`, `frontend/src/api/profile.ts` | `language: string \| null` added to `AdminConsultantProfile`, `User.consultant_profile`, and `ConsultantProfileData` |
| `frontend/src/pages/admin/ConsultantsListPage.tsx` | New sortable "Sprache"/"Langue" column |
| `frontend/src/pages/admin/ConsultantDetailPage.tsx` | New read-only language row in the admin's per-speaker profile tab |
| `frontend/src/pages/ConsultantProfilePage.tsx` | New DE/FR `<select>` in the speaker's own editable profile (personal-info section) |
| `frontend/src/i18n/de.ts`, `fr.ts` | New keys: `admin.invite.fieldLanguage`/`fieldBodyDe`/`fieldBodyFr`, `admin.columns.language`, `profile.fieldLanguage`; `admin.bulkInvite.csvHint` updated to mention the new column |

Verified with `php artisan test` (94/94 passing) and `tsc --noEmit`/`oxlint` (clean, no new warnings). The surrounding English mail chrome (`speaker-invitation.blade.php`) was left as-is — only the admin-supplied body text is language-aware, matching the existing invitation-text mechanism.

---

## Task — "Anmeldung"/"Connexion" subtitle under the login page title ✅

**Done:**

| Change | Details |
|---|---|
| `frontend/src/pages/LoginPage.tsx` | New `<p className={styles.subtitle}>{t('login.subtitle')}</p>` directly under the `<h1>` title |
| `frontend/src/pages/LoginPage.module.css` | New `.subtitle` class (muted, centered); `.title`'s bottom margin tightened since the subtitle now carries the spacing before the tabs |
| `frontend/src/i18n/de.ts` / `fr.ts` | `login.subtitle`: `'Anmeldung'` (DE) / `'Connexion'` (FR) |

Frontend-only change; verified with `tsc --noEmit` (clean).

---

## Task — Moved tags administration from "Veranstaltung" to "Einstellungen" ✅

**Done:**

The tags manager (add/delete tags) lived on the "Veranstaltung" (event) admin page alongside event title/logo/details/phase. It's purely a taxonomy used to categorize speaker topics, so it fits better next to "Züge" (series) on the "Einstellungen" (settings) page — no backend changes were needed, this was a frontend-only relocation.

| Change | Details |
|---|---|
| `frontend/src/pages/admin/EventPage.tsx` | Removed the `TagsManager` component, its `tagsPromise` state/prop plumbing, the `admin.tagsOverview` section, and the now-unused `fetchAdminTags`/`createTag`/`deleteTag`/`Tag` imports |
| `frontend/src/pages/admin/UsersPage.tsx` | `TagsManager` moved here verbatim (uses the same `.addForm`/`.error`/`.nameCol`/`.deleteBtn` classes already present in `UsersPage.module.css`, identical to the ones it used in `EventPage.module.css`); rendered between the existing "Züge" (series) section and the graduation-year-range form, both driven by a new `tagsPromise` fetched via `fetchAdminTags()` |

Verified with `tsc --noEmit` (clean) and `oxlint` (no new warnings introduced).

---

## Task — Admin-uploadable event logo, shown on login page and top bar ✅

**Done:**

Event settings were already stored as generic key/value rows via `AppSetting` (event title, datetime, location, etc.), so the logo follows the same pattern rather than introducing a new model.

| Change | Details |
|---|---|
| `backend/app/Http/Controllers/AdminEventLogoController.php` | New controller: `update()` validates `logo` as `image\|max:2048`, stores it via `Storage::disk('public')` under `event-logo/`, and persists the path as the `event_logo_path` app setting; `destroy()` clears it |
| `backend/routes/api.php` | `POST /admin/event-logo` and `DELETE /admin/event-logo`, both admin-only (`auth:sanctum` + `RequireAdmin`) |
| `backend/app/Http/Controllers/AppConfigController.php` | Public `/config` response now includes `event_logo_url` (`/storage/{path}` or `null`) |
| `backend/tests/Feature/AdminEventLogoControllerTest.php` | New test file: default is `null`, admin can upload (file actually lands on the fake public disk) and remove, non-image uploads get a 422, non-admins are forbidden and leave the setting untouched |
| `frontend/src/api/config.ts` | `AppConfig.event_logo_url`, plus `setEventLogo(file)` (multipart) and `removeEventLogo()` |
| `frontend/src/contexts/EventTitleContext.tsx` | Extended with `eventLogoUrl`/`setEventLogoUrl` (fetched alongside the title on mount) so the logo updates live everywhere without a reload, same as the title already did |
| `frontend/src/components/AppTitle.tsx` | Renders the logo (if set) inline before the title text — this is the single shared header component used on every authenticated page, so the logo now shows up in every top bar automatically |
| `frontend/src/pages/LoginPage.tsx` / `LoginPage.module.css` | Shows the logo above the login card's title when one is configured (this page doesn't use `AppTitle` — it has its own static heading) |
| `frontend/src/pages/admin/EventPage.tsx` / `EventPage.module.css` | New `EventLogoForm` section (file picker + preview + upload/remove), placed next to the existing event-title form |
| `frontend/src/i18n/de.ts`, `fr.ts` | New `admin.eventLogoOverview` and `admin.eventLogo.*` strings |

Verified with `php artisan test` (88/88 passing) and `tsc --noEmit` (clean); no browser available in this environment to visually confirm rendering.

---

## Task — Admin speakers overview: profile picture column + "Status" column rename ✅

**Done:**

Two small admin-list tweaks to `frontend/src/pages/admin/ConsultantsListPage.tsx`:

| Change | Details |
|---|---|
| Profile picture column | New leading column, header-less (`<th>` with no label), showing the speaker's `consultant_profile.profile_picture_url` as a small circular avatar, or a 👤 placeholder if none is set. The backend already returned `profile_picture_url` via `ConsultantProfile`'s `$appends` — only the frontend `User` type (`frontend/src/api/auth.ts`) was missing the field, so it was added there. |
| "Aktiviert"/"Activé" column renamed to "Status" | The column header now reads `admin.columns.status` ("Status"/"Statut") instead of `admin.columns.activated` ("Aktiviert"/"Activé"). The cell content (Aktiviert/Ausstehend badge, driven by `email_verified_at`) is unchanged — only the header label changed. `admin.columns.activated` was removed from `de.ts`/`fr.ts` since nothing else referenced it; `activatedYes`/`activatedNo` (used for the badge text) were kept. |
| `frontend/src/pages/admin/AdminListPage.module.css` | New `.avatarCell`, `.avatar`, `.avatarPlaceholder` classes (table-sized circular avatar, mirroring the larger ones already used on `ConsultantDetailPage`) |

No backend changes were needed — purely additive on data already being sent by the API.

---

## Task — Limited topic description to 200 characters ✅

**Done:**

The speaker's topic/session `description` had no length limit anywhere — a `TEXT` column in Postgres and a plain `<textarea>` with no `maxLength` on the frontend.

| Change | Details |
|---|---|
| `backend/database/migrations/2026_07_26_140000_limit_topic_description_length.php` | New migration: `description` column changed from `text` to `string(200)` (nullable) |
| `backend/app/Http/Controllers/ConsultantSessionController.php` | Validation rule for `description` changed from `['nullable', 'string']` to `['nullable', 'string', 'max:200']` |
| `frontend/src/pages/ConsultantSessionPage.tsx` | Textarea gained `maxLength={200}` plus a `{description.length}/200` counter below it |
| `backend/tests/Feature/ConsultantSessionControllerTest.php` | New test file: asserts a 200-char description saves successfully and a 201-char description fails validation with a 422 |

Existing seeded topic descriptions are all well under 200 characters, so the column-type migration applies cleanly to existing data.

---

## Task — Language switcher now shows flag symbols instead of DE/FR text ✅

**Done:**

The shared `LanguageSwitcher` (used on login, register, set-password, email-verified, and dashboard pages) rendered its two buttons as plain "DE"/"FR" text. They're now flag emoji (🇩🇪/🇫🇷) instead. Accessibility is preserved — each button keeps its existing `aria-label` (the language name, e.g. "Deutsch"/"Français") and gained a matching `title` tooltip, with the flag glyph itself marked `aria-hidden` so screen readers announce the label, not the emoji.

| File | Purpose |
|---|---|
| `src/components/LanguageSwitcher.tsx` | New `FLAGS` map (`de: '🇩🇪'`, `fr: '🇫🇷'`); button content replaced with the flag inside an `aria-hidden` span; `title` attribute added |
| `src/components/LanguageSwitcher.module.css` | Rebuilt the button styling around emoji rather than text: larger `font-size` (flags render poorly small), inactive buttons dimmed via `opacity` instead of gray text, active button now a light-blue tinted background/border instead of a solid blue fill (a filled blue chip behind a flag emoji looked heavy-handed) |

Single shared component, so the change applies everywhere it's rendered. Verified via `tsc --noEmit` (clean) and fetching the component through the Vite dev server; no browser available in this environment to visually confirm rendering.

---

## Task — Reworded the speaker login page's invitation prompt ✅

**Done:**

The consultant tab's footer read "Registrierung nur auf Einladung. Einladung anfragen" ("Registration by invitation only. Request an invitation") — two adjacent, slightly redundant sentences. Reworded to a question + link: "Noch keine Zugangsdaten? Einladung anfragen" ("No login credentials yet? Request an invitation").

| File | Purpose |
|---|---|
| `src/i18n/de.ts` | `login.invitationOnly`: `'Registrierung nur auf Einladung.'` → `'Noch keine Zugangsdaten?'` |
| `src/i18n/fr.ts` | `login.invitationOnly`: `'Inscription sur invitation uniquement.'` → `"Pas encore d'identifiants ?"` |

`login.requestInvitation` (the mailto link text itself, "Einladung anfragen"/"Demander une invitation") was already correct and unchanged.

Verified: `tsc --noEmit` clean; both changed files fetch through the Vite dev server without error.

---

## Task — Confirmed: no email registration option for students on the login page ✅

**Done:** Already fully satisfied by the "students always log in via LDAP" task — the student tab's "Register" link and email-mode toggle were removed there, and `RegisterController` no longer accepts `role: student`. No further change needed; verified the current `LoginPage.tsx` shows only a username field and an informational message for the student tab, never an email/registration option.

---

## Task — Admin login moved off the front page to its own URL ✅

**Done:**

Admin previously logged in through the shared "Consultant" tab on `/login` (there was no dedicated admin auth path — `ConsultantLoginController` special-cased admin emails to bypass LDAP). Admin now has a fully separate login: its own backend controller/endpoints and its own frontend page at `/admin/login`, not linked from anywhere on the main `/login` page. The consultant and student login endpoints now reject admin credentials outright rather than special-casing them.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/Auth/AdminLoginController.php` | New — `login()` (email+password, `Auth::attempt` + `isAdmin()` check), `logout()`, `me()`; structurally mirrors the existing per-role login controllers but is admin-only and never touches LDAP |
| `routes/api.php` | New `auth/admin/{login,logout,me}` route group, same shape as the consultant/student ones |
| `app/Http/Controllers/Auth/ConsultantLoginController.php` | Removed the `isAdminEmail()` bypass in `login()` (no longer needed — admin has its own endpoint now); `loginViaPassword()`'s role check tightened from `! isConsultant() && ! isAdmin()` to `! isConsultant()`, so an admin's credentials are now rejected here even though they'd pass `Auth::attempt` |
| `app/Http/Controllers/Auth/StudentLoginController.php` | Removed the same now-unnecessary `isAdminEmail()` bypass; since `login()` already unconditionally called `loginViaLdap()` (previous task), removing the bypass left `loginViaPassword()` completely unreachable — deleted it entirely, along with the now-unused `Auth` import |
| `tests/Feature/AdminLoginControllerTest.php` | New — admin login success/wrong-password, a consultant/student's real credentials rejected via this endpoint, and `me()`/`logout()` work (using `Sanctum::actingAs()` rather than the generic `actingAs()`, since only the former attaches a real token object that `currentAccessToken()` can resolve) |
| `tests/Feature/LdapLoginControllerTest.php` | The two admin-bypass tests rewritten: `test_admin_cannot_log_in_via_the_consultant_endpoint` and `test_admin_email_login_via_student_endpoint_fails_without_attempting_ldap` now assert admin credentials are *rejected* by the consultant/student endpoints (previously asserted the opposite) |

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/AdminLoginPage.tsx` | New — plain email+password form, no tabs/LDAP toggle, posts to the new `loginAdmin()` API call |
| `src/App.tsx` | `/admin/login` route added (public, not wrapped in `RequireAuth`/`RequireAdmin` — it's the login page itself), not linked from anywhere else in the UI |
| `src/api/auth.ts` | New `loginAdmin(email, password)`; `logout()`/`getMe()` now route `'admin'` to the new `/auth/admin/*` endpoints instead of falling through to the consultant ones |
| `src/contexts/AuthContext.tsx` | `initUserPromise()`/`logout()` now pass the actual role straight through to `getMe()`/`apiLogout()` instead of collapsing anything non-student to `'consultant'` |
| `src/pages/LoginPage.tsx` | Updated the `forcePasswordLogin` comment — it no longer has anything to do with admin, since admin login lives at a separate URL entirely |

Verified live: `POST /api/auth/admin/login` with the seeded admin's credentials succeeds; the same credentials against `POST /api/auth/consultant/login` now return 422; the new `/admin/login` page fetches cleanly through the Vite dev server. Full backend suite (81 tests, up from 76) passes; `tsc --noEmit` clean.

---

## Task — Students admin overview: split name into last/first name columns, dropped the email column, CSV import gained an (ignored) password column ✅

**Done:**

Three related requests bundled together since they all touch the same "students have no real profile record" gap: the admin's Students overview showed a single combined "Name" column and an "Email" column that's rarely meaningful for LDAP-only students; splitting name into separate columns required actually storing first/last name separately, since `users.name` was always just a single concatenated string.

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_26_130000_add_first_last_name_to_users_table.php` | Adds nullable `first_name`/`last_name` to `users` (kept alongside the existing combined `name`, which other parts of the app — dashboard greetings, etc. — still read unchanged) |
| `app/Models/User.php` | `first_name`/`last_name` added to `#[Fillable(...)]` |
| `app/Http/Controllers/Auth/StudentLoginController.php` | `loginViaLdap()` now also populates `first_name`/`last_name` from the LDAP directory's `givenName`/`sn` attributes (read via the same lowercase raw-attribute keys as `cn`/`mail`) on both creation and every subsequent login |
| `app/Http/Controllers/AdminStudentImportController.php` | CSV rows now populate `first_name`/`last_name` directly from their own columns (previously only the concatenated `name` was stored); CSV format extended with a 5th column, `password` — parsed but intentionally discarded, since students always authenticate via LDAP and a local password is never checked; kept 4-column CSVs (from before this column existed) working unchanged |
| `tests/Feature/AdminStudentImportControllerTest.php` | Existing happy-path test now also asserts `first_name`/`last_name`; new test confirms a 5-column CSV with a password value imports fine and the password is never persisted (`user->password` stays `null`) |

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/StudentsListPage.tsx` | "Name" + "Email" columns replaced with sortable "Last name"/"First name" columns (both showing "—" when unset, e.g. for rows imported/logged-in before this change) |
| `src/api/auth.ts` | `User` type gains `first_name`/`last_name` |
| `src/i18n/{de,fr}.ts` | `admin.columns.lastName`/`firstName` added; `studentImport.csvHint` updated to mention the new `password` column and that it's ignored |
| `docker/ldap/students-import-sample.csv` | Header/rows updated to the 5-column format (empty `password` values, since it's unused) |

Verified live: reset and re-logged-in as the real dev-LDAP `student1`, confirming `first_name`/`last_name` come back populated from the directory (`"first_name":"Anna","last_name":"Weber"`); imported a CSV with a `password` column and confirmed the resulting user's `password` stays `null`. Full backend suite (76 tests) passes, `tsc --noEmit` clean.

---

## Task — Students always log in via LDAP username/password, no email fallback ✅

**Done:**

Students previously had two login mechanisms: LDAP username/password (when the `ldap_students` flag was on) or email/password with a confirmed email (when it was off). That fallback is gone — students now always authenticate via LDAP username/password, unconditionally. The `ldap_students` toggle itself is removed since nothing reads it anymore (consultants keep their separate, still-toggleable `ldap_consultants` flag, untouched by this change). Student self-registration (which created password-based accounts) no longer makes sense either, since students can't use a password to log in — the shared `/auth/register` endpoint is now consultant-only.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/Auth/StudentLoginController.php` | `login()` no longer branches on `AppSetting::getBool('ldap_students')` — always calls `loginViaLdap()` (except the existing admin-email carve-out, unchanged); `AppSetting` import removed (no longer used) |
| `app/Http/Controllers/AppConfigController.php` | `ldap_students` removed from the `GET /api/config` response |
| `app/Http/Controllers/Auth/RegisterController.php` | `role` validation narrowed from `Rule::in([ROLE_STUDENT, ROLE_CONSULTANT])` to `Rule::in([ROLE_CONSULTANT])` |
| `database/migrations/2026_07_26_120000_remove_ldap_students_setting.php` | New — deletes the `ldap_students` row from `app_settings` (the historical seeding migration `2026_06_30_120000_add_ldap_settings.php` is left untouched) |
| `routes/api.php` | Comment above the student auth route group updated to reflect the unconditional LDAP behavior |
| `tests/Feature/LdapLoginControllerTest.php` | Removed now-meaningless `AppSetting::set('ldap_students', 'true')` calls (LDAP is unconditional, nothing to toggle); renamed/reworded the two tests whose premise was "a flag mandates LDAP" to reflect "LDAP is always required" instead |
| `tests/Feature/LoginRecordsLastLoginTest.php` | Student cases rewritten from email/password to LDAP (via `DirectoryFake`/`LdapFake`, same pattern as `LdapLoginControllerTest`) — `test_student_ldap_login_records_last_login_at`, `test_failed_student_ldap_login_does_not_record_last_login_at`; added a matching failed-password case for consultants (`test_failed_consultant_password_login_does_not_record_last_login_at`), which wasn't covered before either |
| `tests/Feature/AdminStudentImportControllerTest.php` | Dropped the now-unnecessary `AppSetting::set('ldap_students', 'true')` call and its unused import |

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/LoginPage.tsx` | Student tab's `useLdap` is now hardcoded `true` (no longer derived from `config.ldap_students`); the "use email instead" toggle link now only ever renders for the consultant tab (there's nothing to toggle to on the student side anymore); student tab's "Register" link replaced with an informational message (`login.studentAccountInfo`) since students no longer self-register |
| `src/api/config.ts` | `ldap_students` removed from `AppConfig` |
| `src/api/auth.ts` | `loginStudent()` no longer takes a `useLdap` parameter — always posts `{ username, password }`; `register()`'s `role` parameter narrowed to the literal `'consultant'` |
| `src/pages/RegisterPage.tsx` | Removed the student/consultant role tab switcher (dead code once student registration was removed) — the form is consultant-only now, `role` is passed as the literal `'consultant'` |
| `src/i18n/{de,fr}.ts` | `login.noAccount`/`login.register` removed (unused); `login.studentAccountInfo` added |

Verified live against the running dev stack: `POST /api/auth/student/login` with `{username, password}` for a real dev-LDAP student (`student1`/`student123`) still succeeds with no flag set anywhere; the same endpoint with `{email, password}` now returns 422 unconditionally; `POST /api/auth/register` with `role: student` returns 422; the admin's `POST /api/auth/consultant/login` with `{email, password}` is unaffected. Full backend suite (75 tests) passes; `tsc --noEmit` clean.

---

## Task — Sample CSV of the 5 dev-LDAP students, ready for the student import feature ✅

**Done:**

A ready-to-use CSV matching the student-import feature's expected format (`lastname,firstname,class,username`), containing the 5 students already seeded in the dev LDAP server (`docker/ldap/bootstrap/02-students.ldif`) — same names and `uid`s, so importing it links each row up with that student's real LDAP account on their first login. LDAP itself has no notion of a school class, so class values (`8a`/`8b`/`9a`/`9b`/`10a`) were invented for the sample.

| File | Purpose |
|---|---|
| `docker/ldap/students-import-sample.csv` | New — 5 rows: `Weber,Anna,8a,student1` / `Frei,Lukas,8b,student2` / `Fischer,Elena,9a,student3` / `Keller,Noah,9b,student4` / `Baumann,Mia,10a,student5` |

Verified live: uploaded the file to `POST /api/admin/students/import` as the seeded admin — all 5 rows imported (`imported_count: 5`, none skipped), and `GET /api/admin/students` confirmed the correct name/`ldap_username`/`class` for each. Removed the resulting test rows afterward so the dev DB stays clean — the CSV file itself is the deliverable, meant to be uploaded through the Students → "Import Students" page whenever needed.

---

## Task — Removed the "choose your favorite topics" subtitle from the consultant dashboard ✅

**Done:**

During the preparation/selection phase, `ConsultantDashboard` reused the same `dashboard.phaseSelection` subtitle ("Auswahlphase — wähle deine Lieblingsthemen" / "choose your favorite topics") shown on the student dashboard — which doesn't make sense for a consultant, since topic selection is a student action. Removed that subtitle line from the consultant view (their card now goes straight from the greeting to their action list).

The admin dashboard was checked too, since the request called out both roles — it already has its own dedicated subtitle (`dashboard.adminSubtitle`, "Verwaltungspanel") and never showed the selection-phase text, so nothing needed to change there.

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/DashboardPage.tsx` | `ConsultantDashboard`'s preparation/selection-phase branch no longer renders the `dashboard.phaseSelection` subtitle |

Verified: `tsc --noEmit` clean, file fetched through the Vite dev server without error.

---

## Task — "Benutzer" admin area renamed to "Einstellungen" ✅

**Done:**

Now that the student CSV import has moved off this page (previous task), it only contains Series and the graduation-year range — genuine app settings, not user management — so "Benutzer" ("Users") was a misleading label for what's left. Renamed to "Einstellungen" ("Settings") / "Paramètres" in French. The route (`/admin/users`) and page component (`UsersPage.tsx`) were left as-is — internal identifiers, not user-visible — only the displayed label changed.

**Frontend:**

| File | Purpose |
|---|---|
| `src/i18n/de.ts`, `src/i18n/fr.ts` | `admin.usersOverview` renamed to `admin.settingsOverview`; value changed from `'Benutzer'`/`'Utilisateurs'` to `'Einstellungen'`/`'Paramètres'` |
| `src/pages/DashboardPage.tsx` | Nav card now reads `t('admin.settingsOverview')` |
| `src/pages/admin/UsersPage.tsx` | Page `<h1>` now reads `t('admin.settingsOverview')` |

Verified: `tsc --noEmit` clean, both changed files fetched through the Vite dev server without error, full backend suite (74 tests, unaffected) still passes.

---

## Task — Student CSV import moved from "Benutzer" to the Students admin area ✅

**Done:**

The CSV student-import form (added in an earlier task, embedded inline on the "Benutzer" page) now lives on its own page, `/admin/students/import`, reached via an "Import Students" button on the Students list — mirroring the existing "Bulk-invite Speakers" pattern already used for the equivalent consultant-side CSV import (a button on the list page, opening a dedicated import page with a back-link to the list). The "Benutzer" page no longer has anything student-related on it.

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/StudentImportPage.tsx` | New page — the CSV form + result/skipped-rows display, moved here wholesale from `UsersPage.tsx`'s `StudentImportForm`; page chrome (header, `<h1>`, back link to `/admin/students`) matches `BulkInviteSpeakersPage` |
| `src/pages/admin/StudentImportPage.module.css` | New — `.hint`/`.resultBox`/`.skippedTitle`/`.skippedList`, carried over from `UsersPage.module.css`'s copy (each page keeps its own, same approach used throughout this codebase) |
| `src/pages/admin/UsersPage.tsx` | `StudentImportForm` and its section (divider + label) removed; now only has Series and the graduation-year range |
| `src/pages/admin/UsersPage.module.css` | `.hint`/`.resultBox`/`.skippedTitle`/`.skippedList` removed (no longer used on this page) |
| `src/pages/admin/StudentsListPage.tsx` | Title row restructured to match `ConsultantsListPage`'s pattern — an "Import Students" button (`admin.studentImport.title`, reused from the button/page-title pair, same as `admin.bulkInviteSpeakers`) links to `/admin/students/import` |
| `src/App.tsx` | `/admin/students/import` route added, wrapped in `RequireAdmin` |
| `src/i18n/{de,fr}.ts` | `admin.backToStudents` added (the back-link on the new page couldn't reuse `admin.consultantDetail.backToList`, which is hardcoded to "Referenten"/"Intervenants") |

No backend change — reuses the existing `POST /api/admin/students/import` endpoint unchanged.

Verified: fetched all three changed/new `.tsx` files directly through the Vite dev server to confirm they transform without error; `tsc --noEmit` clean; full backend suite (74 tests, unaffected by this frontend-only move) still passes.

---

## Task — Remaining "Berufsorientierung"/"Job Orientation" leftovers replaced ✅

**Done:**

The previous app-rename task only touched the admin-configurable event title (the DB-backed setting and its i18n fallbacks). A few other places still carried the old name — none of them user-visible in the main UI, but all real: the speaker-invitation email's subject line, the `APP_NAME` env var (used for the mail "From" name), and the dev LDAP server's organisation label.

**Backend:**

| File | Purpose |
|---|---|
| `app/Mail/SpeakerInvitation.php` | Subject line no longer hardcodes "Job Orientation" — now interpolates `config('app.name')`, so it can never drift out of sync with `APP_NAME` again |
| `.env`, `.env.example` | `APP_NAME` changed from `JobOrientation` / `Laravel` (the latter was never updated from the Laravel skeleton default) to `"Forum der Berufe"` |

**Infra:**

| File | Purpose |
|---|---|
| `docker-compose.yml` | Dev LDAP service's `LDAP_ORGANISATION` changed from `"Job Orientation Dev"` to `"Forum der Berufe Dev"` |

Swept the whole repo for `Berufsorientierung`/`Orientation Professionnelle`/`Job Orientation` afterward — the only remaining hits are the historical event-title migrations (left untouched, per migration convention: they record what was true at the time) and the unrelated `joborientation` technical project/DB/Docker-image slug, which isn't the display brand name and is out of scope for this rename.

Verified: full backend suite (74 tests) still passes; `config('app.name')` resolves to `"Forum der Berufe"` live in the dev container after a `config:clear` + restart.

---

## Task — Teacher accounts removed from the dev LDAP server ✅

**Done:**

The dev LDAP directory (added in an earlier task) seeded 5 "teacher" and 5 "student" accounts; the teacher accounts are no longer part of it. The app has no "teacher" role or concept at all — they were only ever illustrative directory entries — so removing them just shrinks the seed data to what's actually useful for testing (the student LDAP login flow).

| File | Purpose |
|---|---|
| `docker/ldap/bootstrap/03-teachers.ldif` | Deleted |

Verified: recreated the `ldap_data`/`ldap_config` volumes (so the bootstrap LDIFs re-apply from scratch, since OpenLDAP only seeds on first init) and confirmed via `ldapsearch` that only the 5 `uid=student1..5` entries remain under `ou=people,dc=joborientation,dc=local`.

---

## Task — Students can only log in via LDAP when it's mandated, or via confirmed email otherwise ✅

**Done:**

The admin-bypass added in the previous task (routing any request with an `email` field straight to the password path, so the admin is never forced through LDAP) was too broad: it also let a *student* or *consultant* who happened to have a real password (e.g. self-registered, or created before LDAP was turned on for their role) bypass a `ldap_students`/`ldap_consultants` flag that was meant to make LDAP the only way in. The carve-out is now scoped to admin accounts specifically — looked up by role, not just "an email field was present" — so it still protects the admin without reopening a bypass for everyone else. When the relevant flag is on, a student/consultant's own password is no longer honored at all; when it's off, the existing confirmed-email-required password path is unchanged.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/Auth/StudentLoginController.php`, `.../ConsultantLoginController.php` | `login()`'s email-first bypass now calls a new private `isAdminEmail($email)` (`User::where('email', $email)->where('role', User::ROLE_ADMIN)->exists()`) instead of just checking `$request->filled('email')` — a non-admin submitting `email` while the LDAP flag is on now falls through to `loginViaLdap()`, which rejects it (422) for missing `username` rather than silently accepting the password |
| `tests/Feature/LdapLoginControllerTest.php` | Two new tests: a student with a real password+verified email, and a consultant likewise, both get 422 when submitting `email`/`password` while `ldap_students`/`ldap_consultants` is enabled — confirmed both fail against the previous (too-broad) admin bypass before confirming the fix |

Verified: full backend suite (74 tests) passes; confirmed the two new tests fail when the `isAdminEmail()` check is temporarily reverted to the plain `$request->filled('email')` check, then pass again with the fix restored.

---

## Task — App renamed to "Forum der Berufe" / "Forum des métiers" ✅

**Done:**

The admin-configurable event title's seeded default (previously "Berufsorientierung" / "Orientation Professionnelle", carried over from the app's original English name "Job Orientation") is now "Forum der Berufe" / "Forum des métiers". This is the value shown in the header/tab title before an admin ever customizes it via the Event page, and now also the fallback shown before `/api/config` has loaded.

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_26_110000_rename_event_title_to_forum_der_berufe.php` | New — updates the existing `event_title_de`/`event_title_fr` rows in `app_settings` (the historical seeding migration is left untouched, per migration convention) |
| `app/Http/Controllers/AppConfigController.php` | `event_title` fallback defaults (used only if the settings row is ever missing) updated to match |

**Frontend:**

| File | Purpose |
|---|---|
| `src/i18n/de.ts`, `src/i18n/fr.ts` | `login.title` and `dashboard.appName` (the static fallback shown before `/api/config` resolves) updated to the new name |

This also fixes `tests/Feature/AdminEventTitleControllerTest.php`, whose expectations had already been updated to the new name — it was failing against the still-unchanged seeded default until this migration/fallback update landed.

Verified: ran the new migration against the dev DB, full backend suite (72 tests) passes, `tsc --noEmit` clean.

---

## Task — Admin login can never be routed through LDAP ✅

**Done:**

Both `StudentLoginController` and `ConsultantLoginController` picked their auth path (password vs. LDAP) purely from the global `ldap_students`/`ldap_consultants` flags — so once an admin enabled LDAP for real consultants, the admin's own login (which shares the "Consultant" tab, since the admin only ever has a local email+password account) would be forced through the LDAP form and could never authenticate again. Login now routes on which field the request actually submitted (`email` → password path, always, regardless of the flag), and a hard invariant was added at the end of both LDAP paths that rejects the login outright if the resolved/matched user turns out to have the admin role — a defense-in-depth backstop in case a row ever ends up with an admin's `ldap_username` set through some other path.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/Auth/ConsultantLoginController.php`, `.../StudentLoginController.php` | `login()`: if the request has an `email` field, always go through `loginViaPassword()` — the `ldap_*` flag only decides the path when `username` was sent instead. `loginViaLdap()`: after resolving/creating the user, `if ($user->isAdmin())` throws a validation error before any consultant/student role check or profile update, so an admin can never complete authentication via LDAP even if matched |
| `tests/Feature/LdapLoginControllerTest.php` | Four new tests: admin logs in with email+password while `ldap_consultants`/`ldap_students` is enabled (with zero LDAP expectations set up — an accidental LDAP call would fail the test), and LDAP login is rejected when the resolved user has the admin role, for both controllers. Confirmed these fail against the pre-fix code (reproduced both issues) before confirming the fix. |

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/LoginPage.tsx` | New `forcePasswordLogin` state — a "Log in with email and password instead" / "Log in with username instead" toggle link appears under the form whenever LDAP is enabled for the active tab, letting the admin (or any consultant with a real password) opt out of the LDAP-styled form even while it's the default; `handleSubmit` now passes the effective `useLdap` value (previously it re-read the raw config flag, silently ignoring the toggle) |
| `src/pages/LoginPage.module.css` | `.switchModeLink` added |
| `src/i18n/{de,fr}.ts` | `login.useEmailInstead` / `login.useLdapInstead` added |

Verified against the running dev environment: enabled both `ldap_students` and `ldap_consultants`, seeded the admin (`AdminUserSeeder`), and confirmed `POST /api/auth/consultant/login` with `{ email, password }` still logs the admin in normally; a `{ username, password }` attempt for a non-existent LDAP entry named "admin" correctly fails instead of ever reaching a privileged account. Reset both flags and removed the test admin row afterward. Full backend suite passes for every test this change touches (2 pre-existing, unrelated failures remain in `AdminEventTitleControllerTest` — its expected default event title text no longer matches the migration's seeded default; not something this change touched).

---

## Task — CSV student import on the "Benutzer" admin page ✅

**Done:**

The "Benutzer" admin page gained a third section (after Series and the graduation-year range): a CSV upload that bulk-creates student accounts from `lastname,firstname,class,username` rows. Students get a new `class` (school class, e.g. "8a") column, which the app had no equivalent of before. This is explicitly a student-only import — imported rows get `role: student`, `ldap_username` set from the CSV's `username` column, and no password/email, since the intended flow is that the student later logs in via LDAP (or the login gets enriched from the directory) — the import just pre-provisions the roster (name + class) ahead of that first login.

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_26_100000_add_class_to_users_table.php` | Adds nullable `class` (`varchar(50)`) to `users` |
| `app/Models/User.php` | `class` added to the `#[Fillable(...)]` list |
| `app/Http/Controllers/AdminStudentImportController.php` | New — `POST /api/admin/students/import`, validates an uploaded `csv` file (`mimes:csv,txt`); parses rows (header row skipped, columns positional: lastname, firstname, class, username; blank lines skipped) mirroring `AdminInviteController::bulkInvite()`'s existing CSV pattern; per-row validates via `Validator::make` (all four fields required, `username` unique against `users.ldap_username` — duplicates *within* the same file are caught too, since rows are processed sequentially, same as the speaker bulk-invite); creates a `User` per valid row (`role: student`, `ldap_username`, `name`, `class`, `password: null`); returns `{ imported_count, imported[], skipped[] }` |
| `routes/api.php` | `POST admin/students/import` added to the existing admin-only group |
| `tests/Feature/AdminStudentImportControllerTest.php` | Covers: happy path (2 rows imported, correct `name`/`ldap_username`/`class`/`role` persisted), row-level skipping (duplicate username against an existing student, missing username, duplicate within the file — 3 skipped / 1 imported), blank-line handling, non-admin forbidden, and — using the same `LdapRecord\Testing\DirectoryFake` approach as the new LDAP login tests — that a student's imported `class` survives a subsequent LDAP login (the login controller never touches that column, so it isn't overwritten even though name/email get refreshed from the directory) |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/admin.ts` | New `importStudents(csv)` (multipart POST) and `StudentImportResult`/`StudentImportSkippedRow` types |
| `src/api/auth.ts` | `User` type gains `class: string \| null` |
| `src/pages/admin/UsersPage.tsx` | New `StudentImportForm` component — CSV file input + submit, same result/skipped-rows display pattern as `BulkInviteSpeakersPage`; added as a third section on the page (Series → graduation-year range → student import), each separated by the existing `phaseDivider`/`phaseLabel` styling |
| `src/pages/admin/UsersPage.module.css` | `.hint`, `.resultBox`, `.skippedTitle`, `.skippedList` added (carried over from `BulkInviteSpeakersPage.module.css`'s existing styles, since each page keeps its own copy of this shared visual pattern — same approach used for `EventPage.module.css` earlier) |
| `src/pages/admin/StudentsListPage.tsx` | New sortable "Class" column, showing "—" when unset |
| `src/i18n/{de,fr}.ts` | `admin.columns.class`; `admin.studentImport.*` (title, fieldCsv, csvHint, submit, submitting, resultSummary, skippedTitle, errorGeneric) added |

**CSV format expected:** a header row followed by `lastname,firstname,class,username` per line, e.g.:
```csv
lastname,firstname,class,username
Doe,Jane,8a,jdoe
Smith,John,8b,jsmith
```

Verified against the running dev environment: `POST /api/admin/students/import` with a 2-row CSV created both student records with the correct `class`/`ldap_username`, reflected immediately in `GET /api/admin/students`; cleaned up the test rows afterward. Full backend suite (68 tests, up from 63) passes. `tsc --noEmit` is clean.

---

## Task — LDAP dev server added to docker-compose, seeded with 5 test students + 5 test teachers ✅

**Done:**

The app already supported LDAP login (toggle via `AppSetting::set('ldap_students'|'ldap_consultants', 'true')`), but there was never an actual LDAP server in the local dev stack to test it against — `LDAP_HOST` in `.env` pointed at `127.0.0.1` with no username/password/base DN filled in. There's now a real `ldap` service in `docker-compose.yml`, seeded on first boot with 10 accounts (5 "student", 5 "teacher" — the LDAP directory itself doesn't know about the app's roles, it's just realistic seed data devs can log in with once they flip the LDAP flag for students/consultants).

**Docker:**

| File | Purpose |
|---|---|
| `docker-compose.yml` | New `ldap` service (`osixia/openldap:1.5.0`), org `dc=joborientation,dc=local`, admin password `admin`, port `389` exposed; two new named volumes (`ldap_data`, `ldap_config`) so the directory survives container restarts; `LDAP_REMOVE_CONFIG_AFTER_SETUP: "false"` — without this the image deletes the bootstrap-ldif bind mount after first boot, which (since it's a bind mount, not a copy) deletes the source files on the host too |
| `docker/ldap/bootstrap/01-people-ou.ldif` | Creates `ou=people,dc=joborientation,dc=local` |
| `docker/ldap/bootstrap/02-students.ldif` | 5 students (`uid=student1`…`student5`), `inetOrgPerson`, password `student123`, `employeeType: student` |
| `docker/ldap/bootstrap/03-teachers.ldif` | 5 teachers (`uid=teacher1`…`teacher5`), same shape, password `teacher123`, `employeeType: teacher` |

All accounts sit flat under `ou=people,...` (not further nested) because `StudentLoginController`/`ConsultantLoginController` build the bind DN as `uid={username},{base_dn}` directly — so `LDAP_BASE_DN` must point at the OU that directly contains the user entries.

**Backend config:**

| File | Purpose |
|---|---|
| `.env` | `LDAP_HOST=ldap`, `LDAP_USERNAME="cn=admin,dc=joborientation,dc=local"`, `LDAP_PASSWORD=admin`, `LDAP_BASE_DN="ou=people,dc=joborientation,dc=local"` (previously all blank/placeholder) |
| `.env.example` | Same LDAP block added (previously had none at all) with a comment pointing at the seeded test accounts and how to flip the flags |

**Two pre-existing bugs found and fixed while verifying the LDAP server actually works end-to-end** (both were silent — nothing in the test suite exercised the LDAP login path before):

1. **Auth bypass** — `authenticateViaLdap()` in both `StudentLoginController` and `ConsultantLoginController` called `$connection->auth()->attempt($userDn, $password, true)` but ignored its boolean return value, unconditionally `return true`-ing unless an exception was thrown. Since a failed bind returns `false` rather than throwing, **any password was accepted for a valid username** once LDAP was enabled. Fixed by returning the `attempt()` result directly.
2. **Wrong `$stayBound` argument** — the `true` third argument told the connection to stay bound *as the just-authenticated user* after the credential check, instead of rebinding as the configured admin user. The subsequent `findLdapUser()` search then ran under the unprivileged user's bind and silently failed (caught by its own generic `catch`), so every LDAP login showed the raw username as the name and no email, instead of the directory's `cn`/`mail`. Fixed by dropping the third argument (default `false`), so the connection rebinds as the admin user before the profile lookup.

| File | Purpose |
|---|---|
| `app/Http/Controllers/Auth/StudentLoginController.php`, `.../ConsultantLoginController.php` | `authenticateViaLdap()`: `return $connection->auth()->attempt($userDn, $password);` instead of always `return true;` after a `, true` stay-bound call |
| `tests/Feature/LdapLoginControllerTest.php` | New — uses `LdapRecord\Testing\DirectoryFake`/`LdapFake` to fake the LDAP bind without a real server: student/consultant login succeeds with a bind expectation that matches the DN+password, and is rejected (422) when the fake bind returns an "invalid credentials" error response. Confirmed these tests fail against the pre-fix code (reproduced the exact bypass) before confirming they pass against the fix. |
| `phpunit.xml` | Added `LDAP_LOGGING=false` for the test environment — with it left on, the first LDAP operation in a full test run tripped an unrelated Laravel Pail (log viewer) container-resolution error inside the LDAP event listener, which the controller's generic exception handler swallowed as an auth failure, making the new tests order-dependent/flaky. Disabling LDAP's own event logging during tests (consistent with `MAIL_MAILER=array`, `BROADCAST_CONNECTION=null`, etc. already in that file) sidesteps it entirely. |

Verified against the running dev stack: brought up the `ldap` service, confirmed all 10 seeded entries via `ldapsearch`, enabled `ldap_students`/`ldap_consultants` via `AppSetting::set()`, and logged in live as `student1`/`student123` and `teacher1`/`teacher123` through the real HTTP endpoints — correct name/email came back from the directory, a wrong password was rejected (422), and a nonexistent username was rejected (422). Full backend suite (63 tests, up from 59) passes, run three times in a row with no flakiness.

---

## Task — English removed as an app language; only French and German remain ✅

**Done:**

The app previously offered EN/FR/DE throughout — language switcher, i18next resources, and the per-language event title. English is now removed entirely: the switcher only offers DE/FR, i18next only loads the German and French bundles, and the admin's event-title form only has German/French fields.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminEventTitleController.php` | `update()` no longer validates/persists an `en` field — only `de`/`fr` (`required\|string\|max:150`) |
| `app/Http/Controllers/AppConfigController.php` | `GET /api/config`'s `event_title` object no longer includes `en` |
| `database/migrations/2026_07_26_090000_remove_event_title_en_setting.php` | New — deletes the `event_title_en` row from `app_settings` (the historical seeding migration `2026_07_22_110000_add_event_title_settings.php` is left untouched, per migration convention) |
| `tests/Feature/AdminEventTitleControllerTest.php` | All four tests updated to drop `en` from payloads/assertions; the "requires all three languages" test renamed to `test_updating_the_event_title_requires_both_languages` and now omits `fr` instead of `en` |

**Frontend:**

| File | Purpose |
|---|---|
| `src/i18n/index.ts` | Removed the `en` resource import/registration; `fallbackLng`/`supportedLngs` now `'de'` / `['fr', 'de']` |
| `src/i18n/en.ts` | Deleted — no longer loaded |
| `src/i18n/de.ts`, `src/i18n/fr.ts` | Removed their own `lang.en` entry and the `admin.eventTitle.fieldEn` key (both unused now that no locale needs an "English" label or field) |
| `src/components/LanguageSwitcher.tsx` | `LANGS` now `['de', 'fr']`; resolved-language fallback changed from `'en'` to `'de'` |
| `src/components/AppTitle.tsx`, `src/App.tsx` (`DocumentTitle`) | The `'en' \| 'de' \| 'fr'` language union narrowed to `'de' \| 'fr'`; the `?? eventTitle.en` fallback changed to `?? eventTitle.de` |
| `src/api/config.ts` | `EventTitle` interface no longer has an `en` field |
| `src/pages/admin/EventPage.tsx` | `EventTitleForm` no longer has English state/input/payload — only German/French |

Verified via `tsc --noEmit` (clean, no stray `en` references left in `frontend/src`) and a live round trip: `GET /api/config` no longer returns `event_title.en`, and `POST /api/admin/event-title` with just `{ de, fr }` persists correctly.

---

## Task — Event title and Tags are now editable directly on the "Veranstaltung" page ✅

**Done:**

The "Veranstaltung" (Event) admin page previously had nav-card links out to separate `/admin/tags` and `/admin/event-title` pages. Both are now embedded directly on the Event page itself, alongside the existing date/time+location form and phase switcher — following the same "move the whole manager inline" approach used for Series on the Benutzer page. The two standalone pages are gone since they'd otherwise duplicate the same UI.

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/EventPage.tsx` | `EventTitleForm` (3-language title form) and `TagsManager` (add/delete tags list) moved here wholesale from the deleted `EventTitlePage.tsx`/`TagsListPage.tsx`; both render inline between the event-details form and the phase switcher, each under its own section label |
| `src/pages/admin/EventPage.module.css` | New — add-form/table/error styles carried over from the deleted `TagsListPage.module.css` |
| `src/pages/admin/EventTitlePage.tsx`, `src/pages/admin/TagsListPage.tsx`, `.module.css` | Deleted — fully superseded by the inline versions on `EventPage` |
| `src/App.tsx` | `/admin/event-title` and `/admin/tags` routes and their imports removed |

No backend change — reuses the existing `POST /api/admin/event-title`, `GET/POST/DELETE /api/admin/tags` endpoints unchanged. Tag renaming was not added (only "editable directly on that page" was requested, i.e. inline placement — not a new capability); the existing add/delete behavior is unchanged, just relocated.

Verified live: `GET /api/admin/tags` (the endpoint `TagsManager` now calls from its new home) still returns the full tag list as an authenticated admin. Did not visually verify in a browser (none available here) — `tsc --noEmit` is clean and every changed/new file was confirmed to transform through the Vite dev server without error.

---

## Task — Latest possible graduation year is always "last year", relative to today ✅

**Done:**

Speakers were previously able to select a graduation year up to whatever the admin configured (or 2050 by default) — including the current year or future years, which doesn't make sense for a graduation date. The latest selectable/configurable graduation year is now always `today's year − 1`, computed dynamically rather than a fixed number, so the constraint keeps moving forward with each passing year.

**Backend:**

| File | Purpose |
|---|---|
| `app/Models/AppSetting.php` | New `graduationYearMax()` helper — returns `min(stored graduation_year_max, now()->year - 1)`, so even a stale/pre-existing stored value (e.g. the old `2050` default) can never violate the rule once read back |
| `app/Http/Controllers/AppConfigController.php` | `graduation_year_range.max` now comes from `AppSetting::graduationYearMax()` instead of the raw stored value |
| `app/Http/Controllers/ConsultantProfileController.php` | `graduation_year` validation's upper bound now comes from `AppSetting::graduationYearMax()` |
| `app/Http/Controllers/AdminGraduationYearRangeController.php` | `min`/`max` validation's ceiling changed from a fixed `2100` to `now()->year - 1`, so the admin gets a proper validation error (not a silent clamp) if they try to set the range's max to this year or later |
| `tests/Feature/AdminGraduationYearRangeControllerTest.php` | Rewrote the year-based assertions to be relative to `now()->year` instead of hardcoded (previously asserted a fixed `2050`/`2030`, which would break every year); added: rejecting a `max` of the current year, and a stored `2050` being clamped to `now()->year - 1` on read |
| `tests/Feature/ConsultantProfileControllerTest.php` | New test: `graduation_year` equal to the current year is rejected (422) |

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/UsersPage.tsx` | Graduation-year-range form's `max` input attribute now uses `new Date().getFullYear() - 1` instead of a fixed `2100` |

The speaker-facing profile form (`ConsultantProfilePage.tsx`) needed no change — it already reads its `min`/`max` from `fetchConfig().graduation_year_range`, so it picks up the new dynamic ceiling automatically.

Verified live: `GET /api/config` returns `graduation_year_range.max: 2025` (today being 2026-07-23) even though the underlying stored setting is still `2050` from an earlier migration — confirming the clamp works without needing a data fix.

---

## Task — Pencil-icon tag editing on Topics, and inline-editable "Züge" on the Benutzer page ✅

**Done:**

### Topics overview: tag editing trigger is now a pencil icon inside the tag itself

Previously clicking a separate "Change tag"/"Tag ändern" button next to the tag name opened the editor. Now the tag pill itself (or a "—" placeholder when unset) is the clickable trigger, with a small pencil icon inside it.

| File | Purpose |
|---|---|
| `src/pages/admin/TopicsListPage.tsx` | `TagCell`'s non-editing state is now a single `<button>` containing the tag name (or "—") plus a ✏️ icon, replacing the separate "Edit tag" button |
| `src/pages/admin/AdminListPage.module.css` | `.tagEditBtn` (no longer used) replaced with `.tagPencilBtn` / `.tagPencilIcon` — the pill itself is now the clickable button |

### "Benutzer" page: Series ("Züge") is now a fully inline-editable list

The Series list previously lived on its own page (`/admin/series`, linked via a nav card from "Benutzer") and only supported add/delete. It's now embedded directly in the "Benutzer" page, and gained rename support — the standalone page is gone since it would otherwise duplicate the same UI.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminSeriesController.php` | New `update()` — validates a unique `name` (`Rule::unique(...)->ignore($series->id)`, so renaming to its own current name is allowed), updates the record |
| `routes/api.php` | `PUT admin/series/{series}` added next to the existing `POST`/`DELETE` |
| `tests/Feature/AdminSeriesControllerTest.php` | New: admin renames a series, renaming to another series' existing name is rejected (422), renaming to its own current name is allowed, non-admin forbidden |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/series.ts` | New `updateSeries(id, name)` |
| `src/pages/admin/UsersPage.tsx` | Series manager (add form + table) moved here wholesale from the deleted `SeriesListPage.tsx`, with a new `SeriesRow` component adding pencil-icon rename (same interaction pattern as the Topics tag editor: click pencil → inline text input + Save/Cancel) |
| `src/pages/admin/UsersPage.module.css` | New — add-form/table/pencil/edit-row styles (carried over from the deleted `SeriesListPage.module.css`, plus new `.nameRow`/`.pencilBtn`/`.editRow`/`.saveBtn`/`.cancelBtn`) |
| `src/pages/admin/SeriesListPage.tsx`, `.module.css` | Deleted — fully superseded by the inline version on `UsersPage` |
| `src/App.tsx` | `/admin/series` route and its import removed |
| `src/i18n/{en,de,fr}.ts` | `admin.series.save` added; `admin.series.errorGeneric` reworded from "Could not add…" to "Could not save…" since it now covers both create and rename failures |

Verified against the running dev environment: `PUT /api/admin/graduation-year-range`-style round trip confirmed for the new series rename endpoint (renamed a live series, verified via `GET /api/series`, renamed back). Did not visually verify in a browser (none available here) — `tsc --noEmit` is clean and every changed/new file was confirmed to transform through the Vite dev server without error.

---

## Task — Admin list views: sortable columns, extra columns, editable tag, tag visible to speaker, linked title ✅

**Done:** A batch of small admin/speaker UX improvements, listed individually below.

### Assigned tag visible on the speaker's own session page

The speaker's "My Session"/"Mein Vortrag" page now shows their topic's currently assigned tag as a read-only badge directly beneath the title field ("Not yet assigned" if the admin hasn't set one yet). No backend change — `GET /api/consultant/session` already returned the tag.

| File | Purpose |
|---|---|
| `src/pages/ConsultantSessionPage.tsx` | Read-only tag badge added beneath the title field |
| `src/pages/ConsultantSessionPage.module.css` | `.tagBadgeRow`, `.tagBadge`, `.tagBadgeNone` added |
| `src/i18n/{en,de,fr}.ts` | `session.fieldTag`, `session.tagNotAssigned` added |

### Event title in the top bar links to the dashboard

`AppTitle` now renders a `<Link to="/dashboard">` instead of a plain `<span>`, so clicking the event title in the header returns any role to their dashboard.

| File | Purpose |
|---|---|
| `src/components/AppTitle.tsx` | Renders `Link` instead of `span` |
| `src/pages/{ConsultantSessionPage,DashboardPage,ConsultantProfilePage}.module.css`, `src/pages/admin/{AdminListPage,ConsultantDetailPage}.module.css` | `.appName` gains `text-decoration: none` (all 5 identical `.appName` blocks across the app, since a `<Link>` renders an `<a>` with a default underline) |

### "Last login" column for students

| File | Purpose |
|---|---|
| `database/migrations/2026_07_23_090000_add_last_login_at_to_users_table.php` | Adds nullable `last_login_at` timestamp to `users` |
| `app/Models/User.php` | `last_login_at` added to `$fillable`/casts; new `recordLogin()` helper (`update(['last_login_at' => now()])`) |
| `app/Http/Controllers/Auth/StudentLoginController.php`, `.../ConsultantLoginController.php` | `recordLogin()` called on successful login in all four paths (student/consultant × password/LDAP) |
| `tests/Feature/LoginRecordsLastLoginTest.php` | New — password login (student + consultant) records `last_login_at`; a failed login does not |
| `src/api/auth.ts` | `User.last_login_at: string \| null` added |
| `src/pages/admin/StudentsListPage.tsx` | New "Last login" column — formatted local date/time, or "Never" |
| `src/i18n/{en,de,fr}.ts` | `admin.columns.lastLogin` / `.neverLoggedIn` added |

Login tracking was added uniformly to both student and consultant logins (all four auth paths run through the same `User` model), even though only the students view surfaces it right now — simpler than special-casing one role, and the column is trivial to add to the speakers view later if needed.

### Speakers admin view: swapped "LDAP username" for "Tag"

Speakers never have an LDAP account (LDAP is student-only in this app), so that column was always empty; replaced with the speaker's presentation tag, which is actually useful here.

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminController.php` | `consultants()` now eager-loads `topics.tag` (previously only `consultantProfile`) |
| `tests/Feature/AdminControllerTest.php` | New test: consultants list includes each speaker's topic tag |
| `src/api/admin.ts` | New `AdminConsultantListItem` type (`User & { topics: AdminConsultantTopic[] }`); `fetchAdminConsultants()` return type updated |
| `src/pages/admin/ConsultantsListPage.tsx` | "LDAP Username" column removed, "Tag" column added (`topics[0]?.tag?.name`) |

### Topics admin view: tag column is now editable inline

Reuses the same edit-in-place pattern already built for the consultant detail page's session tab (`POST /api/admin/topics/{topic}/tag`, unchanged).

| File | Purpose |
|---|---|
| `src/pages/admin/TopicsListPage.tsx` | New `TagCell` component — click "Edit tag" to reveal a `<select>` + Save/Cancel, same UX as `ConsultantDetailPage`'s `TagEditor`; state updates locally on save, no full reload |
| `src/pages/admin/AdminListPage.module.css` | `.tagEditRow`, `.tagEditBtn`, `.tagSaveBtn`, `.tagCancelBtn`, `.tagError` added (copied from `ConsultantDetailPage.module.css`'s existing styles so this shared list-page stylesheet can support the same inline editor) |

### All three admin list views are now sortable by column header

Client-side sort (all data is already fetched in one page load, no pagination) — click a header to sort ascending, click again to reverse, click a different header to sort by that column ascending. Applied to Students, Speakers, and Topics (the three record-list views); the Series/Tags pages are simple add/delete lists, not really "views" in the same sense, so left unchanged.

| File | Purpose |
|---|---|
| `src/hooks/useSortableData.ts` | New generic hook — takes the row array plus a `{ columnKey: (row) => string \| number \| null }` accessor map; returns the sorted array, current sort key/direction, and a `requestSort(key)` toggler. Nulls always sort last regardless of direction |
| `src/components/SortableHeader.tsx` | New generic `<th>` component — shows a ▲/▼ indicator on the active column, clickable to sort |
| `src/pages/admin/AdminListPage.module.css` | `.sortableTh` (cursor + hover) added |
| `src/pages/admin/{StudentsListPage,ConsultantsListPage,TopicsListPage}.tsx` | Wired up `useSortableData` + `SortableHeader` for every column |

Verified via `tsc --noEmit` (clean) and by fetching every new/changed file through the Vite dev server to confirm it transforms without error; did not visually verify in a browser (none available in this environment).

---

## Task — Language switcher order: DE / FR / EN ✅

**Done:**

The language switcher buttons (shared `LanguageSwitcher` component, used on the login, register, set-password, email-verified, and dashboard pages) were ordered EN/FR/DE. Reordered to DE/FR/EN.

**Frontend:**

| File | Purpose |
|---|---|
| `src/components/LanguageSwitcher.tsx` | `LANGS` array reordered from `['en', 'fr', 'de']` to `['de', 'fr', 'en']` |

Single shared component, so the new order applies everywhere it's rendered with no other changes needed.

---

## Task — "Veranstaltung" and "Benutzer" as separate top-level admin pages, with event date/time/location and a graduation-year range ✅

**Done:**

The "Veranstaltung" section that was previously embedded in the admin dashboard (from the prior task) is now its own page at `/admin/event`, reached via a top-level "Veranstaltung" nav item. It gained two new fields: event date/time and a free-text location. Separately, "Züge" (Series) moved off the dashboard entirely into a new "Benutzer" page at `/admin/users`, which also gained a new setting: the admin-configurable range of years in which a speaker can have finished school — previously hardcoded (1990–2050) in both the backend validation and the profile form.

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_22_120000_add_event_details_and_graduation_year_range_settings.php` | Seeds four new `app_settings` rows: `event_datetime` (null), `event_location` (null), `graduation_year_min` ('1990'), `graduation_year_max` ('2050') |
| `app/Http/Controllers/AppConfigController.php` | `GET /api/config` gains `event_datetime`, `event_location`, and `graduation_year_range: { min, max }` |
| `app/Http/Controllers/AdminEventDetailsController.php` | New — `POST /api/admin/event-details`, validates `event_datetime` (`nullable\|date`) and `event_location` (`nullable\|string\|max:255`), persists both (either can be cleared to `null`) |
| `app/Http/Controllers/AdminGraduationYearRangeController.php` | New — `POST /api/admin/graduation-year-range`, validates `min`/`max` (`integer`, `1900`–`2100`, `max >= min` via `gte:min`), persists both as strings |
| `app/Http/Controllers/ConsultantProfileController.php` | `graduation_year` validation no longer hardcodes `min:1990\|max:2050` — now reads `graduation_year_min`/`graduation_year_max` from `AppSetting` at request time and builds the rule dynamically |
| `routes/api.php` | `POST admin/event-details` and `POST admin/graduation-year-range` added to the existing admin-only group |
| `tests/Feature/AdminEventDetailsControllerTest.php` | New — public config defaults, admin sets both fields (reflected back in `/api/config`), location/datetime can be cleared to null, invalid datetime rejected (422), non-admin forbidden |
| `tests/Feature/AdminGraduationYearRangeControllerTest.php` | New — public config defaults, admin update (reflected back in `/api/config`), `min > max` rejected (422), non-admin forbidden |
| `tests/Feature/ConsultantProfileControllerTest.php` | New — graduation year validated against the default range, and against an admin-configured range (rejects outside it, accepts and persists inside it) |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/config.ts` | New `GraduationYearRange` type; `AppConfig` gains `event_datetime`, `event_location`, `graduation_year_range`; new `setEventDetails()` and `setGraduationYearRange()` calls |
| `src/pages/admin/EventPage.tsx` | New page at `/admin/event` — inline date/time (`<input type="datetime-local">`) + location form, nav cards to the existing Tags and Event Title pages, and the phase switcher (moved here wholesale from the dashboard, same UI/behavior) |
| `src/pages/admin/UsersPage.tsx` | New page at `/admin/users` — nav card to the existing Series page, plus an inline graduation-year-range form (min/max number inputs) |
| `src/pages/DashboardPage.tsx` | `AdminDashboard` simplified back to a flat nav: Students, Speakers, Topics, **Veranstaltung** (→ `/admin/event`), **Benutzer** (→ `/admin/users`); the phase switcher and the previous "Veranstaltung" sub-grouping (Series/Tags/EventTitle) were removed from this page since they now live on the two new pages |
| `src/pages/ConsultantProfilePage.tsx` | `graduation_year` input's `min`/`max` now come from `fetchConfig().graduation_year_range` instead of hardcoded `1990`/`2050` (fetched alongside the existing profile + series promises, all under the same `Suspense` boundary) |
| `src/App.tsx` | `/admin/event` and `/admin/users` routes added, both wrapped in `RequireAdmin` |
| `src/i18n/{en,de,fr}.ts` | `admin.usersOverview` label added; `admin.eventDetails.*` and `admin.graduationYearRange.*` key groups added (the existing `admin.eventSection` key is now reused as both the dashboard nav label and the new page's `<h1>`) |

Verified against the running dev environment: `POST /api/admin/event-details` and `POST /api/admin/graduation-year-range` persist correctly and are reflected in `GET /api/config` (checked live, then reverted to defaults). Did not visually verify the new pages in a browser (none available in this environment) — verified instead via `tsc --noEmit` (clean) and fetching each changed/new `.tsx` file directly through the Vite dev server to confirm it transforms without error.

---

## Task — Group "Züge", "Tags", "Veranstaltungstitel" and "Phase" into a "Veranstaltung" section on the admin dashboard ✅

**Done:**

The admin dashboard's nav grid previously listed all six admin destinations (Students, Speakers, Topics, Series, Tags, Event Title) as one flat list, with the phase switcher below as its own separately-labeled block. Series/Tags/Event Title and the phase switcher are event-specific settings, so they're now grouped under one "Veranstaltung"/"Event" section, visually separated (via the existing divider + label pattern already used for the phase switcher) from the general admin nav (Students, Speakers, Topics).

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/DashboardPage.tsx` | `AdminDashboard`'s single `navItems` array split into `navItems` (Students/Speakers/Topics) and `eventNavItems` (Series/Tags/Event Title); a new `admin.eventSection` divider+label heading (reusing the existing `.phaseDivider`/`.phaseLabel` styles) now sits between the two nav-card grids, with the "Current phase" switcher renders directly below the event nav cards, under the same section |
| `src/i18n/{en,de,fr}.ts` | `admin.eventSection` key added: "Event" / "Veranstaltung" / "Événement" |

No new routes or components — purely a rearrangement of existing nav cards and the existing phase-switcher UI on one page.

---

## Task — Admin-chosen event title shown in the top-left header bar ✅

**Done:**

The static "Job Orientation" app name that appeared top-left in every page header is now the admin-configured event title for the current UI language (the same value already used for the browser tab title), and updates live across the app the moment an admin saves a new one.

**Frontend:**

| File | Purpose |
|---|---|
| `src/contexts/EventTitleContext.tsx` | New — `EventTitleProvider` fetches `/api/config` once at app root and holds `{ en, de, fr }` in React state; `useEventTitle()` exposes `{ eventTitle, setEventTitle }` (the setter lets a save elsewhere push a live update without a refetch) |
| `src/components/AppTitle.tsx` | New — renders the event title for the current `i18n.language` (falling back to the static `dashboard.appName` string while the config hasn't loaded yet, and to English if the current language has no title set) |
| `src/App.tsx` | Wraps the app in `EventTitleProvider`; `DocumentTitle` now reads from the shared context instead of fetching config itself (avoids a duplicate `/api/config` call) |
| `src/pages/{ConsultantProfilePage,ConsultantSessionPage,DashboardPage}.tsx`, `src/pages/admin/{ConsultantsListPage,ConsultantDetailPage,StudentsListPage,SeriesListPage,InviteSpeakerPage,TagsListPage,BulkInviteSpeakersPage,TopicsListPage,EventTitlePage}.tsx` | The header's `<span>{t('dashboard.appName')}</span>` replaced with `<AppTitle className={...} />` (12 files, same pattern everywhere) |
| `src/pages/admin/EventTitlePage.tsx` | After a successful save, also calls the context's `setEventTitle()` so the header/tab title update immediately for the admin, without waiting for a page reload |

The static `dashboard.appName` i18n key is kept as the fallback shown before the config loads (and if the API call ever fails).

---

## Task — Sort the speakers admin list: pending first, then by creation date ✅

**Done:**

The "Referenten"/Speakers admin list previously had no defined ordering (whatever the DB returned). It now surfaces speakers who haven't yet accepted their invitation first (so the admin can chase them down), and within each group, oldest-invited first.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminController.php` | `consultants()` now does `orderByRaw('email_verified_at IS NOT NULL')->orderBy('created_at')` — pending (`email_verified_at` null) speakers sort before activated ones, then ascending by `created_at` within each group |
| `tests/Feature/AdminControllerTest.php` | New test file — asserts the exact sort order across a mix of old/new, pending/activated speakers; non-admin forbidden |

No frontend change needed — `ConsultantsListPage.tsx` already renders the list in whatever order the API returns.

---

## Task — Stale "Invitation sent" feedback clears when the form is edited ✅

**Done:**

After a successful single-speaker invitation, the "Invitation sent to {{email}}." banner stayed visible while the admin started filling in a new invitation, so it looked attached to whatever was currently in the (now-different) form. Two fixes: the success banner now clears as soon as any field is edited, and it displays the email that was actually invited rather than the live (and immediately-cleared) `email` field state.

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/InviteSpeakerPage.tsx` | New `invitedEmail` state captures the submitted address before the form resets, used in the success message instead of the (now-empty) `email` field; new `withFeedbackCleared()` wrapper clears the `success` flag on every field's `onChange`, applied to all five inputs |

---

## Task — `$NAME` placeholder also works in the single-speaker invitation ✅

**Done:**

The `$NAME` substitution (salutation + last name, or just last name for `(ohne)`) previously only applied to the CSV bulk-invite flow. It's now shared logic in `createAndInviteSpeaker()`, so it also applies to the single-invite form.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminInviteController.php` | Moved the `str_replace('$NAME', ...)` call from `bulkInvite()`'s per-row loop into `createAndInviteSpeaker()` itself (the one place both `invite()` and `bulkInvite()` funnel through), so both paths get the substitution for free with no duplicated logic |
| `tests/Feature/AdminInviteControllerTest.php` | New test: single invite with `$NAME` in the body sends a mail with it replaced |

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/InviteSpeakerPage.tsx` | Hint text added below the invitation-message textarea, same as the bulk-invite page |
| `src/pages/admin/InviteSpeakerPage.module.css` | `.hint` style added (previously only existed in `BulkInviteSpeakersPage.module.css`) |
| `src/i18n/{en,de,fr}.ts` | `admin.invite.bodyHint` key added |

---

## Task — Admin-configurable event title (per language), shown in the browser tab title ✅

**Done:**

The admin can now set the event's display title separately for English, German, and French from a new "Event Title" admin page. The value is shown as the browser tab title (`document.title`), switching live with the current UI language.

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_22_110000_add_event_title_settings.php` | Seeds three new `app_settings` rows: `event_title_en` ("Job Orientation"), `event_title_de` ("Berufsorientierung"), `event_title_fr` ("Orientation Professionnelle") — same defaults as the existing static `dashboard.appName` i18n strings |
| `app/Http/Controllers/AppConfigController.php` | Public `GET /api/config` response gains a nested `event_title: { en, de, fr }` object |
| `app/Http/Controllers/AdminEventTitleController.php` | New — `POST /api/admin/event-title`, validates `en`/`de`/`fr` (`required\|string\|max:150`), persists each via `AppSetting::set()` |
| `routes/api.php` | `POST admin/event-title` added to the existing admin-only group |
| `tests/Feature/AdminEventTitleControllerTest.php` | Covers: public config returns seeded defaults, admin update persists and is reflected back in `/api/config`, missing a language fails validation (422), non-admin forbidden |

There's no existing pattern in this codebase for per-language admin-editable content (all i18n so far is static client-side strings) — this introduces the first one, using three flat `app_settings` keys rather than a JSON blob, since `AppSetting::get`/`set` only handle scalar values.

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/config.ts` | New `EventTitle` type; `AppConfig.event_title` field added; `setEventTitle(eventTitle)` API call |
| `src/pages/admin/EventTitlePage.tsx` | New admin page at `/admin/event-title`: three text inputs (EN/DE/FR), pre-filled from `fetchConfig()`, saved via `setEventTitle()`; reuses `InviteSpeakerPage.module.css` form chrome |
| `src/App.tsx` | `/admin/event-title` route added, wrapped in `RequireAdmin`; new top-level `DocumentTitle` component fetches config once and sets `document.title` to `event_title[currentLanguage]` (falling back to English), re-running whenever the i18n language changes |
| `src/pages/DashboardPage.tsx` | "Event Title" nav card added to the admin dashboard |
| `src/i18n/{en,de,fr}.ts` | `admin.eventTitleOverview` label + `admin.eventTitle.*` (fieldEn/De/Fr, submit, submitting, success, errorGeneric) keys added |

Verified against the running dev environment: `GET /api/config` returns the seeded `event_title` object, and a live `POST /api/admin/event-title` call as the seeded admin persisted new values that were immediately reflected back by `/api/config` (then reverted to the seeded defaults). Did not verify the live `document.title` browser-tab update in an actual browser (no browser available in this environment) — `tsc --noEmit` passes and the Vite dev server hot-reloaded all changed files without errors.

---

## Task — Activation status column on the speakers admin list ✅

**Done:**

The admin "Referenten"/Speakers list now shows whether each invited speaker has accepted their invitation and set a password (`email_verified_at` is only set in `AcceptInvitationController::accept()`) or is still pending.

**Backend:**

No backend change — `AdminController::consultants()` already returns full `User` records, and `email_verified_at` was never hidden, so it was already present in the JSON response; only the frontend needed to read and display it.

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/auth.ts` | `User` type gains `email_verified_at: string \| null` |
| `src/pages/admin/ConsultantsListPage.tsx` | New "Activated" column: green "Activated" badge when `email_verified_at` is set, amber "Pending" badge otherwise |
| `src/pages/admin/AdminListPage.module.css` | `.badgeActive` / `.badgePending` styles added |
| `src/i18n/{en,de,fr}.ts` | `admin.columns.activated` / `.activatedYes` / `.activatedNo` keys added |

---

## Task — `$NAME` placeholder in CSV bulk-invite messages ✅

**Done:**

The single shared invitation message used in the CSV bulk-invite flow can now contain the literal placeholder `$NAME`, which is replaced per-row before sending with that speaker's salutation + last name (e.g. `"Frau Doe"`), or just the last name when the salutation is `(ohne)`.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminInviteController.php` | New private `nameForPlaceholder()` helper; `bulkInvite()` now does `str_replace('$NAME', ..., $invitation_body)` per row before calling `createAndInviteSpeaker()`, so each speaker gets a personalized copy of the shared message |
| `tests/Feature/AdminInviteControllerTest.php` | New test: two CSV rows (one with a salutation, one `(ohne)`) each receive a mail body with `$NAME` correctly substituted |

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/BulkInviteSpeakersPage.tsx` | Hint text added below the invitation-message textarea explaining the `$NAME` placeholder |
| `src/i18n/{en,de,fr}.ts` | `admin.bulkInvite.bodyHint` key added |

Note: the single-invite flow (`/admin/invite`) is unaffected — `$NAME` substitution only applies to the CSV bulk-invite path, per the original request.

---

## Task — Salutation is now a fixed dropdown list ✅

**Done:**

The free-text salutation input (single invite) is now a `<select>` restricted to a fixed list: `Herr, Frau, (ohne), Herr Dr., Frau Dr., Dr., Herr Prof. Dr., Frau Prof. Dr., Prof. Dr.`. The same list is enforced server-side for both the single-invite and CSV bulk-invite paths, so a CSV row with an out-of-list value is now skipped rather than silently accepted as a stray free-text string — this also makes the values predictable enough for the upcoming `$NAME` placeholder task.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminInviteController.php` | New `public const SALUTATIONS` list; both the single-invite `Request::validate()` and the per-row bulk-invite `Validator::make()` now use `Rule::in(self::SALUTATIONS)` instead of a bare `string\|max:30` |
| `tests/Feature/AdminInviteControllerTest.php` | Added: single invite rejects a salutation outside the list (422), bulk invite skips a CSV row with an out-of-list salutation |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/invite.ts` | New exported `SALUTATION_OPTIONS` constant — the same 9 values as the backend list |
| `src/pages/admin/InviteSpeakerPage.tsx` | Salutation field changed from a free-text `<input>` to a `<select>` populated from `SALUTATION_OPTIONS`, with a disabled placeholder option |
| `src/pages/admin/InviteSpeakerPage.module.css` | `.field select` added alongside the existing `.field input` styling |
| `src/i18n/{en,de,fr}.ts` | `admin.invite.fieldSalutationPlaceholder` reworded from an example ("e.g. Mr, Ms, Dr.") to a "please select" prompt (it's now the disabled default `<option>`, not an input placeholder); `admin.bulkInvite.csvHint` extended to list the allowed salutation values, since the CSV path has no dropdown to guide the admin |

Note: the CSV bulk-invite flow still accepts salutation as a plain text column (no dropdown, since it's a file upload) — but the same fixed list is now enforced server-side, and the hint text spells out the allowed values.

---

## Task — Widen the "Invite a Speaker" panel ✅

**Done:**

The single-invite form's card was capped at `max-width: 600px`, too narrow for the salutation/first name/last name row added in the previous task — the last field overflowed the card border. Widened the card to `760px`.

**Frontend:**

| File | Purpose |
|---|---|
| `src/pages/admin/InviteSpeakerPage.module.css` | `.formCard` `max-width` increased from `600px` to `760px` |

---

## Task — Add a salutation/title field to speaker invitations ✅

**Done:**

Both the single-speaker and CSV bulk-invite forms now capture a "salutation/title" (e.g. "Herr"/"Frau"/"Dr.") alongside first and last name, stored on the speaker's `ConsultantProfile`. This lays the groundwork for the upcoming `$NAME` placeholder in bulk-invite messages (a separate, still-open TODO item).

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_22_100000_add_salutation_to_consultant_profiles.php` | Adds nullable `salutation` (`varchar(30)`) to `consultant_profiles` |
| `app/Models/ConsultantProfile.php` | `salutation` added to `$fillable` |
| `app/Http/Controllers/AdminInviteController.php` | `invite()` now requires `salutation` (`required\|string\|max:30`); `createAndInviteSpeaker()` takes and stores it. `bulkInvite()`'s CSV format changed from `firstname,lastname,email` to `salutation,firstname,lastname,email` — `parseCsv()` returns a 4-tuple, and each row is validated for a present salutation same as first/last name |
| `tests/Feature/AdminInviteControllerTest.php` | Updated existing tests for the new field/CSV shape; added: single invite fails validation without a salutation, bulk invite persists `salutation` per created profile, bulk invite skips CSV rows missing a salutation |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/invite.ts` | `InvitePayload` gains `salutation: string` |
| `src/pages/admin/InviteSpeakerPage.tsx` | New "Salutation / Title" input added to the name row (before first/last name), required, sent as part of the invite payload |
| `src/pages/admin/BulkInviteSpeakersPage.tsx` | No code change — the CSV column hint text now reflects the new 4-column format |
| `src/i18n/{en,de,fr}.ts` | `admin.invite.fieldSalutation` / `.fieldSalutationPlaceholder` added; `admin.bulkInvite.csvHint` updated to list `salutation, firstname, lastname, email` |

**CSV format now expected:**
```csv
salutation,firstname,lastname,email
Frau,Jane,Doe,jane.doe@example.com
Herr,John,Smith,john.smith@example.com
```

Verified against the running dev environment: migration applied cleanly to Postgres, and a live `POST /api/admin/invite` call with a `salutation` field succeeded end-to-end.

---

## Task — Move speaker invitation into the "Referenten" admin area + CSV bulk invite ✅

**Done:**

"Invite a Speaker" was previously a standalone card on the admin dashboard. It now lives inside the Speakers ("Referenten") admin area — `/admin/consultants` has two buttons above the table: "Invite a Speaker" (single, unchanged flow) and a new "Bulk-invite Speakers" flow that accepts a CSV of `firstname,lastname,email`.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminInviteController.php` | Single-invite creation logic extracted into a private `createAndInviteSpeaker()` helper, now shared by both actions. New `bulkInvite()` — `POST /api/admin/invite/bulk`, validates an uploaded `csv` file (`mimes:csv,txt`) + one shared `invitation_body`; parses rows (header row skipped, columns positional: firstname, lastname, email; blank lines skipped); per-row validates via `Validator::make` (required fields, valid + unique email — duplicates *within* the same file are caught too, since rows are processed sequentially); invites each valid row, collects skipped rows with a reason; returns `{ invited_count, invited[], skipped[] }` |
| `routes/api.php` | `POST admin/invite/bulk` added next to the existing `admin/invite` route, same `auth:sanctum` + `RequireAdmin` group |
| `tests/Feature/AdminInviteControllerTest.php` | New test file — single invite (creates user + profile, sends mail), non-admin forbidden; bulk invite happy path (2 rows invited), row-level skipping (invalid email, pre-existing email, duplicate within the file — 3 skipped / 1 invited), blank-line handling, non-admin forbidden |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/invite.ts` | `bulkInviteSpeakers(csv, invitationBody)` — multipart POST; `BulkInviteResult`/`BulkInviteSkippedRow` types |
| `src/pages/admin/BulkInviteSpeakersPage.tsx` | New page at `/admin/invite/bulk`: CSV file input + shared invitation-message textarea + submit; on success shows an "N invitation(s) sent" summary and a list of skipped rows with reasons; reuses `InviteSpeakerPage.module.css` for the form/card chrome |
| `src/pages/admin/BulkInviteSpeakersPage.module.css` | Page-specific styles (CSV hint text, skipped-rows result box) |
| `src/pages/admin/ConsultantsListPage.tsx` | Title row now has two action buttons: "Invite a Speaker" (`/admin/invite`) and "Bulk-invite Speakers" (`/admin/invite/bulk`) |
| `src/pages/admin/AdminListPage.module.css` | `.titleRow`, `.actions`, `.primaryBtn`, `.secondaryBtn` added (shared by any admin list page needing header actions) |
| `src/pages/admin/InviteSpeakerPage.tsx` | Back link now points to `/admin/consultants` (Speakers list) instead of `/dashboard`, matching its new home |
| `src/pages/DashboardPage.tsx` | Removed the standalone "Invite a Speaker" nav card from the admin dashboard (now reached via the Speakers list) |
| `src/App.tsx` | `/admin/invite/bulk` route added, wrapped in `RequireAdmin` |
| `src/i18n/{en,de,fr}.ts` | `admin.bulkInviteSpeakers` label + `admin.bulkInvite.*` (fieldCsv, csvHint, submit, submitting, resultSummary, skippedTitle, errorGeneric) keys added |

**CSV format expected:** a header row followed by `firstname,lastname,email` per line, e.g.:
```csv
firstname,lastname,email
Jane,Doe,jane.doe@example.com
John,Smith,john.smith@example.com
```

---

## Task — Admin can set/change the tag of a speaker's unit ✅

**Done:**

Speakers' topics can be created without a tag (tag assignment is deferred to the admin, per the original `2026_07_21_110000` migration comment). This adds the ability for the admin to actually assign or change that tag, from the consultant detail page's "Session"/"Vortrag" tab.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminTopicController.php` | `updateTag()` — `POST /api/admin/topics/{topic}/tag`, validates `tag_id` (`required\|integer\|exists:tags,id`), updates the topic, returns it with `tag` freshly loaded |
| `routes/api.php` | Route added to the existing `auth:sanctum` + `RequireAdmin` admin group |
| `tests/Feature/AdminTopicControllerTest.php` | Covers: setting a tag on a topic that had none, changing an already-set tag, rejecting a non-existent `tag_id` (422), non-admin forbidden |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/admin.ts` | `updateTopicTag(topicId, tagId)` added |
| `src/pages/admin/ConsultantDetailPage.tsx` | New `TagEditor` component in the Session tab: shows the current tag as a badge with a "Change tag" button; clicking it reveals a `<select>` (populated from `fetchAdminTags()`) plus Save/Cancel; on save, the topic's tag is updated locally without a full page reload |
| `src/pages/admin/ConsultantDetailPage.module.css` | `.tagEditRow`, `.tagEditBtn`, `.tagSaveBtn`, `.tagCancelBtn`, `.tagError` styles added |
| `src/i18n/{en,de,fr}.ts` | `admin.consultantDetail.editTag`, `.saveTag`, `.errorTagSave` keys added |

---

## Task — Admin add/remove tags ✅

**Done:**

Tags previously could only be created via `TestDataSeeder` — there was no admin UI to manage them. This adds an admin page to add and remove tags, mirroring the "series" admin CRUD page built earlier.

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminController.php` | New `tags()` — `GET /api/admin/tags`, list ordered by name (admin-only, alongside the existing students/consultants/topics lists) |
| `app/Http/Controllers/AdminTagController.php` | `store()` — validates a unique `name`, auto-generates a unique `slug` via `Str::slug()` (appending `-2`, `-3`, … on collision); `destroy()` — deletes the tag, but returns `422` if the tag is still assigned to any `Topic` (checked via `$tag->topics()->exists()`) instead of relying on the DB's `restrictOnDelete()` constraint to surface a raw SQL error |
| `routes/api.php` | `GET admin/tags` added to `AdminController`; `POST admin/tags` / `DELETE admin/tags/{tag}` added to `AdminTagController`, all inside the existing `auth:sanctum` + `RequireAdmin` group |
| `tests/Feature/AdminTagControllerTest.php` | Covers: admin list, create with slug generation, duplicate name rejected (422), delete an unused tag, delete blocked for a tag assigned to a topic (422), non-admin forbidden on create and delete |

Note: `student_tag_preferences.tag_id` cascades on delete (pre-existing FK behaviour, unchanged) — deleting a tag no student has picked yet is safe; a tag already in use by a topic cannot be deleted at all, by design.

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/admin.ts` | `fetchAdminTags()`, `createTag(name)`, `deleteTag(id)` added alongside the existing `Tag` interface and admin fetchers |
| `src/pages/admin/TagsListPage.tsx` | New admin page: table of existing tags with a delete button per row, plus an add form; optimistic add/delete with rollback and an inline error message (surfaces the backend's "tag is in use" message on failed deletes) |
| `src/pages/admin/TagsListPage.module.css` | Page-specific styles (add form, delete button) |
| `src/App.tsx` | `/admin/tags` route added, wrapped in `RequireAdmin` |
| `src/pages/DashboardPage.tsx` | "Tags" nav card added to the admin dashboard |
| `src/i18n/{en,de,fr}.ts` | `admin.tagsOverview` label + `admin.tags.*` (fieldName, add, delete, errorGeneric, errorDelete) keys added |

---

## Task — German wording: "Serie" → "Zug" ✅

**Done:**

Replaced all German-locale occurrences of "Serie" (in the sense of a school track / Schwerpunkt) with "Zug" in `frontend/src/i18n/de.ts`: `profile.fieldSerie` ("Serie" → "Zug"), `admin.seriesOverview` ("Serien" → "Züge"), `admin.series.fieldName` ("Serienname" → "Zugname"), `admin.series.errorGeneric` ("Serie konnte nicht hinzugefügt werden." → "Zug konnte nicht hinzugefügt werden."). English and French translations, i18n key names, and backend code (which use the neutral `serie` identifier, not user-facing German text) were unaffected.

---

## Task — Admin-managed "series" list for speaker profiles ✅

**Done:**

Previously the "série" (school track, e.g. L / ES / …) offered on the speaker profile form was a hardcoded list (`SERIE_OPTIONS` in the frontend, `Rule::in([...])` in the backend). This task replaces that static list with a DB-backed, admin-manageable list, seeded initially with only `autre` ("other" / "sonstige").

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_22_090000_create_series_table.php` | Creates `series` table (`id`, `name` unique, timestamps); seeds a single initial row `autre` |
| `app/Models/Series.php` | New model, `$fillable = ['name']` |
| `app/Http/Controllers/SeriesController.php` | `GET /api/series` — public list, ordered by name (used by the speaker profile picker and the admin management page) |
| `app/Http/Controllers/AdminSeriesController.php` | `POST /api/admin/series` (create, validated unique name) and `DELETE /api/admin/series/{series}` (delete) — both admin-only |
| `routes/api.php` | Public `series` route added; `admin/series` POST/DELETE added to the existing admin-only group |
| `app/Http/Controllers/ConsultantProfileController.php` | `serie` validation changed from a static `Rule::in([...])` to `Rule::exists('series', 'name')`, so only admin-defined series validate |
| `database/seeders/TestDataSeeder.php` | New `createSeries()` step seeds `S, ES, L, STI2D, STMG, autre` via `Series::firstOrCreate`; consultant profiles now pick their `serie` from these seeded rows instead of a disconnected hardcoded array |
| `tests/Feature/AdminSeriesControllerTest.php` | Covers: public list readable, admin create, duplicate name rejected (422), admin delete, non-admin forbidden on create and delete |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/series.ts` | `fetchSeries()`, `createSeries(name)`, `deleteSeries(id)` |
| `src/api/profile.ts` | Removed hardcoded `SERIE_OPTIONS`/`Serie` type; `serie` is now a plain `string \| null` |
| `src/pages/ConsultantProfilePage.tsx` | Fetches series options via `fetchSeries()` (`Suspense` + `use()`, alongside the existing profile promise) and renders the `<select>` from the fetched list instead of the hardcoded array |
| `src/pages/admin/SeriesListPage.tsx` | New admin page: table of existing series with a delete button per row, plus an add form; optimistic delete with rollback on failure |
| `src/pages/admin/SeriesListPage.module.css` | Page-specific styles (add form, delete button) |
| `src/App.tsx` | `/admin/series` route added, wrapped in `RequireAdmin` |
| `src/pages/DashboardPage.tsx` | "Series" nav card added to the admin dashboard |
| `src/i18n/{en,de,fr}.ts` | `admin.seriesOverview` label + `admin.series.*` (fieldName, add, delete, errorGeneric) keys added |

**To apply the migration:**
```bash
docker compose exec app php artisan migrate
```

---

## Task — German wording: "Einheit" → "Vortrag" ✅

**Done:**

Replaced all German-locale occurrences of "Einheit" (unit) with "Vortrag" (talk/presentation) in `frontend/src/i18n/de.ts`, adjusting grammar for the masculine noun (e.g. "Meine Einheit" → "Mein Vortrag", "Meine Einheit bearbeiten" → "Meinen Vortrag bearbeiten", "Einheit Details" → "Vortragsdetails", "Noch keine Einheit konfiguriert." → "Noch kein Vortrag konfiguriert."). Affects the session page title/labels, phase descriptions, and the admin consultant-detail tab. English and French translations were unaffected as the task only concerned the German term.

---

## Task 1 — Basic Laravel structure + entities + authentication ✅

**Done:**

- Created Laravel 13 project in `backend/` (PHP 8.4, PostgreSQL configured via `.env`).
- Installed `directorytree/ldaprecord-laravel` (LDAP auth) and `laravel/sanctum` (token-based API auth).
- Extended the `users` table with `role` (enum: admin/consultant/student), `ldap_username` (nullable, for LDAP students), and made `password`/`email` nullable to support both auth flows.

**Entities / migrations created:**

| Migration | Table | Purpose |
|---|---|---|
| 0001_…_create_users_table | users | All roles in one table; role discriminates behaviour |
| 2026_06_30_100000 | tags | Job/study topic categories |
| 2026_06_30_100001 | consultant_profiles | Bio, CV path, profile picture per consultant |
| 2026_06_30_100002 | topics | Consultant's offered topic (title, description, tag) |
| 2026_06_30_100003 | time_slots | Scheduled session (topic, consultant, time, room, capacity) |
| 2026_06_30_100004 | student_tag_preferences | Student's ordered tag wishlist (up to 6, 4 get assigned) |
| 2026_06_30_100005 | student_schedules | Final assigned time slots per student |
| 2026_06_30_100006 | app_settings | Key-value config (current_phase: selection/conference) |

**Models:** `User`, `ConsultantProfile`, `Tag`, `Topic`, `TimeSlot`, `StudentTagPreference`, `StudentSchedule`, `AppSetting`

**Authentication:**

- `POST /api/auth/consultant/login` — email+password, issues Sanctum token.
- `POST /api/auth/student/login` — LDAP username+password; creates/syncs local user record on first login, issues Sanctum token.
- `GET /api/auth/{role}/me`, `POST /api/auth/{role}/logout` — token-authenticated endpoints.

**Seeder:** `AdminUserSeeder` creates `admin@example.com` / `password` with role=admin.

**To run migrations:**
```bash
cd backend
php artisan migrate --seed
```

**LDAP env vars to fill in `.env`:**
```
LDAP_HOST, LDAP_USERNAME (bind DN), LDAP_PASSWORD, LDAP_BASE_DN, LDAP_PORT
```

---

## Task 2 — Login page + role-aware dashboard ✅

**Done:**

- Created React + Vite + TypeScript frontend in `frontend/`.
- Added `frontend` service to `docker-compose.yml` (node:22-alpine, port 5173, hot-reload via volume mount).
- Vite dev server proxies `/api` requests to the `nginx` service — no CORS config needed.

**Key files:**

| File | Purpose |
|---|---|
| `src/api/client.ts` | Axios instance; attaches Bearer token from localStorage automatically |
| `src/api/auth.ts` | `loginConsultant`, `loginStudent`, `logout`, `getMe` |
| `src/contexts/AuthContext.tsx` | Global auth state; restores session from localStorage on page load |
| `src/components/RequireAuth.tsx` | Redirects unauthenticated users to `/login` |
| `src/pages/LoginPage.tsx` | Two-tab form: Student (username/password via LDAP) / Consultant (email/password) |
| `src/pages/DashboardPage.tsx` | Role-specific greeting for student / consultant / admin |

**Routing:** `/login` → `/dashboard` (protected); unknown paths redirect to `/login`.

**Access:**
- Frontend: `http://localhost:5173`
- Backend API: `http://localhost:8000/api`

---

## Task 3 — i18n (EN / FR / DE) ✅

- Installed `i18next`, `react-i18next`, `i18next-browser-languagedetector`.
- Translation files in `src/i18n/en.ts`, `fr.ts`, `de.ts` — cover all UI strings in login page and dashboard.
- Language auto-detected from browser preference (stored in localStorage on manual change).
- `LanguageSwitcher` component (EN / FR / DE buttons) added to the login card and dashboard header.
- `LoginPage` and `DashboardPage` fully translated via `useTranslation()`.
- Array translations (`studentActions`, `consultantActions`) use `returnObjects: true`.

---

## Task 4 — LDAP as optional plug-in config ✅

**Done:**

- `ldap_students` and `ldap_consultants` flags added to `app_settings` (default: `false` → email/password).
- Migration `2026_06_30_120000_add_ldap_settings` seeds both flags.
- `AppSetting::getBool()` helper added for boolean config reads.
- New public endpoint `GET /api/config` (via `AppConfigController`) exposes all runtime flags to the frontend.
- `StudentLoginController` branches on `ldap_students`: LDAP path is unchanged; new email+password path uses `Auth::attempt`.
- `ConsultantLoginController` branches on `ldap_consultants`: existing email+password path is unchanged; new LDAP path mirrors the student implementation.
- Frontend `src/api/config.ts` — `fetchConfig()` + `AppConfig` type.
- `auth.ts` — `loginStudent` / `loginConsultant` accept a `useLdap` boolean; send `{ username }` or `{ email }` accordingly.
- `LoginPage.tsx` — fetches config at module load via `use(configPromise)`; the identifier field label, input type, and autocomplete switch per-tab based on the LDAP flags.

**To toggle LDAP on for a role at runtime:**
```php
AppSetting::set('ldap_students', 'true');     // enable LDAP for students
AppSetting::set('ldap_consultants', 'true');  // enable LDAP for consultants
```

**LDAP env vars** (only required when a flag is enabled):
```
LDAP_HOST, LDAP_USERNAME, LDAP_PASSWORD, LDAP_BASE_DN, LDAP_PORT
```

---

## Task 5 — Admin dashboard with students, consultants, and topics overviews ✅

**Done:**

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminController.php` | `students()`, `consultants()`, `topics()` list endpoints |
| `app/Http/Middleware/RequireAdmin.php` | Returns 403 if authenticated user is not an admin |
| `routes/api.php` | `GET /api/admin/{students,consultants,topics}` — guarded by `auth:sanctum` + `RequireAdmin` |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/admin.ts` | `fetchAdminStudents`, `fetchAdminConsultants`, `fetchAdminTopics` — typed API helpers |
| `src/components/RequireAdmin.tsx` | Route guard — redirects non-admins to `/dashboard` |
| `src/pages/admin/StudentsListPage.tsx` | Table: name, email, LDAP username |
| `src/pages/admin/ConsultantsListPage.tsx` | Table: name, email, LDAP username |
| `src/pages/admin/TopicsListPage.tsx` | Table: title, tag, consultant, description |
| `src/pages/admin/AdminListPage.module.css` | Shared styles for all three list pages |
| `src/pages/DashboardPage.tsx` | `AdminDashboard` updated with three nav card links |
| `src/pages/DashboardPage.module.css` | `.adminNav` / `.adminNavCard` styles for nav cards |
| `src/App.tsx` | Routes `/admin/students`, `/admin/consultants`, `/admin/topics` added, each wrapped in `RequireAdmin` |
| `src/i18n/{en,de,fr}.ts` | `admin.*` translation keys added |

Data is fetched with `use()` + `Suspense` (no `useEffect`), consistent with the existing code style.

---

## Task 6 — Consultant profile editor ✅

**Done:**

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_21_100000_add_profile_fields_to_consultant_profiles.php` | Adds `first_name`, `last_name`, `phone`, `graduation_year`, `serie`, `linkedin_url`, `career_path`, `current_situation`, `why_this_career` to `consultant_profiles` |
| `app/Models/ConsultantProfile.php` | `$fillable` updated; `profilePictureUrl` accessor appended to JSON |
| `app/Http/Controllers/ConsultantProfileController.php` | `show()` returns profile; `update()` upserts fields + stores uploaded photo on `public` disk |
| `routes/api.php` | `GET /api/consultant/profile`, `POST /api/consultant/profile` — guarded by `auth:sanctum` |

**Frontend:**

| File | Purpose |
|---|---|
| `vite.config.ts` | Added `/storage` proxy so profile picture URLs resolve in dev |
| `src/api/profile.ts` | `fetchConsultantProfile`, `updateConsultantProfile` (sends multipart/form-data for photo) |
| `src/pages/ConsultantProfilePage.tsx` | Form with photo preview, personal info section (name, phone, graduation year, series, LinkedIn), and career section (three long-text areas) |
| `src/pages/ConsultantProfilePage.module.css` | Page styles |
| `src/pages/DashboardPage.tsx` | `ConsultantDashboard` now has an "Edit my profile" nav card |
| `src/App.tsx` | `/profile` route added, wrapped in `RequireAuth` |
| `src/i18n/{en,de,fr}.ts` | `profile.*` translation keys added |

**Run migration to apply new columns:**
```bash
cd backend && php artisan migrate
```

Photo uploads are stored in `storage/app/public/profile-pictures/`. Run `php artisan storage:link` once to make them publicly accessible.

---

## Task 7 — Consultant session editor + consent checkboxes ✅

**Done:**

**Backend:**

| File | Purpose |
|---|---|
| `database/migrations/2026_07_21_110000_update_topics_for_consultant_session.php` | Makes `tag_id` nullable (admins assign tags later); adds `selected_slots` JSON column to `topics` |
| `database/migrations/2026_07_21_110001_add_consent_fields_to_consultant_profiles.php` | Adds `consent_poster` and `consent_alumni_data` booleans to `consultant_profiles` |
| `app/Models/Topic.php` | Added `selected_slots` to `$fillable`; cast as `array` |
| `app/Models/ConsultantProfile.php` | Added `consent_poster`, `consent_alumni_data` to `$fillable`; fixed `profile_picture_url` accessor to use `asset()` instead of `Storage::disk()->url()` |
| `app/Http/Controllers/ConsultantSessionController.php` | `show()` returns consultant's topic; `update()` upserts title, description, selected_slots with validation against a fixed slot list |
| `app/Http/Controllers/ConsultantProfileController.php` | Validation extended with `consent_poster` and `consent_alumni_data` |
| `routes/api.php` | `GET/POST /api/consultant/session` added |

**Predefined slots:** `in_person_{1330,1430,1530,1630}`, `video_{1330,1430,1530,1630}`, `reception_1745` — at least one required.

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/session.ts` | `SLOT_GROUPS` constant, types, `fetchConsultantSession`, `updateConsultantSession` |
| `src/api/profile.ts` | Added `consent_poster`, `consent_alumni_data` to type; fixed boolean serialization in `updateConsultantProfile` (`true` → `'1'`, `false` → `'0'` for Laravel) |
| `src/pages/ConsultantSessionPage.tsx` | Form: title, description, grouped time-slot checkboxes (pill style) |
| `src/pages/ConsultantSessionPage.module.css` | Page styles |
| `src/pages/ConsultantProfilePage.tsx` | Consent section with two bilingual checkboxes appended before save button |
| `src/pages/ConsultantProfilePage.module.css` | `.consentRow` style |
| `src/pages/DashboardPage.tsx` | "Edit my session" nav card added to consultant dashboard |
| `src/App.tsx` | `/session` route added |
| `src/i18n/{en,de,fr}.ts` | `session.*` keys + `profile.sectionConsent`, `profile.consentPoster`, `profile.consentAlumniData` added |

---

## Task 8 — Registration with double opt-in email verification ✅

**Done:**

**Backend:**

| File | Purpose |
|---|---|
| `app/Models/User.php` | Implements `MustVerifyEmail`; LDAP login controllers set `email_verified_at = now()` on first user creation |
| `app/Http/Controllers/Auth/RegisterController.php` | Creates user, sends verification email, returns `{ message }` — no token until email is confirmed |
| `app/Http/Controllers/Auth/VerifyEmailController.php` | Validates signed URL, marks email verified, issues Sanctum token, redirects to frontend `/email/verified?token=…&role=…` |
| `app/Http/Controllers/Auth/ResendVerificationController.php` | Resends the verification email; always returns success to prevent email enumeration |
| `app/Http/Controllers/Auth/ConsultantLoginController.php` | Password path blocks login if `email_verified_at` is null |
| `app/Http/Controllers/Auth/StudentLoginController.php` | Same check; LDAP path also sets `email_verified_at = now()` for new users |
| `routes/api.php` | `GET /api/auth/email/verify/{id}/{hash}` (named `verification.verify`) + `POST /api/auth/email/resend` |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/auth.ts` | `register()` no longer returns a token; new `resendVerification(email)` function |
| `src/pages/RegisterPage.tsx` | After submission switches to a "Check your email" screen with a resend button |
| `src/pages/EmailVerifiedPage.tsx` | New page at `/email/verified` — reads `token` + `role` from URL params, fetches user via `getMe`, calls `setAuth`, navigates to dashboard |
| `src/pages/LoginPage.tsx` | "No account?" link added at the bottom pointing to `/register` |
| `src/pages/LoginPage.module.css` | `.cardFooter` styles for the registration link |
| `src/App.tsx` | `/register` and `/email/verified` routes added (both public) |
| `src/i18n/{en,de,fr}.ts` | `register.*` keys, `login.noAccount/register/errorUnverified`, `verify.*` keys added |

---

## Task 14 — Speaker display name from profile first + last name ✅

**Done:**

| File | Purpose |
|---|---|
| `app/Models/User.php` | Added `name` accessor: for consultant users with a loaded `consultantProfile`, returns `first_name . ' ' . last_name`; falls back to the raw DB `name` column for students/admins or speakers without a profile |
| `app/Http/Controllers/ConsultantProfileController.php` | `show()` now calls `->load('consultantProfile')` before returning `name`, so the accessor has the relationship available |
| `app/Http/Controllers/AdminController.php` | `topics()` query updated to eager-load `consultant.consultantProfile` so the `name` accessor fires correctly in the topics list |

The `users.name` column is kept as a fallback (used for students, admins, and speakers who have not yet filled in their profile). All places that already eager-load `consultantProfile` — the admin consultant list, the `me` endpoint — automatically benefit from the accessor with no further changes.

---

## Task 13 — Invitation-only speaker registration ✅

**Done:**

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminInviteController.php` | `POST /api/admin/invite` — creates speaker user + profile, generates a 7-day password-reset token, sends a custom invitation email |
| `app/Http/Controllers/Auth/AcceptInvitationController.php` | `POST /api/auth/invitation/accept` — validates token via Laravel's `Password::reset()`, sets password, marks email verified, issues Sanctum token |
| `app/Mail/SpeakerInvitation.php` | Mailable that wraps the admin's custom message and the set-password link |
| `resources/views/emails/speaker-invitation.blade.php` | HTML email template |
| `config/auth.php` | Password reset token expiry raised from 60 min to 7 days (10 080 min) |
| `app/Http/Controllers/AppConfigController.php` | `admin_email` added to the public `/api/config` response |
| `routes/api.php` | `POST /api/admin/invite` and `POST /api/auth/invitation/accept` added |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/config.ts` | `admin_email` added to `AppConfig` type |
| `src/api/invite.ts` | `inviteSpeaker()` and `acceptInvitation()` API helpers |
| `src/pages/LoginPage.tsx` | Speaker tab footer replaced: "Registration is by invitation only. [Request an invitation]" (mailto link to `admin_email`) |
| `src/pages/admin/InviteSpeakerPage.tsx` | Admin form: first name, last name, email, invitation message textarea → calls `POST /api/admin/invite` |
| `src/pages/admin/InviteSpeakerPage.module.css` | Form card styles |
| `src/pages/SetPasswordPage.tsx` | Public page at `/set-password?token=…&email=…` — speaker sets their password and is logged in on success |
| `src/pages/SetPasswordPage.module.css` | Page styles |
| `src/pages/DashboardPage.tsx` | "Invite a Speaker" card added to admin nav |
| `src/App.tsx` | `/set-password` (public) and `/admin/invite` (admin-only) routes added |
| `src/i18n/{en,de,fr}.ts` | `login.invitationOnly`, `login.requestInvitation`, `setPassword.*`, `admin.inviteSpeaker`, `admin.invite.*` keys added |

**Flow:**
1. Admin opens `/admin/invite`, fills in name, email, and a personal message, clicks "Send invitation"
2. Backend creates a speaker account (no password yet) and emails the speaker with the custom message + a "Set my password" button (valid 7 days)
3. Speaker clicks the link → `/set-password?token=…&email=…` → sets password → immediately logged in and redirected to dashboard
4. On the login page, the speaker tab footer now reads "Registration is by invitation only. [Request an invitation →]" (opens mailto: to the admin)

**Configuration:** set `admin_email` in `app_settings` to the real admin address:
```sql
INSERT INTO app_settings (key, value) VALUES ('admin_email', 'real-admin@school.de')
ON CONFLICT (key) DO UPDATE SET value = EXCLUDED.value;
```

---

## Task 12 — Test data seeder ✅

**Done:**

| File | Purpose |
|---|---|
| `database/seeders/TestDataSeeder.php` | Creates 10 tags, 20 consultants (each with profile, topic, and 1–3 time slots), and 30 students |

**What is generated:**

- **10 tags** covering realistic career domains: Computer Science, Medicine, Law, Business, Engineering, Architecture, Education, Finance, Arts & Media, Environment
- **20 consultants** — each with a verified account (`email_verified_at` set), a filled `ConsultantProfile` (name, graduation year, series, career text), a `Topic` with title and description mapped to a tag, and 1–3 `TimeSlot` records placed on **2026-10-15** in rooms R101–Amphi B
- **30 students** — verified accounts with random names and emails; password for all generated accounts is `password`

All accounts are pre-activated (`email_verified_at` is non-null). No email verification flow is required to log in.

**To run:**
```bash
docker compose exec app php artisan db:seed --class=TestDataSeeder
```

The seeder is additive (no truncation), so it is safe to run on a database that already has an admin account. Re-running it creates additional records.

---

## Task 11 — Preparation phase + admin phase switcher ✅

**Done:**

**Backend:**

| File | Purpose |
|---|---|
| `app/Http/Controllers/AdminPhaseController.php` | `POST /api/admin/phase` — validates and persists the new phase (`preparation`, `selection`, `conference`) |
| `app/Models/AppSetting.php` | Added `isPreparationPhase()`; default phase changed from `selection` to `preparation` |
| `routes/api.php` | `POST /api/admin/phase` added to the admin-only group |

**Frontend:**

| File | Purpose |
|---|---|
| `src/api/config.ts` | `Phase` union type added; new `setPhase(phase)` API call |
| `src/pages/DashboardPage.tsx` | Fetches config via `use(configPromise)` in each sub-dashboard; `StudentDashboard` shows "soon to come" during preparation and a conference message during conference; `ConsultantDashboard` hides edit links during conference; `AdminDashboard` has a 3-button phase switcher |
| `src/pages/DashboardPage.module.css` | `.phaseControl`, `.phaseButtons`, `.phaseBtn`, `.soonToCome` styles |
| `src/i18n/{en,de,fr}.ts` | `dashboard.phasePreparation`, `dashboard.soonToCome`, `dashboard.studentConferenceActions`, `dashboard.consultantPhaseConference`, `dashboard.consultantConferenceActions`, `admin.phase.*` keys |

**Phase behaviour summary:**

| Phase | Students | Consultants |
|---|---|---|
| `preparation` | Login only — "soon to come" message | Can edit profile and session |
| `selection` | Can pick and rank up to 6 tags | Can edit profile and session |
| `conference` | View schedule (read-only message) | View time slots / participants (read-only message) |

Admin can switch phases at any time from the dashboard via the segmented phase control.

---

## Task 10 — GitHub Actions: build and push Docker images to GHCR ✅

**Done:**

| Change | Details |
|---|---|
| `.github/workflows/docker-publish.yml` | On every push to `master`, builds the `backend/` and `frontend/` Dockerfiles and pushes them to GHCR |

**Images published:**

| Image | GHCR path |
|---|---|
| Backend (PHP-FPM) | `ghcr.io/jcharra/joborientation-backend` |
| Frontend (Node/Vite) | `ghcr.io/jcharra/joborientation-frontend` |

Each push produces two tags: `latest` and the short Git SHA (e.g. `a1b2c3d`).

**Authentication:** the workflow uses the built-in `GITHUB_TOKEN` — no additional secrets required. The `packages: write` permission is declared in the job so GHCR accepts the push.

---

## Task 9 — Mailcatcher for local email development ✅

**Done:**

| Change | Details |
|---|---|
| `docker-compose.yml` | Added `mailcatcher` service (`sj26/mailcatcher`); SMTP on port 1025, web UI on port 1080 |
| `backend/.env` | `MAIL_MAILER=smtp`, `MAIL_HOST=mailcatcher`, `MAIL_PORT=1025` |
| `backend/.env.example` | Updated with the same defaults + comments explaining how to swap in a real SMTP server for production |

**Local dev usage:**
- Open `http://localhost:1080` to see all outgoing emails captured by Mailcatcher.
- No emails are actually delivered — they are intercepted and displayed in the web UI.

**Switching to a real SMTP server (production):**
Set these env vars on the server (values depend on your provider, e.g. Mailgun, SES, Postmark):
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.yourprovider.com
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Job Orientation"
```

---

## Login page background image ✅

**Done:** `frontend/src/pages/LoginPage.module.css` — `.page` now uses `src/assets/dfg.webp` as a fixed, full-cover background; `.card` background changed to `rgba(255,255,255,0.94)` for minimal transparency.

---

## LDAP login: look up the user's DN instead of guessing it ✅

**Problem:** student and consultant login bound as `uid={username},{base_dn}`, which only fits OpenLDAP-style layouts. Active Directory user DNs are `CN=Full Name,OU=…`, so every AD bind was rejected.

**Done:**

| Change | Details |
|---|---|
| `app/Support/LdapDirectory.php` | New. `authenticate()` searches the base DN for `sAMAccountName` or `uid` (via the service account), then binds with the DN the server returned. Returns the user's attributes (lower-cased keys) or `null`; throws if the directory is unreachable. Empty passwords are refused (anonymous bind). |
| `StudentLoginController`, `ConsultantLoginController` | Use `LdapDirectory`; the duplicated `authenticateViaLdap`/`findLdapUser`/`buildUserDn` are gone. Students still fall back to the local password only when LDAP is unreachable. |
| Attribute keys | `displayName` → `displayname` (keys are now lower-cased consistently). |
| `.env.example` | Removed the unused `LDAP_SSL` line (the config reads `LDAP_TLS` / `LDAP_STARTTLS`). |
| Tests | `tests/Concerns/FakesLdapUsers.php` fakes the lookup search with an AD-shaped DN; existing LDAP login tests updated, plus a new unknown-user test. |

**Production LDAPS (port 636):** `LDAP_PORT=636`, `LDAP_TLS=true`, `LDAP_HOST` = name on the certificate; the backend must trust the CA (`LDAPTLS_CACERT`). `LDAP_BASE_DN` can be the domain root, e.g. `DC=dfglfa,DC=net`.

---

## "Forum des Métiers" capitalization ✅

The French event name is now always written "Forum des Métiers" (capital F and M): `fr.ts` strings, the `event_title_fr` defaults in `AppConfigController` and `SpeakerInvitation`, and a new migration (`2026_10_15_100000_capitalize_forum_des_metiers`) that updates a stored `event_title_fr` still equal to the old spelling (custom admin titles are untouched). Existing tests were updated to the new spelling (`SpeakerInvitationMailTest` covers the mail heading).

---

## Remove input placeholders from the speaker profile/registration form ✅

Removed the `placeholder` attributes on the LinkedIn and "current situation" fields in `ConsultantProfilePage.tsx` and the now-unused `profile.fieldCurrentSituationPlaceholder` i18n key (DE/FR). The salutation/language selects keep their "please select" first option, as that is an option, not an input placeholder. Frontend-only change, no backend tests needed.

---

## French salutations ✅

Salutations are still stored with their German canonical values (`Herr`, `Frau Dr.`, …) so existing data, the CSV format and validation are unchanged. Only the display and the `$NAME` placeholder are localized:

- **Frontend:** new `salutations` array in `de.ts`/`fr.ts` (Monsieur, Madame, (sans), Monsieur Dr, … ). The dropdowns on the registration page and the admin invite page render `t('salutations.<index>')`, indexed by position in `SALUTATION_OPTIONS` because the values contain dots (which i18next would treat as key separators).
- **Backend:** `AdminInviteController::nameForPlaceholder()` takes the invitee's language and maps to `SALUTATIONS_FR` for French, so a French invitation reads "Cher Madame Doe". Tests in `AdminInviteControllerTest` updated accordingly.

---

## Speaker session page: no heading, title, description or slot hint ✅

- `ConsultantSessionPage.tsx`: removed the "Mein Vortrag"/"Ma session" `<h1>`, the title and short-description fields (form and read-only view) and the sentence "Wähle mindestens ein Zeitfenster aus" (`session.sectionSlotsHint` deleted from DE/FR). The assigned tag and the room/slot sections remain. `DashboardPage.tsx` no longer renders the "Mein Vortrag" heading above the speaker's session section (the tab label on the student-side expanded talk is unchanged).
- `updateConsultantSession()` (`api/session.ts`) now only sends `selected_slots`.
- Backend: `ConsultantSessionController::update` accepts `title`/`description` only optionally (`sometimes`). Since `topics.title` is NOT NULL, a topic created without a title gets the speaker's name as title; an existing title is kept. Test `test_consultant_can_save_slots_without_title_or_description` added.

---

## Guest access (read-only, password only) ✅

One shared guest account that can only view the speaker directory (same page and detail overlay as students).

| Change | Details |
|---|---|
| Migration `..._add_guest_role_to_users_table` | Adds the `guest` role (rewrites the check constraint on Postgres). |
| `RestrictGuest` middleware | Deny by default: a guest gets 403 on every `auth:sanctum` route except the directory, `auth/guest/me` and `auth/guest/logout`. |
| `POST /api/auth/guest/login` | Password only; throttled to 20 requests per minute. |
| `GET/POST /api/admin/guest-access` | Whether a password is set / set it (min. 8 characters). Creates the single guest user on first use; a change revokes all guest tokens. |
| Frontend | Login page at `/gast`; "Gastzugang" card under "Veranstaltung"; guests are redirected from all other logged-in pages to `/consultants`. |
| Tests | `tests/Feature/GuestAccessTest.php` |

**Deployment:** run `php artisan migrate`.

---

## Speaker directory shows each speaker's topic from the selection phase on ✅

On `/consultants` every card and the detail overlay show the speaker's topic (the tag of their talk) once the phase is `selection` or `conference`. In the preparation phase `GET /api/consultant-directory` returns `tag: null`, so the topic is not exposed early. Speakers without a tag show none. It appears below the graduation year; a bilingual topic ("German / French") is split at the first "/" into two lines, green and blue as in the profile PDF. Guests use the same page and see it too. Test `test_tag_is_shown_from_the_selection_phase_on` in `ConsultantDirectoryControllerTest`.

---

## Speaker handouts as PDF ✅

"Handouts als PDF" on the admin speaker list downloads one PDF after `referentenTemplate.pdf`, two A4 pages per speaker (print double-sided):

1. Name, topic, room, one line "zusammen im Raum mit …" naming the co-speakers of the same topic with "(Abi year)" (shrunk to fit one line), a two-row table (session times as header, below them each session's students and classes), the chair notice, the reception time and the coffee voucher (event title and date).
2. The site map (`backend/resources/pdf/handout-map.jpg`, taken from page 2 of the template).

- `GET /api/admin/consultants/handouts-pdf` (`AdminSpeakerHandoutsPdfController`, view `pdf/speaker-handouts`).
- Included are participating speakers who saved at least one presentation slot (a reception-only choice does not count) (as in the profile PDF, but without requiring poster consent), sorted by last name.
- A session the speaker did not select is crossed out with a diagonal line. Missing topic or room print as "… noch offen".
- Each student is one line, "Name (class)"; the font size per speaker is chosen so the longest entry fits the column. Crowded sessions get a smaller font and tighter spacing so the front page stays one page.
- **Open:** Wi-Fi QR codes. The space under "Wi-Fi" is empty; set `wifiQr` (an image data URI) per speaker in the controller.
- Tests: `tests/Feature/AdminSpeakerHandoutsPdfTest.php`.
