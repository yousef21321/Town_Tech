<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttributeRequest;
use App\Models\Attribute;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;

class AttributeController extends Controller
{
    public function index(): JsonResponse
    {
        $attrs = Attribute::with('mainCategories')->withCount('values')->orderBy('label_ar')->get();
        $out = $attrs->map(function (Attribute $a) {
            return [
                'id' => $a->id,
                'key' => $a->key,
                'label_ar' => $a->label_ar,
                'label_en' => $a->label_en,
                'data_type' => $a->data_type,
                'unit' => $a->unit,
                'options' => $a->options ?? [],
                'values_count' => $a->values_count,
                'categories' => $a->mainCategories->map(fn ($c) => [
                    'main_category_id' => $c->id,
                    'name' => $c->name,
                    'is_required' => (bool) $c->pivot->is_required,
                    'is_filterable' => (bool) $c->pivot->is_filterable,
                    'sort_order' => (int) $c->pivot->sort_order,
                ])->values()->all(),
            ];
        })->values();
        return response()->json($out);
    }

    public function store(AttributeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $attr = Attribute::create([
            'key' => $data['key'],
            'label_ar' => $data['label_ar'],
            'label_en' => $data['label_en'],
            'data_type' => $data['data_type'],
            'unit' => $data['unit'] ?? null,
            'options' => $this->cleanOptions($data['options'] ?? []),
        ]);
        $this->syncCategories($attr, $data['categories']);
        return response()->json(['id' => $attr->id], 201);
    }

    public function update(AttributeRequest $request, Attribute $attribute): JsonResponse
    {
        $data = $request->validated();
        $attribute->update([
            'key' => $data['key'],
            'label_ar' => $data['label_ar'],
            'label_en' => $data['label_en'],
            'data_type' => $data['data_type'],
            'unit' => $data['unit'] ?? null,
            'options' => $this->cleanOptions($data['options'] ?? []),
        ]);
        $this->syncCategories($attribute, $data['categories']);
        return response()->json(['id' => $attribute->id]);
    }

    public function destroy(Attribute $attribute): JsonResponse
    {
        if ($attribute->values()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف الخصيصة لوجود منتجات مسجلة بها قيم. أزل القيم أولاً.'], 422);
        }
        $attribute->mainCategories()->detach();
        $attribute->delete();
        return response()->json(['message' => 'تم حذف الخصيصة.']);
    }

    private function cleanOptions(array $options): array
    {
        return array_values(array_filter(array_map(fn ($o) => trim((string) $o), $options), fn ($o) => $o !== ''));
    }

    private function syncCategories(Attribute $attr, array $categories): void
    {
        $sync = [];
        foreach ($categories as $i => $row) {
            $sync[(int) $row['main_category_id']] = [
                'is_required' => (bool) ($row['is_required'] ?? false),
                'is_filterable' => (bool) ($row['is_filterable'] ?? false),
                'sort_order' => (int) ($row['sort_order'] ?? $i),
            ];
        }
        $attr->mainCategories()->sync($sync);
    }
}
