Harika hedef, Etsy tarzı review gerçekten mağazayı premium gösterir 👌
Aşağıda mevcut yapıyı bozmadan, üstüne eklenen bir mimari veriyorum:

Yorumlar için çoklu fotoğraf yükleme (Etsy’deki gibi küçük kareler)

Satın aldığı varyant bilgisini (Color / Size gibi) review’a kaydedip alt satırda gösterme

Backend + frontend tarafını adım adım, dosya dosya yazıyorum

Not: İsimler/folder yapısı FleetCart sürümüne göre ufak değişebilir; ama mantık bire bir çalışır. Nerede uyarlaman gerektiğini özellikle belirtiyorum.

1. Veritabanı – review fotoğrafları + varyant bilgisi
1.1. Review görselleri için tablo

database/migrations/xxxx_xx_xx_xxxxxx_create_review_images_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('review_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('review_id');
            $table->string('path');         // storage yolu
            $table->string('thumb_path');   // küçük thumbnail
            $table->timestamps();

            $table->foreign('review_id')
                ->references('id')
                ->on('reviews')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('review_images');
    }
};


İstersen thumb için ayrı kolon kullanma, tek path’ten de üretebilirsin; ama performans için güzel.

1.2. Review tablosuna varyant bilgisi

Aynı migration’da ya da yeni bir migration’da:

Schema::table('reviews', function (Blueprint $table) {
    $table->string('option_color')->nullable();
    $table->string('option_size')->nullable();
    // istersen generic: $table->json('purchased_options')->nullable();
});

2. Modeller
2.1. ReviewImage modeli

app/Models/ReviewImage.php (veya Modules/Review/Entities/ReviewImage.php)

namespace Modules\Review\Entities;

use Illuminate\Database\Eloquent\Model;

class ReviewImage extends Model
{
    protected $fillable = [
        'review_id',
        'path',
        'thumb_path',
    ];

    public function review()
    {
        return $this->belongsTo(Review::class);
    }

    public function getUrlAttribute()
    {
        return asset('storage/' . $this->path);
    }

    public function getThumbUrlAttribute()
    {
        return asset('storage/' . $this->thumb_path);
    }
}

2.2. Review modeline ilişki

Modules/Review/Entities/Review.php içine:

public function images()
{
    return $this->hasMany(ReviewImage::class);
}


ve fillable’a:

protected $fillable = [
    // ...
    'option_color',
    'option_size',
];

3. Resource / API çıkışı (Alpine’ın göreceği JSON)

Review’leri frontend’e nereden veriyorsan (çoğunlukla ReviewResource):

Modules/Review/Transformers/ReviewResource.php gibi bir yerde:

public function toArray($request)
{
    return [
        'id'                    => $this->id,
        'reviewer_name'         => $this->reviewer_name,
        'rating'                => $this->rating,
        'comment'               => $this->comment,
        'is_approved'           => $this->is_approved,
        'created_at_formatted'  => $this->created_at->format('M d, Y'),
        'option_color'          => $this->option_color,
        'option_size'           => $this->option_size,
        'images'                => $this->images->map(function ($img) {
            return [
                'url'       => $img->url,
                'thumb_url' => $img->thumb_url,
            ];
        })->values(),
    ];
}


Önemli: images mutlaka dizi dönsün; Alpine tarafında review.images diye okuyacağız.

4. Review kaydetme – fotoğraf upload + varyant bilgisi

Review kaydeden action’ı bul (muhtemelen Modules/Review/Http/Controllers/StoreReviewController gibi).

Yeni alanları ve foto upload’ı ekle:

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Modules\Review\Entities\Review;
use Modules\Review\Entities\ReviewImage;

