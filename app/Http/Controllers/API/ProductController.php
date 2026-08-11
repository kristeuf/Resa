<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Liste paginée, filtrable par référence, désignation ou famille.
     */
    public function index(Request $request): LengthAwarePaginator
    {
        return Product::query()
            ->when($request->string('search')->trim()->value(), function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('ref', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('name2', 'like', "%{$search}%");
                });
            })
            ->when($request->string('family')->trim()->value(), fn ($query, string $family) => $query->where('family', $family))
            ->when($request->boolean('in_stock'), fn ($query) => $query->where('central', '>', 0))
            ->orderBy('ref')
            ->paginate(min($request->integer('per_page') ?: 50, 200));
    }

    public function store(Request $request): JsonResponse
    {
        $product = Product::create($this->validated($request));

        return response()->json($product, 201);
    }

    public function show(Product $product): Product
    {
        return $product;
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $product->update($this->validated($request, $product));

        return response()->json($product);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(null, 204);
    }

    /**
     * Règles alignées sur le schéma réel de `products`. En création tout est
     * requis ; en mise à jour on n'exige que les champs envoyés.
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        $required = $product ? 'sometimes' : 'required';
        $uniqueRef = 'unique:products,ref'.($product ? ','.$product->id : '');

        $stockRules = ['sometimes', 'integer'];

        return $request->validate([
            'ref' => [$required, 'string', 'max:255', $uniqueRef],
            'name' => ['nullable', 'string', 'max:255'],
            'name2' => ['nullable', 'string', 'max:255'],
            'prix_revient' => ['sometimes', 'numeric', 'min:0'],
            'prix_vente' => ['sometimes', 'numeric', 'min:0'],
            'family' => ['nullable', 'string', 'max:255'],
            'sous_family' => ['nullable', 'string', 'max:255'],
            'central' => $stockRules,
            'mag_sd' => $stockRules,
            'mag_sg' => $stockRules,
            'mag_sp' => $stockRules,
            'mag_sz' => $stockRules,
            'mag_sc' => $stockRules,
            'mt_sd' => $stockRules,
            'mt_sg' => $stockRules,
            'mt_sp' => $stockRules,
            'mt_sz' => $stockRules,
            'sav_ff' => $stockRules,
            'stock_pro' => $stockRules,
        ]);
    }
}
