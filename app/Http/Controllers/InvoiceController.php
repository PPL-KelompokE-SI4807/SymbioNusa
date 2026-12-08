<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexSellerInvoiceRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Services\Invoice\InvoiceService;
use App\Services\Invoice\SellerInvoiceList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function sellerIndex(IndexSellerInvoiceRequest $request, SellerInvoiceList $list): View
    {
        $seller = $request->user();
        $companyId = (int) $seller->id_company;
        $search = $request->string('q')->trim()->toString();
        $status = $request->filled('status') ? $request->string('status')->toString() : null;
        $buyer = $request->filled('buyer') ? $request->integer('buyer') : null;
        $period = $request->filled('period') ? $request->string('period')->toString() : null;

        $today = today('Asia/Jakarta')->toImmutable();

        return view('invoices.seller-index', [
            'today' => $today->toDateString(),
            'aging' => $list->aging($companyId, $today),
            'invoices' => $list->paginate($companyId, $search, $status, $buyer, $period),
            'buyers' => $list->buyers($companyId),
            'query' => $search,
            'statusFilter' => $status,
            'buyerFilter' => $buyer,
            'periodFilter' => $period,
            'canOpenPaymentQueue' => $seller->role === 'SELLER',
        ]);
    }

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

        return to_route('seller.invoices.manage')->with('success', "Invoice {$invoice->nomor} berhasil diterbitkan.");
    }
}
