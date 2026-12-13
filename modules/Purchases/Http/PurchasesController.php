<?php

declare(strict_types=1);

namespace Modules\Purchases\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Identity\PublicApi\PurchaseAccess;
use Modules\Purchases\Application\Purchases;
use Modules\Purchases\Domain\PurchaseInput;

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
        $supplier = $request->query('supplier_filter');
        $data = $this->purchases->listing($this->token($request), $fp, time(), is_string($draft) && preg_match('/^[a-f0-9]{32}$/D', $draft) ? $draft : '', is_string($supplier) && preg_match('/^[a-f0-9]{32}$/D', $supplier) ? $supplier : '');
        if ($data === null) {
            abort(403);
        }

        $entry = $this->entryInput($request->session()->get('purchase_entry'));

        return response()->view('purchases.index', $data + [
            'entryRows' => $entry['rows'],
            'entryRowCount' => max(10, count($entry['rows'])),
            'entrySupplier' => $entry['supplier'],
            'entryReference' => $entry['reference'],
        ])->header('Cache-Control', 'no-store, private');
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
        $input = $request->only(['supplier', 'reference', 'request_key', 'rows']) + ['row_count' => $request->input('row_count')];
        $message = $this->purchases->draft($this->token($request), $this->fingerprint($request), time(), $input);
        $response = $this->result($message);
        if ($message !== '') {
            $response->with('purchase_entry', $this->entryInput($input));
        }

        return $response;
    }

    /** Preserve bounded display-only form values after a rejected save; never flash tokens or arbitrary input.
     *
     * @return array{supplier: string, reference: string, rows: list<array{identifier: string, quantity: string, cost: string}>}
     */
    private function entryInput(mixed $input): array
    {
        $input = is_array($input) ? $input : [];
        $safe = static fn (mixed $value, int $limit): string => is_string($value) && preg_match('//u', $value) === 1 ? mb_substr($value, 0, $limit) : '';
        $rows = [];
        if (is_array($input['rows'] ?? null)) {
            foreach (array_slice($input['rows'], 0, PurchaseInput::MAX_ROWS) as $row) {
                if (is_array($row)) {
                    $rows[] = ['identifier' => $safe($row['identifier'] ?? null, 120), 'quantity' => $safe($row['quantity'] ?? null, 20), 'cost' => $safe($row['cost'] ?? null, 20)];
                }
            }
        }

        return ['supplier' => $safe($input['supplier'] ?? null, 32), 'reference' => $safe($input['reference'] ?? null, 100), 'rows' => $rows];
    }

    private function result(?string $message): RedirectResponse
    {
        if ($message === null) {
            abort(403);
        }

        return redirect('/management/purchases')->with('purchase_message', $message === '' ? 'Saved successfully. No stock or financial posting performed.' : $message)->header('Cache-Control', 'no-store, private');
    }
}
