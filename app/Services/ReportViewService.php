<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AcceptedFiletype;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormFieldData;
use Illuminate\Database\Eloquent\Collection;

/**
 * Τα props των σελίδων αναφοράς (report/show και report/edit), ώστε οι δύο
 * ελεγκτές (ReportsController και ReportRecordController) να παρουσιάζουν
 * ακριβώς ό,τι παρουσίαζαν τα ίδια Blade templates πριν τη μετατροπή.
 */
final class ReportViewService
{
    public function __construct(private readonly NotesHtmlService $notesHtml) {}

    /**
     * Ίδια props με το resources/views/report/show.blade.php (διαγράφηκε).
     *
     * @param  int|null  $record  αριθμός εγγραφής από τη διαδρομή (null για την πρώτη)
     * @return array<string, mixed>
     */
    public function showProps(Form $form, ?int $record): array
    {
        $school = session()->get('school');
        $teacher = session()->get('teacher');
        $other_teacher = session()->get('other_teacher');

        // Ίδιο με το @php block του Blade: μόνο οι πολλαπλές φόρμες αριθμούν εγγραφές
        $record = $form->multiple ? ($record ?? 0) : 0;

        // Ίδιο με τον υπολογισμό μέσα στο card body του Blade
        $total_records = $this->maxRecord($form) ?? 0;

        return [
            'form' => $this->formProps($form),
            'record' => $record,
            'total_records' => $total_records,
            // Ίδιο με το card header του Blade
            'acting_as' => "{$school?->name} {$teacher?->surname} {$teacher?->name} {$other_teacher?->name}",
            // Η κοινή navbar της σελίδας — ίδιος κώδικας με το @php block
            // του παλιού inc/navbar.blade.php (το report/show είχε layouts.app).
            'cas' => CasIdentityService::get(),
        ];
    }

    /**
     * Ίδια props με το resources/views/report/edit.blade.php (διαγράφηκε).
     *
     * @param  int|null  $record  αριθμός εγγραφής από τη διαδρομή (null για την πρώτη)
     * @return array<string, mixed>
     */
    public function editProps(Form $form, ?int $record): array
    {
        $school = session()->get('school');
        $teacher = session()->get('teacher');
        $other_teacher = session()->get('other_teacher');

        // Ίδιο με το @php block του Blade
        $record = $form->multiple ? ($record ?? 0) : 0;
        $total_records = ($this->maxRecord($form) ?? 0) + 1;

        // Τα αποθηκευμένα δεδομένα της επιλεγμένης εγγραφής (ίδιο με το $data_dict)
        $data_dict = [];
        foreach ($this->recordData($form, $record) as $item) {
            $data_dict[$item->form_field_id] = $item->data;
        }

        // Κανόνισε τα δεδομένα για τα πεδία που δέχονται αρχείο (ίδιο με το Blade)
        foreach ($form->form_fields as $field) {
            if ($field->type === FormField::TYPE_FILE) {
                $filetype_value = $field->options->filetype->value;

                // Ίδιο με τη χαλαρή σύγκριση του Blade με το -1: τόσο ο αριθμός
                // -1 όσο και το κείμενο "-1" σημαίνουν προσαρμοσμένο τύπο αρχείου.
                $is_custom = in_array($filetype_value, [-1, '-1'], true);

                $field->accepted = $is_custom
                    ? $field->options->filetype->custom_value
                    : AcceptedFiletype::find($filetype_value)?->extension;
            }
        }

        // Ενέργεια αποθήκευσης (ίδιο με το Blade)
        $action = $form->multiple
            ? route('report.edit.record.update', [$form->id, $record, 'exit'])
            : route('report.update', $form->id);

        return [
            'form' => $this->formProps($form),
            'record' => $record,
            'total_records' => $total_records,
            'action' => $action,
            'form_data' => $data_dict,
            // Ίδιο με το acting_as του Blade (η σειρά διαφέρει από το show)
            'acting_as' => "{$teacher?->surname} {$teacher?->name} {$other_teacher?->name} {$school?->name}",
            // Η κοινή navbar της σελίδας — ίδιος κώδικας με το @php block
            // του παλιού inc/navbar.blade.php (το report/edit είχε layouts.app).
            'cas' => CasIdentityService::get(),
        ];
    }

    /**
     * Το μοντέλο της φόρμας με το markdown των σημειώσεων, όπως το
     * περνούσε το Blade με {{ $form }} και {!! $notes_html !!}.
     *
     * @return array<string, mixed>
     */
    private function formProps(Form $form): array
    {
        return array_merge($form->toArray(), [
            'notes_html' => $this->notesHtml->forForm($form),
        ]);
    }

    /**
     * Μεγαλύτερος αριθμός εγγραφής του συνδεδεμένου (ίδιο με το max('record')
     * των Blade templates) ή null αν δεν υπάρχουν εγγραφές.
     */
    private function maxRecord(Form $form): mixed
    {
        $school = session()->get('school');
        $teacher = session()->get('teacher');
        $other_teacher = session()->get('other_teacher');

        if ($school !== null) {
            return $form->data()->where('school_id', $school->id)->max('record');
        }

        if ($teacher !== null) {
            return $form->data()->where('teacher_id', $teacher->id)->max('record');
        }

        return $form->data()->where('other_teacher_id', $other_teacher->id)->max('record');
    }

    /**
     * Τα δεδομένα της εγγραφής για τον συνδεδεμένο (ίδιο με το $data_dict).
     *
     * @return Collection<int, FormFieldData>
     */
    private function recordData(Form $form, int $record): Collection
    {
        $school = session()->get('school');
        $teacher = session()->get('teacher');
        $other_teacher = session()->get('other_teacher');

        if ($school !== null) {
            return $form->data()->where('school_id', $school->id)->where('record', $record)->get();
        }

        if ($teacher !== null) {
            return $form->data()->where('teacher_id', $teacher->id)->where('record', $record)->get();
        }

        return $form->data()->where('other_teacher_id', $other_teacher->id)->where('record', $record)->get();
    }
}
