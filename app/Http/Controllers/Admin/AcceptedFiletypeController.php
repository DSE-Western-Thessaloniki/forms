<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcceptedFiletypeRequest;
use App\Http\Requests\UpdateAcceptedFiletypeRequest;
use App\Models\AcceptedFiletype;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class AcceptedFiletypeController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->authorizeResource(AcceptedFiletype::class, 'accepted_filetype');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Admin/AcceptedFiletype/Index', [
            'accepted_filetypes' => AcceptedFiletype::all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Admin/AcceptedFiletype/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAcceptedFiletypeRequest $request): RedirectResponse
    {
        // Αφαίρεσε το * από την επέκταση αν έχει κατά λάθος δοθεί
        $extension = $request->validated('extension');
        $extension = str_replace('*.', '.', $extension);

        AcceptedFiletype::create(
            array_merge(
                $request->validated(),
                [
                    'extension' => $extension,
                ]
            )
        );

        return to_route('admin.accepted_filetype.index')
            ->with('success', 'Ο τύπος αρχείων δημιουργήθηκε επιτυχώς');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AcceptedFiletype $acceptedFiletype): InertiaResponse
    {
        return Inertia::render('Admin/AcceptedFiletype/Edit', [
            'accepted_filetype' => $acceptedFiletype,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAcceptedFiletypeRequest $request, AcceptedFiletype $acceptedFiletype): RedirectResponse
    {
        // Αφαίρεσε το * από την επέκταση αν έχει κατά λάθος δοθεί
        $extension = $request->validated('extension');
        $extension = str_replace('*.', '.', $extension);

        $acceptedFiletype->update(
            array_merge(
                $request->validated(),
                [
                    'extension' => $extension,
                ]
            )
        );

        return to_route('admin.accepted_filetype.index')
            ->with('success', 'Ο τύπος αρχείων ενημερώθηκε επιτυχώς');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AcceptedFiletype $acceptedFiletype): RedirectResponse
    {
        $acceptedFiletype->delete();

        return to_route('admin.accepted_filetype.index')
            ->with('success', 'Επιτυχής διαγραφή τύπου αρχείων');
    }
}
