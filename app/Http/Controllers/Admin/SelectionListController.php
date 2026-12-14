<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSelectionListRequest;
use App\Http\Requests\UpdateSelectionListRequest;
use App\Models\SelectionList;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class SelectionListController extends Controller
{
    /**
     * Create the controller instance.
     */
    public function __construct()
    {
        $this->authorizeResource(SelectionList::class);
    }

    /**
     * Display a listing of the resource.
     *
     * Οι μετρήσεις και οι έλεγχοι δικαιωμάτων υπολογίζονται εδώ, αντί για τα
     * προηγούμενα μπλοκ @php και τις N+1 ερωτήσεις μέσα στο Blade template.
     */
    public function index(Request $request): InertiaResponse
    {
        $filter = $request->input('filter');
        if ($filter) {
            $lists = SelectionList::orderBy('name')
                ->where('name', 'like', '%'.$filter.'%')
                ->with('created_by')
                ->with('updated_by')
                ->paginate(15);
        } else {
            $lists = SelectionList::orderBy('name')
                ->with('created_by')
                ->with('updated_by')
                ->paginate(15);
        }

        $user = $request->user();

        // Οι στήλες created_by/updated_by υπάρχουν στον πίνακα, οπότε το
        // $list->created_by επιστρέφει το id και όχι τη σχέση — χρησιμοποιούμε
        // την ήδη φορτωμένη (eager) σχέση μέσω του getRelationValue().
        $items = $lists->getCollection()->map(function (SelectionList $list) use ($user): array {
            $createdBy = $list->getRelationValue('created_by');
            $updatedBy = $list->getRelationValue('updated_by');

            return [
                'id' => $list->id,
                'name' => $list->name,
                'active' => $list->active,
                'items_count' => substr_count((string) $list->data, '"id"'),
                'created_by_name' => $createdBy instanceof User ? $createdBy->name : null,
                'updated_by_name' => $updatedBy instanceof User ? $updatedBy->name : null,
                'can_update' => $user !== null && $user->can('update', $list),
                'can_delete' => $user !== null && $user->can('delete', $list),
            ];
        })->values();

        return Inertia::render('Admin/List/Index', [
            // Προσαρμοσμένα δεδομένα αντί για τον paginator, ώστε τα props να
            // έχουν την ίδια μορφή με τις υπόλοιπες σελίδες λίστας.
            'lists' => [
                'current_page' => $lists->currentPage(),
                'data' => $items->all(),
                'from' => $lists->firstItem(),
                'last_page' => $lists->lastPage(),
                'links' => $lists->linkCollection()->toArray(),
                'per_page' => $lists->perPage(),
                'total' => $lists->total(),
            ],
            'filter' => (string) ($filter ?? ''),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Admin/List/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSelectionListRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $validatedData = $request->validated();
        $selectionListData = [];
        $counter = count($validatedData['id']);
        for ($i = 0; $i < $counter; $i++) {
            $selectionListData[] = [
                'id' => $i,
                'value' => $validatedData['value'][$i],
            ];
        }

        $selectionList = new SelectionList;
        $selectionList->name = $validatedData['name'];
        $selectionList->data = json_encode($selectionListData);
        $selectionList->active = true;
        $selectionList->created_by = $user->id;
        $selectionList->save();

        return to_route('admin.list.index')->with('status', 'Η λίστα αποθηκεύτηκε!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SelectionList $selectionList): InertiaResponse
    {
        return Inertia::render('Admin/List/Edit', [
            'selection_list' => [
                'id' => $selectionList->id,
                'name' => $selectionList->name,
                'active' => (bool) $selectionList->active,
                'data' => (string) $selectionList->data,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSelectionListRequest $request, SelectionList $selectionList, #[CurrentUser] User $user): RedirectResponse
    {
        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('selection_lists')->ignore($selectionList->id)],
            'id' => ['array'],
            'id.*' => ['string', 'max:255'],
            'value' => ['array'],
            'value.*' => ['string', 'max:255'],
            'active' => [Rule::in('0', '1', true, false), 'nullable'],
        ]);

        $selectionListData = [];
        $counter = count($validatedData['id']);
        for ($i = 0; $i < $counter; $i++) {
            $selectionListData[] = [
                'id' => $i,
                'value' => $validatedData['value'][$i],
            ];
        }

        $selectionList->update([
            'name' => $validatedData['name'],
            'data' => json_encode($selectionListData),
            'active' => $validatedData['active'] ?? false,
            'updated_by' => $user->id,
        ]);

        return to_route('admin.list.index')->with('status', 'Η λίστα ενημερώθηκε επιτυχώς!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SelectionList $selectionList): RedirectResponse
    {
        $selectionList->delete();

        return to_route('admin.list.index')->with('status', 'Η λίστα διαγράφηκε!');
    }
}
