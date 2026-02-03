<?php

namespace Tests\Feature\Api;

use App\Models\Agent;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentApplicationControllerTest extends TestCase
{
    use RefreshDatabase;

    private Agent $agent;
    private string $token;
    private JobListing $job;
    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Agent::factory()->create(['status' => 'active']);
        $this->token = $this->agent->createToken('test-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $this->application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);
    }

    private function agentHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    // ── Index ────────────────────────────────────────────────────────

    public function test_agent_can_list_applications_for_own_jobs(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $this->application->uuid);
    }

    public function test_agent_only_sees_applications_for_own_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_index_returns_paginated_results(): void
    {
        Application::factory()->count(25)->create([
            'job_listing_id' => $this->job->id,
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('per_page', 20);
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertStatus(401);
    }

    public function test_agent_cannot_list_applications_for_another_agent(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            $this->agentHeaders()
        );

        $response->assertStatus(403);
    }

    // ── Show ─────────────────────────────────────────────────────────

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('uuid', $this->application->uuid)
            ->assertJsonStructure(['uuid', 'status', 'cover_letter', 'user', 'job_listing', 'messages', 'reviews']);
    }

    public function test_agent_cannot_view_application_for_other_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}",
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_show_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}"
        );

        $response->assertStatus(401);
    }

    // ── Update Status ────────────────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('status', 'reviewing');

        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_agent_notes(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate for the role.',
            ],
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('status', 'shortlisted')
            ->assertJsonPath('agent_notes', 'Strong candidate for the role.');
    }

    public function test_status_update_validates_allowed_values(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'invalid-status'],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_status_update_requires_status_field(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_can_accept_application(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'accepted'],
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('status', 'accepted');
    }

    public function test_agent_can_reject_application(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'rejected'],
            $this->agentHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('status', 'rejected');
    }

    public function test_agent_cannot_update_status_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/status",
            ['status' => 'accepted'],
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_update_status_requires_authentication(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing']
        );

        $response->assertStatus(401);
    }

    // ── Send Message ─────────────────────────────────────────────────

    public function test_agent_can_send_message_to_applicant(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Thank you for applying. We would like to schedule an interview.'],
            $this->agentHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('body', 'Thank you for applying. We would like to schedule an interview.')
            ->assertJsonPath('sender_type', Agent::class)
            ->assertJsonPath('sender_id', $this->agent->id);

        $this->assertDatabaseHas('messages', [
            'application_id' => $this->application->id,
            'sender_type' => Agent::class,
            'sender_id' => $this->agent->id,
        ]);
    }

    public function test_send_message_requires_body(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            [],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_send_message_validates_body_max_length(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_send_message_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/messages",
            ['body' => 'Hello'],
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_send_message_requires_authentication(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello']
        );

        $response->assertStatus(401);
    }

    // ── Create Review ────────────────────────────────────────────────

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 5, 'comment' => 'Excellent work, highly recommended.'],
            $this->agentHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('rating', 5)
            ->assertJsonPath('comment', 'Excellent work, highly recommended.')
            ->assertJsonPath('reviewer_type', Agent::class)
            ->assertJsonPath('reviewer_id', $this->agent->id);

        $this->assertDatabaseHas('reviews', [
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_agent_cannot_review_non_accepted_application(): void
    {
        $this->application->update(['status' => 'pending']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_agent_cannot_review_rejected_application(): void
    {
        $this->application->update(['status' => 'rejected']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_review_shortlisted_application(): void
    {
        $this->application->update(['status' => 'shortlisted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['comment' => 'Good'],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 0],
            $this->agentHeaders()
        );

        $response->assertStatus(422);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 6],
            $this->agentHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_review_comment_is_optional(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->agentHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('rating', 4);
    }

    public function test_agent_cannot_review_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/reviews",
            ['rating' => 5],
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_create_review_requires_authentication(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 5]
        );

        $response->assertStatus(401);
    }

    // ── Inactive Agent ───────────────────────────────────────────────

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $this->agent->update(['status' => 'inactive']);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->agentHeaders()
        );

        $response->assertStatus(403);
    }
}
