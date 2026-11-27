<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Dormitory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Notifications\DormitoryUpdate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Generator;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $manager = $request->user()->isManager();
        $bills = Bill::with(['student', 'dormitory', 'payments'])
            ->when(! $manager, fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest('id')->paginate(20);
        $students = $manager ? User::where('is_active', true)->whereIn('role', [User::APPLICANT, User::RESIDENT])->orderBy('name')->get(['id', 'name']) : collect();
        $halls = $manager ? Dormitory::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();

        return view('payments.index', compact('manager', 'bills', 'students', 'halls'));
    }

    public function createBill(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('is_active', true)->whereIn('role', [User::APPLICANT, User::RESIDENT]))],
            'dormitory_id' => ['required', Rule::exists('dormitories', 'id')->where('is_active', true)],
            ...$this->billRules(),
        ]);
        $bill = DB::transaction(function () use ($data, $request): Bill {
            $bill = Bill::create([
                'user_id' => $data['user_id'], 'dormitory_id' => $data['dormitory_id'], 'description' => $data['description'],
                'amount_centavos' => (int) round((float) $data['amount'] * 100), 'due_date' => $data['due_date'],
                'reference' => 'CMU-'.strtoupper(bin2hex(random_bytes(10))),
                'created_by' => $request->user()->id,
            ]);
            DormitoryUpdate::record($bill->student, 'A dormitory bill was issued', route('bills.show', $bill, false));

            return $bill;
        });

        return to_route('bills.show', $bill)->with('status', 'Bill issued.');
    }

    public function updateBill(Request $request, Bill $bill): RedirectResponse
    {
        $data = $request->validate($this->billRules());
        DB::transaction(function () use ($bill, $data): void {
            $bill = Bill::query()->lockForUpdate()->findOrFail($bill->id);
            if ($bill->payments()->exists()) {
                throw ValidationException::withMessages(['amount' => 'A bill with payment history cannot be edited.']);
            }
            $bill->update([
                'description' => $data['description'],
                'amount_centavos' => (int) round((float) $data['amount'] * 100),
                'due_date' => $data['due_date'],
            ]);
            DormitoryUpdate::record($bill->student, 'A dormitory bill was updated', route('bills.show', $bill, false));
        }, 3);

        return back()->with('status', 'Bill updated.');
    }

    public function show(Request $request, Bill $bill): View
    {
        $this->authorizeBill($request, $bill);
        $bill->load(['payments', 'student', 'dormitory']);
        $methods = PaymentMethod::where('is_active', true)->orderBy('code')->get();

        return view('payments.show', compact('bill', 'methods'));
    }

    public function referenceQr(Request $request, Bill $bill): Response
    {
        $this->authorizeBill($request, $bill);

        return response((string) (new Generator)->format('svg')->size(180)->margin(1)->generate($bill->reference), 200, [
            'Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function submit(Request $request, Bill $bill): RedirectResponse
    {
        abort_unless($request->user()->id === $bill->user_id, 404);
        $data = $request->validate([
            'method' => ['required', Rule::exists('payment_methods', 'code')->where(fn ($query) => $query->where('is_active', true)->where('code', '<>', 'cashier'))],
            'proof' => ['nullable', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max('4mb')],
            ...$this->referenceRules(),
        ]);
        $this->recordPayment($request, $bill, $data, false);

        return back()->with('status', 'Payment submitted for verification.');
    }

    public function cashier(Request $request, Bill $bill): RedirectResponse
    {
        $data = $request->validate($this->referenceRules());
        $this->recordPayment($request, $bill, [...$data, 'method' => 'cashier'], true);

        return back()->with('status', 'Cashier payment recorded and verified.');
    }

    public function review(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Payment::VERIFIED, Payment::REJECTED])],
            'remarks' => ['nullable', 'string', 'max:1500', 'required_if:status,rejected'],
        ]);
        DB::transaction(function () use ($request, $payment, $data): void {
            $bill = Bill::query()->lockForUpdate()->findOrFail($payment->bill_id);
            $payment = $bill->payments()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== Payment::REVIEW) {
                throw ValidationException::withMessages(['status' => 'This payment already has a decision.']);
            }
            $payment->update([
                'status' => $data['status'], 'remarks' => $data['remarks'] ?? null,
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            ]);
            DormitoryUpdate::record($bill->student, 'Dormitory payment '.$data['status'], route('bills.show', $bill, false));
        }, 3);

        return back()->with('status', 'Payment decision recorded.');
    }

    public function remind(Bill $bill): RedirectResponse
    {
        $bill->load('payments');
        abort_if($bill->status() === 'Verified', 422);
        DormitoryUpdate::record($bill->student, 'Dormitory payment reminder', route('bills.show', $bill, false));

        return back()->with('status', 'Payment reminder sent to the notification center.');
    }

    public function proof(Request $request, Payment $payment): StreamedResponse
    {
        $this->authorizeBill($request, $payment->bill);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path);
    }

    public function methods(): View
    {
        return view('payments.methods', ['methods' => PaymentMethod::all()->keyBy('code')]);
    }

    public function saveMethod(Request $request, string $method): RedirectResponse
    {
        abort_unless(isset(PaymentMethod::LABELS[$method]), 404);
        $data = $request->validate([
            'instructions' => ['required_if:is_active,1', 'nullable', 'string', 'max:2000'],
            'qr_image' => ['nullable', File::types(['jpg', 'jpeg', 'png'])->max('4mb')],
            'is_active' => ['required', 'boolean'],
        ]);
        $existing = PaymentMethod::firstOrNew(['code' => $method]);
        $data['qr_path'] = $request->file('qr_image')?->store('payment-instructions', 'local') ?: $existing->qr_path;
        unset($data['qr_image']);
        $existing->fill($data)->save();

        return back()->with('status', 'Payment instructions updated.');
    }

    public function methodImage(Request $request, Bill $bill, PaymentMethod $method): StreamedResponse
    {
        $this->authorizeBill($request, $bill);
        abort_unless(($method->is_active || $request->user()->isManager()) && $method->qr_path && Storage::disk('local')->exists($method->qr_path), 404);

        return Storage::disk('local')->response($method->qr_path);
    }

    private function recordPayment(Request $request, Bill $bill, array $data, bool $cashier): void
    {
        $path = null;
        try {
            DB::transaction(function () use ($request, $bill, $data, $cashier, &$path): void {
                $bill = Bill::query()->lockForUpdate()->findOrFail($bill->id);
                if ($bill->payments()->whereIn('status', [Payment::REVIEW, Payment::VERIFIED])->exists()) {
                    throw ValidationException::withMessages(['transaction_reference' => 'This bill is already paid or is awaiting verification.']);
                }
                if ($request->hasFile('proof')) {
                    $path = $request->file('proof')->store('payment-proofs', 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['proof' => 'The attachment could not be saved.']);
                    }
                }
                $bill->payments()->create([
                    'recorded_by' => $request->user()->id, 'method' => $data['method'],
                    'status' => $cashier ? Payment::VERIFIED : Payment::REVIEW,
                    'transaction_reference' => $data['transaction_reference'],
                    'reference_digest' => hash('sha256', mb_strtolower($data['transaction_reference'])),
                    'payment_date' => $data['payment_date'], 'proof_path' => $path,
                    'reviewed_by' => $cashier ? $request->user()->id : null, 'reviewed_at' => $cashier ? now() : null,
                ]);
                DormitoryUpdate::record($bill->student, $cashier ? 'Cashier payment verified' : 'Payment submitted for verification', route('bills.show', $bill, false));
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['transaction_reference' => 'This reference is already in use for this payment method.']);
            }

            throw $error;
        }
    }

    private function authorizeBill(Request $request, Bill $bill): void
    {
        abort_unless($request->user()->isManager() || $request->user()->id === $bill->user_id, 404);
    }

    private function referenceRules(): array
    {
        return [
            'transaction_reference' => ['required', 'string', 'max:160'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Manila')->toDateString()],
        ];
    }

    private function billRules(): array
    {
        return [
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:0.01', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/D'],
            'due_date' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
