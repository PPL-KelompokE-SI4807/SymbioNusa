<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Services\Invoice\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function create(Request $request, InvoiceService $service): View
    {
        Gate::authorize('create', Invoice::class);

        return view('invoices.create', [
            ...$service->formData($request->user()),
            'selectedOrder' => $request->integer('po'),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['purchaseOrder.buyer', 'purchaseOrder.seller', 'purchaseOrder.rfqContract.listing', 'purchaseOrder.invoiceIssuance']);

        return view('invoices.show', ['invoice' => $invoice, 'po' => $invoice->purchaseOrder]);
    }

    public function store(StoreInvoiceRequest $request, InvoiceService $service): RedirectResponse
    {
        $po = PurchaseOrder::query()->findOrFail($request->integer('purchase_orders_id_purchase_order'));
        $seller = $request->user();
        $invoice = $service->issue($po, $seller);

        $redirect = $seller->role === 'SELLER'
            ? to_route('seller.invoices.index')
            : to_route('po.show', $po);

        return $redirect->with('success', "Invoice {$invoice->nomor} berhasil diterbitkan.");
    }
}
