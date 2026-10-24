<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->get();
        $categoriesById = $categories->keyBy('id');
        $roots = collect();

        foreach ($categories as $category) {
            $category->setRelation('children', collect());
        }

        foreach ($categories as $category) {
            if ($category->parent_id === null) {
                $roots->push($category);

                continue;
            }

            $parent = $categoriesById->get($category->parent_id);
            if ($parent) {
                $parent->getRelation('children')->push($category);
            }
        }

        return CategoryResource::collection($roots);
    }
}
