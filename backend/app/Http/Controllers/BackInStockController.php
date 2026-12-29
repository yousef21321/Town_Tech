<?php

namespace App\Http\Controllers;

use App\Models\BackInStockRequest as StockRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BackInStockController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id'], 'contact' => ['required', 'string', 'max:254']]);
        $product = Product::published()->findOrFail($data['product_id']);
        if ($product->stock_quantity > 0) return response()->json(['message' => 'This product is currently in stock.'], 422);

        $contact = trim($data['contact']);
        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            $type = 'email';
            $contact = mb_strtolower($contact);
        } elseif (preg_match('/^\+?[\d\s()\-]{8,24}$/', $contact)) {
            $type = 'phone';
            $contact = preg_replace('/\D+/', '', $contact);
        } else {
            return response()->json(['code' => 'invalid_contact'], 422);
        }

        $recent = StockRequest::where('product_id', $product->id)->where('contact', $contact)->where('created_at', '>=', now()->subDay())->first();
        if (!$recent) StockRequest::create(['product_id' => $product->id, 'contact' => $contact, 'contact_type' => $type]);
        return response()->json(['submitted' => true], 201);
    }

    public function index(): JsonResponse
    {
        return response()->json(StockRequest::with('product:id,name,slug')->orderByDesc('id')->paginate(30));
    }

    public function update(Request $request, StockRequest $stockRequest): JsonResponse
    {
        $data = $request->validate(['is_handled' => ['required', 'boolean']]);
        $stockRequest->update(['is_handled' => (bool) $data['is_handled']]);
        return response()->json(['id' => $stockRequest->id, 'is_handled' => $stockRequest->is_handled]);
    }
}
