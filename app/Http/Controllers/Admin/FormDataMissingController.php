<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Services\FileService;
use App\Services\FormMissingDataService;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class FormDataMissingController extends Controller
{
    public function __construct(private FormMissingDataService $formMissingDataService, private FileService $fileService) {}

    /**
     * Handle the incoming request.
     */
    public function __invoke(Form $form, Request $request, #[RouteParameter('format')] ?string $format): BinaryFileResponse|InertiaResponse
    {
        return match ($format) {
            'csv' => $this->handleCSV($form),
            'xlsx' => $this->handleXLSX($form),
            default => $this->handleDefault($form)
        };
    }

    private function handleCSV(Form $form): BinaryFileResponse
    {
        $form->load('form_fields');

        $data = $this->formMissingDataService->getMissingTable($form);

        $fname = $this->fileService->createCSV($form, $data, suffix: '-missing');

        return response()->download($fname);
    }

    private function handleXLSX(Form $form): BinaryFileResponse
    {
        $form->load('form_fields');

        $data = $this->formMissingDataService->getMissingTable($form);

        $fname = $this->fileService->createXLSX($form, $data, suffix: '-missing');

        return response()->download($fname);
    }

    private function handleDefault(Form $form): InertiaResponse
    {
        $data = $this->formMissingDataService->getMissingTable($form);

        return Inertia::render('Admin/Form/Missing', [
            'form' => [
                'id' => $form->id,
                'title' => $form->title,
                'for_teachers' => (bool) $form->for_teachers,
            ],
            // Ίδιο με το $missing_data του Blade: πρώτη γραμμή = επικεφαλίδες
            'missing_data' => $data,
        ]);
    }
}
