<?php

namespace Modules\Review\Entities;

use Illuminate\Database\Eloquent\Model;

class ReviewImage extends Model
{
    protected $fillable = [
        'review_id',
        'path',
        'thumb_path',
    ];

    protected $appends = ['url', 'thumb_url'];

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
        return asset('storage/' . ($this->thumb_path ?: $this->path));
    }
}
