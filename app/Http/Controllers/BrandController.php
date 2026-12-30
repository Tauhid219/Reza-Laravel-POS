<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        return view('brands.index', ['brands' => Brand::withCount('products')->orderBy('name')->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        Brand::create($request->validate(['name' => 'required|string|max:100|unique:brands,name']));

        return back()->with('success', 'Brand added.');
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $brand->update($request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands')->ignore($brand->id)],
            'status' => 'required|boolean',
        ]));

        return back()->with('success', 'Brand updated.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'This brand is used by products. Set it to Inactive instead.');
        }
        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }
}
