<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\UsesFileFiltering;
use App\Models\AcceptedFiletype;
use App\Models\Form;
use App\Models\FormField;
use App\Models\School;
use App\Models\SchoolCategory;
use App\Models\SelectionList;
use App\Services\FormAccessService;
use App\Services\FormService;
use App\Services\FormStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class FormsController extends Controller
{
    use UsesFileFiltering;

    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->authorizeResource(Form::class, 'form');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, FormStatsService $formStats, FormAccessService $formAccess): InertiaResponse
    {
        // Κράτησε τις ρυθμίσεις για το φίλτρο και τις ενεργές φόρμες
        $only_active = (bool) ($request->input('only_active') ?? $request->session()->get('only_active', false));
        $request->session()->put('only_active', $only_active);

        if ($request->exists('back')) {
            $request->merge(['page' => $request->session()->get('page', 1)]);
        } else {
            $request->session()->put('page', $request->input('page', 1));
        }

        if ($request->exists('filter')) {
            $filter = $request->input('filter');
        } else {
            $filter = $request->session()->get('filter', '');
        }
        $request->session()->put('filter', $filter);

        $forms = Form::fetchWithPagination($filter, $only_active);
        $user = $request->user();

        $items = [];

        foreach ($forms->getCollection() as $form) {
            $items[] = [
                'id' => $form->id,
                'title' => $form->title,
                'active' => $form->active,
                'for_teachers' => $form->for_teachers,
                'for_all_teachers' => $form->for_all_teachers,
                'notes_html' => $this->notesHtml($form),
                'user' => [
                    'id' => $form->user?->id,
                    'name' => $form->user?->name,
                ],
                'created_at' => $form->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $form->updated_at?->format('Y-m-d H:i:s'),
                'stats' => $formStats->forForm($form),
                'can_manage' => $formAccess->canManage($user, $form),
            ];
        }

        return Inertia::render('Admin/Form/Index', [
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
            'filter' => $filter,
            'only_active' => $only_active,
            'can_create_form' => $formAccess->canCreate($user),
        ]);
    }

    /**
     * Το markdown των σημειώσεων, όπως το παρουσίαζε το Blade template:
     * χωρίς εισαγωγή HTML και με τους συνδέσμους σε νέο παράθυρο.
     */
    private function notesHtml(Form $form): string
    {
        $markdown = (string) Str::of($form->notes)
            ->markdown(['html_input' => 'strip']);

        return Str::replace('<a ', '<a target="_blank" ', $markdown);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Admin/Form/Create', [
            'schools' => School::where('active', 1)->get(['id', 'name']),
            'categories' => SchoolCategory::all('id', 'name'),
            'selection_lists' => SelectionList::where('active', true)->get(['id', 'name']),
            'accepted_filetypes' => AcceptedFiletype::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, FormService $formService): RedirectResponse
    {
        $this->validate($request, [
            'title' => 'required',
            'field' => 'required|array|min:1',
            'field.*.title' => 'required|string',
            'field.*.type' => 'required|integer',
            'field.*.sort_id' => 'nullable|integer|min:0',
            'field.*.required' => 'required|in:true,false,1,0',
        ]);

        DB::beginTransaction();

        $form = Form::fromRequest($request);

        FormField::fromRequest($request, $form);

        // Έλεγχος αν οι κατηγορίες υπάρχουν και δημιουργία πίνακα
        // `?? ''` όπως και στα schools: το ConvertEmptyStringsToNull μετατρέπει
        // το κενό πεδίο σε null και το explode() έριχνε 500 χωρίς επιλεγμένη
        // κατηγορία.
        $categories = SchoolCategory::whereIn(
            'id',
            explode(',', $request->input('categories', '') ?? '')
        )->get();

        foreach ($categories as $category) {
            $form->school_categories()->attach($category);
        }

        // Έλεγχος αν τα σχολεία υπάρχουν και δημιουργία πίνακα
        $schools = School::whereIn(
            'id',
            explode(',', $request->input('schools', '') ?? '')
        )->get();

        foreach ($schools as $school) {
            $form->schools()->attach($school);
        }

        $formService->fixFormFieldOptionsAfterStore($form);

        DB::commit();

        return to_route('admin.form.index')->with('status', 'Η φόρμα δημιουργήθηκε');
    }

    /**
     * Display the specified resource.
     */
    public function show(Form $form): InertiaResponse
    {
        return Inertia::render('Admin/Form/Show', [
            'form' => [
                'id' => $form->id,
                'title' => $form->title,
                'notes' => (string) $form->notes,
                // Ίδιο με το {!! $notes_html !!} του Blade
                'notes_html' => $this->notesHtml($form),
                'created_at' => $form->created_at->toDateTimeString(),
                'form_fields' => $form->form_fields,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Form $form): InertiaResponse
    {
        $school_selected_values = [];
        foreach ($form->schools as $school) {
            $school_selected_values[] = $school->id;
        }

        $category_selected_values = [];
        foreach ($form->school_categories as $category) {
            $category_selected_values[] = $category->id;
        }

        return Inertia::render('Admin/Form/Edit', [
            'form' => [
                'id' => $form->id,
                'title' => $form->title,
                'notes' => (string) $form->notes,
                'multiple' => (bool) $form->multiple,
                'active' => (bool) $form->active,
                'for_teachers' => $form->for_teachers,
                'for_all_teachers' => (bool) $form->for_all_teachers,
                'form_fields' => $form->form_fields,
            ],
            'schools' => School::get(['id', 'name', 'active']),
            'categories' => SchoolCategory::all('id', 'name'),
            'school_selected_values' => implode(',', $school_selected_values),
            'category_selected_values' => implode(',', $category_selected_values),
            'selection_lists' => SelectionList::where('active', true)->get(['id', 'name']),
            'accepted_filetypes' => AcceptedFiletype::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Form $form, FormService $formService): RedirectResponse
    {
        $this->validate($request, [
            'title' => 'required',
            'field' => 'required|array|min:1',
            'field.*.title' => 'required|string',
            'field.*.type' => 'required|integer',
            'field.*.sort_id' => 'nullable|integer|min:0',
            'field.*.required' => 'required|in:true,false,1,0',
        ]);

        DB::beginTransaction();

        $form->updateFromRequest($request);

        // Check if we should delete fields
        $formField = $request->input('field');
        $oldFields = $form->form_fields;
        foreach ($oldFields as $oldField) {
            if (! array_key_exists($oldField->id, $formField)) {
                $oldField->delete();
            }
        }

        // Update or add fields
        FormField::updateFromRequest($request, $form);

        // Έλεγχος αν οι κατηγορίες υπάρχουν και δημιουργία πίνακα
        // `?? ''` όπως και στα schools (βλ. store()): το κενό πεδίο γίνεται null.
        $categories = SchoolCategory::whereIn(
            'id',
            explode(',', $request->input('categories', '') ?? '')
        )->get();

        $form->school_categories()->sync($categories);

        // Έλεγχος αν τα σχολεία υπάρχουν και δημιουργία πίνακα
        $schools = School::whereIn(
            'id',
            explode(',', $request->input('schools', '') ?? '')
        )->get();

        $form->schools()->sync($schools);

        $formService->fixFormFieldOptionsAfterUpdate($form);

        DB::commit();

        return to_route('admin.form.index')->with('status', 'Η φόρμα ενημερώθηκε');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Form $form): RedirectResponse
    {
        $form->form_fields()->delete();
        $form->delete();

        return to_route('admin.form.index')->with('status', 'Η φόρμα διαγράφηκε');
    }
}
