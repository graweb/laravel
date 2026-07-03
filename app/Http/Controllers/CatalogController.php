<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use App\Models\CompanyCatalog;
use App\Models\ProductCompany;
use App\Http\Helpers\LogHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CatalogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
      try {
          $catalogs = Catalog::paginate(16);
          return response()->json($catalogs);
      } catch (\Exception $e) {
          Log::error('Erro ao buscar catálogos: ' . $e->getMessage());

          return response()->json([
              'success' => false,
              'message' => 'Erro ao buscar catálogos.',
          ], 500);
      }
    }

    /**
     * Retorna o catálogo e as empresas vinculadas a ele.
     */
    public function showCompanies(Request $request, int $catalogId): JsonResponse
    {
        try {
            $catalog = Catalog::query()
                ->select('id', 'title', 'start_date', 'end_date', 'url', 'description')
                ->find($catalogId);

            if (!$catalog) {
                return response()->json([
                    'message' => 'Catalog not found.',
                ], 404);
            }

            $perPage = max(1, min((int) $request->query('per_page', 12), 50));
            $page = max(1, (int) $request->query('page', 1));
            $queryText = trim((string) $request->query('q', ''));
            $sort = strtolower(trim((string) $request->query('sort', 'az')));
            $tab = strtolower(trim((string) $request->query('tab', 'companies')));
            $womenManagementQuery = $request->query('is_managed_by_woman');
            $womenManagement = null;

            if ($womenManagementQuery !== null) {
                $parsedWomenManagement = filter_var($womenManagementQuery, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                if ($parsedWomenManagement !== null) {
                    $womenManagement = $parsedWomenManagement;
                }
            }

            $catalogCompaniesQuery = CompanyCatalog::query()
                ->with([
                    'company:id,fantasy_name,company_name,description,website,alias,is_managed_by_woman',
                    'company.companyFiles' => function ($builder): void {
                        $builder
                            ->select('id', 'company_id', 'url', 'file_type')
                            ->where('file_type', 'logo')
                            ->orderByDesc('id');
                    },
                ])
                ->where('catalog_id', $catalogId)
                ->whereNull('dbo.company_catalogs.deleted_at')
                ->whereHas('company', function (Builder $builder) use ($queryText): void {
                    if ($queryText === '') {
                        return;
                    }

                    $like = '%' . addcslashes($queryText, '%_') . '%';

                    $builder->where(function ($companyBuilder) use ($like) {
                        $companyBuilder
                            ->where('fantasy_name', 'like', $like)
                            ->orWhere('company_name', 'like', $like)
                            ->orWhere('description', 'like', $like)
                            ->orWhere('alias', 'like', $like);
                    });
                })
                ->join('dbo.companies as c', 'c.id', '=', 'dbo.company_catalogs.company_id')
                ->select('dbo.company_catalogs.*')
                ->orderByRaw(
                    $sort === 'za'
                        ? 'LOWER(COALESCE(c.fantasy_name, c.company_name, c.alias)) DESC'
                        : 'LOWER(COALESCE(c.fantasy_name, c.company_name, c.alias)) ASC'
                );

            if ($womenManagement !== null) {
                $catalogCompaniesQuery->whereHas('company', function (Builder $builder) use ($womenManagement): void {
                    $builder->where('is_managed_by_woman', $womenManagement);
                });
            }

            $companies = $catalogCompaniesQuery->paginate($perPage, ['*'], 'page', $page);

            $hits = [];

            /** @var CompanyCatalog $item */
            foreach ($companies->items() as $item) {
                $company = $item->company;
                $logoUrl = $company?->companyFiles?->first()?->url;
                $fantasyName = $company?->fantasy_name
                    ?: $company?->company_name
                    ?: $company?->alias
                    ?: 'Company';
                $companyId = $company !== null ? $company->id : $item->company_id;
                $isManagedByWoman = $company !== null ? (bool) $company->is_managed_by_woman : false;

                $hits[] = [
                    'id' => $companyId,
                    'fantasy_name' => $fantasyName,
                    'description' => $company?->description ?: $company?->company_name ?: $fantasyName,
                    'country' => 'Brazil',
                    'city' => '',
                    'state' => '',
                    'is_managed_by_woman' => $isManagedByWoman,
                    'website' => $company?->website,
                    'logo_url' => $logoUrl,
                    'products_count' => 0,
                ];
            }

            if ($tab === 'products') {
                $companyIds = collect($companies->items())
                    ->pluck('company_id')
                    ->filter()
                    ->map(fn ($value) => (int) $value)
                    ->values()
                    ->all();

                if ($companyIds === []) {
                    return response()->json([
                        'catalog' => [
                            'id' => $catalog->id,
                            'title' => $catalog->title,
                            'start_date' => $catalog->start_date,
                            'end_date' => $catalog->end_date,
                            'url' => $catalog->url,
                            'description' => $catalog->description,
                        ],
                        'current_page' => 1,
                        'data' => [],
                        'has_more' => false,
                        'last_page' => 1,
                        'per_page' => $perPage,
                        'total' => 0,
                    ]);
                }

                $productsQuery = ProductCompany::query()
                    ->from('dbo.product_companies as pc')
                    ->join('dbo.products as p', 'p.id', '=', 'pc.product_id')
                    ->join('dbo.companies as c', 'c.id', '=', 'pc.company_id')
                    ->whereIn('pc.company_id', $companyIds)
                    ->where('pc.is_active', true)
                    ->whereNull('p.deleted_at')
                    ->whereNull('c.deleted_at')
                    ->select([
                        'pc.id',
                        'pc.company_id',
                        'pc.product_id',
                        'pc.business_name',
                        'pc.product_type',
                        'pc.description',
                        'pc.is_active',
                        'p.product as product_name',
                        'p.hscode as product_hscode',
                        'c.fantasy_name',
                        'c.company_name',
                        'c.alias',
                        'c.website',
                    ])
                    ->selectRaw('CASE WHEN pc.business_name IS NULL THEN 1 ELSE 0 END as business_name_rank')
                    ->orderByRaw('RAND()');

                $productsPaginator = $productsQuery->paginate($perPage, ['*'], 'page', $page);

                $productHits = collect($productsPaginator->items())
                    ->map(function (ProductCompany $item): array {
                        $companyName = $item->fantasy_name
                            ?: $item->company_name
                            ?: $item->alias
                            ?: 'Company';
                        $productName = $item->business_name
                            ?: $item->product_name
                            ?: 'Product';

                        return [
                            'id' => $item->id,
                            'company_id' => $item->company_id,
                            'hscode' => $item->product_hscode ?? '',
                            'name' => $productName,
                            'description' => $item->description ?: $item->product_name ?: $productName,
                            'company' => [
                                'fantasy_name' => $companyName,
                                'company_name' => $item->company_name,
                                'alias' => $item->alias,
                                'is_managed_by_woman' => (bool) ($item->is_managed_by_woman ?? false),
                                'website' => $item->website,
                                'url' => $item->alias ? sprintf('/company/%s', $item->alias) : null,
                            ],
                        ];
                    })
                    ->values();

                return response()->json([
                    'catalog' => [
                        'id' => $catalog->id,
                        'title' => $catalog->title,
                        'start_date' => $catalog->start_date,
                        'end_date' => $catalog->end_date,
                        'url' => $catalog->url,
                        'description' => $catalog->description,
                    ],
                    'current_page' => $productsPaginator->currentPage(),
                    'data' => $productHits,
                    'has_more' => $productsPaginator->hasMorePages(),
                    'last_page' => $productsPaginator->lastPage(),
                    'per_page' => $productsPaginator->perPage(),
                    'total' => $productsPaginator->total(),
                ]);
            }

            return response()->json([
                'catalog' => [
                    'id' => $catalog->id,
                    'title' => $catalog->title,
                    'start_date' => $catalog->start_date,
                    'end_date' => $catalog->end_date,
                    'url' => $catalog->url,
                    'description' => $catalog->description,
                ],
                'current_page' => $companies->currentPage(),
                'data' => $hits,
                'has_more' => $companies->hasMorePages(),
                'last_page' => $companies->lastPage(),
                'per_page' => $companies->perPage(),
                'total' => $companies->total(),
            ]);
        } catch (\Throwable $e) {
            Log::error(
                'CatalogCompanies - erro na listagem',
                LogHelper::safe([
                    'catalog_id' => $catalogId,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ], $request)
            );

            return response()->json([
                'message' => 'Erro interno ao listar empresas do catálogo.',
            ], 500);
        }
    }
}
