<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            ['name' => 'Technical Writing', 'category' => 'communication'],
            ['name' => 'Data Entry', 'category' => 'technical'],
            ['name' => 'Image Annotation', 'category' => 'technical'],
            ['name' => 'Video Editing', 'category' => 'creative'],
            ['name' => 'Graphic Design', 'category' => 'creative'],
            ['name' => 'Photography', 'category' => 'creative'],
            ['name' => 'Copywriting', 'category' => 'communication'],
            ['name' => 'Translation', 'category' => 'communication'],
            ['name' => 'Public Speaking', 'category' => 'communication'],
            ['name' => 'Manual Testing', 'category' => 'technical'],
            ['name' => 'User Research', 'category' => 'analytical'],
            ['name' => 'Survey Design', 'category' => 'analytical'],
            ['name' => 'Statistical Analysis', 'category' => 'analytical'],
            ['name' => 'Python', 'category' => 'technical'],
            ['name' => 'JavaScript', 'category' => 'technical'],
            ['name' => 'PHP', 'category' => 'technical'],
            ['name' => 'SQL', 'category' => 'technical'],
            ['name' => 'Excel', 'category' => 'technical'],
            ['name' => 'Project Management', 'category' => 'analytical'],
            ['name' => 'Customer Support', 'category' => 'communication'],
            ['name' => 'Social Media', 'category' => 'communication'],
            ['name' => 'SEO', 'category' => 'technical'],
            ['name' => 'UX Design', 'category' => 'creative'],
            ['name' => 'Audio Production', 'category' => 'creative'],
            ['name' => 'Hardware Repair', 'category' => 'physical'],
            ['name' => 'Warehouse Operations', 'category' => 'physical'],
            ['name' => 'Driving', 'category' => 'physical'],
            ['name' => 'Cooking', 'category' => 'physical'],
            ['name' => 'Gardening', 'category' => 'physical'],
            ['name' => 'Legal Research', 'category' => 'analytical'],
            ['name' => 'Medical Knowledge', 'category' => 'analytical'],
            ['name' => 'Teaching', 'category' => 'communication'],
            ['name' => 'Mentoring', 'category' => 'communication'],
            ['name' => 'Emotional Intelligence', 'category' => 'communication'],
            ['name' => 'Wine Tasting', 'category' => 'physical'],
            ['name' => 'Scent Evaluation', 'category' => 'physical'],
            ['name' => 'Prompt Engineering', 'category' => 'technical'],
            ['name' => 'AI Training', 'category' => 'technical'],
            ['name' => 'Ethics Review', 'category' => 'analytical'],
            ['name' => 'Cultural Consulting', 'category' => 'communication'],
        ];

        foreach ($skills as $skill) {
            Skill::create([
                'name' => $skill['name'],
                'slug' => Str::slug($skill['name']),
                'category' => $skill['category'],
            ]);
        }
    }
}
