<?php

declare(strict_types=1);

namespace Modules\Media\Domain;

use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Private immutable optimized assets. Never serve original uploaded bytes. */
final class MediaFiles
{
    public const MAX_BYTES = 12 * 1024 * 1024;

    public static function videoAvailable(): bool
    {
        return self::tool('ffmpeg') !== null && self::tool('ffprobe') !== null;
    }

    private static function tool(string $name): ?string
    {
        // Administrator-installed, reviewed binaries only. No executable or arguments from request data.
        $path = PHP_OS_FAMILY === 'Windows' ? 'C:/sunchigoz-runtime/media-tools/'.$name.'.exe' : '/usr/bin/'.$name;

        return is_file($path) && is_executable($path) ? $path : null;
    }

    public static function path(string $digest, string $kind): string
    {
        if (! preg_match('/^[a-f0-9]{64}$/D', $digest) || ! in_array($kind, ['image', 'video'], true)) {
            throw new InvalidArgumentException('Invalid media identifier.');
        }

        return storage_path('app/private/media/'.substr($digest, 0, 2).'/'.$digest.($kind === 'image' ? '.webp' : '.mp4'));
    }

    /** @return array{digest: string, thumbnail_digest: ?string, kind: string, bytes: int, original_bytes: int, width: ?int, height: ?int} */
    public function prepare(string $input): array
    {
        $size = filesize($input);
        if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('Choose a file no larger than 12 MiB and within the server upload limit.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($input);
        if ($mime === 'video/mp4' || $mime === 'video/quicktime') {
            return $this->video($input, $size);
        }
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidArgumentException('Supported formats: JPEG, PNG, WebP and MP4/MOV video.');
        }
        if (! extension_loaded('gd') || ! (imagetypes() & IMG_WEBP)) {
            throw new InvalidArgumentException('The dedicated PHP GD/WebP processor is unavailable.');
        }
        $info = @getimagesize($input);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] > 6000 || $info[1] > 6000 || $info[0] * $info[1] > 12000000) {
            throw new InvalidArgumentException('Image dimensions exceed the 12 megapixel processing limit.');
        }
        // Bound peak memory before decoding (the default Windows PHP limit may be small).
        $memory = ini_get('memory_limit');
        if ($memory !== '-1' && memory_get_usage(true) + $info[0] * $info[1] * 8 + 32000000 > ini_parse_quantity($memory)) {
            throw new InvalidArgumentException('Image is too large for this runtime. Resize it first.');
        }
        $raw = file_get_contents($input);
        $image = $raw === false ? false : @imagecreatefromstring($raw);
        unset($raw);
        if ($image === false) {
            throw new InvalidArgumentException('Image could not be decoded.');
        }
        // Correct common camera orientations; reject unsupported mirrored orientations instead of silently changing the picture.
        if ($mime === 'image/jpeg' && extension_loaded('exif')) {
            $exif = @exif_read_data($input);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                throw new InvalidArgumentException('Export this mirrored camera image in its intended orientation first.');
            }
            $angle = match ($orientation) {
                3 => 180, 6 => -90, 8 => 90, default => 0
            };
            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);
                if ($rotated === false) {
                    throw new InvalidArgumentException('Image rotation failed.');
                }
                $image = $rotated;
            }
        }
        [$full, $width, $height] = $this->encodeImage($image, 1600, 88);
        [$thumb] = $this->encodeImage($image, 360, 82);
        $digest = $this->store($full, 'image');

        return ['digest' => $digest, 'thumbnail_digest' => $this->store($thumb, 'image'), 'kind' => 'image', 'bytes' => strlen($full), 'original_bytes' => $size, 'width' => $width, 'height' => $height];
    }

    /** @return array{string, int, int} */
    private function encodeImage(\GdImage $image, int $max, int $quality): array
    {
        $ratio = min(1, $max / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $ratio));
        $height = max(1, (int) round(imagesy($image) * $ratio));
        $resized = imagecreatetruecolor($width, $height);
        if ($resized === false) {
            throw new InvalidArgumentException('Could not allocate image preview.');
        }
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        ob_start();
        try {
            $ok = @imagewebp($resized, null, $quality);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || ! is_string($bytes) || strlen($bytes) < 16 || substr($bytes, 8, 4) !== 'WEBP' || strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Image optimization failed.');
        }

        return [$bytes, $width, $height];
    }

    /** @return array{digest: string, thumbnail_digest: ?string, kind: string, bytes: int, original_bytes: int, width: ?int, height: ?int} */
    private function video(string $input, int $size): array
    {
        $ffmpeg = self::tool('ffmpeg');
        $ffprobe = self::tool('ffprobe');
        if ($ffmpeg === null || $ffprobe === null) {
            throw new InvalidArgumentException('Video processing is disabled until reviewed FFmpeg and FFprobe binaries are installed.');
        }
        $temp = tempnam(sys_get_temp_dir(), 'sczmedia');
        if ($temp === false) {
            throw new RuntimeException('Media temporary file unavailable.');
        }
        try {
            $duration = $this->duration($ffprobe, $input);
            if ($duration <= 0 || $duration > 60) {
                throw new InvalidArgumentException('Video must be a clip of at most 60 seconds.');
            }
            // Fixed MOV demuxer, no external references/network, bounded decode and output. No shell.
            $process = new Process([$ffmpeg, '-nostdin', '-hide_banner', '-loglevel', 'error', '-y', '-protocol_whitelist', 'file,pipe', '-f', 'mov', '-enable_drefs', '0', '-max_alloc', '67108864', '-threads', '2', '-i', $input, '-map', '0:v:0', '-map', '0:a:0?', '-sn', '-dn', '-map_metadata', '-1', '-map_chapters', '-1', '-vf', "scale=w='min(1280,iw)':h='min(720,ih)':force_original_aspect_ratio=decrease:force_divisible_by=2", '-filter_threads', '1', '-c:v', 'libx264', '-threads', '2', '-preset', 'fast', '-crf', '23', '-maxrate', '1400k', '-bufsize', '2800k', '-pix_fmt', 'yuv420p', '-fpsmax', '30', '-c:a', 'aac', '-ac', '2', '-b:a', '80k', '-movflags', '+faststart', '-t', '61', '-fs', (string) self::MAX_BYTES, '-f', 'mp4', $temp]);
            $process->setTimeout(90);
            $process->disableOutput();
            if ($process->run() !== 0 || abs($this->duration($ffprobe, $temp) - $duration) > 0.75) {
                throw new InvalidArgumentException('Video optimization failed or exceeded the output limit.');
            }
            $bytes = file_get_contents($temp);
            if ($bytes === false || strlen($bytes) < 16 || strlen($bytes) > self::MAX_BYTES) {
                throw new InvalidArgumentException('Video output is invalid.');
            }

            return ['digest' => $this->store($bytes, 'video'), 'thumbnail_digest' => null, 'kind' => 'video', 'bytes' => strlen($bytes), 'original_bytes' => $size, 'width' => null, 'height' => null];
        } finally {
            @unlink($temp);
        }
    }

    private function duration(string $ffprobe, string $file): float
    {
        $probe = new Process([$ffprobe, '-v', 'error', '-protocol_whitelist', 'file,pipe', '-f', 'mov', '-enable_drefs', '0', '-max_alloc', '67108864', '-show_entries', 'format=duration:stream=codec_type,width,height', '-of', 'json', $file]);
        $probe->setTimeout(10);
        if ($probe->run() !== 0) {
            throw new InvalidArgumentException('Video could not be verified.');
        }
        $data = json_decode($probe->getOutput(), true);
        $duration = $data['format']['duration'] ?? null;
        $video = false;
        foreach ($data['streams'] ?? [] as $stream) {
            if (($stream['codec_type'] ?? null) === 'video') {
                if ((int) ($stream['width'] ?? 0) < 1 || (int) ($stream['height'] ?? 0) < 1 || (int) $stream['width'] > 3840 || (int) $stream['height'] > 2160) {
                    throw new InvalidArgumentException('Video dimensions exceed the processing limit.');
                }
                $video = true;
            }
        }
        if (! $video || ! is_numeric($duration) || ! is_finite((float) $duration)) {
            throw new InvalidArgumentException('Video duration or stream is invalid.');
        }

        return (float) $duration;
    }

    private function store(string $bytes, string $kind): string
    {
        $digest = hash('sha256', $bytes);
        $path = self::path($digest, $kind);
        $dir = dirname($path);
        if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException('Private media directory unavailable.');
        }
        if (! is_file($path)) {
            $temp = tempnam($dir, 'upload-');
            if ($temp === false) {
                throw new RuntimeException('Private media temporary file unavailable.');
            }
            try {
                if (file_put_contents($temp, $bytes, LOCK_EX) !== strlen($bytes) || (! @rename($temp, $path) && ! is_file($path))) {
                    throw new RuntimeException('Private media write failed.');
                }
            } finally {
                if (is_file($temp)) {
                    @unlink($temp);
                }
            }
        }
        if (hash_file('sha256', $path) !== $digest) {
            throw new RuntimeException('Private media integrity mismatch.');
        }

        return $digest;
    }
}
