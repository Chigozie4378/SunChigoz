<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Modules\Media\Domain\MediaFiles;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class MediaFilesTest extends TestCase
{
    private string $temporary;

    private string $originalStorage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalStorage = storage_path();
        $this->temporary = sys_get_temp_dir().'/scz-media-test-'.bin2hex(random_bytes(12));
        mkdir($this->temporary, 0700);
        $this->app->useStoragePath($this->temporary);
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->originalStorage);
        File::deleteDirectory($this->temporary);
        parent::tearDown();
    }

    public function test_images_are_decoded_resized_and_deduplicated_in_private_storage(): void
    {
        self::assertTrue(extension_loaded('gd') && (imagetypes() & IMG_WEBP) !== 0);
        $source = imagecreatetruecolor(1800, 900);
        self::assertNotFalse($source);
        imagefilledrectangle($source, 0, 0, 1799, 899, imagecolorallocate($source, 40, 120, 180));
        $input = $this->temporary.'/fixture.png';
        self::assertTrue(imagepng($source, $input));
        $files = new MediaFiles;
        $asset = $files->prepare($input);
        self::assertSame('image', $asset['kind']);
        self::assertSame(1600, $asset['width']);
        self::assertSame(800, $asset['height']);
        self::assertNotNull($asset['thumbnail_digest']);
        $full = MediaFiles::path($asset['digest'], 'image');
        $thumb = MediaFiles::path($asset['thumbnail_digest'], 'image');
        self::assertFileExists($full);
        self::assertFileExists($thumb);
        self::assertSame('image/webp', (new \finfo(FILEINFO_MIME_TYPE))->file($full));
        self::assertSame($asset['digest'], hash_file('sha256', $full));
        self::assertSame(360, getimagesize($thumb)[0]);
        self::assertSame($asset['digest'], $files->prepare($input)['digest']);
        self::assertFileExists($input);
    }

    public function test_active_svg_is_not_accepted_as_an_image(): void
    {
        $input = $this->temporary.'/fixture.png';
        file_put_contents($input, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->expectException(InvalidArgumentException::class);
        (new MediaFiles)->prepare($input);
    }

    public function test_video_is_transcoded_when_reviewed_tools_are_available(): void
    {
        if (! MediaFiles::videoAvailable()) {
            self::markTestSkipped('Optional dedicated FFmpeg tools are not installed.');
        }
        $ffmpeg = PHP_OS_FAMILY === 'Windows' ? 'C:/sunchigoz-runtime/media-tools/ffmpeg.exe' : '/usr/bin/ffmpeg';
        $input = $this->temporary.'/fixture.mp4';
        $process = new Process([$ffmpeg, '-nostdin', '-hide_banner', '-loglevel', 'error', '-y', '-f', 'lavfi', '-i', 'testsrc2=size=640x360:rate=24', '-t', '2', '-c:v', 'libx264', '-threads', '2', '-pix_fmt', 'yuv420p', $input]);
        $process->setTimeout(30);
        self::assertSame(0, $process->run());
        $asset = (new MediaFiles)->prepare($input);
        self::assertSame('video', $asset['kind']);
        self::assertNull($asset['thumbnail_digest']);
        $output = MediaFiles::path($asset['digest'], 'video');
        self::assertFileExists($output);
        self::assertSame('video/mp4', (new \finfo(FILEINFO_MIME_TYPE))->file($output));
        self::assertSame($asset['digest'], hash_file('sha256', $output));
    }
}
