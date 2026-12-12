<?php

declare(strict_types=1);

namespace Modules\Media\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Catalogue\PublicApi\MediaAssociations;
use Modules\Identity\PublicApi\CatalogueAccess;
use Modules\Media\Domain\MediaFiles;
use stdClass;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Throwable;

final readonly class Gallery
{
    public function __construct(private CatalogueAccess $access, private MediaFiles $files, private MediaAssociations $associations) {}

    /** @return array<string, mixed>|null */
    public function listing(string $token, string $fp, int $now, string $search, string $usage, string $kind, string $category, string $product, int $page): ?array
    {
        return DB::transaction(function () use ($token, $fp, $now, $search, $usage, $kind, $category, $product, $page): ?array {
            if ($this->access->authorize($token, $fp, $now) === null) {
                return null;
            }
            $selected = $product === '' ? null : DB::table('cat_products')->where('public_id', $product)->first(['id', 'public_id', 'name', 'sku']);
            $used = DB::table('cat_product_media')->select('media_id')->distinct();
            $query = DB::table('media_assets as m')->select('m.*')->selectSub(DB::table('cat_product_media as l')->whereColumn('l.media_id', 'm.id')->selectRaw('count(*)'), 'uses');
            if ($search !== '') {
                $query->where('m.name', 'like', '%'.$search.'%');
            }
            if ($usage === 'used') {
                $query->whereIn('m.id', clone $used);
            } elseif ($usage === 'unused') {
                $query->whereNotIn('m.id', clone $used);
            }
            if (in_array($kind, ['image', 'video'], true)) {
                $query->where('m.kind', $kind);
            }
            if ($category !== '') {
                $query->whereIn('m.id', DB::table('cat_product_media as l')->join('cat_products as p', 'p.id', '=', 'l.product_id')->where('p.category_id', $category)->select('l.media_id'));
            }
            $links = $selected === null ? collect() : DB::table('cat_product_media')->where('product_id', $selected->id)->get()->keyBy('media_id');
            $attached = $selected === null ? collect() : DB::table('cat_product_media as l')->join('media_assets as m', 'm.id', '=', 'l.media_id')->where('l.product_id', $selected->id)->orderByDesc('l.is_primary')->orderBy('m.name')->get(['m.*', 'l.is_primary']);
            $counts = DB::table('media_assets')->selectRaw('count(*) as total, sum(case when kind = ? then 1 else 0 end) as images, sum(case when kind = ? then 1 else 0 end) as videos', ['image', 'video'])->first();
            $usedCount = DB::table('media_assets')->whereIn('id', clone $used)->count();
            $usedImages = DB::table('media_assets')->where('kind', 'image')->whereIn('id', clone $used)->count();

            return ['assets' => $query->orderByDesc('m.id')->paginate(24, ['*'], 'page', $page)->appends(['q' => $search, 'usage' => $usage, 'kind' => $kind, 'category' => $category, 'product' => $product]), 'categories' => DB::table('cat_categories as c')->orderBy('c.name')->select('c.id', 'c.name')->selectSub(DB::table('cat_product_media as l')->join('cat_products as p', 'p.id', '=', 'l.product_id')->whereColumn('p.category_id', 'c.id')->selectRaw('count(distinct l.media_id)'), 'uses')->get(), 'selected' => $selected, 'links' => $links, 'attached' => $attached, 'total' => (int) ($counts->total ?? 0), 'images' => (int) ($counts->images ?? 0), 'videos' => (int) ($counts->videos ?? 0), 'usedCount' => $usedCount, 'usedImages' => $usedImages, 'videoAvailable' => MediaFiles::videoAvailable()];
        }, 3);
    }

    public function asset(string $token, string $fp, int $now, string $id): ?stdClass
    {
        return DB::transaction(function () use ($token, $fp, $now, $id): ?stdClass {
            if ($this->access->authorize($token, $fp, $now) === null) {
                return null;
            }

            return DB::table('media_assets')->where('public_id', $id)->first();
        }, 3);
    }

    public function mayWrite(string $token, string $fp, int $now): bool
    {
        return DB::transaction(fn (): bool => $this->access->authorize($token, $fp, $now, true) !== null, 3);
    }

    public function upload(string $token, string $fp, int $now, string $input, string $name): ?string
    {
        if (! $this->mayWrite($token, $fp, $now)) {
            return null;
        }
        $name = trim($name);
        if ($name === '' || preg_match('//u', $name) !== 1 || mb_strlen($name) > 160 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            return 'Enter a media name of up to 160 characters.';
        }
        // CPU/IO work is outside database locks. Recheck the live session before committing metadata.
        try {
            $prepared = $this->files->prepare($input);
        } catch (Throwable $e) {
            if ($e instanceof InvalidArgumentException) {
                return $e->getMessage();
            }
            if ($e instanceof ProcessTimedOutException) {
                return 'Video processing timed out. Prepare a shorter or smaller clip first.';
            }
            throw $e;
        }

        return DB::transaction(function () use ($token, $fp, $now, $name, $prepared): ?string {
            $actor = $this->access->authorize($token, $fp, max($now, time()), true);
            if ($actor === null) {
                return null;
            }
            if (DB::table('media_assets')->where('digest', $prepared['digest'])->exists()) {
                return 'This optimized asset is already in the gallery. Reuse the existing asset.';
            }
            $id = DB::table('media_assets')->insertGetId($prepared + ['public_id' => bin2hex(random_bytes(16)), 'name' => $name, 'created_by' => $actor->employee_id, 'created_at' => time()]);
            $this->associations->recordMediaEvent($actor, 'media', $id, 'create', null, ['name' => $name, 'digest' => $prepared['digest'], 'kind' => $prepared['kind']], time());

            return '';
        }, 3);
    }

    public function rename(string $token, string $fp, int $now, string $id, string $expected, string $name): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $id, $expected, $name): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $name = trim($name);
            if ($name === '' || preg_match('//u', $name) !== 1 || mb_strlen($name) > 160 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
                return 'Enter a media name of up to 160 characters.';
            }
            $asset = DB::table('media_assets')->where('public_id', $id)->lockForUpdate()->first();
            if ($asset === null) {
                return 'Media is unavailable.';
            }
            if ($asset->name !== $expected) {
                return 'The name has changed. Refresh and try again.';
            }
            if ($asset->name === $name) {
                return '';
            }
            DB::table('media_assets')->where('id', $asset->id)->update(['name' => $name]);
            $this->associations->recordMediaEvent($actor, 'media', (int) $asset->id, 'rename', ['name' => $asset->name], ['name' => $name], $now);

            return '';
        }, 3);
    }

    public function changeLink(string $token, string $fp, int $now, string $product, string $media, string $action): ?string
    {
        return DB::transaction(function () use ($token, $fp, $now, $product, $media, $action): ?string {
            $actor = $this->access->authorize($token, $fp, $now, true);
            if ($actor === null) {
                return null;
            }
            $m = DB::table('media_assets')->where('public_id', $media)->first();
            if ($m === null) {
                return 'Product or media is unavailable.';
            }

            return $this->associations->changeMediaLink($actor, $product, $m, $action, $now);
        }, 3);
    }
}
