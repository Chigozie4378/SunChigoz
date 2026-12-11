<?php

declare(strict_types=1);

namespace Modules\Catalogue\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Modules\Catalogue\Application\Catalogue;
use Modules\Catalogue\Domain\CatalogueInput;
use Modules\Identity\PublicApi\CatalogueAccess;

final readonly class CatalogueController
{
    public function __construct(private Catalogue $catalogue, private CatalogueAccess $access) {}

    private function token(Request $request): string
    {
        $token = $request->session()->get('scz.staff_token');

        return is_string($token) ? $token : '';
    }

    private function fingerprint(Request $request): string
    {
        $fp = $this->access->fingerprint($request);
        if ($fp === null) {
            abort(403);
        }

        return $fp;
    }

    public function index(Request $request): Response
    {
        $fp = $this->fingerprint($request);
        $q = $request->query('q', '');
        $search = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $page = $request->query('page', '1');
        $data = $this->catalogue->listing($this->token($request), $fp, time(), $search, is_string($page) && ctype_digit($page) ? max(1, min(100000, (int) $page)) : 1);
        if ($data === null) {
            abort(403);
        }

        return response()->view('catalogue.index', $data + ['search' => $search, 'attributeTypes' => CatalogueInput::ATTRIBUTES])->header('Cache-Control', 'no-store, private');
    }

    public function master(Request $request, string $kind): RedirectResponse
    {
        $result = $this->catalogue->master($this->token($request), $this->fingerprint($request), time(), $kind, $request->only(['master_code', 'name', 'category_kind']));

        return $this->result($result);
    }

    public function product(Request $request, ?string $id = null): RedirectResponse
    {
        $result = $this->catalogue->product($this->token($request), $this->fingerprint($request), time(), $request->only(['name', 'model', 'barcode', 'brand', 'category', 'attributes', 'reason', 'sku', 'type', 'divisible', 'serial_required', 'batch_tracking', 'base_unit', 'purchase_unit', 'sale_unit', 'purchase_factor', 'sale_factor', 'warranty_months', 'version']), $id);

        return $this->result($result);
    }

    public function quickProducts(Request $request): RedirectResponse
    {
        $fp = $this->fingerprint($request);
        $rows = $request->input('rows');
        $result = $this->catalogue->quickProducts($this->token($request), $fp, time(), $rows);
        $response = $this->result($result);
        if ($result !== '') {
            try {
                $response->withInput(['rows' => CatalogueInput::quickRows($rows)]);
            } catch (InvalidArgumentException) {
                // Invalid request shapes are not flashed back to the session.
            }
        }

        return $response;
    }

    private function result(?string $result): RedirectResponse
    {
        if ($result === null) {
            abort(403);
        }

        return redirect('/management/catalogue')->with('catalogue_message', $result === '' ? 'Saved successfully.' : $result)->header('Cache-Control', 'no-store, private');
    }
}
