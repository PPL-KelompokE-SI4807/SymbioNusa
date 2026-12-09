<?php

namespace App\Http\Controllers;

use App\Enums\PaymentVerificationStatus;
use App\Http\Requests\IndexSellerInvoiceRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\VoidInvoiceRequest;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Services\Invoice\InvoiceService;
use App\Services\Invoice\SellerInvoiceList;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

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

    public function buyerIndex(Request $request): View
    {
        Gate::authorize('viewBuyerList', Invoice::class);

        $buyer = $request->user();
        $invoices = Invoice::query()
            ->whereHas('purchaseOrder', fn ($po) => $po->where('companies_id_buyer', $buyer->id_company))
            ->with(['purchaseOrder.seller', 'latestPayment'])
            ->withExists(['payments as has_valid_payment' => fn ($payment) => $payment
                ->where('status_verifikasi', PaymentVerificationStatus::VALID->value)])
            ->orderByDesc('id_invoice')
            ->paginate(20);

        return view('invoices.buyer-index', [
            'invoices' => $invoices,
            'canOpenPayments' => $buyer->role === 'BUYER',
            'today' => today('Asia/Jakarta')->toDateString(),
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

    public function download(Invoice $invoice): Response
    {
        Gate::authorize('download', $invoice);

        $invoice->load(['purchaseOrder.buyer', 'purchaseOrder.seller', 'purchaseOrder.rfqContract.listing', 'purchaseOrder.invoiceIssuance']);

        $number = preg_replace('/[^a-zA-Z0-9-]+/', '-', $invoice->nomor);
        $filename = 'invoice-'.(trim($number ?? '', '-') ?: $invoice->id_invoice).'.pdf';

        return Pdf::loadView('invoices.pdf', ['invoice' => $invoice, 'po' => $invoice->purchaseOrder])
            ->setPaper('a4')
            ->download($filename);
    }

    public function void(VoidInvoiceRequest $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        abort_unless(config('invoices.void_enabled'), 404);

        $service->void($invoice, $request->user(), $request->string('alasan')->toString());

        return back()->with('success', "Invoice {$invoice->nomor} berhasil di-void.");
    }

    public function store(StoreInvoiceRequest $request, InvoiceService $service): RedirectResponse
    {
        $po = PurchaseOrder::query()->findOrFail($request->integer('purchase_orders_id_purchase_order'));
        $seller = $request->user();
        $invoice = $service->issue($po, $seller);

        return to_route('seller.invoices.manage')->with('success', "Invoice {$invoice->nomor} berhasil diterbitkan.");
    }
}
