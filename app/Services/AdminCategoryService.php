<?php

namespace App\Services;

use App\Models\Category;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminCategoryService
{
    public const ALLOWED_USAGE_FILTERS = ['all', 'used', 'unused'];

    public function getStats(): array
    {
        return [
            'total'  => Category::count(),
            'used'   => Category::whereHas('commissionMenus')->count(),
            'unused' => Category::whereDoesntHave('commissionMenus')->count(),
        ];
    }

    public function getCategoriesForAdmin(
        string $usage = 'all',
        ?string $search = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = Category::query()
            ->withCount([
                'commissionMenus',
                'commissionMenus as active_menus_count' => fn ($q) => $q->where('is_active', true),
            ]);

        if ($usage === 'used') {
            $query->whereHas('commissionMenus');
        } elseif ($usage === 'unused') {
            $query->whereDoesntHave('commissionMenus');
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%' . mb_strtolower(trim($search), 'UTF-8') . '%';
            $query->where(function ($sub) use ($term): void {
                $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(slug) LIKE ?', [$term]);
            });
        }

        return $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createCategory(string $rawName): Category
    {
        [$name, $slug] = $this->normalizeAndValidate($rawName);

        return DB::transaction(function () use ($name, $slug): Category {
            $this->ensureUnique($name, $slug);

            return Category::create([
                'name' => $name,
                'slug' => $slug,
            ]);
        });
    }

    public function updateCategory(Category $category, string $rawName): Category
    {
        [$name, $slug] = $this->normalizeAndValidate($rawName);

        return DB::transaction(function () use ($category, $name, $slug): Category {
            $locked = Category::whereKey($category->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnique($name, $slug, $locked->id);

            $locked->update([
                'name' => $name,
                'slug' => $slug,
            ]);

            return $locked->fresh();
        });
    }

    public function deleteCategory(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            $locked = Category::whereKey($category->id)->lockForUpdate()->firstOrFail();
            $usedCount = $locked->commissionMenus()->count();

            if ($usedCount > 0) {
                throw new DomainException(
                    "Kategori \"{$locked->name}\" tidak dapat dihapus karena masih digunakan oleh {$usedCount} paket menu komisi."
                );
            }

            $locked->delete();
        });
    }

    public function buildCategoryModalPayload(Category $category): array
    {
        $menusCount = (int) ($category->commission_menus_count ?? 0);
        $activeMenusCount = (int) ($category->active_menus_count ?? 0);

        return [
            'id'                     => (int) $category->id,
            'name'                   => $category->name,
            'slug'                   => $category->slug,
            'commission_menus_count' => $menusCount,
            'active_menus_count'     => $activeMenusCount,
            'can_delete'             => $menusCount === 0,
            'update_url'             => route('admin.categories.update', $category),
            'delete_url'             => route('admin.categories.destroy', $category),
            'created_at_label'       => $category->created_at
                ? $category->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
        ];
    }

    private function normalizeAndValidate(string $rawName): array
    {
        $name = preg_replace('/\s+/', ' ', trim($rawName)) ?? '';
        $slug = Str::slug($name);

        if ($slug === '') {
            throw new DomainException('Nama kategori harus mengandung huruf atau angka yang valid.');
        }

        if (strlen($slug) > 100) {
            throw new DomainException('Slug kategori terlalu panjang (maksimal 100 karakter).');
        }

        return [$name, $slug];
    }

    private function ensureUnique(string $name, string $slug, ?int $ignoreId = null): void
    {
        $nameQuery = Category::whereRaw('LOWER(name) = ?', [mb_strtolower($name, 'UTF-8')]);
        $slugQuery = Category::where('slug', $slug);

        if ($ignoreId !== null) {
            $nameQuery->where('id', '!=', $ignoreId);
            $slugQuery->where('id', '!=', $ignoreId);
        }

        if ($nameQuery->exists()) {
            throw new DomainException("Kategori dengan nama \"{$name}\" sudah terdaftar.");
        }

        if ($slugQuery->exists()) {
            throw new DomainException("Slug kategori \"{$slug}\" sudah digunakan oleh kategori lain.");
        }
    }
}
