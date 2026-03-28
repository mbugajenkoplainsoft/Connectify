<?php

use App\Models\Conversation;
use App\Models\Matching;
use App\Models\Message;
use App\Models\Profile;
use App\Models\User;

function createChatSecurityProfile(User $user, array $overrides = []): Profile
{
    return Profile::create(array_merge([
        'user_id' => $user->id,
        'username' => 'chat_user_' . $user->id,
        'display_name' => 'Chat User ' . $user->id,
        'biography' => null,
        'birthdate' => now()->subYears(21),
        'gender' => 0,
        'pronouns' => null,
        'location' => null,
        'prompts' => [],
        'mbti_id' => null,
        'horoscope_id' => null,
        'interests_user_id' => $user->id,
        'match_weight_interests' => 70,
        'match_weight_mbti' => 20,
        'match_weight_zodiac' => 10,
    ], $overrides));
}

test('chat pages use bundled markdown assets and send security headers', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create();

    createChatSecurityProfile($viewer);
    createChatSecurityProfile($other);

    $matching = Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $other->id,
        'status' => Matching::STATUS_ACCEPTED,
        'initiated_at' => now(),
        'matched_at' => now(),
        'match_points' => 80,
    ]);

    $this->actingAs($viewer)
        ->get(route('hub.chat.show', $matching->id))
        ->assertOk()
        ->assertDontSee('cdn.jsdelivr.net/npm/marked', false)
        ->assertDontSee('cdn.jsdelivr.net/npm/dompurify', false)
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

test('chat messages are escaped in markup before client-side rendering', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create();

    createChatSecurityProfile($viewer);
    createChatSecurityProfile($other);

    $matching = Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $other->id,
        'status' => Matching::STATUS_ACCEPTED,
        'initiated_at' => now(),
        'matched_at' => now(),
        'match_points' => 80,
    ]);

    $conversation = Conversation::create([
        'matching_id' => $matching->id,
    ]);

    Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $other->id,
        'body' => '<script>alert(1)</script> **bold** [link](https://example.com)',
        'gif_url' => null,
    ]);

    $this->actingAs($viewer)
        ->get(route('hub.chat.show', $matching->id))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('data-raw=', false);
});

test('chat store returns json payload for async submits', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create();

    createChatSecurityProfile($viewer);
    createChatSecurityProfile($other);

    $matching = Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $other->id,
        'status' => Matching::STATUS_ACCEPTED,
        'initiated_at' => now(),
        'matched_at' => now(),
        'match_points' => 80,
    ]);

    $response = $this->actingAs($viewer)
        ->postJson(route('hub.chat.store', $matching->id), [
            'body' => '**fast** message',
            'gif_url' => null,
        ]);

    $response->assertOk()
        ->assertJsonPath('message.body', '**fast** message')
        ->assertJsonPath('message.gif_url', null)
        ->assertJsonStructure([
            'message' => ['id', 'body', 'gif_url', 'created_time', 'sender_initial', 'is_me'],
        ]);

    expect(Message::query()->where('sender_id', $viewer->id)->where('body', '**fast** message')->exists())->toBeTrue();
});

test('chat list falls back to the user first name when no profile exists', function () {
    $viewer = User::factory()->create();
    $other = User::factory()->create([
        'fname' => 'Fallback',
        'lname' => 'Friend',
    ]);

    createChatSecurityProfile($viewer);

    $matching = Matching::create([
        'user_id_1' => $viewer->id,
        'user_id_2' => $other->id,
        'status' => Matching::STATUS_ACCEPTED,
        'initiated_at' => now(),
        'matched_at' => now(),
        'match_points' => 80,
    ]);

    $this->actingAs($viewer)
        ->get(route('hub.chat.index'))
        ->assertOk()
        ->assertSee('Fallback')
        ->assertSee(route('hub.chat.block', $matching->id), false);
});
