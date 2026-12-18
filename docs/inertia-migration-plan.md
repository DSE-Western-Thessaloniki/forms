# Μετατροπή σε Inertia.js — Σχέδον Υλοποίησης (#136)

Σχετικά issues: **#136** (μετατροπή Blade → Vue με Inertia.js) και **#135** (η αλλαγή κατάστασης
φόρμας να μην ξαναφορτώνει όλη τη σελίδα) — το #135 εξαρτάται από το #136.

## Αποφάσεις

| Θέμα | Απόφαση |
| --- | --- |
| Εμβέλεια | Ολόκληρη η εφαρμογή (admin + δημόσια + auth) |
| Στρατηγική | Σταδιακή, σελίδα-σελίδα (Inertia συνυπάρχει με Blade) |
| UI | Ίδιο Bootstrap markup 1:1 (καμία αλλαγή στην εμφάνιση) |
| Ενημερώσεις | Inertia partial reloads (`only`, `preserveState`, `preserveScroll`) |
| Δοκιμές | Ένα PR ανά φάση |
| Toggle φόρμας | Μετάβαση σε `PATCH /admin/form/{form}/active` |

## Τρέχουσα κατάσταση

- Laravel **13.25** + PHP 8.4, Blade + Bootstrap 5, Vite 7, Vue 3.4, Pinia, Ziggy, `laravel/boost` 2.5.3
- Δεν υπάρχει Inertia. `inertiajs/inertia-laravel` **v3.8** υποστηρίζει `^11.35|^12|^13`
  (η σύγκρουση με `laravel/boost` είναι `<2.5.0` → εντάξει). `@inertiajs/vue3` **v3.11** για Vue 3
- Οι Vue components είναι globally registered και κάνουν mount στο `#app` (`resources/ts/app.ts`)
- 60 Blade files (~35 στο admin)· το `admin/form/index.blade.php` έχει 371 γραμμές με inline SQL
- #135: `<a href=".../active/toggle">` → πλήρης redirect με `#form-{id}` anchor
- Ziggy: `@routes(['report'])` μόνο στο δημόσιο layout, **όχι** στο admin
- Δοκιμές: Pest (53 `assertSee`), Dusk browser tests, Cypress (βασίζεται σε `test-data-id`)

## PR 1 — Inertia scaffolding (χωρίς ορατή αλλαγή) ✅

- [x] `composer require inertiajs/inertia-laravel:^3.8` · `npm i @inertiajs/vue3`
- [x] `app/Http/Middleware/HandleInertiaRequests.php` + εγγραφή στο `app/Http/Kernel.php`
      (`web` group). Shared props: `auth.user` (id, name, username, roles), `flash`
      (status/success/error), `errors`, `appName`
- [x] Root template `resources/views/app.blade.php` με `@vite` + `@routes` (όλες οι διαδρομές,
      ώστε το `route()` να διαθέσιμο και στο admin) + `@inertia`
- [x] `config/inertia.php`: `pages.paths = resource_path('ts/pages')`, SSR απενεργοποιημένο
- [x] `resources/ts/app.ts` → `createInertiaApp` + `resolvePageComponent` +
      `import.meta.glob('./pages/**/*.vue')`, μεταφορά των υπαρχόντων global components, Ziggy,
      Pinia· **legacy fallback mount** για μη μετατρεπόμενες σελίδες
- [x] `v-tooltip` directive (`resources/ts/directives/tooltip.ts`) + wheel-lock σε number inputs
      που ξαναεκτελείται μετά από κάθε mount
- [x] Smoke tests (`tests/Feature/InertiaTest.php`, 8 tests) + Pest/Pint/PHPStan καθαρά
      (τα 11 σφάλματα PHPStan είναι προϋπάρχοντα σε άσχολα αρχεία)

Σημείωση: η μετατροπή του navbar/footer σε Vue components μεταφέρθηκε στο PR2, γιατί
χρειάζεται η πρώτη πραγματική σελίδα Inertia που θα τα χρησιμοποιήσει.

## PR 2 — Λίστα φορμών admin → **κλείνει το #135**

- [ ] Port `inc/admin/navbar` → `AdminNavbar.vue`, `inc/footer` → `Footer.vue` +
      `AdminLayout.vue` (ενεργό κατάσταση `Route::is()`, έλεγχοι ρόλων, flash messages) με
      πανομοιότυπα `test-data-id`
- [ ] `FormsController::index()` → `Inertia::render('Admin/Form/Index', ...)`
- [ ] Εξαγωγή του inline SQL στατιστικών → `App\Services/FormStatsService` + `final` DTO
- [ ] Port `admin/form/index.blade.php` → `resources/ts/pages/Admin/Form/Index.vue`
- [ ] `components/Pagination.vue` (Ziggy + `only: ['forms']`)
- [ ] `PATCH /admin/form/{form}/active`, controller επιστρέφει `back()`, κλήση με
      `only: ['forms']`, `preserveState`, `preserveScroll`
- [ ] Ενημέρωση 4 Pest tests (GET → PATCH, `assertInertia`)
- [ ] Cypress spec που αποδεικνύει ότι δεν γίνεται reload

## PR 3 — Υπόλοιπο admin

- [ ] Index pages: users, teachers, other_teacher, schools, school categories, lists,
      accepted filetypes, options
- [ ] confirm_delete pages
- [ ] create/edit/import (`session('errors')` → Inertia `errors` prop)
- [ ] form show/edit/create (wrap `vform-component`)
- [ ] form data/missing tables
- [ ] dashboard

## PR 4 — Δημόσια περιοχή, auth, setup

- [ ] `pages/index`, `setup`, `auth/*`, `report/index|edit|show`, `home`
- [ ] CAS logout, `FirstRun` → `/setup`, downloads ως κανονικά links

## PR 5 — Καθαρισμός

- [ ] Αφαίρεση legacy mount fallback
- [ ] Αφαίρεση περιττών Blade layouts/partials και πιθανώς της `@icon` directive
- [ ] Αφαίρεση workaround `#form-{id}`
- [ ] Ενημέρωση `readme.md`

## Ρίσκοι / προσοχή

- Ziggy `@routes` πρέπει να μεταφερθεί στο root template και να διευρυνθεί (admin χρειάζεται `route()`)
- Session state (`filter`, `page`, `only_active`, `back`) vs partial reloads
- Τα tooltips πρέπει να αρχικοποιούνται ξανά μετά από navigation
- Arch tests: κάθε νέα κλάση πρέπει να είναι `final` + `strict_types`
- 53 `assertSee` → τα δομικά γίνονται `assertInertia`
