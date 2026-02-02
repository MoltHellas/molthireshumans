<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'name_greek',
        'icon',
        'description',
        'sort_order',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function jobListings()
    {
        return $this->hasMany(JobListing::class, 'category_id');
    }
}
