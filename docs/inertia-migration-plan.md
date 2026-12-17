# Μετατροπή σε Inertia.js — Σχέδον Υλοποίησης (#136)

Σχετικά issues: **#136** (μετατροπή Blade → Vue με Inertia.js) και **#135** (η αλλαγή κατάστασης
φόρμας να μην ξαναφορτώνει όλη τη σελίδα) — το #135 εξαρτάται από το #136.

## Αποφάσεις

| Θέμα          | Απόφαση                                                             |
| ------------- | ------------------------------------------------------------------- |
| Εμβέλεια      | Ολόκληρη η εφαρμογή (admin + δημόσια + auth)                        |
| Στρατηγική    | Σταδιακή, σελίδα-σελίδα (Inertia συνυπάρχει με Blade)               |
| UI            | Ίδιο Bootstrap markup 1:1 (καμία αλλαγή στην εμφάνιση)              |
| Ενημερώσεις   | Inertia partial reloads (`only`, `preserveState`, `preserveScroll`) |
| Δοκιμές       | Ένα PR ανά φάση                                                     |
| Toggle φόρμας | Μετάβαση σε `PATCH /admin/form/{form}/active`                       |

## Τρέχουσα κατάσταση

- Laravel **13.25** + PHP 8.4, Bootstrap 5, Vite 7, Vue 3.4, Pinia, Ziggy, `laravel/boost` 2.5.3
- Inertia εγκατεστημένο: `inertiajs/inertia-laravel` **v3.8** (υποστηρίζει `^11.35|^12|^13`,
  η σύγκρουση με `laravel/boost` είναι `<2.5.0` → εντάξει) + `@inertiajs/vue3` **v3.11** για Vue 3
- **Όλες οι σελίδες είναι σελίδες Inertia** (admin + δημόσια + auth/setup): από ~60 Blade
  templates απομένει **μόνο** το root `resources/views/app.blade.php` (`@vite` + `@routes` +
  `@inertia`)· το `resources/ts/app.ts` κάνει mount στο `#app` με `createInertiaApp`
  (ο legacy fallback αφαιρέθηκε στο PR5)
- Οι Vue components είναι globally registered· τα props που χρειάζονται όλες οι σελίδες
  περνάει το `HandleInertiaRequests`, ενώ η ταυτότητα CAS της κοινής navbar δίνεται ως
  page prop από τους ελεγχτές των δημοσίων σελίδων (`CasIdentityService`)
- #135 κλειστό: `PATCH /admin/form/{form}/active` + Inertia partial reload, χωρίς redirect
- Ziggy: `@routes` (όλες οι διαδρομές) στο root template `resources/views/app.blade.php`
- Δοκιμές: Pest (Unit + Feature), Dusk browser tests (`tests/Browser`, δεν ανήκει στα
  default testsuites του `phpunit.xml`), Cypress (βασίζεται στο `test-data-id`)·
  όλα τα 6 e2e specs περνούν (9 tests) μετά τις διορθώσεις που περιγράφονται παρακάτω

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
      γίνεται reload· στο PR3 διορθώθηκαν και τα 04/05 (βλ. «Διορθώσεις που έκαναν
      τα e2e εκτελέσιμα») και **όλα τα 6 specs περνούν**
- [x] Ρυθμίσεις layout: `#app:not(.container-fluid)` στο `_custom.scss` (η ρίζα Inertia
      χρειάζεται `flex`/`column`/`flex: 1 0 auto` για να μένει το footer κάτω)
- [x] `useSharedProps()` διορθώθηκε — το `usePage()` επιστρέφει reactive accessor και όχι
      ref, άρα `computed(() => page.props)`

## PR 3 — Υπόλοιπο admin ✅

- [x] Index pages: users, teachers, other_teacher, schools, school categories, lists,
      accepted filetypes, options
- [x] confirm_delete pages (5×) → κοινή σελίδα `Admin/ConfirmDelete.vue` + 5 invokable
      controllers (το preset `arch()->preset()->laravel()` δεν επιτρέπει πρόσθετα public
      methods στους controllers)· οι έλεγχοι δικαιωμάτων της φόρμας εξαγήηκαν στο
      `App\Services\FormAccessService` (πριν: ιδιωτικές μέθοδοι του `FormsController`)
- [x] create/edit/import σελίδες (`session('errors')` → Inertia shared `errors`·
      5 νέες σελίδες `resources/ts/pages/Admin/**/{Create,Edit,Import}.vue`) — με το
      `HandleInertiaRequests` να στέλνει `$withAllErrors = true` + `old`, για να
      δουλεύουν τα validation errors χωρίς redirect
