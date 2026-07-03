<?php

namespace App\Http\Controllers;

use App\Http\Helpers\LogHelper;
use App\Models\ProductCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductSearchController extends Controller
{
    /**
     * Faz a busca de produtos na home
     */
    public function index(Request $request): JsonResponse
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
            $offset = ($page - 1) * $perPage;
            $like = '%' . $query . '%';

            /* Log::info(
                'ProductSearch - busca iniciada',
                LogHelper::safe(
                    [
                        'query' => $query,
                        'page' => $page,
                        'per_page' => $perPage,
                    ],
                    $request
                )
            ); */

            $baseQuery = DB::table('dbo.product_companies as pc')
                ->join('dbo.products as p', 'p.id', '=', 'pc.product_id')
                ->join('dbo.companies as c', 'c.id', '=', 'pc.company_id')
                ->whereNull('p.deleted_at')
                ->whereNull('c.deleted_at')
                ->where(
                    function ($builder) use ($like) {
                        $builder->where('p.product', 'like', $like)
                            ->orWhere('p.hscode', 'like', $like)
                            ->orWhere('pc.business_name', 'like', $like)
                            ->orWhere('pc.description', 'like', $like)
                            ->orWhere('c.fantasy_name', 'like', $like)
                            ->orWhere('c.company_name', 'like', $like)
                            ->orWhere('c.alias', 'like', $like);
                    }
                );

            $countQuery = clone $baseQuery;
            $total = $countQuery->count();

            $rankedQuery = clone $baseQuery;
            $results = $rankedQuery
                ->select(
                    'pc.id',
                    'pc.company_id',
                    'pc.product_id',
                    'pc.business_name',
                    'pc.product_type',
                    'pc.description',
                    'pc.is_active',
                    'p.product',
                    'p.hscode',
                    'c.fantasy_name',
                    'c.company_name',
                    'c.alias',
                    'c.is_managed_by_woman',
                    'c.website'
                )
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
                ->orderBy('relevance_score')
                ->orderBy('p.product')
                ->orderBy('c.fantasy_name')
                ->offset($offset)
                ->limit($perPage)
                ->get();

            $domain = $this->resolveDomain();

            $hits = $results->map(
                function ($item) use ($domain) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'company_id' => $item->company_id,
                        'name' => $item->business_name ?: $item->product,
                        'product' => $item->product,
                        'hscode' => $item->hscode,
                        'product_type' => $item->product_type,
                        'description' => $item->description,
                        'company' => [
                            'id' => $item->company_id,
                            'fantasy_name' => $item->fantasy_name,
                            'company_name' => $item->company_name,
                            'alias' => $item->alias,
                            'is_managed_by_woman' => (bool) $item->is_managed_by_woman,
                            'website' => $item->website,
                            'url' => $item->alias ? "{$domain}/company/{$item->alias}" : null,
                        ],
                    ];
                }
            )->values();

            $response = [
                'query' => $query,
                'hits' => $hits,
                'meta' => [
                    'total' => $total,
                    'page' => $page,
                    'per_page' => $perPage,
                    'has_more' => ($offset + $perPage) < $total,
                ],
            ];

            /* Log::info(
                'ProductSearch - busca finalizada',
                LogHelper::safe(
                    [
                        'query' => $query,
                        'total' => $total,
                        'returned' => $hits->count(),
                    ],
                    $request
                )
            ); */

            return response()->json($response);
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

            /** @var Builder<ProductCompany> $query */
            $query = ProductCompany::query()
                ->with([
                    'company:id,fantasy_name,company_name,alias,is_managed_by_woman,website',
                    'product:id,product,hscode',
                ])
                ->where('is_active', true)
                ->whereHas('company')
                ->whereHas('product');

            if ($filter === 'managed-by-woman') {
                $query->whereHas(
                    'company',
                    fn($builder) => $builder->where('is_managed_by_woman', true)
                );
            }

            if ($filter === 'a-z') {
                $query->join('dbo.products as p', 'p.id', '=', 'product_companies.product_id')
                    ->orderByRaw('LOWER(COALESCE(product_companies.business_name, p.product)) asc')
                    ->select('product_companies.*');
            } else {
                $query->latest()
                    ->orderByDesc('id');
            }

            /** @var EloquentCollection<int, ProductCompany> $products */
            $products = $query->limit($limit)->get();

            $hits = $products->map(function ($item) use ($domain) {
                /** @var ProductCompany $item */
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'company_id' => $item->company_id,
                    'name' => $item->business_name ?: $item->product?->product,
                    'product' => $item->product?->product,
                    'hscode' => $item->product?->hscode,
                    'product_type' => $item->product_type,
                    'description' => $item->description,
                    'company' => [
                        'id' => $item->company_id,
                        'fantasy_name' => $item->company?->fantasy_name,
                        'company_name' => $item->company?->company_name,
                        'alias' => $item->company?->alias,
                        'is_managed_by_woman' => (bool) $item->company?->is_managed_by_woman,
                        'website' => $item->company?->website,
                        'url' => $item->company?->alias ? "{$domain}/company/{$item->company->alias}" : null,
                    ],
                    'created_at' => optional($item->created_at)?->toISOString(),
                ];
            })->values();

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

    private function resolveDomain(): string
    {
        $env = strtolower((string) config('app.env'));
        $nonProdEnvs = ['local', 'dev', 'hom', 'stage'];

        if (in_array($env, $nonProdEnvs, true)) {
            return rtrim((string) config('dominio.url_dominio_non_prod'), '/');
        }

        return rtrim((string) config('dominio.url_dominio'), '/');
    }
}
