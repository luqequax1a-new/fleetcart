@php
    $p = null;
    if (isset($data)) {
        $p = $data;
    } elseif (isset($product)) {
        $p = $product;
    }
@endphp

@if ($p)
    @php
        $reviewCount = 0;
        $ratingPercent = 0;
        if (is_array($p)) {
            $reviews = $p['reviews'] ?? null;
            $reviewCount = $p['reviews_count'] ?? (is_countable($reviews) ? count($reviews) : 0);
            $ratingPercent = (float) ($p['rating_percent'] ?? 0);
            if ($ratingPercent === 0 && is_array($reviews) && count($reviews) > 0) {
                $sum = 0; $cnt = 0; foreach ($reviews as $rv) { if (isset($rv['rating'])) { $sum += (float)$rv['rating']; $cnt++; } }
                $avg = $cnt > 0 ? $sum / $cnt : 0; $ratingPercent = $avg > 0 ? ($avg / 5) * 100 : 0;
            }
        } elseif (is_object($p)) {
            // Count
            $reviewCount = (property_exists($p, 'reviews_count') && $p->reviews_count !== null)
                ? (int)$p->reviews_count
                : (is_object($p->reviews ?? null) && method_exists($p->reviews, 'count') ? $p->reviews->count() : 0);
            // Percent via accessor if available
            $ratingPercent = (float) ($p->rating_percent ?? 0);
            // Fallback: compute from reviews average
            if ($ratingPercent === 0 && is_object($p->reviews ?? null) && method_exists($p->reviews, 'avg')) {
                $avg = (float) ($p->reviews->avg('rating') ?? 0);
                $ratingPercent = $avg > 0 ? ($avg / 5) * 100 : 0;
            }
        }
    @endphp

    @if ($reviewCount > 0 || $ratingPercent > 0)
        <a
            class="product-rating"
            :href="(typeof productUrl !== 'undefined' ? productUrl : window.location.pathname) + '#reviews'"
            x-on:click.prevent="typeof openReviewsTab==='function' && openReviewsTab()"
        >
            <div class="back-stars">
                <i class="las la-star"></i>
                <i class="las la-star"></i>
                <i class="las la-star"></i>
                <i class="las la-star"></i>
                <i class="las la-star"></i>

                <div class="front-stars" style="width: {{ number_format($ratingPercent, 2, '.', '') }}%;">
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>
                </div>
            </div>

            <span class="rating-count">{{ $reviewCount }}</span>
            <div class="reviews">{{ $reviewCount > 1 ? trans('storefront::product_card.reviews') : trans('storefront::product_card.review') }}</div>
        </a>
    @endif
@else
    <div x-data="ProductRating({{ isset($data) && is_string($data) ? $data : 'product' }})">
        <template x-if="hasVisibleRating">
            <a
                class="product-rating"
                :href="(typeof productUrl !== 'undefined' ? productUrl : window.location.pathname) + '#reviews'"
                x-on:click.prevent="typeof openReviewsTab==='function' && openReviewsTab()"
            >
                <div class="back-stars">
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>
                    <i class="las la-star"></i>

                    <div x-cloak class="front-stars" :style="{ width: ratingPercent + '%' }">
                        <i class="las la-star"></i>
                        <i class="las la-star"></i>
                        <i class="las la-star"></i>
                        <i class="las la-star"></i>
                        <i class="las la-star"></i>
                    </div>
                </div>

                <template x-if="reviewCount > 0">
                    <span class="rating-count" x-text="reviewCount"></span>
                </template>

                <template x-if="reviewCount > 0">
                    <div
                        class="reviews"
                        x-text="
                            reviewCount > 1 ?
                            '{{ trans('storefront::product_card.reviews') }}' :
                            '{{ trans('storefront::product_card.review') }}'
                        "
                    >
                    </div>
                </template>
            </a>
        </template>
    </div>
@endif
