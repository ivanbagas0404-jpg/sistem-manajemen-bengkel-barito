<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\CommandCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __construct(
        private readonly CommandCenterService $service
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $q = (string) $request->query('q', '');

        return response()->json([
            'ok'      => true,
            'results' => $this->service->globalSearch($q),
        ]);
    }
}
