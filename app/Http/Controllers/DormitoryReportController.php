<?php

namespace App\Http\Controllers;

use App\Exports\DormitoryReportExport;
use App\Models\Bill;
use App\Models\Dormitory;
use App\Models\DormitoryApplication;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\ResidentConcern;
use App\Models\Room;
use App\Models\RoomAssignment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class DormitoryReportController extends Controller
{
    private const TYPES = [
        'occupancy' => 'Dormitory occupancy and room availability',
        'residents' => 'Resident assignments',
        'applications' => 'Application records and statuses',
        'application_statistics' => 'Application statistics',
        'billing' => 'Billing and payment status',
        'payments' => 'Payment records',
        'maintenance' => 'Maintenance requests',
        'complaints' => 'Resident complaints',
    ];

    public function index(Request $request): Response|View
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(self::TYPES))],
            'dormitory_id' => ['nullable', 'integer', 'exists:dormitories,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
            'format' => ['nullable', Rule::in(['pdf', 'xlsx'])],
        ]);
        $type = $filters['type'] ?? 'occupancy';
        $format = $filters['format'] ?? null;
        $hall = isset($filters['dormitory_id']) ? Dormitory::findOrFail($filters['dormitory_id']) : null;
        [$columns, $rows] = match ($type) {
            'occupancy' => $this->occupancy($hall),
            'residents' => $this->residents($hall, $filters),
            'applications', 'application_statistics' => $this->applications($hall, $filters, $type === 'application_statistics'),
            'billing', 'payments' => $this->payments($hall, $filters, $type === 'billing'),
            'maintenance', 'complaints' => $this->concerns($hall, $filters, $type === 'maintenance' ? 'maintenance' : 'complaint'),
        };
        $title = self::TYPES[$type];
        $payload = compact('columns', 'rows', 'title', 'filters', 'hall', 'type');

        if ($format === null) {
            return view('reports.index', [
                ...$payload, 'halls' => Dormitory::orderBy('name')->get(), 'types' => self::TYPES,
            ]);
        }

        if ($format === 'xlsx' && ! extension_loaded('zip')) {
            return back()->withErrors(['format' => 'Enable the PHP ZIP extension in Laragon to download Excel reports.']);
        }
        $filename = 'cmu-'.$type.'-'.now('Asia/Manila')->toDateString().'.'.$format;
        $download = $format === 'pdf'
            ? Pdf::loadView('reports.pdf', $payload)->setPaper('a4', 'landscape')->download($filename)
            : Excel::download(new DormitoryReportExport($columns, $rows), $filename);

        DB::table('report_logs')->insert([
            'user_id' => $request->user()->id, 'type' => $type, 'format' => $format,
            'filters' => json_encode(collect($filters)->except('format')->all(), JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);

        return $download;
    }

    private function occupancy(?Dormitory $hall): array
    {
        $rooms = Room::with('dormitory')
            ->withCount([
                'beds as configured_beds' => fn ($query) => $query->where('is_active', true),
                'assignments as occupied_beds' => fn ($query) => $query->active(),
            ])->when($hall, fn ($query) => $query->where('dormitory_id', $hall->id))
            ->orderBy('dormitory_id')->orderBy('number')->get();

        return [
            ['Dormitory', 'Room', 'Room capacity', 'Active beds', 'Occupied', 'Available', 'Status'],
            $rooms->map(function (Room $room): array {
                $active = $room->is_active && $room->dormitory->is_active;

                return [$room->dormitory->name, $room->number, $room->capacity, $active ? $room->configured_beds : 0,
                    $room->occupied_beds, $active ? $room->configured_beds - $room->occupied_beds : 0, $active ? 'Active' : 'Inactive'];
            })->all(),
        ];
    }

    private function residents(?Dormitory $hall, array $filters): array
    {
        $query = RoomAssignment::with(['resident', 'bed.room.dormitory'])
            ->when($hall, fn ($query) => $query->whereHas('bed.room', fn ($room) => $room->where('dormitory_id', $hall->id)));
        $this->applyDates($query, $filters);

        return [
            ['Student', 'Dormitory', 'Room', 'Bed', 'Assigned', 'Ended'],
            $query->latest('id')->get()->map(fn (RoomAssignment $assignment): array => [
                $assignment->resident->name, $assignment->bed->room->dormitory->name,
                $assignment->bed->room->number, $assignment->bed->label,
                $assignment->created_at->timezone('Asia/Manila')->toDateString(),
                $assignment->ended_at?->timezone('Asia/Manila')->toDateString() ?? 'Active',
            ])->all(),
        ];
    }

    private function applications(?Dormitory $hall, array $filters, bool $summary): array
    {
        $query = DormitoryApplication::query()->when($hall, fn ($query) => $query->whereIn('id',
            RoomAssignment::whereHas('bed.room', fn ($room) => $room->where('dormitory_id', $hall->id))->select('dormitory_application_id')));
        $this->applyDates($query, $filters);

        if ($summary) {
            $counts = $query->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

            return [['Status', 'Applications'], collect(['submitted', 'approved', 'rejected'])->map(fn (string $status): array => [ucfirst($status), (int) ($counts[$status] ?? 0)])->all()];
        }

        return [
            ['Application', 'Student', 'Form version', 'Status', 'Submitted'],
            $query->with(['applicant', 'form'])->latest('id')->get()->map(fn (DormitoryApplication $application): array => [
                $application->id, $application->applicant->name, $application->form->version, ucfirst($application->status),
                $application->created_at->timezone('Asia/Manila')->toDateString(),
            ])->all(),
        ];
    }

    private function payments(?Dormitory $hall, array $filters, bool $bills): array
    {
        if ($bills) {
            $query = Bill::with(['dormitory', 'student', 'payments'])
                ->when($hall, fn ($query) => $query->where('dormitory_id', $hall->id));
            $this->applyDates($query, $filters);

            return [
                ['Bill reference', 'Dormitory', 'Student', 'Amount (PHP)', 'Due date', 'Status'],
                $query->latest('id')->get()->map(fn (Bill $bill): array => [
                    $bill->reference, $bill->dormitory->name, $bill->student->name,
                    $bill->amount_centavos / 100, $bill->due_date->toDateString(), $bill->status(),
                ])->all(),
            ];
        }

        $query = Payment::with(['bill.dormitory', 'bill.student'])
            ->when($hall, fn ($query) => $query->whereHas('bill', fn ($bill) => $bill->where('dormitory_id', $hall->id)));
        $query->when($filters['from'] ?? null, fn ($query, $date) => $query->where('payment_date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('payment_date', '<=', $date));

        return [
            ['Bill reference', 'Dormitory', 'Student', 'Amount (PHP)', 'Method', 'Status', 'Payment date'],
            $query->latest('id')->get()->map(fn (Payment $payment): array => [
                $payment->bill->reference, $payment->bill->dormitory->name, $payment->bill->student->name,
                $payment->bill->amount_centavos / 100, PaymentMethod::LABELS[$payment->method],
                ucfirst(str_replace('_', ' ', $payment->status)), $payment->payment_date->toDateString(),
            ])->all(),
        ];
    }

    private function concerns(?Dormitory $hall, array $filters, string $type): array
    {
        $query = ResidentConcern::with(['resident', 'assignment.bed.room.dormitory'])->where('type', $type)
            ->when($hall, fn ($query) => $query->whereHas('assignment.bed.room', fn ($room) => $room->where('dormitory_id', $hall->id)));
        $this->applyDates($query, $filters);

        return [
            ['Reference', 'Dormitory', 'Resident', 'Category', 'Priority', 'Status', 'Submitted', 'Resolved'],
            $query->latest('id')->get()->map(fn (ResidentConcern $concern): array => [
                $concern->id, $concern->assignment?->bed->room->dormitory->name ?? 'Unassigned', $concern->resident->name,
                $concern->category, ucfirst($concern->priority), ResidentConcern::STATUSES[$concern->status],
                $concern->created_at->timezone('Asia/Manila')->toDateString(),
                $concern->resolved_at?->timezone('Asia/Manila')->toDateString() ?? '',
            ])->all(),
        ];
    }

    private function applyDates(Builder $query, array $filters): void
    {
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'], 'Asia/Manila')->startOfDay()->utc());
        }
        if (isset($filters['to'])) {
            $query->where('created_at', '<', Carbon::parse($filters['to'], 'Asia/Manila')->addDay()->startOfDay()->utc());
        }
    }
}
