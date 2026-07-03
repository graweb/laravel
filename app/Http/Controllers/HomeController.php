<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Helpers\LogHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    /**
     * Faz a busca de produtos na home
     */
    public function products(Request $request): JsonResponse
    {
        try {
            $query = trim((string) $request->query('q', ''));

            if ($query === '') {
                return response()->json(
                    [
                        'query' => '',
                        'hits' => [],
                        'meta' => [
                            'total' => 0,
                            'page' => 1,
                            'per_page' => 0,
                            'has_more' => false,
                        ],
                    ]
                );
            }

            $perPage = max(1, min((int) $request->query('per_page', 12), 50));
            $page = max(1, (int) $request->query('page', 1));
            $like = '%' . addcslashes($query, '%_') . '%';
            $domain = $this->resolveDomain();

            $paginator = DB::connection()
                ->table('product_companies as pc')
                ->join('products as p', 'p.id', '=', 'pc.product_id')
                ->join('companies as c', 'c.id', '=', 'pc.company_id')
                ->select('pc.*')
                ->selectRaw('p.product as product_name, p.hscode as product_hscode')
                ->selectRaw('p.hscode as shcode')
                ->selectRaw('c.fantasy_name as company_fantasy_name, c.company_name as company_company_name, c.alias as company_alias, c.website as company_website, c.is_managed_by_woman as company_is_managed_by_woman')
                ->selectRaw(
                    "CASE
                        WHEN p.product LIKE ? THEN 1
                        WHEN pc.business_name LIKE ? THEN 2
                        WHEN c.fantasy_name LIKE ? THEN 3
                        WHEN p.hscode LIKE ? THEN 4
                        ELSE 5
                    END AS relevance_score",
                    [
                        $query . '%',
                        $query . '%',
                        $query . '%',
                        $query . '%',
                    ]
                )
                ->whereNull('p.deleted_at')
                ->whereNull('c.deleted_at')
                ->where(function ($builder) use ($like) {
                    $builder->where('pc.business_name', 'like', $like)
                        ->orWhere('pc.description', 'like', $like)
                        ->orWhere('p.product', 'like', $like)
                        ->orWhere('p.hscode', 'like', $like)
                        ->orWhere('c.fantasy_name', 'like', $like)
                        ->orWhere('c.company_name', 'like', $like)
                        ->orWhere('c.alias', 'like', $like);
                })
                ->orderBy('relevance_score')
                ->orderByRaw('LOWER(p.product)')
                ->orderByRaw('LOWER(c.fantasy_name)')
                ->paginate($perPage, ['pc.*'], 'page', $page);

            $hits = $paginator->getCollection()
                ->map(fn($item) => $this->mapProductCompanyHit($item, $domain))
                ->values();

            return response()->json(
                [
                    'query' => $query,
                    'hits' => $hits,
                    'meta' => [
                        'total' => $paginator->total(),
                        'page' => $paginator->currentPage(),
                        'current_page' => $paginator->currentPage(),
                        'per_page' => $paginator->perPage(),
                        'last_page' => $paginator->lastPage(),
                        'has_more' => $paginator->hasMorePages(),
                    ],
                ]
            );
        } catch (\Throwable $e) {
            Log::error(
                'ProductSearch - erro na busca',
                LogHelper::safe(
                    [
                        'query' => $request->query('q'),
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ],
                    $request
                )
            );

            return response()->json(
                ['message' => 'Erro interno ao buscar produtos.'],
                500
            );
        }
    }

    /**
     * Lista os últimos produtos associados na home
     */
    public function showLastProducts(Request $request): JsonResponse
    {
        try {
            $limit = 8;
            $domain = $this->resolveDomain();
            $filter = strtolower((string) $request->query('filter', 'most-recent'));

            $query = DB::connection()
                ->table('product_companies as pc')
                ->join('companies as c', 'c.id', '=', 'pc.company_id')
                ->join('products as p', 'p.id', '=', 'pc.product_id')
                ->select('pc.*')
                ->selectRaw('p.product as product_name, p.hscode as product_hscode, c.fantasy_name, c.company_name, c.alias, c.is_managed_by_woman, c.website')
                ->where('pc.is_active', true)
                ->whereNull('p.deleted_at')
                ->whereNull('c.deleted_at');

            if ($filter === 'managed-by-woman') {
                $query->where('c.is_managed_by_woman', true);
            }

            if ($filter === 'a-z') {
                $query->orderByRaw('LOWER(COALESCE(pc.business_name, p.product)) asc');
            } else {
                $query->orderByDesc('pc.created_at')
                    ->orderByDesc('pc.id');
            }

            $products = $query->limit($limit)->get();

            $hits = $products
                ->map(fn($item) => $this->mapProductCompanyHit($item, $domain))
                ->values();

            return response()->json(
                [
                    'hits' => $hits,
                    'meta' => [
                        'total' => $hits->count(),
                        'limit' => $limit,
                        'filter' => $filter,
                    ],
                ]
            );
        } catch (\Throwable $e) {
            Log::error(
                'LastProductsList - erro na listagem',
                LogHelper::safe(
                    [
                        'query' => $request->query('q'),
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ],
                    $request
                )
            );

            return response()->json(
                ['message' => 'Erro interno ao listar produtos.'],
                500
            );
        }
    }

    /**
     * Lista os últimos catálogos na home
     */
    public function catalogs(): JsonResponse
    {
        try {
            $limit = 3;
            $connection = DB::connection();

            $countRow = $connection->selectOne(
                <<<SQL
                SELECT COUNT(*) AS total
                FROM company_catalogs cc
                INNER JOIN catalogs c ON c.id = cc.catalog_id
                INNER JOIN companies comp ON comp.id = cc.company_id
                WHERE cc.deleted_at IS NULL
                  AND c.deleted_at IS NULL
                  AND comp.deleted_at IS NULL
                SQL
            );

            $rows = $connection->select(
                <<<SQL
                SELECT
                    cc.id,
                    c.title,
                    c.start_date,
                    c.end_date,
                    c.url,
                    c.description,
                    COALESCE(comp.company_name, comp.fantasy_name) AS company_name
                FROM company_catalogs cc
                INNER JOIN catalogs c ON c.id = cc.catalog_id
                INNER JOIN companies comp ON comp.id = cc.company_id
                WHERE cc.deleted_at IS NULL
                  AND c.deleted_at IS NULL
                  AND comp.deleted_at IS NULL
                ORDER BY c.start_date DESC, cc.id DESC
                LIMIT {$limit}
                SQL
            );

            $total = (int) ($countRow->total ?? 0);
            $lastPage = max(1, (int) ceil($total / $limit));

            return response()->json([
                'current_page' => 1,
                'data' => collect($rows)->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'title' => $item->title,
                        'start_date' => $item->start_date,
                        'end_date' => $item->end_date,
                        'url' => $item->url,
                        'description' => $item->description,
                        'company' => [
                            'company_name' => $item->company_name,
                        ],
                    ];
                })->values(),
                'last_page' => $lastPage,
                'per_page' => $limit,
                'total' => $total,
            ]);
        } catch (\Throwable $e) {
            Log::error(
                'CatalogSearch - erro na listagem',
                LogHelper::safe(
                    [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ],
                    request()
                )
            );

            return response()->json(
                ['message' => 'Erro interno ao listar catálogos.'],
                500
            );
        }
    }

    /**
     * Lista as empresas ao fazer a busca na home
     */
    public function companies(Request $request): JsonResponse
    {
        try {
            $query = trim((string) $request->query('q', ''));

            if ($query === '') {
                return response()->json(
                    [
                        'query' => '',
                        'hits' => [],
                        'meta' => [
                            'total' => 0,
                            'page' => 1,
                            'current_page' => 1,
                            'per_page' => 0,
                            'last_page' => 1,
                            'has_more' => false,
                        ],
                    ]
                );
            }

            $perPage = max(1, min((int) $request->query('per_page', 12), 50));
            $page = max(1, (int) $request->query('page', 1));
            $like = '%' . addcslashes($query, '%_') . '%';
            $domain = $this->resolveDomain();

            $matchedCompanyIds = DB::connection()
                ->table('product_companies as pc')
                ->join('products as p', 'p.id', '=', 'pc.product_id')
                ->join('companies as c', 'c.id', '=', 'pc.company_id')
                ->whereNull('p.deleted_at')
                ->whereNull('c.deleted_at')
                ->where(function ($builder) use ($like) {
                    $builder->where('pc.business_name', 'like', $like)
                        ->orWhere('pc.description', 'like', $like)
                        ->orWhere('p.product', 'like', $like)
                        ->orWhere('p.hscode', 'like', $like)
                        ->orWhere('c.fantasy_name', 'like', $like)
                        ->orWhere('c.company_name', 'like', $like)
                        ->orWhere('c.alias', 'like', $like);
                })
                ->select('pc.company_id')
                ->distinct();

            $paginator = DB::connection()
                ->table('companies as c')
                ->leftJoinSub(
                    DB::connection()
                        ->table('product_companies as pc_count')
                        ->select('pc_count.company_id', DB::raw('COUNT(*) as product_companies_count'))
                        ->groupBy('pc_count.company_id'),
                    'pc_count',
                    fn($join) => $join->on('c.id', '=', 'pc_count.company_id')
                )
                ->leftJoinSub(
                    DB::connection()
                        ->table('company_files as cf')
                        ->select('cf.company_id', 'cf.url')
                        ->selectRaw(
                            'ROW_NUMBER() OVER (PARTITION BY cf.company_id ORDER BY cf.id DESC) as rn'
                        )
                        ->where('cf.file_type', 'logo')
                        ->whereNull('cf.deleted_at'),
                    'company_logo',
                    fn($join) => $join
                        ->on('c.id', '=', 'company_logo.company_id')
                        ->where('company_logo.rn', '=', 1)
                )
                ->whereIn('c.id', $matchedCompanyIds)
                ->select('c.*')
                ->selectRaw('COALESCE(pc_count.product_companies_count, 0) as product_companies_count')
                ->selectRaw('company_logo.url as logo_url')
                ->orderByRaw('LOWER(COALESCE(c.fantasy_name, c.company_name, c.alias))')
                ->paginate($perPage, ['c.*'], 'page', $page);

            $hits = $paginator->getCollection()
                ->map(function ($item) use ($domain) {
                    $fantasyName = $item->fantasy_name ?: $item->company_name ?: $item->alias ?: 'Company';

                    return [
                        'id' => $item->id,
                        'fantasy_name' => $fantasyName,
                        'description' => $item->description ?: $item->company_name ?: $fantasyName,
                        'country' => 'Brazil',
                        'city' => '',
                        'state' => '',
                        'website' => $item->website,
                        'logo_url' => $item->logo_url,
                        'products_count' => (int) ($item->product_companies_count ?? 0),
                        'company_page' => $item->alias ? "{$domain}/company/{$item->alias}" : null,
                    ];
                })
                ->values();

            return response()->json(
                [
                    'query' => $query,
                    'hits' => $hits,
                    'meta' => [
                        'total' => $paginator->total(),
                        'page' => $paginator->currentPage(),
                        'current_page' => $paginator->currentPage(),
                        'per_page' => $paginator->perPage(),
                        'last_page' => $paginator->lastPage(),
                        'has_more' => $paginator->hasMorePages(),
                    ],
                ]
            );
        } catch (\Throwable $e) {
            Log::error(
                'CompanySearch - erro na busca',
                LogHelper::safe(
                    [
                        'query' => $request->query('q'),
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ],
                    $request
                )
            );

            return response()->json(
                ['message' => 'Erro interno ao buscar empresas.'],
                500
            );
        }
    }

    private function resolveDomain(): string
    {
        $env = strtolower((string) config('app.env'));
        $nonProdEnvs = ['local', 'dev', 'hom', 'stage'];

        if (in_array($env, $nonProdEnvs, true)) {
            return rtrim((string) config('dominio.url_dominio_non_prod'), '/');
        }

        return rtrim((string) config('dominio.url_dominio'), '/');
    }

    private function mapProductCompanyHit(object $item, string $domain): array
    {
        $productName = $item->product_name ?? $item->product ?? null;
        $shcode = $item->shcode ?? $item->product_hscode ?? $item->hscode ?? null;
        $companyAlias = $item->company_alias ?? $item->alias ?? null;
        $companyFantasyName = $item->company_fantasy_name ?? $item->fantasy_name ?? null;
        $companyName = $item->company_company_name ?? $item->company_name ?? null;
        $companyWebsite = $item->company_website ?? $item->website ?? null;
        $isManagedByWoman = $item->company_is_managed_by_woman ?? $item->is_managed_by_woman ?? false;

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'company_id' => $item->company_id,
            'name' => $item->business_name ?: $productName,
            'product' => $productName,
            'hscode' => $shcode,
            'product_type' => $item->product_type ?? null,
            'description' => $item->description ?? null,
            'company' => [
                'id' => $item->company_id,
                'fantasy_name' => $companyFantasyName,
                'company_name' => $companyName,
                'alias' => $companyAlias,
                'is_managed_by_woman' => (bool) $isManagedByWoman,
                'website' => $companyWebsite,
                'url' => $companyAlias ? "{$domain}/company/{$companyAlias}" : null,
            ],
            'created_at' => isset($item->created_at) ? (string) $item->created_at : null,
        ];
    }
}