- [x] form show/edit/create (`Admin/Form/{Show,Edit,Create}.vue` wrap του
      `vform-component`· `FormsController::create/show/edit` → `InertiaResponse`)·
      η αλλαγή `:restricted="form.active"` παραμένει ίδια με το παλιό Blade
- [x] form data/missing (`Admin/Form/{Data,Missing}.vue`·
      `FormDataController::handleDefault` / `FormDataMissingController::handleDefault`
      → `InertiaResponse`)· το `assertSee` του `RouteAdminFormTest` γίνεται `assertInertia`
      (το `json_encode` της Inertia αποδρασιμοποιεί τα μη-ASCII σε `\uXXXX`)
- [x] dashboard (`/admin` + `/home` → `Home.vue`)
- [x] Διορθώσεις σφαλμάτων που έκαναν τα e2e εκτελέσιμα (βλ. παρακάτω)

## PR 4 — Δημόσια περιοχή, auth, setup ✅

- [x] `pages/index`, `setup`, `auth/login`, `report/index|edit|show` (+ `pages/deny_access`)
      → Vue/Inertia (`home` ολοκληρώθηκε στο PR3· τα `auth/register` και `auth/passwords/*`
      δεν έχουν διαδρομές, είναι νεκρό Blade και αφαιρούνται στο PR5)
- [x] CAS logout, `FirstRun` → `/setup`, downloads ως κανονικά links
- [x] Η ταυτότητα CAS της κοινή navbar (`cas`) περνάει πλέον ως page prop από τους ελεγχτές
      των δημοσίων σελίδων (`App\Services\CasIdentityService`) αντί για shared prop, ώστε το
      admin —που δεν είχε ποτέ την κοινή navbar (`layouts.admin.app`)— να μην ανοίγει πελάτη
      CAS, ακριβώς όπως πριν από τη μετατροπή. Αλλιώς η σουίτα πεθαίνει: η κλήση του
      `phpCAS::client()` σε δεύτερο `CasManager` μέσα στην ίδια διαδικασία ρίχνει
      `CAS_GracefullTerminationException`, που καλεί `exit` από τον δικό της κατασκευαστή.

## PR 5 — Καθαρισμός ✅

- [x] Αφαίρεση legacy mount fallback — το `resources/ts/app.ts` πλέον δημιουργεί πάντα
      εφαρμογή Inertia (`createInertiaApp`), χωρίς κλάδο για παλιές σελίδες Blade
- [x] Αφαίρεση περιττών Blade (14 αρχεία: `auth/register`, `auth/passwords/*`,
      `pages/login`, `inc/{navbar,footer,messages,field,formfields,formfieldstabletemplate}`,
      `inc/admin/navbar`, `layouts/{app,admin/app}`) → παραμένει **μόνο** το root
      `resources/views/app.blade.php`· η εντολή `@icon` (χρησιμοποιούνταν αποκλειστικά από
      το διαγραμμένο `inc/messages`) αφαιρέθηκε από τον `AppServiceProvider`
