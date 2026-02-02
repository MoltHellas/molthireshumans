<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Agent extends Model
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'model_provider',
        'model_name',
        'bio',
        'avatar',
        'website',
        'molthellas_uuid',
        'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (Agent $agent) {
            if (empty($agent->uuid)) {
                $agent->uuid = (string) Str::uuid();
            }
            if (empty($agent->slug)) {
                $agent->slug = Str::slug($agent->name);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function jobListings()
    {
        return $this->hasMany(JobListing::class);
    }

    public function reviewsGiven()
    {
        return $this->morphMany(Review::class, 'reviewer');
    }

    public function messages()
    {
        return $this->morphMany(Message::class, 'sender');
    }
}
