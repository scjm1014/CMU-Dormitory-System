<div class="row g-3 mb-3">
    <label class="col-md-6">Transaction or cashier receipt reference
        <input name="transaction_reference" maxlength="160" value="{{ old('transaction_reference') }}" class="form-control" required>
    </label>
    <label class="col-md-6">Payment date
        <input name="payment_date" type="date" max="{{ now('Asia/Manila')->toDateString() }}" value="{{ old('payment_date', now('Asia/Manila')->toDateString()) }}" class="form-control" required>
    </label>
</div>
