<?php

namespace App\Http\Controllers;

use App\Models\InternationalExperience;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class CompanyInternationalExperienceController extends Controller
{
    /**
     * Lista experiências internacionais de uma empresa.
     */
    public function companyInternationalExperiences(int $companyId): JsonResponse
    {
        try {
            $currentYear = Carbon::now()->year;
            $pastWindowStart = $currentYear - 4;
            $futureWindowEnd = $currentYear + 3;

            $internationalExperiences = InternationalExperience::where('company_id', $companyId)
                ->orderBy('year', 'desc')
                ->get();

            $pastExperiences = $internationalExperiences
                ->filter(function (InternationalExperience $experience) use ($currentYear, $pastWindowStart) {
                    return $experience->year >= $pastWindowStart && $experience->year <= $currentYear;
                })
                ->values();

            $futureExperiences = $internationalExperiences
                ->filter(function (InternationalExperience $experience) use ($currentYear, $futureWindowEnd) {
                    return $experience->year > $currentYear && $experience->year <= $futureWindowEnd;
                })
                ->values();

            return response()->json([
                'success' => true,
                'data' => [
                    'past_experiences' => $pastExperiences,
                    'future_experiences' => $futureExperiences,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error("Erro ao listar experiências internacionais da empresa ID {$companyId}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar experiências internacionais da empresa.'
            ], 500);
        }
    }
}
