<x-portal-layout title="Billing and payments">
    @if ($manager)
    <header class="mb-4">
        <h1>Billing and payment verification</h1>
        <p class="text-secondary mb-0">Open a bill to review submitted proof, record cashier payments, or send a reminder.</p>
    </header>
    @endif
    <section class="portal-panel p-4 mb-4">
        @if ($manager)
            <h2 class="h5">Payment records</h2>
        @else
            <h1 class="h2">Billing and payments</h1>
        @endif
        @unless ($manager)
            <p class="text-secondary">Open a bill to view the amount due, payment instructions, and verification history.</p>
        @endunless
        @if ($manager)
            <a href="{{ route('manage.payment-methods.index') }}">Configure payment methods</a>
        @endif
        <div class="table-responsive mt-3">
            <table class="table align-middle">
                <thead><tr><th>Bill</th>@if ($manager)<th>Student</th>@endif<th>Dormitory</th><th>Amount</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($bills as $bill)
                    <tr>
                        <th scope="row"><a href="{{ route('bills.show', $bill) }}">{{ $bill->description }}</a><small class="d-block text-secondary fw-normal">{{ $bill->reference }}</small></th>
                        @if ($manager)<td>{{ $bill->student->name }}</td>@endif
                        <td>{{ $bill->dormitory->name }}</td>
                        <td>PHP {{ $bill->formattedAmount() }}</td>
                        <td>{{ $bill->due_date->format('M j, Y') }}</td>
                        <td><x-student-record-status :status="$bill->status()" /></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $manager ? 6 : 5 }}">No bills to display.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $bills->links('pagination::bootstrap-5') }}
    </section>
    @if ($manager)
        <section class="portal-panel p-4">
            <h2 class="h5">Issue a bill</h2>
            @if ($students->isNotEmpty() && $halls->isNotEmpty())
                <form method="post" action="{{ route('manage.bills.store') }}" class="row g-3">
                    @csrf
                    <label class="col-md-6">Student
                        <select name="user_id" class="form-select" required>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->name }} (#{{ $student->id }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-md-6">Dormitory
                        <select name="dormitory_id" class="form-select" required>
                            @foreach ($halls as $hall)
                                <option value="{{ $hall->id }}">{{ $hall->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="col-12">Description<input name="description" value="{{ old('description') }}" maxlength="200" class="form-control" required></label>
                    <label class="col-md-6">Amount in Philippine pesos<input name="amount" type="number" min=".01" step=".01" value="{{ old('amount') }}" class="form-control" required></label>
                    <label class="col-md-6">Due date<input name="due_date" type="date" value="{{ old('due_date') }}" class="form-control" required></label>
                    <div><button class="btn btn-primary">Issue bill</button></div>
                </form>
            @else
                <p class="mb-0">An active student and dormitory are required to issue a bill.</p>
            @endif
        </section>
    @endif
</x-portal-layout>
