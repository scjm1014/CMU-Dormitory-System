<x-portal-layout title="Dormitory bill">
    @php($showPaymentPanels = in_array($bill->status(), ['Pending', 'Overdue']) && (! auth()->user()->isManager() || $bill->payments->isNotEmpty()))
    <div @class(['resident-bill-panels' => $showPaymentPanels])>
    <section class="portal-panel p-4 mb-4">
        <a href="{{ route('bills.index') }}">All bills</a>
        <h1 class="h2 mt-2">{{ $bill->description }}</h1>
        <p>{{ $bill->student->name }} · {{ $bill->dormitory->name }}</p>
        <div class="row align-items-center">
            <dl class="col-md-8">
                <dt>Bill reference</dt><dd>{{ $bill->reference }}</dd>
                <dt>Amount</dt><dd class="student-portal-value">PHP {{ $bill->formattedAmount() }}</dd>
                <dt>Due date</dt><dd>{{ $bill->due_date->format('M j, Y') }}</dd>
                <dt>Status</dt><dd><x-student-record-status :status="$bill->status()" /></dd>
            </dl>
            <div class="col-md-4">
                <img src="{{ route('bills.qr', $bill) }}" width="140" height="140" alt="QR containing internal bill reference {{ $bill->reference }}">
                <p class="small mb-0">Internal bill reference QR</p>
            </div>
        </div>
    </section>
    @can('manage-dormitory')
        @if ($bill->payments->isEmpty())
            <section class="portal-panel p-4 mb-4">
                <h2 class="h5">Edit bill</h2>
                <form method="post" action="{{ route('manage.bills.update', $bill) }}" class="row g-3">
                    @csrf
                    @method('PATCH')
                    <label class="col-12">Description<input name="description" class="form-control" maxlength="200" value="{{ old('description', $bill->description) }}" required></label>
                    <label class="col-md-6">Amount in Philippine pesos<input name="amount" class="form-control" type="number" min=".01" step=".01" value="{{ old('amount', $bill->amount_centavos / 100) }}" required></label>
                    <label class="col-md-6">Due date<input name="due_date" class="form-control" type="date" value="{{ old('due_date', $bill->due_date->toDateString()) }}" required></label>
                    <div><button class="btn btn-primary">Save bill</button></div>
                </form>
            </section>
        @endif
    @endcan
    @if (in_array($bill->status(), ['Pending', 'Overdue']))
        <section class="portal-panel p-4 mb-4">
            @can('manage-dormitory')
                <h2 class="h5">Record a cashier payment</h2>
                <form method="post" action="{{ route('manage.bills.cashier', $bill) }}" class="mb-3">
                    @csrf
                    <x-payment-reference-fields />
                    <button class="btn btn-primary">Record cashier payment</button>
                </form>
                <form method="post" action="{{ route('manage.bills.remind', $bill) }}">
                    @csrf
                    <button class="btn btn-outline-success">Send payment reminder</button>
                </form>
            @else
                <h2 class="h5">Submit payment proof</h2>
                <p class="text-secondary small">Pay using an authorized method below. Submitted payment records are reviewed by staff.</p>
                @forelse ($methods as $method)
                    <details class="border-bottom py-2">
                        <summary>{{ \App\Models\PaymentMethod::LABELS[$method->code] }}</summary>
                        <p class="mt-2 preserve-line-breaks">{{ $method->instructions }}</p>
                        @if ($method->qr_path)
                            <img src="{{ route('bills.methods.image', [$bill, $method]) }}" width="180" alt="{{ \App\Models\PaymentMethod::LABELS[$method->code] }} payment QR">
                        @endif
                    </details>
                @empty
                    <p>Contact your dormitory manager for authorized payment instructions.</p>
                @endforelse
                @if ($methods->contains(fn ($method) => $method->code !== 'cashier'))
                    <form method="post" action="{{ route('bills.payments.submit', $bill) }}" enctype="multipart/form-data" class="mt-4">
                        @csrf
                        <label class="form-label d-block mb-3">Payment method
                            <select name="method" class="form-select" required>
                                @foreach ($methods->where('code', '<>', 'cashier') as $method)
                                    <option value="{{ $method->code }}">{{ \App\Models\PaymentMethod::LABELS[$method->code] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-payment-reference-fields />
                        <label class="d-block mb-3">Proof of payment (optional PDF, JPEG, or PNG, up to 4 MB)
                            <input name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control">
                        </label>
                        <button class="btn btn-primary">Submit for verification</button>
                    </form>
                @endif
            @endcan
        </section>
    @endif
    </div>
    <section class="portal-panel p-4">
        <h2 class="h5">Payment review &amp; history</h2>
        @forelse ($bill->payments as $payment)
            <article class="border-top py-3">
                <h3 class="h6">{{ \App\Models\PaymentMethod::LABELS[$payment->method] }} <x-student-record-status :status="$payment->status" /></h3>
                <p>{{ $payment->payment_date->format('M j, Y') }} · {{ $payment->transaction_reference }}</p>
                @if ($payment->proof_path)<p><a href="{{ route('payments.proof', $payment) }}">Download submitted proof</a></p>@endif
                @if ($payment->remarks)<p>{{ $payment->remarks }}</p>@endif
                @can('manage-dormitory')
                    @if ($payment->status === \App\Models\Payment::REVIEW)
                        <form method="post" action="{{ route('manage.payments.review', $payment) }}">
                            @csrf
                            @method('PATCH')
                            <label class="form-label d-block">Review notes (required for rejection)
                                <input name="remarks" maxlength="1500" class="form-control">
                            </label>
                            <button name="status" value="verified" class="btn btn-primary">Verify payment</button>
                            <button name="status" value="rejected" class="btn btn-outline-danger">Reject payment</button>
                        </form>
                    @endif
                @endcan
            </article>
        @empty
            <p class="mb-0">No payments have been recorded for this bill.</p>
        @endforelse
    </section>
</x-portal-layout>
