<?php

namespace App\Http\Controllers;

use App\Http\Helpers\LogHelper;
use App\Models\Company;
use App\Models\ProductCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductCompanyController extends Controller
{
    /**
     * Lista todos os produtos cadastrados para uma empresa.
     */
    public function products(Request $request, int $companyId): JsonResponse
    {
        try {
            $page = max(1, (int) $request->query('page', 1));
            $perPage = 12;

            $company = Company::query()
                ->with('companyLogo')
                ->select('id', 'fantasy_name', 'company_name', 'website', 'linkedin')
                ->find($companyId);

            $companyName = 'Company';

            if ($company) {
                $companyName = $company->company_name
                    ?? $company->fantasy_name
                    ?? 'Company';
            }

            $companyLogoUrl = $company?->companyLogo?->url;

            $products = ProductCompany::query()
                ->from('dbo.product_companies as pc')
                ->join('dbo.products as p', 'p.id', '=', 'pc.product_id')
                ->select('pc.*')
                ->selectRaw('p.product as product_name, p.hscode as product_hscode')
                ->where('pc.company_id', $companyId)
                ->where('pc.is_active', true)
                ->whereNull('p.deleted_at')
                ->orderByRaw('LOWER(COALESCE(pc.business_name, p.product)) asc')
                ->orderByDesc('pc.id')
                ->paginate($perPage, ['pc.*'], 'page', $page);

            return response()->json([
                'company_id' => $companyId,
                'company' => [
                    'id' => $companyId,
                    'company_name' => $companyName,
                    'logo_url' => $companyLogoUrl,
                    'website' => $company?->website,
                    'linkedin' => $company?->linkedin,
                ],
                'total' => $products->total(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'has_more' => $products->hasMorePages(),
                'data' => collect($products->items())->map(function (ProductCompany $item) {
                    return [
                        'id' => (int) $item->id,
                        'company_id' => (int) $item->company_id,
                        'product_id' => (int) $item->product_id,
                        'business_name' => $item->business_name,
                        'product_type' => $item->product_type,
                        'is_active' => (bool) $item->is_active,
                        'description' => $item->description,
                        'product' => [
                            'id' => (int) $item->product_id,
                            'name' => $item->product_name,
                            'hscode' => $item->product_hscode,
                        ],
                        'created_at' => $item->created_at,
                        'updated_at' => $item->updated_at,
                    ];
                })->values(),
            ]);
        } catch (\Throwable $e) {
            Log::error(
                'CompanyProducts - error listing products',
                LogHelper::safe([
                    'company_id' => $companyId,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ], $request)
            );

            return response()->json([
                'message' => 'Erro interno ao listar produtos da empresa.',
            ], 500);
        }
    }
}
