<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CalendarGroqSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_study_loads_to_groq_and_saves_the_returned_classes(): void
    {
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
            'services.groq.scheduler_model' => 'test-vision-model',
            'services.groq.timeout' => 120,
        ]);

        Http::fake([
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'classes' => [
                                    [
                                        'id' => 'class-1',
                                        'title' => 'MATH101',
                                        'subject' => 'MATH101',
                                        'room' => 'A101',
                                        'days' => ['Monday'],
                                        'startTime' => '09:00',
                                        'endTime' => '10:00',
                                    ],
                                ],
                            ]),
                        ],
                    ],
                ],
            ]),
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->postJson(
            route('smart-student-calendar.organize'),
            [
                'input_text' => 'MATH101 Monday 9:00 AM to 10:00 AM, Room A101',
                'semester_start' => '2026-12-01',
                'semester_end' => '2027-03-31',
            ]
        );

        $response->assertOk()
            ->assertJsonPath('0.subject', 'MATH101');

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-groq-key')
                && $request['model'] === 'test-vision-model'
                && $request['response_format'] === ['type' => 'json_object']
                && str_contains($request['messages'][1]['content'], 'MATH101 Monday');
        });

        $this->assertDatabaseHas('semester_class_schedules', [
            'user_id' => $user->id,
            'semester_start' => '2026-12-01',
        ]);

        $this->assertCount(
            1,
            json_decode(DB::table('semester_class_schedules')
                ->where('user_id', $user->id)
                ->value('classes'), true)
        );
    }
}
