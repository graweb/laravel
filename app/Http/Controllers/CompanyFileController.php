<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompanyFileController extends Controller
{
    /**
     * Lista arquivos cadastrados para uma empresa.
     */
    public function companyFiles(Request $request, int $companyId): JsonResponse
    {
        $fileTypes = $request->query('file_type', 'certification');

        if (is_array($fileTypes)) {
            $fileTypes = array_values(array_filter(array_map(
                fn ($fileType) => trim((string) $fileType),
                $fileTypes
            )));
        } else {
            $fileTypes = array_values(array_filter(array_map(
                fn ($fileType) => trim((string) $fileType),
                explode(',', (string) $fileTypes)
            )));
        }

        if ($fileTypes === []) {
            return response()->json([
                'message' => 'file_type is required.',
            ], 422);
        }

        try {
            $companyExists = Company::query()
                ->where('id', $companyId)
                ->whereNull('deleted_at')
                ->exists();

            if (! $companyExists) {
                return response()->json([
                    'message' => 'Company not found.',
                ], 404);
            }

            $files = CompanyFile::query()
                ->where('company_id', $companyId)
                ->whereIn('file_type', $fileTypes)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->get()
                ->map(function (CompanyFile $file) {
                    return [
                        'id' => (int) $file->id,
                        'company_id' => (int) $file->company_id,
                        'title' => $file->title,
                        'url' => $file->url,
                        'file_type' => $file->file_type,
                    ];
                })
                ->values();

            // Retorno para media (fotos, vídeos e brochuras)
            if (count($fileTypes) > 1) {
                $groupedFiles = $files->groupBy(fn (array $file) => $file['file_type']);

                return response()->json([
                    'company_id' => $companyId,
                    'file_type' => $fileTypes,
                    'total' => $files->count(),
                    'photos' => $groupedFiles->get('photo', collect())->values(),
                    'videos' => $groupedFiles->get('video', collect())->values(),
                    'brochures' => $groupedFiles->get('brochure', collect())->values(),
                ]);
            }

            // Retorno para certificações
            return response()->json([
                'company_id' => $companyId,
                'file_type' => $fileTypes[0],
                'total' => $files->count(),
                'data' => $files,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Company files - error listing files', [
                'company_id' => $companyId,
                'file_type' => $fileTypes,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return response()->json([
                'message' => 'Erro interno ao listar arquivos da empresa.',
            ], 500);
        }
    }
}
