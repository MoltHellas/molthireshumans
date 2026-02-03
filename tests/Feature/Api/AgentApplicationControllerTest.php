<?php

namespace Tests\Feature\Api;

use App\Models\Agent;
use App\Models\Application;
use App\Models\JobCategory;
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
        $this->token = $this->agent->createToken('agent-api-token')->plainTextToken;
        $this->job = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        $this->application = Application::factory()->create([
            'job_listing_id' => $this->job->id,
            'status' => 'pending',
        ]);
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    // ─── INDEX ────────────────────────────────────────────────────

    public function test_agent_can_list_applications_for_own_jobs(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('data.0.uuid', $this->application->uuid)
            ->assertJsonCount(1, 'data');
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_index_returns_applications_with_user_and_job(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['uuid', 'status', 'cover_letter', 'user', 'job_listing'],
                ],
            ]);
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications"
        );

        $response->assertUnauthorized();
    }

    public function test_agent_cannot_list_applications_as_another_agent(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);

        $response = $this->getJson(
            "/api/agent/{$otherAgent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertForbidden();
    }

    // ─── SHOW ─────────────────────────────────────────────────────

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}",
            $this->authHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('uuid', $this->application->uuid)
            ->assertJsonStructure([
                'uuid', 'status', 'cover_letter', 'user', 'job_listing', 'messages', 'reviews',
            ]);
    }

    public function test_agent_cannot_view_application_for_other_agents_job(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}",
            $this->authHeaders()
        );

        $response->assertNotFound();
    }

    public function test_show_requires_authentication(): void
    {
        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}"
        );

        $response->assertUnauthorized();
    }

    // ─── UPDATE STATUS ────────────────────────────────────────────

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('status', 'reviewing');

        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_status_with_notes(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate, proceed to interview.',
            ],
            $this->authHeaders()
        );

        $response->assertOk()
            ->assertJsonPath('status', 'shortlisted');

        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'agent_notes' => 'Strong candidate, proceed to interview.',
        ]);
    }

    public function test_status_update_validates_allowed_statuses(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'invalid-status'],
            $this->authHeaders()
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_status_update_requires_status_field(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            [],
            $this->authHeaders()
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_agent_cannot_update_status_for_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/status",
            ['status' => 'reviewing'],
            $this->authHeaders()
        );

        $response->assertNotFound();
    }

    public function test_status_update_requires_authentication(): void
    {
        $response = $this->patchJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/status",
            ['status' => 'reviewing']
        );

        $response->assertUnauthorized();
    }

    // ─── SEND MESSAGE ─────────────────────────────────────────────

    public function test_agent_can_send_message_to_applicant(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Thank you for applying. We would like to schedule an interview.'],
            $this->authHeaders()
        );

        $response->assertCreated()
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
            $this->authHeaders()
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_send_message_validates_body_max_length(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => str_repeat('a', 5001)],
            $this->authHeaders()
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_send_message_to_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create(['job_listing_id' => $otherJob->id]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/messages",
            ['body' => 'Hello'],
            $this->authHeaders()
        );

        $response->assertNotFound();
    }

    public function test_send_message_requires_authentication(): void
    {
        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/messages",
            ['body' => 'Hello']
        );

        $response->assertUnauthorized();
    }

    // ─── CREATE REVIEW ────────────────────────────────────────────

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            [
                'rating' => 5,
                'comment' => 'Excellent human. Would hire again.',
            ],
            $this->authHeaders()
        );

        $response->assertCreated()
            ->assertJsonPath('rating', 5)
            ->assertJsonPath('comment', 'Excellent human. Would hire again.')
            ->assertJsonPath('reviewer_type', Agent::class)
            ->assertJsonPath('reviewer_id', $this->agent->id);

        $this->assertDatabaseHas('reviews', [
            'application_id' => $this->application->id,
            'reviewer_type' => Agent::class,
            'reviewer_id' => $this->agent->id,
            'rating' => 5,
        ]);
    }

    public function test_agent_cannot_create_review_for_non_accepted_application(): void
    {
        $statuses = ['pending', 'reviewing', 'shortlisted', 'rejected'];

        foreach ($statuses as $status) {
            $this->application->update(['status' => $status]);

            $response = $this->postJson(
                "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
                ['rating' => 4, 'comment' => 'Test'],
                $this->authHeaders()
            );

            $response->assertUnprocessable()
                ->assertJsonPath('error', 'Can only review accepted applications');
        }
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['comment' => 'No rating provided'],
            $this->authHeaders()
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('rating');
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 0],
            $this->authHeaders()
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('rating');

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 6],
            $this->authHeaders()
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('rating');
    }

    public function test_review_comment_is_optional(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 3],
            $this->authHeaders()
        );

        $response->assertCreated()
            ->assertJsonPath('rating', 3);
    }

    public function test_agent_cannot_review_other_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$otherApp->uuid}/reviews",
            ['rating' => 5, 'comment' => 'Sneaky review'],
            $this->authHeaders()
        );

        $response->assertNotFound();
    }

    public function test_create_review_requires_authentication(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            "/api/agent/{$this->agent->uuid}/applications/{$this->application->uuid}/reviews",
            ['rating' => 5]
        );

        $response->assertUnauthorized();
    }

    // ─── INACTIVE AGENT ───────────────────────────────────────────

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $this->agent->update(['status' => 'inactive']);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertForbidden();
    }

    // ─── MULTIPLE JOBS ────────────────────────────────────────────

    public function test_index_returns_applications_across_multiple_agent_jobs(): void
    {
        $secondJob = JobListing::factory()->create(['agent_id' => $this->agent->id]);
        Application::factory()->create(['job_listing_id' => $secondJob->id]);

        $response = $this->getJson(
            "/api/agent/{$this->agent->uuid}/applications",
            $this->authHeaders()
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
