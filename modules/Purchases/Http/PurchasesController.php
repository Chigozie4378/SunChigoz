<?php

declare(strict_types=1);

namespace Modules\Purchases\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\PublicApi\PurchaseAccess;
use Modules\Purchases\Application\Purchases;

final readonly class PurchasesController
{
    public function __construct(private Purchases $purchases, private PurchaseAccess $access) {}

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

    public function index(Request $request): Response
    {
        $fp = $this->fingerprint($request);
        $draft = $request->query('draft');
        $data = $this->purchases->listing($this->token($request), $fp, time(), is_string($draft) && preg_match('/^[a-f0-9]{32}$/D', $draft) ? $draft : '');
        if ($data === null) {
            abort(403);
        }

        return response()->view('purchases.index', $data)->header('Cache-Control', 'no-store, private');
    }

    public function search(Request $request): JsonResponse
    {
        $fp = $this->fingerprint($request);
        $query = $request->query('q');
        $data = $this->purchases->search($this->token($request), $fp, time(), is_string($query) ? mb_substr(trim($query), 0, 100) : '');
        if ($data === null) {
            abort(403);
        }

        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }

    public function supplier(Request $request, string $id = ''): RedirectResponse
    {
        return $this->result($this->purchases->supplier($this->token($request), $this->fingerprint($request), time(), $request->only(['name', 'email', 'phone', 'address', 'version']), $id));
    }

    public function draft(Request $request): RedirectResponse
    {
        return $this->result($this->purchases->draft($this->token($request), $this->fingerprint($request), time(), $request->only(['supplier', 'reference', 'request_key', 'rows'])));
    }

    private function result(?string $message): RedirectResponse
    {
        if ($message === null) {
            abort(403);
        }

        return redirect('/management/purchases')->with('purchase_message', $message === '' ? 'Saved successfully. No stock or financial posting performed.' : $message)->header('Cache-Control', 'no-store, private');
    }
}
