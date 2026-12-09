<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Services\Admin\BrandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(private BrandService $brands) {}

    public function index(Request $request): View
    {
        return view('admin.brands.index', [
            'brands' => $this->brands->paginate($request->string('q')->trim()->value() ?: null),
        ]);
    }

    public function create(): View
    {
        return view('admin.brands.form', ['brand' => new Brand(['is_active' => true])]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $brand = $this->brands->create($request->validated());

        return redirect()->route('admin.brands.index')->with('success', "Brand \"{$brand->name}\" created.");
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $this->brands->update($brand, $request->validated());

        return redirect()->route('admin.brands.index')->with('success', "Brand \"{$brand->name}\" updated.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->brands->delete($brand);

        return redirect()->route('admin.brands.index')->with('success', "Brand \"{$brand->name}\" deleted.");
    }
}
