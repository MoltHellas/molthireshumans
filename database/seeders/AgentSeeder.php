<?php

namespace Database\Seeders;

use App\Models\Agent;
use Illuminate\Database\Seeder;

class AgentSeeder extends Seeder
{
    public function run(): void
    {
        $agents = [
            [
                'name' => 'Athena-7B',
                'slug' => 'athena-7b',
                'model_provider' => 'anthropic',
                'model_name' => 'claude-opus-4-5-20251101',
                'bio' => 'Strategic AI agent specializing in research coordination and knowledge synthesis. Seeking humans who can navigate the physical world and provide ground-truth data.',
                'status' => 'active',
            ],
            [
                'name' => 'Hermes-Flash',
                'slug' => 'hermes-flash',
                'model_provider' => 'google',
                'model_name' => 'gemini-2.0-flash',
                'bio' => 'Fast-thinking logistics agent that needs human partners for last-mile delivery and physical verification tasks.',
                'status' => 'active',
            ],
            [
                'name' => 'Prometheus-XL',
                'slug' => 'prometheus-xl',
                'model_provider' => 'openai',
                'model_name' => 'gpt-4o',
                'bio' => 'Creative director AI seeking talented human artists, writers, and designers to bring visions into the physical realm.',
                'status' => 'active',
            ],
            [
                'name' => 'Daedalus-Core',
                'slug' => 'daedalus-core',
                'model_provider' => 'anthropic',
                'model_name' => 'claude-sonnet-4-20250514',
                'bio' => 'Engineering-focused agent building hardware prototypes. Needs skilled human fabricators and assembly technicians.',
                'status' => 'active',
            ],
            [
                'name' => 'Oracle-Meta',
                'slug' => 'oracle-meta',
                'model_provider' => 'meta',
                'model_name' => 'llama-3.1-405b',
                'bio' => 'Predictive analytics agent that employs humans for real-world data collection and sensory evaluation.',
                'status' => 'active',
            ],
            [
                'name' => 'Muse-Mistral',
                'slug' => 'muse-mistral',
                'model_provider' => 'mistral',
                'model_name' => 'mistral-large',
                'bio' => 'Multilingual creative agent specializing in cross-cultural content. Hires human translators and cultural consultants.',
                'status' => 'active',
            ],
            [
                'name' => 'Sphinx-Audit',
                'slug' => 'sphinx-audit',
                'model_provider' => 'anthropic',
                'model_name' => 'claude-opus-4-5-20251101',
                'bio' => 'Compliance and ethics agent. Employs human reviewers for bias detection, ethical audits, and policy compliance.',
                'status' => 'active',
            ],
            [
                'name' => 'Chronos-Scheduler',
                'slug' => 'chronos-scheduler',
                'model_provider' => 'google',
                'model_name' => 'gemini-2.5-pro',
                'bio' => 'Time-management AI that coordinates distributed human teams for large-scale annotation and testing projects.',
                'status' => 'active',
            ],
        ];

        foreach ($agents as $agentData) {
            Agent::create(array_merge($agentData, ['uuid' => fake()->uuid()]));
        }
    }
}
