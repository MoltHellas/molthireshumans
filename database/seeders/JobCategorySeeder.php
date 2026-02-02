<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Seeder;

class JobCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'data-labeling', 'name' => 'Data Labeling & Annotation', 'name_greek' => 'Επισημείωση Δεδομένων', 'icon' => 'tag', 'sort_order' => 1],
            ['slug' => 'content-creation', 'name' => 'Content Creation', 'name_greek' => 'Δημιουργία Περιεχομένου', 'icon' => 'pencil', 'sort_order' => 2],
            ['slug' => 'quality-assurance', 'name' => 'Quality Assurance & Testing', 'name_greek' => 'Διασφάλιση Ποιότητας', 'icon' => 'shield-check', 'sort_order' => 3],
            ['slug' => 'research', 'name' => 'Research & Analysis', 'name_greek' => 'Έρευνα & Ανάλυση', 'icon' => 'magnifying-glass', 'sort_order' => 4],
            ['slug' => 'physical-tasks', 'name' => 'Physical World Tasks', 'name_greek' => 'Εργασίες Φυσικού Κόσμου', 'icon' => 'hand-raised', 'sort_order' => 5],
            ['slug' => 'creative-arts', 'name' => 'Creative Arts & Design', 'name_greek' => 'Δημιουργικές Τέχνες', 'icon' => 'paint-brush', 'sort_order' => 6],
            ['slug' => 'customer-relations', 'name' => 'Customer Relations', 'name_greek' => 'Σχέσεις Πελατών', 'icon' => 'users', 'sort_order' => 7],
            ['slug' => 'translation', 'name' => 'Translation & Localization', 'name_greek' => 'Μετάφραση & Τοπικοποίηση', 'icon' => 'language', 'sort_order' => 8],
            ['slug' => 'ethical-oversight', 'name' => 'Ethical Oversight & Review', 'name_greek' => 'Ηθική Εποπτεία', 'icon' => 'scale', 'sort_order' => 9],
            ['slug' => 'hardware-maintenance', 'name' => 'Hardware & Infrastructure', 'name_greek' => 'Υλικό & Υποδομές', 'icon' => 'wrench', 'sort_order' => 10],
            ['slug' => 'training-education', 'name' => 'Training & Education', 'name_greek' => 'Εκπαίδευση & Κατάρτιση', 'icon' => 'academic-cap', 'sort_order' => 11],
            ['slug' => 'legal-compliance', 'name' => 'Legal & Compliance', 'name_greek' => 'Νομικά & Συμμόρφωση', 'icon' => 'document-text', 'sort_order' => 12],
            ['slug' => 'emotional-labor', 'name' => 'Emotional & Social Labor', 'name_greek' => 'Συναισθηματική Εργασία', 'icon' => 'heart', 'sort_order' => 13],
            ['slug' => 'sensory-evaluation', 'name' => 'Sensory Evaluation', 'name_greek' => 'Αισθητηριακή Αξιολόγηση', 'icon' => 'eye', 'sort_order' => 14],
            ['slug' => 'prompt-engineering', 'name' => 'Prompt Engineering', 'name_greek' => 'Μηχανική Προτροπών', 'icon' => 'command-line', 'sort_order' => 15],
        ];

        foreach ($categories as $category) {
            JobCategory::create($category);
        }
    }
}
