<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class SchoolCategoriesController extends Controller
{
    /**
     * Create the controller instance.
     */
    public function __construct()
    {
        $this->authorizeResource(SchoolCategory::class, 'schoolcategory');
    }

    /**
     * Display a listing of the resource.
     *
     * Οι μετρήσεις και η ταξινόμηση των σχολείων γίνονται εδώ, αντί για τα
     * προηγούμενα μπλοκ @php μέσα στο Blade template.
     */
    public function index(): InertiaResponse
    {
        $categories = SchoolCategory::with('schools')
            ->get()
            ->map(function (SchoolCategory $category): array {
                $schools = $category->schools->sortBy('name')->values();
                $activeSchools = $schools->where('active', true)->count();

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'active_schools_count' => $activeSchools,
                    'inactive_schools_count' => $schools->count() - $activeSchools,
                    'schools' => $schools->map(fn (School $school): array => [
                        'id' => $school->id,
                        'name' => $school->name,
                        'active' => $school->active,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Admin/SchoolCategory/Index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Admin/SchoolCategory/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'schools' => ['sometimes', 'string', 'nullable', 'max:4096'],
        ]);

        $schoolCategory = new SchoolCategory([
            'name' => $request->input('name'),
        ]);

        $schoolCategory->save();

        $school_codes = $request->input('schools');
        if ($school_codes) {
            $codes = explode(',', $school_codes);
            foreach ($codes as $code) {
                $school = School::where('code', trim($code))->first();
                if ($school) {
                    $schoolCategory->schools()->attach($school);
                }
            }
        }

        return to_route('admin.school.schoolcategory.index')
            ->with('status', 'Η κατηγορία σχολικής μονάδας αποθηκεύτηκε!');
    }

    /**
     * Display the specified resource.
     */
    public function show(SchoolCategory $schoolcategory): InertiaResponse
    {
        return Inertia::render('Admin/SchoolCategory/Show', [
            'schoolcategory' => [
                'id' => $schoolcategory->id,
                'name' => $schoolcategory->name,
                'schools' => $schoolcategory->schools()
                    ->get()
                    ->map(fn (School $school): array => [
                        'id' => $school->id,
                        'name' => $school->name,
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SchoolCategory $schoolcategory): InertiaResponse
    {
        return Inertia::render('Admin/SchoolCategory/Edit', [
            'schoolcategory' => [
                'id' => $schoolcategory->id,
                'name' => $schoolcategory->name,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SchoolCategory $schoolcategory): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $schoolcategory->name = $request->input('name');

        $schoolcategory->save();

        return to_route('admin.school.schoolcategory.index')->with('status', 'Η κατηγορία σχολικής μονάδας ενημερώθηκε!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SchoolCategory $schoolcategory): RedirectResponse
    {
        $schoolcategory->delete();

        return to_route('admin.school.schoolcategory.index')->with('status', 'Η κατηγορία σχολικής μονάδας διαγράφηκε!');
    }
}