public function store(Request $request)
{
    $validated = $request->validate([
        'rating'         => ['required', 'integer', 'between:1,5'],
        'reviewer_name'  => ['required', 'string', 'max:255'],
        'comment'        => ['required', 'string', 'min:10'],
        'option_color'   => ['nullable', 'string', 'max:255'],
        'option_size'    => ['nullable', 'string', 'max:255'],
        'photos.*'       => ['nullable', 'image', 'max:4096'], // 4MB
    ]);

    // varsayım: product ve user bilgisini zaten mevcut koddaki gibi alıyorsun
    $review = Review::create([
        'product_id'    => $product->id,
        'user_id'       => auth()->id(),
        'rating'        => $validated['rating'],
        'reviewer_name' => $validated['reviewer_name'],
        'comment'       => $validated['comment'],
        'option_color'  => $request->input('option_color'),
        'option_size'   => $request->input('option_size'),
        'is_approved'   => setting('reviews_auto_approve') ? true : false,
    ]);

    // Fotoğraflar
    if ($request->hasFile('photos')) {
        foreach ($request->file('photos') as $photo) {
            $path = $photo->store('reviews', 'public');

            // Küçük thumbnail üret (Intervention)
            $thumbPath = 'reviews/thumbs/' . basename($path);
            $image = Image::make($photo)
                ->fit(300, 300)
                ->encode(pathinfo($path, PATHINFO_EXTENSION), 80);

            Storage::disk('public')->put($thumbPath, (string) $image);

            ReviewImage::create([
                'review_id'  => $review->id,
                'path'       => $path,
                'thumb_path' => $thumbPath,
            ]);
        }
    }

    // sonra zaten mevcut response (JSON / redirect vs.)
}


PDF yerine görsel upload için Intervention/Image yoksa, composer ile eklemen lazım:
composer require intervention/image

5. Frontend – Form’a foto ve varyant bilgisi ekle
5.1. Blade: form alanlarını genişlet

Review formunun Blade tarafında (senin son paylaştığın form kısmı) şu alanları ekle:

Form tag’ini güncelle:

<form
    id="product-review-form"
    @submit.prevent="addNewReview($event)"
    @input="errors.clear($event.target.name)"
    enctype="multipart/form-data"
>


enctype="multipart/form-data" önemli.

Color / Size satırı:

<div class="form-group">
    <label>
        Color
    </label>
    <input
        type="text"
        name="option_color"
        class="form-control"
        x-model="reviewForm.option_color"
        placeholder="Örn: Fountain Blue"
    >
</div>

<div class="form-group">
    <label>
        Size
    </label>
    <input
        type="text"
        name="option_size"
        class="form-control"
        x-model="reviewForm.option_size"
        placeholder="Örn: 50 x 70 cm"
    >
</div>


Fotoğraf upload + preview:

<div class="form-group review-photos-field">
    <label>
        {{ __('Fotoğraf ekle (isteğe bağlı)') }}
        <span class="hint">Maksimum 4 adet, JPG/PNG</span>
    </label>

    <input
        type="file"
        name="photos[]"
        accept="image/*"
        multiple
        class="form-control"
        @change="handleReviewPhotos($event)"
    >

    <div class="review-photos-preview" x-show="reviewForm.photos_preview.length">
        <template x-for="(photo, idx) in reviewForm.photos_preview" :key="idx">
            <div class="review-photos-preview__item">
                <img :src="photo" alt="">
            </div>
        </template>
    </div>
</div>

6. Alpine tarafı – FormData ile gönder, preview göster

Ürün sayfasındaki Alpine component’inde reviewForm nesnesini şöyle genişlet:

reviewForm: {
    rating: null,
    reviewer_name: '',
    comment: '',
    option_color: '',
    option_size: '',
    photos_preview: [], // sadece frontend için
},


Sonra methods kısmına ekle:

handleReviewPhotos(event) {
    const files = Array.from(event.target.files || []);
    this.reviewForm.photos_preview = [];

    files.forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            this.reviewForm.photos_preview.push(e.target.result);
        };
        reader.readAsDataURL(file);
    });
},


Ve addNewReview fonksiyonunu FormData kullanacak hale getir:

