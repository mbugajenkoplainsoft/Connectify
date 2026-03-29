<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Support\GiphyUrl;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class ChatGiphyController extends Controller
{
    private const API_BASE_URL = 'https://api.giphy.com/v1/gifs';

    public function trending(): JsonResponse
    {
        return $this->fetchGifs('trending', [
            'limit' => 12,
            'rating' => 'g',
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:100'],
        ]);

        return $this->fetchGifs('search', [
            'q' => $validated['q'],
            'limit' => 12,
            'rating' => 'g',
        ]);
    }

    public function preview(Request $request): Response
    {
        $url = $request->query('url');

        if (! GiphyUrl::isAllowed(is_string($url) ? $url : null)) {
            abort(404);
        }

        return $this->proxyImage($url);
    }

    public function message(Message $message): Response
    {
        $message->loadMissing('conversation.matching');
        $matching = $message->conversation?->matching;
        $userId = auth()->id();

        if (! $matching || ! in_array($userId, [$matching->user_id_1, $matching->user_id_2], true)) {
            abort(403);
        }

        if (! GiphyUrl::isAllowed($message->gif_url)) {
            abort(404);
        }

        return $this->proxyImage($message->gif_url);
    }

    private function fetchGifs(string $endpoint, array $query): JsonResponse
    {
        $apiKey = (string) config('services.giphy.key');

        if (blank($apiKey)) {
            return response()->json([
                'message' => app()->getLocale() === 'de'
                    ? 'GIF-Suche ist derzeit nicht verfuegbar.'
                    : 'GIF search is currently unavailable.',
            ], 503);
        }

        try {
            $response = Http::acceptJson()
                ->timeout(5)
                ->get(self::API_BASE_URL.'/'.$endpoint, array_merge($query, [
                    'api_key' => $apiKey,
                ]))
                ->throw();
        } catch (RequestException $exception) {
            report($exception);

            return response()->json([
                'message' => app()->getLocale() === 'de'
                    ? 'GIFs konnten nicht geladen werden. Bitte versuche es erneut.'
                    : 'Failed to load GIFs. Please try again.',
            ], 502);
        }

        $gifs = collect($response->json('data', []))
            ->map(function (array $gif): array {
                $thumbUrl = data_get($gif, 'images.fixed_height_small.url')
                    ?: data_get($gif, 'images.preview_gif.url');
                $fullUrl = data_get($gif, 'images.fixed_height.url')
                    ?: data_get($gif, 'images.original.url');

                return [
                    'title' => $gif['title'] ?? 'GIF',
                    'thumb_url' => $thumbUrl,
                    'thumb_proxy_url' => $this->previewProxyUrl($thumbUrl),
                    'full_url' => $fullUrl,
                    'full_proxy_url' => $this->previewProxyUrl($fullUrl),
                ];
            })
            ->filter(fn (array $gif): bool => filled($gif['thumb_url']) && filled($gif['full_url']))
            ->values();

        return response()->json([
            'data' => $gifs,
        ]);
    }

    private function proxyImage(string $url): Response
    {
        try {
            $response = Http::withHeaders([
                'Accept' => 'image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
            ])
                ->timeout(10)
                ->get($url)
                ->throw();
        } catch (RequestException $exception) {
            report($exception);

            return response('', 502, [
                'Cache-Control' => 'no-store',
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        $contentType = (string) $response->header('Content-Type', 'image/gif');

        if (! str_starts_with(strtolower($contentType), 'image/')) {
            return response('', 502, [
                'Cache-Control' => 'no-store',
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        $proxied = response($response->body(), 200);
        $proxied->headers->set('Cache-Control', 'private, max-age=3600');
        $proxied->headers->set('Content-Type', $contentType);
        $proxied->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        $contentLength = $response->header('Content-Length');
        if (is_string($contentLength) && ctype_digit($contentLength)) {
            $proxied->headers->set('Content-Length', $contentLength);
        }

        return $proxied;
    }

    private function previewProxyUrl(?string $url): ?string
    {
        if (! GiphyUrl::isAllowed($url)) {
            return null;
        }

        return route('hub.chat.giphy.preview', ['url' => $url]);
    }
}
