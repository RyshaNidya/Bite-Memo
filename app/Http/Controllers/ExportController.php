<?php

namespace App\Http\Controllers;

use App\Services\ExportService;

class ExportController extends Controller
{
    public function __invoke(string $type, ExportService $service)
    {
        abort_unless(in_array($type, ExportService::TYPES, true), 404);

        return $service->download($type);
    }
}