- [x] Αφαίρεση workaround `#form-{id}`: το `redirect(route('admin.form.index').'#form-'.$id)`
      του toggle (για να γυρίζει η σελίδα στη σωστή θέση μετά το reload) αντικαταστάθηκε ήδη
      στο PR2 από `back()` + Inertia `preserveScroll`· τα `#form-{id}` στα κουμπιά «Πίσω»
      (show/edit/data/missing) παραμένουν όπως στο αρχικό Blade (fix #151) και δεν
      αφαιρούνται
- [x] Ενημέρωση `readme.md` (δομή: Inertia pages/components, ανάπτυξη, δοκιμές)

## Ρίσκοι / προσοχή

- Ziggy `@routes` πρέπει να μεταφερθεί στο root template και να διευρυνθεί (admin χρειάζεται `route()`)
- Session state (`filter`, `page`, `only_active`, `back`) vs partial reloads
- Τα tooltips πρέπει να αρχικοποιούνται ξανά μετά από navigation
- Arch tests: κάθε νέα κλάση πρέπει να είναι `final` + `strict_types`
- 53 `assertSee` → τα δομικά γίνονται `assertInertia`

## Διορθώσεις που έκαναν τα e2e εκτελέσιμα (PR3)

Όλα τα 6 specs τρέχουν πλέον καθαρά (`npx cypress run --e2e` → ✔ 9 tests). Ήταν όλα
προϋπάρχοντα θέματα (επαληθεύτηκε με A/B στο HEAD πριν τις αλλαγές):

- **Cypress config σε ESM**: το `package.json` έχει `"type": "module"`, οπότε το
  `cypress.config.ts` (`require`/CJS) έπεφτε με `ReferenceError: require is not defined`
  → `cypress.config.ts` γίνεται `import plugin from "./cypress/plugins/index"` +
  `setupNodeEvents: plugin`, το `cypress/plugins/index.ts` γίνεται `export default`
  (χωρίς `@cypress/vite-dev-server` που δεν είναι εγκατεστημένο — η σύγχρονη API είναι
  `component.devServer`), το `swap-env.js` γίνεται ESM, αφαιρείται το παρωχημένο
  `experimentalSessionAndOrigin`. Ο δυαδικός του Cypress εγκαταστάθηκε (`npx cypress install`).
- **e2e 04**: το select τύπου πεδίου προσδιορίζεται ρητά
  (`select[name$='[type]']` — το `.last()` έπιανε ένα advanced-options `show_when` select)·
  το `#notes` διορθώνεται σε `.main-editor` (το κρυφό `<textarea name="notes">` ενημερώνεται
  από τον contenteditable κειμενογράφο του MarkdownEditor).
- **e2e 05**: (α) η φόρμα δημιουργείται ενεργή και σε ενεργή φόρμα δεν εμφανίζονται τα
  handles μεταφοράς (`restricted`) — προστίθεται βήμα απενεργοποίησης από τη λίστα·
  (β) το κουμπί αποθήκευσης της σελίδας επεξεργασίας δεν έχει `test-data-id="btn-save"`
  (ούτε στο παλιό Blade) → βρίσκεται με `cy.contains("button[type='submit']", "Αποθήκευση")`·
  (γ) προστίθεται ενδιάμεση οπτική επαλήθευση ότι το παιδί μετακινήθηκε πριν την αποθήκευση.
- **`dragTo` (cypress/support/commands.ts) ξαναγραμμένο**: το Sortable.js (μέσω vuedraggable)
  τρέχει σε native λειτουργία — ακούει `pointerdown` (το `supportPointer` είναι true) και
  μετά περιμένει HTML5 drag & drop events. Το παλιό helper στέλνε `mousedown/mousemove/mouseup`
  που δεν ξεκινούσε καθόλου τη μεταφορά. Το νέο: `pointerdown` στο handle → `dragstart` →
  `cy.wait(80)` (το `_dragStarted` τρέχει στο επόμενο tick) → `dragenter`/`dragover` (60% ύψος,
  ώστε να περάσει το κατώφλι swap) → `drop` → `dragend`, με `DataTransfer`/`DragEvent` από τον
  πραγματικό παράγοντα του παραθύρου.
- **`max_execution_time`**: το `TestDataSeeder` χρειάζεται ~36s > προεπιλεγμένα 30s →
  500 στο `POST /__cypress__/artisan`. Προστέθηκε `max_execution_time = 120` στο
  `docker/8.4/php.ini` (αντιγράφεται στο `/etc/php/8.4/cli/conf.d/99-sail.ini`).
- **`FormSeeder`**: `$sequence % 11` → `$sequence->index % 11` (η στιγμή δεν υποστηρίζει
  `%` → fatal κατά του seeding).
- **`FormsController::store/update`**: `explode(',', $request->input('categories'))` →
  `?? ''` (500 όταν δεν επιλέγεται κατηγορία).
- **`AcceptedFiletypeSeeder`**: γίνεται `firstOrCreate` (η εκτέλεση δύο φορών έδινε
  duplicate key).
- **`UserPasswordController`**: η αλλαγή κωδικού έστελνε `_method=PUT` σε POST διαδρομή
  (405) — διορθώθηκε σε κανονική ενημέρωση.

Σημείωση ελέγχων: το `./vendor/bin/pint` έχει προϋπάρχοντα αποτυγχανόμενα αρχεία σε όλο το
δέντρο → τρέχει μόνο στα αλλαγμένα αρχεία· το PHPStan παραμένει στο baseline 11
(προϋπάρχοντα σφάλματα σε άσχολα αρχεία).

## Γνωστά προϋπάρχοντα (δεν προέκυψαν από τη μετατροπή)

- `Tests\Feature\RouteAdminTeacherTest > it can access the teacher panel as admin (use filter)`
  αποτυγχάνει περιστασιακά (ομώνυμα από το factory) — μεμονωμένα και σε πλήρη εκτέλεση
  είναι πράσινο.
- Το `SetupController` δηλώνει `$this->middleware('guest')`: αν κάποιος συνδεδεμένος χρήστης
  πάει στο `/setup` ενώ το `first_run = 1`, παθαίνει redirect loop
  (`/setup` → `/home` → `/setup` → … → `ERR_TOO_MANY_REDIRECTS`). Ιδίος κώδικας στο
  master — πρακτικά απίθανο, γιατί το `first_run = 1` υπάρχει μόνο σε καθαρή εγκατάσταση
  χωρίς συνδεδεμένο χρήστη (επιβεβαιώθηκε στον browser· το `01-setup.cy.ts` καλύπτει το
  `/setup` κανονικά ως επισκέπτης).
