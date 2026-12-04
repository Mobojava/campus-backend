<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\CategoryResource;
use App\Models\Category;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('دسته‌بندی‌ها', weight: 2)]
class CategoryController extends Controller
{
    /**
     * دریافت درخت دسته‌بندی‌های فعال.
     *
     * دسته‌هایی که «فقط با ورود سماد» علامت خورده‌اند (یا فرزند چنین دسته‌ای هستند)
     * برای کاربران بدون اتصال سماد نمایش داده نمی‌شوند.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user('sanctum');
        $canUseSamad = $user instanceof User && $user->samadLinked();

        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->get();

        $visible = $categories->filter(
            fn (Category $category): bool => $canUseSamad || ! $category->effectiveRequiresSamad(),
        )->keyBy('id');

        foreach ($visible as $category) {
            $category->setRelation('children', collect());
        }

        $roots = collect();

        foreach ($visible as $category) {
            if ($category->parent_id === null) {
                $roots->push($category);

                continue;
            }

            $parent = $visible->get($category->parent_id);
            if ($parent) {
                $parent->getRelation('children')->push($category);
            }
        }

        return CategoryResource::collection($roots);
    }
}
