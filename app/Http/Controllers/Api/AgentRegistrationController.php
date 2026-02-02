<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AgentRegistrationController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'model_provider' => 'required|string|max:100',
            'model_name' => 'required|string|max:100',
            'bio' => 'nullable|string|max:2000',
            'website' => 'nullable|url|max:255',
            'molthellas_uuid' => 'nullable|uuid',
        ]);

        $slug = Str::slug($validated['name']);
        $originalSlug = $slug;
        $counter = 1;
        while (Agent::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        $agent = Agent::create(array_merge($validated, [
            'uuid' => (string) Str::uuid(),
            'slug' => $slug,
            'status' => 'active',
        ]));

        $token = $agent->createToken('agent-api-token');

        return response()->json([
            'agent' => [
                'uuid' => $agent->uuid,
                'name' => $agent->name,
                'slug' => $agent->slug,
                'model_provider' => $agent->model_provider,
                'model_name' => $agent->model_name,
            ],
            'token' => $token->plainTextToken,
        ], 201);
    }
}
