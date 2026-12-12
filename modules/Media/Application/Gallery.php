<?php

declare(strict_types=1);

namespace Modules\Media\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Identity\PublicApi\CatalogueAccess;
use Modules\Media\Domain\MediaFiles;
use stdClass;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Throwable;

final readonly class Gallery
{
    public function __construct(private CatalogueAccess $access, private MediaFiles $files) {}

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
        if ($name === '' || mb_strlen($name) > 160 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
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
            $this->audit($actor, 'media', $id, 'create', ['name' => $name, 'digest' => $prepared['digest'], 'kind' => $prepared['kind']], time());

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
            // All link changes for this product serialize on the permanent product row.
            $p = DB::table('cat_products')->where('public_id', $product)->lockForUpdate()->first();
            $m = DB::table('media_assets')->where('public_id', $media)->first();
            if ($p === null || $m === null) {
                return 'Product or media is unavailable.';
            }
            $links = DB::table('cat_product_media')->where('product_id', $p->id);
            $link = (clone $links)->where('media_id', $m->id)->first();
            if ($action === 'attach') {
                if ($link !== null) {
                    return '';
                }
                if ((clone $links)->count() >= 30) {
                    return 'A product may have at most 30 media assets.';
                }
                $primary = $m->kind === 'image' && ! (clone $links)->where('is_primary', true)->exists();
                DB::table('cat_product_media')->insert(['product_id' => $p->id, 'media_id' => $m->id, 'is_primary' => $primary]);
            } elseif ($action === 'primary') {
                if ($link === null || $m->kind !== 'image') {
                    return 'Attach an image before making it primary.';
                }
                if ((bool) $link->is_primary) {
                    return '';
                }
                (clone $links)->update(['is_primary' => false]);
                (clone $links)->where('media_id', $m->id)->update(['is_primary' => true]);
            } elseif ($action === 'detach') {
                if ($link === null) {
                    return '';
                }
                (clone $links)->where('media_id', $m->id)->delete();
                if ((bool) $link->is_primary) {
                    $next = DB::table('cat_product_media as l')->join('media_assets as a', 'a.id', '=', 'l.media_id')->where('l.product_id', $p->id)->where('a.kind', 'image')->orderBy('l.media_id')->value('l.media_id');
                    if ($next !== null) {
                        (clone $links)->where('media_id', $next)->update(['is_primary' => true]);
                    }
                }
            } else {
                return 'Invalid media action.';
            }
            $this->audit($actor, 'product_media', (int) $p->id, $action, ['media_id' => (int) $m->id], $now);

            return '';
        }, 3);
    }

    /** @param array<string, mixed> $state */
    private function audit(stdClass $actor, string $entity, int $id, string $action, array $state, int $now): void
    {
        DB::table('cat_events')->insert(['actor_id' => $actor->employee_id, 'branch_id' => $actor->branch_id, 'entity_type' => $entity, 'entity_id' => $id, 'action' => $action, 'before_state' => null, 'after_state' => json_encode($state, JSON_THROW_ON_ERROR), 'reason' => null, 'occurred_at' => $now]);
    }
}
