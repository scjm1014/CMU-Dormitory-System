<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateRoommateRecommendations;
use App\Models\ApplicationForm;
use App\Models\Dormitory;
use App\Models\DormitoryApplication;
use App\Models\QuestionnaireResponse;
use App\Models\User;
use App\Notifications\DormitoryUpdate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DormitoryApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $applications = DormitoryApplication::query()->whereBelongsTo($request->user(), 'applicant')
            ->latest('id')->paginate(15);

        return view('applications.index', compact('applications'));
    }

    public function create(): View
    {
        $form = ApplicationForm::where('version', '>', 0)->latest('version')->first();

        return view('applications.create', compact('form'));
    }

    public function store(Request $request): RedirectResponse
    {
        $formId = $request->validate(['form_id' => ['required', 'integer', 'min:1']])['form_id'];
        $form = ApplicationForm::where('version', '>', 0)->findOrFail($formId);
        $validated = $request->validate($this->rules($form));

        $paths = [];
        try {
            $application = DB::transaction(function () use ($form, $request, $validated, &$paths): DormitoryApplication {
                ApplicationForm::where('version', 0)->lockForUpdate()->sole();
                if ($form->id !== ApplicationForm::where('version', '>', 0)->latest('version')->value('id')) {
                    throw ValidationException::withMessages(['form_id' => 'The form was updated. Start a new application using the published version.']);
                }

                $applicant = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($applicant->is_active && $applicant->role === User::APPLICANT, 403);

                $applications = DormitoryApplication::query()->whereBelongsTo($applicant, 'applicant');
                if ((clone $applications)->whereIn('status', [DormitoryApplication::SUBMITTED, DormitoryApplication::APPROVED])->exists()) {
                    throw ValidationException::withMessages(['form_id' => 'You already have a submitted or approved application.']);
                }

                $answers = $validated['answers'] ?? [];
                foreach ($answers as &$answer) {
                    if ($answer instanceof UploadedFile) {
                        $path = $answer->store('application-proofs', 'local');
                        if ($path === false) {
                            throw ValidationException::withMessages(['answers' => 'The attachment could not be saved. Try uploading it again.']);
                        }
                        $paths[] = $path;
                        $answer = $path;
                    }
                }
                unset($answer);

                $application = new DormitoryApplication([
                    'application_form_id' => $form->id,
                    'status' => DormitoryApplication::SUBMITTED,
                    'answers' => $answers,
                ]);
                $application->applicant()->associate($applicant);
                $application->save();

                foreach ($validated['preferences'] as $criterion => $response) {
                    $importance = $response['importance'];
                    unset($response['importance']);
                    $application->questionnaire()->create(compact('criterion', 'response', 'importance'));
                }

                $application->history()->create(['actor_id' => $applicant->id, 'status' => $application->status]);
                DormitoryUpdate::record($applicant, 'Dormitory application submitted', route('applications.show', $application, false));

                return $application;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($paths);

            throw $error;
        }

        return to_route('applications.show', $application)->with('status', 'Application submitted.');
    }

    public function show(Request $request, DormitoryApplication $application): View
    {
        $this->authorizeRead($request, $application);
        $application->load(['applicant', 'form', 'history', 'questionnaire']);
        $halls = $request->user()->isManager() && $application->status === DormitoryApplication::SUBMITTED
            ? Dormitory::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('applications.show', compact('application', 'halls'));
    }

    public function attachment(Request $request, DormitoryApplication $application, string $question): StreamedResponse
    {
        $this->authorizeRead($request, $application);
        $definition = collect($application->form->sections)->flatMap(fn (array $section): array => $section['questions'])
            ->firstWhere('id', $question);
        $path = $application->answers[$question] ?? null;
        abort_unless(($definition['type'] ?? null) === 'file' && is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function reviewQueue(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['submitted', 'approved', 'rejected'])]])['status'] ?? null;
        $applications = DormitoryApplication::with('applicant')->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return view('applications.queue', compact('applications', 'status'));
    }

    public function decide(Request $request, DormitoryApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([DormitoryApplication::APPROVED, DormitoryApplication::REJECTED])],
            'remarks' => ['nullable', 'string', 'max:2000', 'required_if:status,rejected'],
            'recommendation_dormitory_id' => ['nullable', 'integer', Rule::exists('dormitories', 'id')->where('is_active', true)],
        ]);

        DB::transaction(function () use ($data, $request, $application): void {
            $application = DormitoryApplication::query()->lockForUpdate()->findOrFail($application->id);
            if ($application->status !== DormitoryApplication::SUBMITTED) {
                throw ValidationException::withMessages(['status' => 'This application has already received a decision.']);
            }
            $hall = null;
            if ($data['status'] === DormitoryApplication::APPROVED) {
                $hall = $data['recommendation_dormitory_id'] ?? Dormitory::where('is_active', true)
                    ->where('name', $application->answers['hall'] ?? null)->value('id');
            }
            $application->update(['status' => $data['status'], 'recommendation_dormitory_id' => $hall]);
            $application->history()->create([
                'actor_id' => $request->user()->id,
                'status' => $data['status'],
                'remarks' => $data['remarks'] ?? null,
            ]);
            DormitoryUpdate::record($application->applicant, 'Dormitory application '.$data['status'], route('applications.show', $application, false));
            if ($hall) {
                GenerateRoommateRecommendations::dispatch((int) $hall, $request->user()->id)->afterCommit();
            }
        }, 3);

        return to_route('applications.show', $application)->with('status', 'Application decision recorded.');
    }

    private function authorizeRead(Request $request, DormitoryApplication $application): void
    {
        abort_unless($request->user()->isManager() || $request->user()->id === $application->user_id, 404);
    }

    private function rules(ApplicationForm $form): array
    {
        $questions = collect($form->sections)->flatMap(fn (array $section): array => $section['questions'])
            ->whereStrict('enabled', true)->keyBy('id');
        $rules = [
            'answers' => ['sometimes', $questions->isEmpty() ? 'array' : 'array:'.$questions->keys()->implode(',')],
            'preferences' => ['required', 'array:'.implode(',', array_keys(QuestionnaireResponse::CRITERIA))],
        ];

        foreach ($questions as $id => $question) {
            $presence = $question['required'] ? 'required' : 'nullable';
            $rules["answers.$id"] = [$presence, ...match ($question['type']) {
                'text' => ['string', 'max:255'],
                'textarea' => ['string', 'max:3000'],
                'number' => ['numeric'],
                'date' => ['date_format:Y-m-d'],
                'select', 'radio' => [Rule::in($question['options'])],
                'boolean' => ['boolean'],
                'checkboxes' => ['array', 'list', 'max:25'],
                'file' => [File::types(['pdf', 'jpg', 'jpeg', 'png'])->max('4mb')],
            }];

            if ($question['type'] === 'checkboxes') {
                $rules["answers.$id.*"] = ['required', 'distinct', Rule::in($question['options'])];
            }
        }

        foreach (QuestionnaireResponse::CRITERIA as $criterion => [, $options]) {
            $key = "preferences.$criterion";
            $rules[$key] = ['required', $criterion === 'smoking' ? 'array:smokes,accepts_smoking,importance' : 'array:choice,importance'];
            $rules["$key.importance"] = ['required', 'integer', 'between:1,5'];
            if ($criterion === 'smoking') {
                $rules["$key.smokes"] = ['required', 'boolean'];
                $rules["$key.accepts_smoking"] = ['required', 'boolean'];
            } else {
                $rules["$key.choice"] = ['required', Rule::in(array_keys($options))];
            }
        }

        return $rules;
    }
}
