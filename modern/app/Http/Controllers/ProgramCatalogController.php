<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Programs\ProgramCatalog;
use Illuminate\Http\JsonResponse;

final class ProgramCatalogController
{
    public function __invoke(ProgramCatalog $catalog): JsonResponse
    {
        return response()->json(['data' => $catalog->activePrices()]);
    }
}
