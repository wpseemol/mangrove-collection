<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Video links in blog posts and product pages: YouTube (incl. Shorts), Facebook
 * Reels/Watch, Vimeo, or an MP4/WebM uploaded to our own public disk.
 */
class BlogVideo
{
    public const PROVIDERS = ['upload', 'youtube', 'vimeo', 'facebook'];

    /**
     * The 11-character video id from youtube.com/watch, youtu.be, /embed, /shorts and /live links.
     */
    public static function youtubeId(string $url): ?string
    {
        if (! ($parts = self::httpUrl($url))) {
            return null;
        }

        $host = preg_replace('/^(?:www\.|m\.)/', '', $parts['host']);
        $path = $parts['path'] ?? '/';
        $candidate = null;

        if ($host === 'youtu.be') {
            $candidate = explode('/', substr($path, 1))[0];
        } elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
            if ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $candidate = is_string($query['v'] ?? null) ? $query['v'] : null;
            } elseif (preg_match('#^/(?:embed|shorts|live)/([^/]+)#', $path, $match) === 1) {
                $candidate = $match[1];
            }
        }

        return $candidate !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $candidate) === 1 ? $candidate : null;
    }

    /**
     * Public Facebook Watch / Reel / share / fb.watch links. Embeds go through Facebook's
     * official video plugin so we never trust a third-party iframe host.
     */
    public static function isFacebookUrl(string $url): bool
    {
        if (! ($parts = self::httpUrl($url))) {
            return false;
        }

        $host = preg_replace('/^(?:www\.|m\.|web\.)/', '', $parts['host']);
        $path = $parts['path'] ?? '/';

        if ($host === 'fb.watch') {
            return preg_match('#^/[A-Za-z0-9_-]{4,}/?$#', $path) === 1;
        }

        if ($host !== 'facebook.com') {
            return false;
        }

        if ($path === '/watch' || str_starts_with($path, '/watch/')) {
            parse_str($parts['query'] ?? '', $query);

            return isset($query['v']) && preg_match('/^\d{5,20}$/', (string) $query['v']) === 1;
        }

        return preg_match('#^/(?:reel|share/(?:v|r))/[A-Za-z0-9_-]+/?$#', $path) === 1
            || preg_match('#^/[A-Za-z0-9.]+/videos/\d{5,20}/?$#', $path) === 1;
    }

    /**
     * The numeric id from vimeo.com/123 or player.vimeo.com/video/123 links.
     */
    public static function vimeoId(string $url): ?string
    {
        if (! ($parts = self::httpUrl($url))) {
            return null;
        }

        $host = preg_replace('/^www\./', '', $parts['host']);
        $path = $parts['path'] ?? '/';

        $pattern = match ($host) {
            'vimeo.com' => '#^/(?:.*/)?(\d{6,12})$#',
            'player.vimeo.com' => '#^/video/(\d{6,12})$#',
            default => null,
        };

        return $pattern && preg_match($pattern, $path, $match) === 1 ? $match[1] : null;
    }

    /**
     * A video uploaded through `POST /admin/media/videos`.
     */
    public static function isUploaded(string $url): bool
    {
        $base = Storage::disk('public')->url('uploads/');

        return str_starts_with($url, $base)
            && preg_match('#^[\w/-]+\.(?:mp4|webm)$#', substr($url, strlen($base))) === 1
            && ! str_contains($url, '..');
    }

    public static function isVideoUrl(string $provider, string $url): bool
    {
        return match ($provider) {
            'youtube' => self::youtubeId($url) !== null,
            'vimeo' => self::vimeoId($url) !== null,
            'facebook' => self::isFacebookUrl($url),
            'upload' => self::isUploaded($url),
            default => false,
        };
    }

    /**
     * The provider of a pasted link, or null when it is not a supported video link.
     */
    public static function detectProvider(string $url): ?string
    {
        return match (true) {
            self::youtubeId($url) !== null => 'youtube',
            self::vimeoId($url) !== null => 'vimeo',
            self::isFacebookUrl($url) => 'facebook',
            self::isUploaded($url) => 'upload',
            default => null,
        };
    }

    public static function embedUrl(string $provider, string $url): ?string
    {
        if ($provider === 'youtube' && ($id = self::youtubeId($url))) {
            return "https://www.youtube-nocookie.com/embed/{$id}";
        }

        if ($provider === 'vimeo' && ($id = self::vimeoId($url))) {
            return "https://player.vimeo.com/video/{$id}";
        }

        if ($provider === 'facebook' && self::isFacebookUrl($url)) {
            return 'https://www.facebook.com/plugins/video.php?href='.rawurlencode($url).'&show_text=false';
        }

        return null;
    }

    /**
     * How the storefront plays a link: a provider iframe rebuilt from the parsed id, or `<video>` for our own uploads.
     *
     * @return array{kind: 'iframe', src: string, title: string}|array{kind: 'file', src: string}|null
     */
    public static function source(string $url): ?array
    {
        $provider = self::detectProvider($url);

        return match ($provider) {
            null => null,
            'upload' => ['kind' => 'file', 'src' => $url],
            default => [
                'kind' => 'iframe',
                'src' => (string) self::embedUrl($provider, $url),
                'title' => ['youtube' => 'YouTube video', 'vimeo' => 'Vimeo video', 'facebook' => 'Facebook video'][$provider],
            ],
        };
    }

    public static function thumbnail(string $provider, string $url): ?string
    {
        $id = $provider === 'youtube' ? self::youtubeId($url) : null;

        return $id ? "https://i.ytimg.com/vi/{$id}/hqdefault.jpg" : null;
    }

    /**
     * Sniffs the container from the first bytes instead of trusting the file name or the browser's MIME type.
     *
     * @return array{extension: string, mime: string}|null
     */
    public static function sniff(string $path): ?array
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        $bytes = (string) fread($handle, 16);
        fclose($handle);

        if (strlen($bytes) < 12) {
            return null;
        }

        if (substr($bytes, 4, 4) === 'ftyp') {
            return str_starts_with(substr($bytes, 8, 4), 'qt') ? null : ['extension' => 'mp4', 'mime' => 'video/mp4'];
        }

        if (substr($bytes, 0, 4) === "\x1A\x45\xDF\xA3") {
            return ['extension' => 'webm', 'mime' => 'video/webm'];
        }

        return null;
    }

    /**
     * @return array{host: string, path?: string, query?: string}|null
     */
    private static function httpUrl(string $url): ?array
    {
        if (preg_match('#^https?://[^/?\#]+#i', $url) !== 1) {
            return null;
        }

        $parts = parse_url($url);

        if (! is_array($parts) || blank($parts['host'] ?? null)) {
            return null;
        }

        $parts['host'] = strtolower($parts['host']);

        return $parts;
    }
}
