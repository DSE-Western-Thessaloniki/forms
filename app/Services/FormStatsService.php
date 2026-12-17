<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Form;
use App\Models\Teacher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Υπολογισμός των στατιστικών απάντησης που εμφανίζονται στη λίστα φορμών.
 *
 * Προέρχεται από το πρώην inline SQL της λίστας φορμών του admin, ώστε η
 * σελίδα να αποκτήσει δεδομένα από τον controller και όχι υπολογισμούς μέσα
 * στο template.
 */
final class FormStatsService
{
    /**
     * Στατιστικά μιας συγκεκριμένης φόρμας.
     */
    public function forForm(Form $form): FormStats
    {
        return $form->for_teachers
            ? $this->forTeachersForm($form)
            : $this->forSchoolsForm($form);
    }

    /**
     * Στατιστικά φόρμας που απευθύνεται σε σχολεία: μοναδικές τιμές απάντησης
     * ανά πεδίο, απάντησαν/πρέπει να απαντήσουν και ποσοστό.
     */
    private function forSchoolsForm(Form $form): FormStats
    {
        $counts = DB::table('forms')
            ->select(
                DB::raw(
                    'count(form_field_data.school_id) as answers',
                ),
            )
            ->leftJoin(
                'form_fields',
                'form_fields.form_id',
                '=',
                'forms.id',
            )
            ->leftJoin(
                'form_field_data',
                'form_field_data.form_field_id',
                '=',
                'form_fields.id',
            )
            ->leftJoin(
                'schools',
                'schools.id',
                '=',
                'form_field_data.school_id',
            )
            ->where('form_field_data.record', 0)
            ->where('forms.id', $form->id)
            ->where('schools.active', 1)
            ->groupBy('form_fields.id')
            ->get();

        $fieldAnswers = $this->uniqueAnswers($counts);

        // Αν έχουμε παραπάνω από 1 αποτέλεσμα τότε κάποιο σχολείο δεν έχει
        // συμπληρώσει όλα τα πεδία
        $missingFields = count($fieldAnswers) > 1;

        $allSchoolIds = $form->school_categories->flatMap(
            fn ($category) => $category->schools
                ->where('active', 1)
                ->pluck('id'),
        )
            ->merge(
                $form->schools
                    ->where('active', 1)
                    ->pluck('id'),
            )
            ->unique();

        $answeredIds = DB::table('form_field_data')
            ->select('school_id')
            ->leftJoin(
                'form_fields',
                'form_field_data.form_field_id',
                'form_fields.id',
            )
            ->where('form_id', $form->id)
            ->where('record', 0)
            ->get()
            ->map(fn ($row) => $row->school_id)
            ->unique();

        $answered = $allSchoolIds->intersect($answeredIds)->count();
        $shouldHave = $allSchoolIds->count();
        $percent = 0.0;

        if ($shouldHave > 0) {
            $percent = round(($answered / $shouldHave) * 100, 2);
        }

        return new FormStats($answered, $shouldHave, $percent, $missingFields);
    }

    /**
     * Στατιστικά φόρμας που απευθύνεται σε εκπαιδευτικούς: απάντησαν
     * (διδασκάλων + εκτός διεύθυνσης) και ποσοστό.
     */
    private function forTeachersForm(Form $form): FormStats
    {
        $counts = DB::table('forms')
            ->select(
                DB::raw(
                    'count(form_field_data.teacher_id) as answers',
                ),
            )
            ->leftJoin(
                'form_fields',
                'form_fields.form_id',
                '=',
                'forms.id',
            )
            ->leftJoin(
                'form_field_data',
                'form_field_data.form_field_id',
                '=',
                'form_fields.id',
            )
            ->leftJoin(
                'teachers',
                'teachers.id',
                '=',
                'form_field_data.teacher_id',
            )
            ->where('form_field_data.record', 0)
            ->where('forms.id', $form->id)
            ->where('teachers.active', 1)
            ->groupBy('form_fields.id')
            ->get();

        $otherCounts = DB::table('forms')
            ->select(
                DB::raw(
                    'count(form_field_data.other_teacher_id) as answers',
                ),
            )
            ->leftJoin(
                'form_fields',
                'form_fields.form_id',
                '=',
                'forms.id',
            )
            ->leftJoin(
                'form_field_data',
                'form_field_data.form_field_id',
                '=',
                'form_fields.id',
            )
            ->leftJoin(
                'other_teachers',
                'other_teachers.id',
                '=',
                'form_field_data.other_teacher_id',
            )
            ->where('form_field_data.record', 0)
            ->where('forms.id', $form->id)
            ->groupBy('form_fields.id')
            ->get();

        $fieldAnswers = $this->uniqueAnswers($counts);
        $otherFieldAnswers = $this->uniqueAnswers($otherCounts);

        // Αν έχουμε παραπάνω από 1 αποτέλεσμα τότε κάποιος εκπαιδευτικός δεν
        // έχει συμπληρώσει όλα τα πεδία
        $missingFields = count($fieldAnswers) > 1
            || count($otherFieldAnswers) > 1;

        $formsFilled = 0;

        if ($fieldAnswers !== []) {
            $formsFilled += max($fieldAnswers);
        }

        if ($otherFieldAnswers !== []) {
            $formsFilled += max($otherFieldAnswers);
        }

        if ($form->for_all_teachers) {
            return new FormStats($formsFilled, '∞', 0.0, $missingFields);
        }

        $shouldHave = Teacher::where('active', 1)->count('id');
        $percent = 0.0;

        if ($shouldHave > 0) {
            $percent = round(($formsFilled / $shouldHave) * 100, 2);
        }

        return new FormStats($formsFilled, $shouldHave, $percent, $missingFields);
    }

    /**
     * Μοναδικές τιμές απάντησης ανά πεδίο. Πεδία με ίδιο πλήθος απαντήσεων
     * θεωρούνται ίδια, όπως έκανε το παλιό unique() στο template.
     *
     * @param  Collection<int, stdClass>  $counts
     * @return array<int, int>
     */
    private function uniqueAnswers(Collection $counts): array
    {
        return $counts->pluck('answers')
            ->unique()
            ->values()
            ->map(static fn ($answer): int => (int) $answer)
            ->all();
    }
}
