<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReportRequest;
use App\Http\Traits\UsesCasAccessFiltering;
use App\Http\Traits\UsesFileFiltering;
use App\Models\Form;
use App\Models\FormField;
use App\Models\Teacher;
use App\Services\CasIdentityService;
use App\Services\NotesHtmlService;
use App\Services\ReportViewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class ReportsController extends Controller
{
    use UsesCasAccessFiltering, UsesFileFiltering;

    /**
     * Create a new controller instance.
     */
    public function __construct() {}

    /**
     * Display a listing of the resource.
     */
    public function index(NotesHtmlService $notesHtml): InertiaResponse
    {
        $login_category = cas()->getAttribute('businesscategory');
        if ($login_category === 'ΕΚΠΑΙΔΕΥΤΙΚΟΣ' || $login_category === 'ΠΡΟΣΩΠΙΚΟ') { // Εκπαιδευτικός
            $teacher = session()->get('teacher');
            if ($teacher instanceof Teacher) {
                $forms = Form::where('active', true)
                    ->where('for_teachers', 1)
                    ->with('user')
                    ->orderBy('created_at', 'desc')->paginate(15);
            } else {
                $forms = Form::where('active', true)
                    ->where('for_all_teachers', 1)
                    ->with('user')
                    ->orderBy('created_at', 'desc')->paginate(15);
            }
        } else {
            // Τότε μάλλον σχολείο
            $school = session()->get('school');
            if (! $school) {
                Log::warning('Το uid:'.cas()->getAttribute('uid').' και το email:'.cas()->getAttribute('mail').' δεν αντιστοιχούν σε λογαριασμό.');

                return Inertia::render('DenyAccess', [
                    // Η κοινή navbar — ίδιος κώδικας με το @php block του
                    // παλιού inc/navbar.blade.php (το deny_access είχε layouts.app).
                    'cas' => CasIdentityService::get(),
                ]);
            }

            $categories = $school->categories->pluck('id');
            $forms = Form::where('active', true)
                ->where(function ($query) use ($school, $categories): void {
                    // Προσθήκη παρένθεσης
                    $query->whereHas('schools', function ($q) use ($school): void {
                        $q->where('school_id', $school->id);
                    })
                        ->when($categories, function ($q) use ($categories): void {
                            // Αν το σχολείο ανήκει σε μια τουλάχιστον κατηγορία
                            $q->orWhereHas('school_categories', function ($q) use ($categories): void {
                                $q->whereIn('school_category_id', $categories);
                            });
                        });
                })
                ->with('user')
                ->orderBy('created_at', 'desc')->paginate(15);
        }

        // Ίδιο με το resources/views/report/index.blade.php (διαγράφηκε)
        $items = [];
        foreach ($forms->getCollection() as $form) {
            $items[] = [
                'id' => $form->id,
                'title' => $form->title,
                'notes' => (string) $form->notes,
                // Ίδιο με το {!! $notes !!} που μετατρεπόταν σε markdown
                'notes_html' => $notesHtml->forForm($form),
                'created_at' => $form->created_at?->format('Y-m-d H:i:s'),
            ];
        }

        return Inertia::render('Report/Index', [
            'forms' => [
                'data' => $items,
                'from' => $forms->firstItem(),
                'current_page' => $forms->currentPage(),
                'last_page' => $forms->lastPage(),
                'total' => $forms->total(),
                'per_page' => $forms->perPage(),
                'has_pages' => $forms->hasPages(),
                'links' => $forms->linkCollection()->toArray(),
            ],
            // Η κοινή navbar — ίδιος κώδικας με το @php block του παλιού
            // inc/navbar.blade.php (το report/index.blade είχε layouts.app).
            'cas' => CasIdentityService::get(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id, ReportViewService $views): InertiaResponse|RedirectResponse
    {
        $form = Form::where('active', true)->find($id);
        if ($form) {
            $access = $this->school_or_teacher_has_access($form);
            if (is_bool($access)) {
                if ($access) {
                    return Inertia::render('Report/Show', $views->showProps($form, null));
                }

                return to_route('report.index')->with('error', 'Δεν έχετε δικαίωμα πρόσβασης στη φόρμα');
            }

            // Εφόσον ήρθαμε ως εδώ ο λογαριασμός δεν ανήκει σε σχολείο.
            // Επέστρεψε το response που μας επέστρεψε η συνάρτηση.
            return $access;
        }

        return to_route('report.index')->with('error', 'Λάθος αναγνωριστικό φόρμας');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id, ReportViewService $views): InertiaResponse|RedirectResponse
    {
        $form = Form::with('form_fields')
            ->where('active', true)
            ->find($id);
        if ($form) {
            $access = $this->school_or_teacher_has_access($form);
            if (is_bool($access)) {
                if ($access) {
                    return Inertia::render('Report/Edit', $views->editProps($form, null));
                }

                return to_route('report.index')->with('error', 'Δεν έχετε δικαίωμα πρόσβασης στη φόρμα');
            }

            // Εφόσον ήρθαμε ως εδώ ο λογαριασμός δεν ανήκει σε σχολείο.
            // Επέστρεψε το response που μας επέστρεψε η συνάρτηση.
            return $access;
        }

        $form = Form::where('active', false)->find($id);
        if ($form) {
            return to_route('report.index')->with('error', 'Η φόρμα έχει κλείσει και δεν δέχεται άλλες απαντήσεις.');
        }

        return to_route('report.index')->with('error', 'Λάθος αναγνωριστικό φόρμας');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateReportRequest $request, string $id): RedirectResponse
    {
        $form = Form::with('form_fields')->where('active', true)->find($id);
        if ($form) {
            $access = $this->school_or_teacher_has_access($form);
            if (is_bool($access)) {
                if ($access) {
                    $school = session()->get('school');
                    $teacher = session()->get('teacher');
                    $other_teacher = session()->get('other_teacher');

                    $fields = $form->form_fields;
                    foreach ($fields as $field) {
                        if ($field->readonly()) {
                            continue;
                        }

                        if ($field->type === FormField::TYPE_FILE) {
                            $file = $request->file('f'.$field->id);
                            if ($school !== null) {
                                $subfolder = 'school';
                                $subfolderId = $school->id;
                                $data_field_key = 'school_id';
                            } elseif ($teacher !== null) {
                                $subfolder = 'teacher';
                                $subfolderId = $teacher->id;
                                $data_field_key = 'teacher_id';
                            } else {
                                $subfolder = 'other_teacher';
                                $subfolderId = $other_teacher->id;
                                $data_field_key = 'other_teacher_id';
                            }

                            if ($file) {
                                $file->storeAs("report/{$form->id}/$subfolder/$subfolderId/0", "{$field->id}");
                                $data = $this->filterFilename($file->getClientOriginalName());
                            } else {
                                // Αν δεν έχουμε νέα δεδομένα αρχείου έλεγξε μήπως έχουμε
                                // ήδη ανεβάσει αρχείο και κράτησε τα στοιχεία του
                                $field_data = $field->field_data
                                    ->where('record', 0)
                                    ->where($data_field_key, $subfolderId)
                                    ->first();
                                $data = $field_data?->data;
                            }
                        } else {
                            $data = $request->input('f'.$field->id);
                        }

                        if (is_array($data)) {
                            $data = json_encode($data);
                        }
                        if ($school !== null) {
                            $field->field_data()
                                ->updateOrCreate(
                                    ['school_id' => $school->id],
                                    ['data' => $data, 'updated_at' => now()]
                                );
                        } elseif ($teacher !== null) {
                            $field->field_data()
                                ->updateOrCreate(
                                    ['teacher_id' => $teacher->id],
                                    ['data' => $data, 'updated_at' => now()]
                                );
                        } else {
                            $field->field_data()
                                ->updateOrCreate(
                                    ['other_teacher_id' => $other_teacher->id],
                                    ['data' => $data, 'updated_at' => now()]
                                );
                        }
                    }

                    return to_route('report.index')->with('success', 'Τα στοιχεία αποθηκεύτηκαν στη φόρμα επιτυχώς');
                }

                return to_route('report.index')->with('error', 'Δεν έχετε δικαίωμα πρόσβασης στη φόρμα');
            }

            // Εφόσον ήρθαμε ως εδώ ο λογαριασμός δεν ανήκει σε σχολείο.
            // Επέστρεψε το view που μας επέστρεψε η συνάρτηση.
            return $access;
        }

        $form = Form::where('active', false)->find($id);
        if ($form) {
            return to_route('report.index')->with('error', 'Η φόρμα έχει κλείσει και δεν δέχεται άλλες απαντήσεις.');
        }

        return to_route('report.index')->with('error', 'Λάθος αναγνωριστικό φόρμας');
    }
}
