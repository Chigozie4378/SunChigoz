<?php

declare(strict_types=1);

namespace Modules\Catalogue\Application;

use Illuminate\Support\Facades\DB;
use Modules\Catalogue\PublicApi\MediaAssociations;
use stdClass;

final class DatabaseMediaAssociations implements MediaAssociations
{
    public function changeMediaLink(stdClass $actor, string $product, stdClass $m, string $action, int $now): string
    {
        // All link changes for this product serialize on the permanent product row.
        $p = DB::table('cat_products')->where('public_id', $product)->lockForUpdate()->first();
        if ($p === null) {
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
        $this->recordMediaEvent($actor, 'product_media', (int) $p->id, $action, null, ['media_id' => (int) $m->id], $now);

        return '';
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $state
     */
    public function recordMediaEvent(stdClass $actor, string $entity, int $id, string $action, ?array $before, array $state, int $now): void
    {
        DB::table('cat_events')->insert(['actor_id' => $actor->employee_id, 'branch_id' => $actor->branch_id, 'entity_type' => $entity, 'entity_id' => $id, 'action' => $action, 'before_state' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR), 'after_state' => json_encode($state, JSON_THROW_ON_ERROR), 'reason' => null, 'occurred_at' => $now]);
    }
}
