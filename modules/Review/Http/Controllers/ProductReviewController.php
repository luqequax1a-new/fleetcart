<?php

namespace Modules\Review\Http\Controllers;

use Illuminate\Http\Response;
use Modules\Review\Entities\Review;
use Modules\Product\Entities\Product;
use Modules\Review\Http\Requests\StoreReviewRequest;

class ProductReviewController
{
    /**
     * Display a listing of the resource.
     *
     * @param int $productId
     *
     * @return Response
     */
    public function index($productId)
    {
        return Review::where('product_id', $productId)
            ->with('images')
            ->latest()
            ->paginate(5);
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param int $productId
     * @param StoreReviewRequest $request
     *
     * @return Response
     */
    public function store($productId, StoreReviewRequest $request)
    {
        if (!setting('reviews_enabled')) {
            return;
        }

        $product = Product::findOrFail($productId);

        $review = $product->reviews()->create([
            'reviewer_id' => auth()->id(),
            'rating' => $request->rating,
            'reviewer_name' => $request->reviewer_name,
            'comment' => $request->comment,
            'is_approved' => setting('auto_approve_reviews', 0),
        ]);

        if ($request->hasFile('photos')) {
            foreach ((array) $request->file('photos') as $photo) {
                $path = $photo->store('reviews', 'public');
                $thumbPath = $path; // using same file as thumb for now

                \Modules\Review\Entities\ReviewImage::create([
                    'review_id' => $review->id,
                    'path' => $path,
                    'thumb_path' => $thumbPath,
                ]);
            }
        }

        return $review->load('images');
    }
}