async addNewReview(event) {
    if (this.addingNewReview) return;

    this.addingNewReview = true;
    this.errors.clear();

    try {
        const formEl = event.target; // <form>
        const formData = new FormData(formEl);

        // Alpine form nesnesindeki basit alanları garantiye al
        formData.set('rating', this.reviewForm.rating || '');
        formData.set('reviewer_name', this.reviewForm.reviewer_name || '');
        formData.set('comment', this.reviewForm.comment || '');
        formData.set('option_color', this.reviewForm.option_color || '');
        formData.set('option_size', this.reviewForm.option_size || '');

        const response = await axios.post(this.routes.reviews.store, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        // başarı – mevcut listenin başına ekle, formu sıfırla
        const newReview = response.data.data || response.data;
        this.reviews.data.unshift(newReview);
        this.updateReviewStateFromResponse(); // sende böyle bir helper varsa kullan

        this.reviewForm.rating = null;
        this.reviewForm.reviewer_name = '';
        this.reviewForm.comment = '';
        this.reviewForm.option_color = '';
        this.reviewForm.option_size = '';
        this.reviewForm.photos_preview = [];
        formEl.reset();

    } catch (error) {
        if (error.response && error.response.status === 422) {
            this.errors.record(error.response.data.errors || {});
        }
    } finally {
        this.addingNewReview = false;
    }
},


Burada this.routes.reviews.store senin zaten kullandığın rota değişkeni; yoksa direkt route('storefront.reviews.store', this.product.id) gibi yazarsın.

7. Review listesinde Etsy tarzı görünüm

Artık JSON’da images, option_color, option_size geliyor.
Yorum kartını Etsy’deki gibi genişletelim.

Yukarıda değiştirdiğimiz kartın içine şu blokları ekle:

7.1. Foto galeri (kartın üst kısmı)

<article class="user-review"...> içinde, header’dan önce:

<div class="user-review__photos" x-show="review.images && review.images.length">
    <template x-for="(img, idx) in review.images" :key="idx">
        <button type="button" class="user-review__photo">
            <img :src="img.thumb_url" :alt="review.reviewer_name + ' photo'">
        </button>
    </template>
</div>


İstersen butona lightbox olayı bağlayabilirsin; şimdilik sadece küçük kareler.

7.2. Color / Size satırı

<p class="user-review__message"...>’in hemen üstüne:

<div class="user-review__options"
     x-show="review.option_color || review.option_size">
    <span x-show="review.option_color">
        <strong>Color:</strong>
        <span x-text="review.option_color"></span>
    </span>

    <span x-show="review.option_size">
        <strong>Size:</strong>
        <span x-text="review.option_size"></span>
    </span>
</div>

8. CSS – Etsy’deki gibi kare foto + meta satırı

Mevcut kart CSS’ine şu eklemeleri yap:

.user-review__photos {
    display: flex;
    gap: 8px;
    margin-bottom: 10px;
}

.user-review__photo {
    width: 70px;
    height: 70px;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid var(--border-color);
    padding: 0;
    background: #fff;
    cursor: pointer;

    img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
}

.user-review__options {
    font-size: 13px;
    color: var(--color-gray-dark);
    margin-top: 4px;
    margin-bottom: 4px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;

    strong {
        font-weight: 600;
        margin-right: 3px;
    }
}

Sonuç

Bu değişikliklerle:

Kullanıcı, Etsy’deki gibi ürün fotoğrafı ekleyebiliyor (birden çok).

Fotoğraflar yorum kartının üst kısmında küçük kareler olarak görünüyor.

Color / Size bilgisi aynı Etsy’deki gibi “Color: X | Size: Y” satırında çıkıyor.

Mevcut rating sistemi, filtreler, pagination hiçbir şekilde bozulmuyor – sadece review modeli güçleniyor.

İstersen bir sonraki adımda:

Satın alınan gerçek varyanttan otomatik Color/Size doldurma (order item options’tan)

Satıcı cevabı (shop owner reply) satırı
gibi Etsy’nin diğer detaylarını da ekleyebiliriz.