<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class ProductController extends Controller
{
    /**
     * Display a listing of products.
     */
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'unit'])->withCount([
            'serials as in_stock_serials_count' => function ($q) {
                $q->where('status', 'in_stock');
            }
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low') {
                $query->whereRaw('stock_quantity <= alert_quantity');
            } elseif ($request->stock_status === 'out') {
                $query->where('stock_quantity', '<=', 0);
            }
        }

        if ($request->filled('is_serial_tracked')) {
            $query->where('is_serial_tracked', $request->is_serial_tracked === '1');
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::where('status', true)->orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        $categories = Category::where('status', true)->orderBy('name')->get();
        $units = Unit::orderBy('name')->get();
        $suggestedCode = $this->generateUniqueBarcode();

        return view('products.create', compact('categories', 'units', 'suggestedCode'));
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'code' => 'required|string|max:50|unique:products,code',
            'category_id' => 'nullable|exists:categories,id',
            'unit_id' => 'nullable|exists:units,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|numeric|min:0',
            'alert_quantity' => 'required|numeric|min:0',
            'is_serial_tracked' => 'nullable|boolean',
            'warranty_months' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'status' => 'nullable|boolean',
        ]);

        $validated['is_serial_tracked'] = $request->boolean('is_serial_tracked');
        $validated['warranty_months'] = $request->filled('warranty_months') ? (int) $request->warranty_months : 0;
        $validated['status'] = $request->has('status') ? (bool) $request->status : true;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
            $validated['image'] = 'storage/' . $imagePath;
        }

        Product::create($validated);

        return redirect()->route('products.index')
            ->with('success', 'Product created successfully!');
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        $categories = Category::where('status', true)->orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories', 'units'));
    }

    /**
     * Update the specified product in storage.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:200',
            'code' => 'required|string|max:50|unique:products,code,' . $product->id,
            'category_id' => 'nullable|exists:categories,id',
            'unit_id' => 'nullable|exists:units,id',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|numeric|min:0',
            'alert_quantity' => 'required|numeric|min:0',
            'is_serial_tracked' => 'nullable|boolean',
            'warranty_months' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'status' => 'required|boolean',
        ]);

        $validated['is_serial_tracked'] = $request->boolean('is_serial_tracked');
        $validated['warranty_months'] = $request->filled('warranty_months') ? (int) $request->warranty_months : 0;

        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($product->image && str_starts_with($product->image, 'storage/')) {
                $oldFile = str_replace('storage/', '', $product->image);
                Storage::disk('public')->delete($oldFile);
            }

            $imagePath = $request->file('image')->store('products', 'public');
            $validated['image'] = 'storage/' . $imagePath;
        }

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Product updated successfully!');
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        // Check if product is part of any orders
        if ($product->orderItems()->count() > 0) {
            return redirect()->route('products.index')
                ->with('error', 'Cannot delete this product because it has sales history! You can set its status to Inactive instead.');
        }

        if ($product->image && str_starts_with($product->image, 'storage/')) {
            $oldFile = str_replace('storage/', '', $product->image);
            Storage::disk('public')->delete($oldFile);
        }

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Product deleted successfully!');
    }

    /**
     * Get in-stock serial numbers for a product (JSON API).
     */
    public function getSerials(Product $product): JsonResponse
    {
        $serials = $product->serials()
            ->where('status', 'in_stock')
            ->select('id', 'serial_number', 'warranty_months', 'created_at')
            ->get();

        return response()->json([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'is_serial_tracked' => $product->is_serial_tracked,
            'warranty_months' => $product->warranty_months,
            'serials' => $serials,
        ]);
    }

    /**
     * Generate barcode sheet preview & print page.
     */
    public function printBarcode(Request $request): View
    {
        $products = Product::where('status', true)->orderBy('name')->get();
        $productId = $request->get('product', $products->first()?->id);
        $quantity = max(1, min(100, (int) $request->get('quantity', 10)));
        $selectedProduct = $productId ? Product::find($productId) : $products->first();

        $barcodeSvg = null;
        if ($selectedProduct) {
            $generator = new BarcodeGeneratorSVG();
            $barcodeSvg = $generator->getBarcode($selectedProduct->code, BarcodeGeneratorSVG::TYPE_CODE_128, 2, 45);
        }

        return view('products.barcode', compact('products', 'selectedProduct', 'quantity', 'barcodeSvg'));
    }

    /**
     * Internal helper to generate a unique random Code-128 numeric SKU/Barcode.
     */
    private function generateUniqueBarcode(): string
    {
        do {
            $code = '894' . mt_rand(1000000, 9999999);
        } while (Product::where('code', $code)->exists());

        return $code;
    }
}
