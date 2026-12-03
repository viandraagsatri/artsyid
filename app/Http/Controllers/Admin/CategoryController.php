<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\AdminCategoryService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly AdminCategoryService $adminCategoryService,
    ) {
    }

    public function index(Request $request): View
    {
        $usage = $request->query('usage', 'all');
        if (! in_array($usage, AdminCategoryService::ALLOWED_USAGE_FILTERS, true)) {
            $usage = 'all';
        }

        $search = trim((string) $request->query('search', ''));

        $categories = $this->adminCategoryService->getCategoriesForAdmin(
            $usage,
            $search !== '' ? $search : null
        );
        $stats = $this->adminCategoryService->getStats();
        $service = $this->adminCategoryService;

        return view('admin.categories.index', compact('categories', 'stats', 'usage', 'search', 'service'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        try {
            $category = $this->adminCategoryService->createCategory($request->validated('name'));

            return redirect()
                ->route('admin.categories.index')
                ->with('success', "Kategori \"{$category->name}\" berhasil ditambahkan.");
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['name' => $e->getMessage()], 'categoryStore');
        }
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        try {
            $updated = $this->adminCategoryService->updateCategory($category, $request->validated('name'));

            return back()
                ->with('success', "Kategori berhasil diperbarui menjadi \"{$updated->name}\".");
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['name' => $e->getMessage()], 'categoryUpdate');
        }
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;

        try {
            $this->adminCategoryService->deleteCategory($category);

            return back()
                ->with('success', "Kategori \"{$name}\" berhasil dihapus.");
        } catch (DomainException $e) {
            return back()
                ->withErrors(['category_action' => $e->getMessage()]);
        }
    }
}
