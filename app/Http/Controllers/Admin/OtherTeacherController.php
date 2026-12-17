<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OtherTeacher;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class OtherTeacherController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(OtherTeacher::class, 'other_teacher');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): InertiaResponse
    {
        if ($request->exists('other_teacher_filter')) {
            $filter = $request->input('other_teacher_filter');
        } else {
            $filter = $request->session()->get('other_teacher_filter', '');
        }
        $request->session()->put('other_teacher_filter', $filter);

        if ($filter) {
            $otherTeachers = OtherTeacher::query()
                ->where('employeenumber', 'like', '%'.$filter.'%')
                ->orWhere('name', 'like', '%'.$filter.'%')
                ->orWhere('email', 'like', '%'.$filter.'%')
                ->paginate(15);
        } else {
            $otherTeachers = OtherTeacher::orderBy('name', 'asc')
                ->paginate(15);
        }

        return Inertia::render('Admin/OtherTeacher/Index', [
            'other_teachers' => $otherTeachers,
            'filter' => $filter,
        ]);
    }
}
