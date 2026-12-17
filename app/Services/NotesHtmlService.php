<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Form;
use Illuminate\Support\Str;

/**
 * Το markdown των σημειώσεων μίας φόρμας όπως το παρουσίαζαν τα Blade
 * templates (report/index|show|edit και admin/form/show): χωρίς εισαγωγή
 * HTML και με τους συνδέσμους σε νέο παράθυρο.
 */
final class NotesHtmlService
{
    public function forForm(Form $form): string
    {
        $markdown = (string) Str::of($form->notes)
            ->markdown(['html_input' => 'strip']);

        return Str::replace('<a ', '<a target="_blank" ', $markdown);
    }
}
