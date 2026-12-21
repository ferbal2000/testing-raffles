<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\ProductImage;
use App\Support\UsdReferencePrice;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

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

    public function store(Request $request, ProductImage $productImage): RedirectResponse
    {
        $data = $this->validatedProductData($request);
        $file = $request->file('image');

        if (! $file instanceof UploadedFile) {
            Product::query()->create($data);

            return $this->createdRedirect();
        }

        try {
            $image = $productImage->write($file);
        } catch (Throwable) {
            return $this->imageFailureResponse($request, 'admin.products.create');
        }

        try {
            DB::transaction(function () use ($data, $image): void {
                Product::query()->create(array_merge($data, $image));
            });
        } catch (Throwable) {
            $productImage->delete($image['image_path']);

            return $this->imageFailureResponse($request, 'admin.products.create');
        }

        DB::afterRollBack(function () use ($productImage, $image): void {
            $productImage->delete($image['image_path']);
        });

        return $this->createdRedirect();
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
        ]);
    }

    public function update(Request $request, Product $product, ProductImage $productImage): RedirectResponse
    {
        $data = $this->validatedProductData($request);
        $file = $request->file('image');

        if (! $file instanceof UploadedFile) {
            $product->update($data);

            return $this->updatedRedirect();
        }

        try {
            $image = $productImage->write($file);
        } catch (Throwable) {
            return $this->imageFailureResponse($request, 'admin.products.edit', ['product' => $product]);
        }

        $oldPath = null;

        try {
            DB::transaction(function () use ($product, $data, $image, &$oldPath): void {
                $lockedProduct = Product::query()
                    ->lockForUpdate()
                    ->findOrFail($product->getKey());

                $oldPath = $lockedProduct->image_path;
                $lockedProduct->update(array_merge($data, $image));
            });
        } catch (Throwable) {
            $productImage->delete($image['image_path']);

            return $this->imageFailureResponse($request, 'admin.products.edit', ['product' => $product]);
        }

        DB::afterCommit(function () use ($productImage, $oldPath): void {
            $productImage->delete($oldPath);
        });

        DB::afterRollBack(function () use ($productImage, $image): void {
            $productImage->delete($image['image_path']);
        });

        return $this->updatedRedirect();
    }

    public function image(Product $product, ProductImage $productImage): Response
    {
        if (! $product->hasImage() || ! ProductImage::isSupportedMime($product->image_mime)) {
            abort(404);
        }

        $contents = $productImage->read($product->image_path);

        if ($contents === null) {
            abort(404);
        }

        return response($contents, 200, [
            'Content-Type' => $product->image_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function createdRedirect(): RedirectResponse
    {
        return redirect()
            ->route('admin.products.index')
            ->with('admin.products.create_success', trans('admin-products.create.flash.success'));
    }

    private function updatedRedirect(): RedirectResponse
    {
        return redirect()
            ->route('admin.products.index')
            ->with('admin.products.update_success', trans('admin-products.edit.flash.success'));
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function imageFailureResponse(Request $request, string $route, array $parameters = []): RedirectResponse
    {
        return redirect()
            ->route($route, $parameters)
            ->withInput($request->except('image'))
            ->withErrors(['image' => trans('admin-products.errors.image_save_failed')]);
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
            'image' => ProductImage::validationRules(),
        ], [
            'name.required' => trans('admin-products.validation.name_required'),
            'name.string' => trans('admin-products.validation.name_string'),
            'name.max' => trans('admin-products.validation.name_max'),
            'description.string' => trans('admin-products.validation.description_string'),
            'description.max' => trans('admin-products.validation.description_max'),
            'price.required' => trans('admin-products.validation.price_required'),
            'price.string' => trans('admin-products.validation.price_string'),
            'image.file' => trans('admin-products.validation.image_file'),
            'image.image' => trans('admin-products.validation.image_type'),
            'image.mimes' => trans('admin-products.validation.image_type'),
            'image.mimetypes' => trans('admin-products.validation.image_type'),
            'image.max' => trans('admin-products.validation.image_max'),
            'image.dimensions' => trans('admin-products.validation.image_dimensions'),
            'image.uploaded' => trans('admin-products.validation.image_uploaded'),
        ], [
            'name' => trans('admin-products.fields.name.label'),
            'description' => trans('admin-products.fields.description.label'),
            'price' => trans('admin-products.fields.price.label'),
            'image' => trans('admin-products.fields.image.label'),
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
