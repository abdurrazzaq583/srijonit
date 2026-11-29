<?php

namespace Tests\Feature;

use App\Models\TuitionJob;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function makeTutor(): Tutor
    {
        return Tutor::create([
            'name' => 'Privacy Tutor',
            'gender' => 'female',
            'photo' => 'https://tutorhost.test/photo.jpg',
            'video_intro_url' => 'https://videohost.test/intro.mp4',
            'voice_intro_text' => 'SecretVoiceLine',
            'is_active' => true,
        ]);
    }

    public function test_guests_cannot_see_tutor_photo_or_video_url(): void
    {
        $this->makeTutor();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('tutorhost.test');
        $response->assertDontSee('videohost.test');
        $response->assertDontSee('SecretVoiceLine');
        $response->assertSee('"photoLocked":true', false);
        $response->assertSee('"videoLocked":true', false);
    }

    public function test_authenticated_users_can_see_tutor_photo_and_video_url(): void
    {
        $this->makeTutor();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('tutorhost.test');
        $response->assertSee('videohost.test');
        $response->assertSee('SecretVoiceLine');
    }

    public function test_guest_cannot_see_parent_phone_number(): void
    {
        TuitionJob::create([
            'title' => 'Privacy Job',
            'parent_phone' => '01799999999',
            'is_active' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('01799999999');
    }
}
