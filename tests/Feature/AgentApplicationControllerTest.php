<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentApplicationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Agent $agent;
    protected string $token;
    protected JobListing $job;
    protected Application $application;
    protected User $applicant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = Agent::factory()->create();
        $this->token = $this->agent->createToken('agent-api-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $this->applicant = User::factory()->create();
        $this->application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'user_id' => $this->applicant->id,
            'status' => 'pending',
        ]);
    }

    protected function authHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    // --- Index: List Applications ---

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.uuid', $this->application->uuid);
    }

    public function test_list_applications_includes_user_and_job_listing(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['uuid', 'status', 'cover_letter', 'user', 'job_listing'],
            ],
        ]);
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
            'status' => 'pending',
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertStatus(200);
        // Should only contain the one application for our agent's job
        $response->assertJsonCount(1, 'data');
    }

    public function test_list_applications_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertStatus(401);
    }

    public function test_agent_cannot_list_applications_for_another_agent(): void
    {
        $otherAgent = Agent::factory()->create();

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertStatus(403);
    }

    // --- Show: Application Detail ---

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            $this->authHeaders()
        );

        $response->assertStatus(200);
        $response->assertJsonPath('uuid', $this->application->uuid);
        $response->assertJsonStructure([
            'uuid', 'status', 'cover_letter', 'user', 'job_listing', 'messages', 'reviews',
        ]);
    }

    public function test_agent_cannot_view_application_for_other_agents_job(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}",
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    public function test_show_application_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}"
        );

        $response->assertStatus(401);
    }

    // --- Update Status ---

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
        );

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'reviewing');
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_application_status_with_notes(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate, schedule interview.',
            ],
            $this->authHeaders()
        );

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'shortlisted');
        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'shortlisted',
            'agent_notes' => 'Strong candidate, schedule interview.',
        ]);
    }

    public function test_status_update_validates_allowed_statuses(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'invalid-status'],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_status_update_requires_status_field(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_update_status_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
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

    // --- Send Message ---

    public function test_agent_can_send_message_to_applicant(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Thank you for your application. We would like to schedule an interview.'],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonPath('body', 'Thank you for your application. We would like to schedule an interview.');
        $response->assertJsonPath('sender_type', 'App\\Models\\Agent');
        $response->assertJsonPath('sender_id', $this->agent->id);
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
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_send_message_validates_body_max_length(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_send_message_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/messages",
            ['body' => 'Hello'],
            $this->authHeaders()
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

    // --- Create Review ---

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [
                'rating' => 5,
                'comment' => 'Excellent work, highly recommended.',
            ],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonPath('rating', 5);
        $response->assertJsonPath('comment', 'Excellent work, highly recommended.');
        $response->assertJsonPath('reviewer_type', 'App\\Models\\Agent');
        $response->assertJsonPath('reviewer_id', $this->agent->id);
        $this->assertDatabaseHas('reviews', [
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_agent_can_create_review_without_comment(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            $this->authHeaders()
        );

        $response->assertStatus(201);
        $response->assertJsonPath('rating', 3);
    }

    public function test_agent_cannot_review_non_accepted_application(): void
    {
        // Application status is 'pending' by default from setUp
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_agent_cannot_review_rejected_application(): void
    {
        $this->application->update(['status' => 'rejected']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_review_reviewing_application(): void
    {
        $this->application->update(['status' => 'reviewing']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 4],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_review_validates_rating_range(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 6],
            $this->authHeaders()
        );

        $response->assertStatus(422);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 0],
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    public function test_agent_cannot_review_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create();
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApplication = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApplication->uuid}/reviews",
            ['rating' => 5],
            $this->authHeaders()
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

    // --- Inactive Agent ---

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $this->agent->update(['status' => 'inactive']);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertStatus(403);
    }
}
