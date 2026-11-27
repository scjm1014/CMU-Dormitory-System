<?php

namespace App\Http\Controllers;

use App\Models\ApplicationForm;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApplicationFormController extends Controller
{
    public function edit(): View
    {
        $draft = ApplicationForm::where('version', 0)->first();
        $published = ApplicationForm::where('version', '>', 0)->max('version');

        return view('applications.builder', compact('draft', 'published'));
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'title' => ['required', 'string', 'max:150'],
            'definition' => ['required', 'string', 'json', 'max:120000'],
        ]);

        $definition = json_decode($data['definition'], true);
        if (! is_array($definition)) {
            throw ValidationException::withMessages(['definition' => 'Provide a list of form sections.']);
        }

        $sections = Validator::make(['sections' => $definition], [
            'sections' => ['array', 'list', 'max:12'],
            'sections.*' => ['required', 'array:title,questions'],
            'sections.*.title' => ['required', 'string', 'max:150'],
            'sections.*.questions' => ['present', 'array', 'list', 'max:20'],
            'sections.*.questions.*' => ['required', 'array:id,label,type,enabled,required,options'],
            'sections.*.questions.*.id' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_-]+$/D', 'distinct:strict'],
            'sections.*.questions.*.label' => ['required', 'string', 'max:250'],
            'sections.*.questions.*.type' => ['required', Rule::in(array_keys(ApplicationForm::TYPES))],
            'sections.*.questions.*.enabled' => ['required', 'boolean:strict'],
            'sections.*.questions.*.required' => ['required', 'boolean:strict'],
            'sections.*.questions.*.options' => ['present', 'array', 'list', 'max:25'],
            'sections.*.questions.*.options.*' => ['required', 'string', 'max:120'],
        ])->validate()['sections'];

        foreach ($sections as &$section) {
            foreach ($section['questions'] as &$question) {
                $question['options'] = in_array($question['type'], ApplicationForm::CHOICE_TYPES, true)
                    ? array_values(array_unique(array_map('trim', $question['options'])))
                    : [];
            }
            unset($question);
        }
        unset($section);

        DB::transaction(function () use ($data, $sections): void {
            $draft = ApplicationForm::where('version', 0)->lockForUpdate()->sole();
            $this->verifyRevision($draft, (int) $data['revision']);
            $draft->update(['title' => $data['title'], 'sections' => $sections, 'revision' => $draft->revision + 1]);
        }, 3);

        return back()->with('status', 'Draft saved.');
    }

    public function preview(): View
    {
        $form = ApplicationForm::where('version', 0)->sole();

        return view('applications.preview', compact('form'));
    }

    public function publish(Request $request): RedirectResponse
    {
        $data = $request->validate(['revision' => ['required', 'integer', 'min:0']]);

        DB::transaction(function () use ($data): void {
            $draft = ApplicationForm::where('version', 0)->lockForUpdate()->sole();
            $this->verifyRevision($draft, (int) $data['revision']);
            $enabled = collect($draft->sections)->flatMap(fn (array $section): array => $section['questions'])
                ->whereStrict('enabled', true);

            if ($enabled->isEmpty() || $enabled->contains(fn (array $question): bool => in_array($question['type'], ApplicationForm::CHOICE_TYPES, true)
                && count(array_filter($question['options'], fn (string $option): bool => $option !== '')) < 2)) {
                throw ValidationException::withMessages(['definition' => 'Publishing requires at least one enabled question and two choices for each enabled choice question.']);
            }

            ApplicationForm::create([
                'version' => ApplicationForm::max('version') + 1,
                'title' => $draft->title,
                'sections' => $draft->sections,
            ]);
            $draft->increment('revision');
        }, 3);

        return back()->with('status', 'The updated application form is published.');
    }

    private function verifyRevision(ApplicationForm $draft, int $revision): void
    {
        if ($draft->revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'Another change was saved. Reload the builder before trying again.']);
        }
    }
}
