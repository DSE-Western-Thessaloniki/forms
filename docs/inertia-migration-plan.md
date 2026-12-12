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
- Inertia εγκατεστημένο: `inertiajs/inertia-laravel` **v3.8** (υποστηρίζει `^11.35|^12|^13`,
  η σύγκρουση με `laravel/boost` είναι `<2.5.0` → εντάξει) + `@inertiajs/vue3` **v3.11** για Vue 3
- Οι Vue components είναι globally registered· το `resources/ts/app.ts` κάνει mount στο `#app`
  σε δύο λειτουργίες: Inertia (για τις σελίδες στα `resources/ts/pages`) και legacy fallback
  (για τις Blade σελίδες που δεν έχουν μετατραπεί ακόμη)
- Μετατραμμένο μέχρι τώρα: `admin/form/index` (Inertia) — υπόλοιπα ~60 Blade files
  (~35 στο admin)· το παλιό `admin/form/index.blade.php` (371 γραμμές με inline SQL) διαγράφηκε
- #135 κλειστό: `PATCH /admin/form/{form}/active` + Inertia partial reload, χωρίς redirect
- Ziggy: `@routes` (όλες οι διαδρομές) στο root template `resources/views/app.blade.php`
- Δοκιμές: Pest (53 `assertSee`), Dusk browser tests, Cypress (βασίζεται στο `test-data-id`)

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

## PR 2 — Λίστα φορμών admin → **κλείνει το #135** ✅

- [x] Port `inc/admin/navbar` → `AdminNavbar.vue`, `inc/footer` → `Footer.vue` +
      `AdminLayout.vue` (ενεργό κατάσταση `Route::is()`, έλεγχοι ρόλων, flash messages) με
      πανομοιότυπα `test-data-id`
- [x] `FormsController::index()` → `Inertia::render('Admin/Form/Index', ...)`
      (φίλτρο/`only_active` στη session όπως πριν, `can_create_form`, ανά-φόρμα `can_manage`
      και `notes_html` υπολογίζονται στον server)
- [x] Εξαγωγή του inline SQL στατιστικών → `App\Services\FormStatsService` + `final` DTO
      `FormStats`
- [x] Port `admin/form/index.blade.php` → `resources/ts/pages/Admin/Form/Index.vue`
      (το Blade διαγράφηκε) — **έλεγχος 1:1**: απομίμωση του παλιού HTML και σύγκριση
      skeleton στο DOM → nav 1/41 γραμμή (μόνο η κλάση `active`), main 15/824 (μόνο το
      προστεθέν `test-data-id="btn-toggle-active"`), footer ταυτόσχημο, τιμές στατιστικών ίδιες
- [x] `components/Pagination.vue` — παραμένει κανονικό `<a href>` (δεξί κλικ/αντιγραφή
      λειτουργούν), το click κόβεται και κάνει Inertia visit με
      `only: ['forms','filter','only_active','can_create_form','flash']`
- [x] `PATCH /admin/form/{form}/active` (το όνομα της διαδρομής ως είχε), controller
      επιστρέφει `back()->with('status', ...)`, κλήση με `only: ['forms','flash']`,
      `preserveState`, `preserveScroll`
- [x] Αναζήτηση: το `@submit.prevent` διαβάζει τις τιμές μέσω `FormData` (και όχι από τα
      props) ώστε να στέλνει ό,τι πληκτρολόγησε ο χρήστης· το `only_active` παίρνει την
      **τελευταία** τιμή (hidden `0` + checkbox `1`), όπως το PHP
- [x] Ενημέρωση Pest tests (`tests/Feature/RouteAdminFormTest.php`: GET → PATCH,
      `assertInertia` για HTML, `assertJsonPath`/`assertJsonMissingPath` για X-Inertia JSON)
- [x] Cypress spec `cypress/e2e/06-form-active-toggle.cy.ts` που αποδεικνύει ότι δεν
      γίνεται reload (περνά· τα 04/05 αποτυγχάνουν από προϋπάρχοντα λόγους, βλ. Ρίσκοι)
- [x] Ρυθμίσεις layout: `#app:not(.container-fluid)` στο `_custom.scss` (η ρίζα Inertia
      χρειάζεται `flex`/`column`/`flex: 1 0 auto` για να μένει το footer κάτω)
- [x] `useSharedProps()` διορθώθηκε — το `usePage()` επιστρέφει reactive accessor και όχι
      ref, άρα `computed(() => page.props)`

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

## Γνωστά προϋπάρχοντα (δεν προέκυψαν από τη μετατροπή)

- `cypress.config.ts` καλεί το `cypress/plugins/index.ts` με CJS `require`, ενώ το
  `package.json` έχει `"type": "module"` → `ReferenceError: require is not defined` και
  **κανένα** e2e δεν τρέχει ως έχει. Το spec 06 εκτελέστηκε με προσωρινό config που
  αντικαθιστά το `setupNodeEvents` (το αρχείο επανήλθε ως έχει).
- e2e 04: αποτυγχάνει στο `#notes` (δεν υπάρχει πια στη φόρμα δημιουργίας).
- e2e 05: αποτυγχάνει στο «Η φόρμα δημιουργήθηκε» — χωρίς επιλεγμένη κατηγορία το
  `FormsController::store()` πετά `explode()` σε `null` (500).
- `Tests\Feature\RouteAdminTeacherTest > it can access the teacher panel as admin (use filter)`
  αποτυγχάνει περιστασιακά (ομώνυμα από το factory) — μεμονωμένα και σε πλήρη εκτέλεση
  είναι πράσινο.
