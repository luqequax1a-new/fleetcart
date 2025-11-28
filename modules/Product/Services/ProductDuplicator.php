<?php

namespace Modules\Product\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Product\Entities\Product;

class ProductDuplicator
{
    public function duplicate(Product $product): Product
    {
        return DB::transaction(function () use ($product) {
            $now = now();
            $product->loadMissing(['categories', 'tags', 'translations']);

            $copy = $product->replicate();
            // Keep unit from original
            // $copy->sale_unit_id remains as replicated

            // Generate slug from 'Copy {product name}' for first duplication, unique if needed
            $baseNameForCopy = 'Copy ' . (string) ($product->name ?? $product->slug);
            $copy->slug = $this->generateUniqueSlugFromName($baseNameForCopy);
            $copy->sku = $this->generateNewSku($product->sku);
            $copy->is_active = false;
            $copy->viewed = 0;
            $copy->selling_price = null;
            $copy->created_at = $now;
            $copy->updated_at = $now;

            $copy->save();

            $translations = $product->translations;
            foreach ($translations as $translation) {
                $t = $translation->replicate();
                $t->product_id = $copy->id;
                if (Schema::hasColumn('product_translations', 'slug')) {
                    $base = Str::slug('Copy ' . ($translation->name ?? $translation->slug ?? ''));
                    $t->slug = $this->generateUniqueTranslationSlugFromName($base);
                }
                if (Schema::hasColumn('product_translations', 'name')) {
                    // Prefix name with 'Copy '
                    $t->name = 'Copy ' . (string) $translation->name;
                }
                $t->save();
            }

            $categoryIds = $product->categories->pluck('id')->all();
            $tagIds = $product->tags->pluck('id')->all();

            if (!empty($categoryIds)) {
                $copy->categories()->sync($categoryIds);
            }
            if (!empty($tagIds)) {
                $copy->tags()->sync($tagIds);
            }

            return $copy;
        });
    }

    public function generateNewSku(?string $oldSku): string
    {
        $prefix = $oldSku ? trim($oldSku) : 'SKU';

        do {
            $rand = strtoupper(Str::random(5));
            $candidate = $prefix . '-' . $rand;
        } while (Product::query()->where('sku', $candidate)->exists());

        return $candidate;
    }

    public function generateUniqueSlugFromName(string $baseName): string
    {
        $base = Str::slug(trim($baseName));
        if ($base === '') {
            $base = 'product';
        }
        $candidate = $base;
        $i = 2;

        $exists = function ($slug) {
            if (Product::query()->where('slug', $slug)->exists()) {
                return true;
            }
            if (Schema::hasColumn('product_translations', 'slug')) {
                if (DB::table('product_translations')->where('slug', $slug)->exists()) {
                    return true;
                }
            }
            return false;
        };

        while ($exists($candidate)) {
            $candidate = $base . '-' . $i;
            $i++;
        }

        return $candidate;
    }

    public function generateUniqueTranslationSlugFromName(string $baseSlugFromName): string
    {
        $base = trim($baseSlugFromName) !== '' ? $baseSlugFromName : 'product';
        $candidate = $base;
        $i = 2;

        while (DB::table('product_translations')->where('slug', $candidate)->exists()) {
            $candidate = $base . '-' . $i;
            $i++;
        }

        return $candidate;
    }
}
