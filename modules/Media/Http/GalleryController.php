<?php

declare(strict_types=1);

namespace Modules\Media\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Modules\Identity\PublicApi\CatalogueAccess;
use Modules\Media\Application\Gallery;
use Modules\Media\Domain\MediaFiles;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class GalleryController
{
    public function __construct(private Gallery $gallery, private CatalogueAccess $access) {}

    private function fingerprint(Request $request): string
    {
        $fp = $this->access->fingerprint($request);
        if ($fp === null) {
            abort(403);
        }

        return $fp;
    }

    private function token(Request $request): string
    {
        $token = $request->session()->get('scz.staff_token');

        return is_string($token) ? $token : '';
    }

    private function query(Request $request, string $key, int $limit = 100): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
    }

    private function productId(mixed $value): string
    {
        return is_string($value) && preg_match('/^[a-f0-9]{32}$/D', $value) ? $value : '';
    }

    public function index(Request $request): Response
    {
        $fp = $this->fingerprint($request);
        $search = $this->query($request, 'q');
        $usage = $this->query($request, 'usage');
        $kind = $this->query($request, 'kind');
        $category = $this->query($request, 'category', 20);
        $category = ctype_digit($category) ? $category : '';
        $product = $this->productId($request->query('product'));
        $page = $this->query($request, 'page', 6);
        $data = $this->gallery->listing($this->token($request), $fp, time(), $search, $usage, $kind, $category, $product, ctype_digit($page) ? max(1, min(100000, (int) $page)) : 1);
        if ($data === null) {
            abort(403);
        }

        return response()->view('media.gallery', $data + ['search' => $search, 'usage' => $usage, 'kind' => $kind, 'category' => $category, 'product' => $product])->header('Cache-Control', 'no-store, private');
    }

    public function file(Request $request, string $id, string $variant): BinaryFileResponse
    {
        $asset = $this->gallery->asset($this->token($request), $this->fingerprint($request), time(), $id);
        if ($asset === null) {
            abort(403);
        }
        if ($variant === 'thumb' && $asset->kind !== 'image') {
            abort(404);
        }
        $digest = $variant === 'thumb' ? $asset->thumbnail_digest : $asset->digest;
        if (! is_string($digest)) {
            abort(404);
        }
        $path = MediaFiles::path($digest, (string) $asset->kind);
        if (! is_file($path)) {
            abort(404);
        }
        $response = response()->file($path, ['Content-Type' => $asset->kind === 'image' ? 'image/webp' : 'video/mp4', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-cache, must-revalidate', 'Content-Security-Policy' => "default-src 'none'; sandbox; frame-ancestors 'none'"]);
        // Revalidation must happen only after the current certificate/session/permission checks.
        $response->setPrivate();
        $response->setEtag($digest);
        $response->isNotModified($request);

        return $response;
    }

    public function upload(Request $request): RedirectResponse|JsonResponse
    {
        $fp = $this->fingerprint($request);
        $token = $this->token($request);
        if (! $this->gallery->mayWrite($token, $fp, time())) {
            abort(403);
        }
        $product = $this->productId($request->input('product'));
        $file = $request->file('asset');
        $name = $request->input('name');
        if (! $file instanceof UploadedFile || ! $file->isValid() || ! is_string($name)) {
            return $this->uploadResult($request, 'Choose a valid file within the server upload limit and enter a name.', $product);
        }

        return $this->uploadResult($request, $this->gallery->upload($token, $fp, time(), $file->getPathname(), $name), $product);
    }

    private function uploadResult(Request $request, ?string $message, string $product): RedirectResponse|JsonResponse
    {
        if ($message === null) {
            abort(403);
        }
        if (! $request->expectsJson()) {
            return $this->result($message, $product);
        }

        return response()->json(['saved' => $message === '', 'message' => $message === '' ? 'Saved successfully.' : $message], $message === '' ? 200 : 422)->header('Cache-Control', 'no-store, private');
    }

    public function rename(Request $request, string $id): RedirectResponse
    {
        $fp = $this->fingerprint($request);
        $product = $this->productId($request->input('product'));
        $name = $request->input('name');
        $expected = $request->input('expected_name');

        return $this->result($this->gallery->rename($this->token($request), $fp, time(), $id, is_string($expected) ? $expected : '', is_string($name) ? $name : ''), $product);
    }

    public function link(Request $request, string $id, string $action): RedirectResponse
    {
        $fp = $this->fingerprint($request);
        $product = $this->productId($request->input('product'));

        return $this->result($this->gallery->changeLink($this->token($request), $fp, time(), $product, $id, $action), $product);
    }

    private function result(?string $message, string $product): RedirectResponse
    {
        if ($message === null) {
            abort(403);
        }

        return redirect('/management/gallery'.($product === '' ? '' : '?product='.$product))->with('media_message', $message === '' ? 'Saved successfully.' : $message)->header('Cache-Control', 'no-store, private');
    }
}
