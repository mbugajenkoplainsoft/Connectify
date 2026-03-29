<?php

use App\Models\Conversation;
use App\Models\Matching;
use App\Models\Message;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Http;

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

test('chat gif messages render the stored giphy url in the conversation view', function () {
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

    $message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $other->id,
        'body' => null,
        'gif_url' => 'https://i.giphy.com/media/abc123/giphy.gif',
    ]);

    $this->actingAs($viewer)
        ->get(route('hub.chat.show', $matching->id))
        ->assertOk()
        ->assertSee('https://i.giphy.com/media/abc123/giphy.gif', false)
        ->assertSee('referrerpolicy="no-referrer"', false);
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
            'message' => ['id', 'body', 'gif_url', 'gif_proxy_url', 'created_time', 'sender_initial', 'is_me'],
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

test('chat giphy trending is proxied through the application', function () {
    config()->set('services.giphy.key', 'test-giphy-key');

    Http::fake([
        'https://api.giphy.com/v1/gifs/trending*' => Http::response([
            'data' => [[
                'title' => 'Happy cat',
                'images' => [
                    'fixed_height_small' => ['url' => 'https://media1.giphy.com/media/cat-small.gif'],
                    'fixed_height' => ['url' => 'https://media1.giphy.com/media/cat-large.gif'],
                ],
            ]],
        ], 200),
    ]);

    $viewer = User::factory()->create();
    createChatSecurityProfile($viewer);

    $this->actingAs($viewer)
        ->getJson(route('hub.chat.giphy.trending'))
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Happy cat')
        ->assertJsonPath('data.0.thumb_url', 'https://media1.giphy.com/media/cat-small.gif')
        ->assertJsonPath('data.0.thumb_proxy_url', route('hub.chat.giphy.preview', ['url' => 'https://media1.giphy.com/media/cat-small.gif']))
        ->assertJsonPath('data.0.full_url', 'https://media1.giphy.com/media/cat-large.gif')
        ->assertJsonPath('data.0.full_proxy_url', route('hub.chat.giphy.preview', ['url' => 'https://media1.giphy.com/media/cat-large.gif']));

    Http::assertSent(function ($request) {
        return str_starts_with($request->url(), 'https://api.giphy.com/v1/gifs/trending')
            && str_contains($request->url(), 'api_key=test-giphy-key')
            && str_contains($request->url(), 'limit=12')
            && str_contains($request->url(), 'rating=g');
    });
});

test('chat giphy search forwards the query through the application', function () {
    config()->set('services.giphy.key', 'test-giphy-key');

    Http::fake([
        'https://api.giphy.com/v1/gifs/search*' => Http::response([
            'data' => [[
                'title' => 'Party time',
                'images' => [
                    'fixed_height_small' => ['url' => 'https://media2.giphy.com/media/party-small.gif'],
                    'fixed_height' => ['url' => 'https://media2.giphy.com/media/party-large.gif'],
                ],
            ]],
        ], 200),
    ]);

    $viewer = User::factory()->create();
    createChatSecurityProfile($viewer);

    $this->actingAs($viewer)
        ->getJson(route('hub.chat.giphy.search', ['q' => 'party cat']))
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Party time')
        ->assertJsonPath('data.0.thumb_url', 'https://media2.giphy.com/media/party-small.gif')
        ->assertJsonPath('data.0.thumb_proxy_url', route('hub.chat.giphy.preview', ['url' => 'https://media2.giphy.com/media/party-small.gif']))
        ->assertJsonPath('data.0.full_url', 'https://media2.giphy.com/media/party-large.gif')
        ->assertJsonPath('data.0.full_proxy_url', route('hub.chat.giphy.preview', ['url' => 'https://media2.giphy.com/media/party-large.gif']));

    Http::assertSent(function ($request) {
        return str_starts_with($request->url(), 'https://api.giphy.com/v1/gifs/search')
            && str_contains($request->url(), 'api_key=test-giphy-key')
            && str_contains(urldecode($request->url()), 'q=party cat')
            && str_contains($request->url(), 'limit=12')
            && str_contains($request->url(), 'rating=g');
    });
});

test('chat giphy preview proxies image bytes through the application', function () {
    Http::fake([
        'https://i.giphy.com/media/abc123/giphy.gif' => Http::response('GIF89a', 200, [
            'Content-Length' => '6',
            'Content-Type' => 'image/gif',
        ]),
    ]);

    $viewer = User::factory()->create();
    createChatSecurityProfile($viewer);

    $response = $this->actingAs($viewer)
        ->get(route('hub.chat.giphy.preview', ['url' => 'https://i.giphy.com/media/abc123/giphy.gif']));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/gif')
        ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');

    expect((string) $response->headers->get('Cache-Control'))->toContain('private');
    expect((string) $response->headers->get('Cache-Control'))->toContain('max-age=3600');
    expect($response->getContent())->toBe('GIF89a');
});

test('chat giphy api routes are rate limited', function () {
    config()->set('services.giphy.key', 'test-giphy-key');

    Http::fake([
        'https://api.giphy.com/v1/gifs/search*' => Http::response([
            'data' => [],
        ], 200),
    ]);

    $viewer = User::factory()->create();
    createChatSecurityProfile($viewer);

    for ($i = 0; $i < 20; $i++) {
        $this->actingAs($viewer)
            ->getJson(route('hub.chat.giphy.search', ['q' => 'party cat']))
            ->assertOk();
    }

    $this->actingAs($viewer)
        ->getJson(route('hub.chat.giphy.search', ['q' => 'party cat']))
        ->assertStatus(429);
});

test('chat store accepts secure giphy urls from supported hosts', function () {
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

    $gifUrl = 'https://i.giphy.com/media/abc123/giphy.gif';

    $response = $this->actingAs($viewer)
        ->postJson(route('hub.chat.store', $matching->id), [
            'body' => null,
            'gif_url' => $gifUrl,
        ])
        ->assertOk()
        ->assertJsonPath('message.gif_url', $gifUrl);

    $message = Message::query()
        ->where('sender_id', $viewer->id)
        ->where('gif_url', $gifUrl)
        ->latest('id')
        ->firstOrFail();

    $response->assertJsonPath('message.gif_proxy_url', route('hub.chat.giphy.message', $message));

    expect(Message::query()
        ->where('sender_id', $viewer->id)
        ->where('gif_url', $gifUrl)
        ->exists())->toBeTrue();
});
