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
        $group = $request->query('group_filter');
        $data = $this->purchases->listing($this->token($request), $fp, time(), is_string($draft) && preg_match('/^[a-f0-9]{32}$/D', $draft) ? $draft : '', is_string($supplier) && preg_match('/^[a-f0-9]{32}$/D', $supplier) ? $supplier : '', is_string($group) && preg_match('/^[a-f0-9]{32}$/D', $group) ? $group : '');
        if ($data === null) {
            abort(403);
        }

        $editing = $request->query('edit') === '1' && $data['selected'] !== null && $data['selected']->status === 'draft';
        $stored = $request->session()->get('purchase_entry');
        if (is_array($stored) && (($stored['edit_id'] ?? '') !== ($editing ? $draft : '') || ($request->query('edit') === '1' && ! $editing))) {
            $stored = null;
        }
        if (! is_array($stored) && $editing) {
            $selected = $data['selected'];
            $supplier = $data['suppliers']->firstWhere('id', $selected->supplier_id);
            $group = $data['groups']->firstWhere('id', $selected->group_id);
            $stored = ['supplier' => $supplier?->public_id, 'reference' => $selected->reference, 'group' => $group?->public_id, 'invoice_date' => $selected->invoice_date, 'discount_amount' => (string) $selected->discount_amount, 'tax_amount' => (string) $selected->tax_amount, 'version' => (string) $selected->version, 'rows' => $data['lines']->map(static fn ($line): array => ['identifier' => (string) $line->product_name, 'selected_sku' => (string) $line->sku, 'quantity' => (string) $line->billed_qty, 'cost' => (string) $line->unit_cost])->all()];
        }
        $entry = $this->entryInput($stored);
        if (! is_array($stored)) {
            $entry['group'] = $data['groupFilter'];
        }

        return response()->view('purchases.index', $data + [
            'entryRows' => $entry['rows'],
            'entryRowCount' => max(10, count($entry['rows'])),
            'entrySupplier' => $entry['supplier'],
            'entryReference' => $entry['reference'],
            'entry' => $entry,
            'editing' => $editing,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function pricing(Request $request): Response
    {
        $data = $this->purchases->pricingAccount($this->token($request), $this->fingerprint($request), time());
        if ($data === null) {
            abort(403);
        }

        return response()->view('purchases.pricing', $data)->header('Cache-Control', 'no-store, private');
    }

    public function saveCostVersion(Request $request, string $id): RedirectResponse
    {
        return $this->result($this->purchases->saveCostVersion($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['version', 'reason', 'confirm'])), '?group_filter='.$id.'#purchase-cost-preview');
    }

    public function acknowledgeCost(Request $request, string $id): RedirectResponse
    {
        return $this->pricingResult($this->purchases->acknowledgeCost($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['reason'])));
    }

    public function proposePrices(Request $request, string $id): RedirectResponse
    {
        return $this->pricingResult($this->purchases->proposePrices($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['bulk', 'wholesale', 'retail', 'version', 'reason', 'confirm'])));
    }

    public function publishPrices(Request $request, string $id): RedirectResponse
    {
        return $this->pricingResult($this->purchases->publishPrices($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['version', 'reason', 'confirm', 'code'])), 'Central price version published. Sales integration remains disabled.');
    }

    private function pricingResult(?string $message, string $success = 'Saved for internal review. No selling price published.'): RedirectResponse
    {
        if ($message === null) {
            abort(403);
        }

        return redirect('/management/purchases/pricing')->with('purchase_message', $message === '' ? $success : $message)->header('Cache-Control', 'no-store, private');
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

    public function createProduct(Request $request): JsonResponse
    {
        $data = $this->purchases->createProduct($this->token($request), $this->fingerprint($request), time(), $request->only(['name', 'model', 'barcode', 'sku', 'category', 'brand', 'base_unit', 'purchase_unit', 'sale_unit', 'purchase_factor', 'sale_factor', 'divisible', 'serial_required', 'batch_tracking', 'warranty_months', 'reason', 'attributes']));
        if ($data === null) {
            abort(403);
        }

        return response()->json($data, $data['message'] === '' ? 201 : 422)->header('Cache-Control', 'no-store, private');
    }

    public function group(Request $request): RedirectResponse
    {
        return $this->result($this->purchases->group($this->token($request), $this->fingerprint($request), time(), $request->only(['vehicle', 'arrival_date', 'warehouse', 'request_key'])));
    }

    public function expense(Request $request, string $id): RedirectResponse
    {
        return $this->result($this->purchases->expense($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['kind', 'description', 'amount', 'request_key'])), '?group_filter='.$id.'#purchase-expenses');
    }

    public function reviewReceipt(Request $request, string $id): RedirectResponse
    {
        return $this->result($this->purchases->reviewReceipt($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['version', 'physical_total', 'supplier_error', 'reason', 'confirm'])), '?draft='.$id.'#purchase-history');
    }

    public function receive(Request $request, string $id): RedirectResponse
    {
        return $this->result($this->purchases->receive($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['version', 'warehouse', 'lines', 'reason', 'confirm'])), '?draft='.$id.'#purchase-receiving');
    }

    public function transitionGroup(Request $request, string $id, string $action): RedirectResponse
    {
        return $this->result($this->purchases->transitionGroup($this->token($request), $this->fingerprint($request), time(), $id, $action, $request->only(['version', 'reason', 'confirm'])), '?group_filter='.$id.'#purchase-expenses');
    }

    public function cancel(Request $request, string $id): RedirectResponse
    {
        return $this->result($this->purchases->cancel($this->token($request), $this->fingerprint($request), time(), $id, $request->only(['version', 'reason'])), '?draft='.$id.'#purchase-history');
    }

    public function draft(Request $request, string $id = ''): RedirectResponse
    {
        $input = $request->only(['supplier', 'reference', 'request_key', 'rows', 'group', 'invoice_date', 'discount_amount', 'tax_amount', 'version', 'identity_hints']) + ['row_count' => $request->input('row_count')];
        $message = $this->purchases->draft($this->token($request), $this->fingerprint($request), time(), $input, $id);
        $response = $this->result($message, $id === '' ? '' : '?draft='.$id.($message === '' ? '#purchase-history' : '&edit=1#purchase-entry'));
        if ($message !== '') {
            $response->with('purchase_entry', $this->entryInput($input) + ['edit_id' => $id]);
        }

        return $response;
    }

    /** Preserve bounded display-only form values after a rejected save; never flash tokens or arbitrary input.
     *
     * @return array{supplier: string, reference: string, group: string, invoice_date: string, discount_amount: string, tax_amount: string, version: string, rows: list<array{identifier: string, quantity: string, cost: string, model: string, brand: string, by_name: bool, selected_sku?: string}>}
     */
    private function entryInput(mixed $input): array
    {
        $input = is_array($input) ? $input : [];
        $safe = static fn (mixed $value, int $limit): string => is_string($value) && preg_match('//u', $value) === 1 ? mb_substr($value, 0, $limit) : '';
        $rows = [];
        if (is_array($input['rows'] ?? null)) {
            try {
                $hints = PurchaseInput::identityHints($input['identity_hints'] ?? null, count($input['rows']));
            } catch (\InvalidArgumentException) {
                $hints = [];
            }
            foreach (array_slice($input['rows'], 0, PurchaseInput::MAX_ROWS) as $index => $row) {
                if (is_array($row)) {
                    $rows[] = ['identifier' => $safe($row['identifier'] ?? null, 160), 'quantity' => $safe($row['quantity'] ?? null, 20), 'cost' => $safe($row['cost'] ?? null, 20)] + ($hints[$index] ?? ['model' => $safe($row['model'] ?? null, 120), 'brand' => $safe($row['brand'] ?? null, 120), 'by_name' => is_bool($row['by_name'] ?? null) ? $row['by_name'] : $safe($row['identifier'] ?? null, 160) === '', 'selected_sku' => $safe($row['selected_sku'] ?? null, 80)]);
                }
            }
        }

        return ['supplier' => $safe($input['supplier'] ?? null, 32), 'reference' => $safe($input['reference'] ?? null, 100), 'group' => $safe($input['group'] ?? null, 32), 'invoice_date' => $safe($input['invoice_date'] ?? null, 10), 'discount_amount' => $safe($input['discount_amount'] ?? null, 20), 'tax_amount' => $safe($input['tax_amount'] ?? null, 20), 'version' => $safe($input['version'] ?? null, 20), 'rows' => $rows];
    }

    private function result(?string $message, string $suffix = ''): RedirectResponse
    {
        if ($message === null) {
            abort(403);
        }

        return redirect('/management/purchases'.$suffix)->with('purchase_message', $message === '' ? 'Saved successfully. No stock or financial posting performed.' : $message)->header('Cache-Control', 'no-store, private');
    }
}
