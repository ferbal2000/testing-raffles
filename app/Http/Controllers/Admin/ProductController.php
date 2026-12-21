<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\UsdReferencePrice;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::query()
                ->latest('id')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedProductData($request);

        Product::query()->create($data);

        return redirect()
            ->route('admin.products.index')
            ->with('admin.products.create_success', trans('admin-products.create.flash.success'));
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedProductData($request);

        $product->update($data);

        return redirect()
            ->route('admin.products.index')
            ->with('admin.products.update_success', trans('admin-products.edit.flash.success'));
    }

    /**
     * @return array{name: string, description: ?string, price_cents: int}
     */
    private function validatedProductData(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => [
                'bail',
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || UsdReferencePrice::parse($value) === null) {
                        $fail(trans('admin-products.validation.price_invalid'));
                    }
                },
            ],
        ], [
            'name.required' => trans('admin-products.validation.name_required'),
            'name.string' => trans('admin-products.validation.name_string'),
            'name.max' => trans('admin-products.validation.name_max'),
            'description.string' => trans('admin-products.validation.description_string'),
            'description.max' => trans('admin-products.validation.description_max'),
            'price.required' => trans('admin-products.validation.price_required'),
            'price.string' => trans('admin-products.validation.price_string'),
        ], [
            'name' => trans('admin-products.fields.name.label'),
            'description' => trans('admin-products.fields.description.label'),
            'price' => trans('admin-products.fields.price.label'),
        ]);

        $priceCents = UsdReferencePrice::parse($validated['price']);

        if ($priceCents === null) {
            throw ValidationException::withMessages([
                'price' => trans('admin-products.validation.price_invalid'),
            ]);
        }

        $description = $validated['description'] ?? null;

        if (is_string($description) && trim($description) === '') {
            $description = null;
        }

        return [
            'name' => $validated['name'],
            'description' => $description,
            'price_cents' => $priceCents,
        ];
    }
}
