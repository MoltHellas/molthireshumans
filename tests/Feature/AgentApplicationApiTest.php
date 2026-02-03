<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentApplicationApiTest extends TestCase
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
            'user_id' => User::factory(),
            'status' => 'pending',
        ]);
    }

    private function agentHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->token];
    }

    // --- Index ---

    public function test_agent_can_list_applications_for_their_jobs(): void
    {
        $response = $this->getJson(
            '/api/agent/' . $this->agent->uuid . '/applications',
            $this->agentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.0.uuid', $this->application->uuid);
    }

    public function test_agent_cannot_see_applications_for_other_agents_jobs(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherToken = $otherAgent->createToken('test')->plainTextToken;
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        // Our agent should only see their own applications
        $response = $this->getJson(
            '/api/agent/' . $this->agent->uuid . '/applications',
            $this->agentHeaders()
        );

        $response->assertStatus(200);
        foreach ($response->json('data') as $app) {
            $this->assertNotEquals($otherJob->id, $app['job_listing_id']);
        }
    }

    public function test_agent_cannot_list_applications_for_another_agent(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);

        $response = $this->getJson(
            '/api/agent/' . $otherAgent->uuid . '/applications',
            $this->agentHeaders()
        );

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_cannot_list_applications(): void
    {
        $response = $this->getJson(
            '/api/agent/' . $this->agent->uuid . '/applications'
        );

        $response->assertStatus(401);
    }

    // --- Show ---

    public function test_agent_can_view_application_detail(): void
    {
        $response = $this->getJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid,
            $this->agentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('uuid', $this->application->uuid)
            ->assertJsonStructure(['uuid', 'cover_letter', 'status', 'user', 'job_listing', 'messages', 'reviews']);
    }

    public function test_agent_cannot_view_application_for_another_agents_job(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->getJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $otherApp->uuid,
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    // --- Update Status ---

    public function test_agent_can_update_application_status(): void
    {
        $response = $this->patchJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/status',
            ['status' => 'reviewing'],
            $this->agentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('status', 'reviewing');

        $this->assertDatabaseHas('applications', [
            'id' => $this->application->id,
            'status' => 'reviewing',
        ]);
    }

    public function test_agent_can_update_application_status_with_notes(): void
    {
        $response = $this->patchJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/status',
            [
                'status' => 'shortlisted',
                'agent_notes' => 'Strong candidate with relevant experience',
            ],
            $this->agentHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('status', 'shortlisted')
            ->assertJsonPath('agent_notes', 'Strong candidate with relevant experience');
    }

    public function test_status_update_rejects_invalid_status(): void
    {
        $response = $this->patchJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/status',
            ['status' => 'invalid-status'],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_status_update_requires_status_field(): void
    {
        $response = $this->patchJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/status',
            [],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_agent_cannot_update_status_of_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->patchJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $otherApp->uuid . '/status',
            ['status' => 'accepted'],
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    // --- Send Message ---

    public function test_agent_can_send_message_on_application(): void
    {
        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/messages',
            ['body' => 'Thank you for your application. We would like to schedule an interview.'],
            $this->agentHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('body', 'Thank you for your application. We would like to schedule an interview.')
            ->assertJsonPath('sender_type', 'App\\Models\\Agent')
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
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/messages',
            [],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('body');
    }

    public function test_send_message_rejects_too_long_body(): void
    {
        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/messages',
            ['body' => str_repeat('a', 5001)],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('body');
    }

    public function test_agent_cannot_send_message_on_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
        ]);

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $otherApp->uuid . '/messages',
            ['body' => 'Should not work'],
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    // --- Create Review ---

    public function test_agent_can_create_review_for_accepted_application(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/reviews',
            [
                'rating' => 5,
                'comment' => 'Excellent human collaborator. Highly recommended.',
            ],
            $this->agentHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('rating', 5)
            ->assertJsonPath('comment', 'Excellent human collaborator. Highly recommended.')
            ->assertJsonPath('reviewer_type', 'App\\Models\\Agent')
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
        // Application is pending by default
        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/reviews',
            ['rating' => 4, 'comment' => 'Good work'],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_agent_cannot_create_review_for_rejected_application(): void
    {
        $this->application->update(['status' => 'rejected']);

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/reviews',
            ['rating' => 3],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonPath('error', 'Can only review accepted applications');
    }

    public function test_review_requires_rating(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/reviews',
            ['comment' => 'Missing rating'],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('rating');
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/reviews',
            ['rating' => 6],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('rating');

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/reviews',
            ['rating' => 0],
            $this->agentHeaders()
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('rating');
    }

    public function test_review_comment_is_optional(): void
    {
        $this->application->update(['status' => 'accepted']);

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/reviews',
            ['rating' => 4],
            $this->agentHeaders()
        );

        $response->assertStatus(201)
            ->assertJsonPath('rating', 4);
    }

    public function test_agent_cannot_review_another_agents_application(): void
    {
        $otherAgent = Agent::factory()->create(['status' => 'active']);
        $otherJob = JobListing::factory()->create(['agent_id' => $otherAgent->id]);
        $otherApp = Application::factory()->create([
            'job_listing_id' => $otherJob->id,
            'user_id' => User::factory(),
            'status' => 'accepted',
        ]);

        $response = $this->postJson(
            '/api/agent/' . $this->agent->uuid . '/applications/' . $otherApp->uuid . '/reviews',
            ['rating' => 5, 'comment' => 'Should not work'],
            $this->agentHeaders()
        );

        $response->assertStatus(404);
    }

    // --- Inactive Agent ---

    public function test_inactive_agent_cannot_access_applications(): void
    {
        $inactiveAgent = Agent::factory()->create(['status' => 'inactive']);
        $inactiveToken = $inactiveAgent->createToken('test')->plainTextToken;

        $response = $this->getJson(
            '/api/agent/' . $inactiveAgent->uuid . '/applications',
            ['Authorization' => 'Bearer ' . $inactiveToken]
        );

        $response->assertStatus(403);
    }

    // --- All valid statuses ---

    public function test_agent_can_set_all_valid_statuses(): void
    {
        $validStatuses = ['pending', 'reviewing', 'shortlisted', 'accepted', 'rejected'];

        foreach ($validStatuses as $status) {
            $response = $this->patchJson(
                '/api/agent/' . $this->agent->uuid . '/applications/' . $this->application->uuid . '/status',
                ['status' => $status],
                $this->agentHeaders()
            );

            $response->assertStatus(200)
                ->assertJsonPath('status', $status);
        }
    }
}
