<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'category',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function jobListings()
    {
        return $this->belongsToMany(JobListing::class, 'job_listing_skill');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'skill_user');
    }
}
