<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiversityProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        abort_unless(config('dormitory.diversity_enabled') && in_array($request->user()->role, [User::APPLICANT, User::RESIDENT], true), 403);
        $rules = [
            'consent' => ['required', 'boolean'],
            'interests' => ['nullable', 'array', 'list', 'max:15'],
            'interests.*' => ['required', Rule::in(config('dormitory.interests')), 'distinct'],
            'other_interests' => ['nullable', 'string', 'max:200'],
        ];
        foreach (array_keys(config('dormitory.diversity_fields')) as $field) {
            $rules[$field] = ['nullable', 'string', 'max:100'];
        }
        $data = $request->validate($rules);
        $profile = collect($data)->except(['consent', 'other_interests'])->filter()->all();
        if (isset($data['other_interests'])) {
            $profile['other_interests'] = array_values(array_unique(array_filter(array_map('trim', explode(',', $data['other_interests'])))));
        }
        $request->user()->forceFill(['diversity_profile' => $data['consent'] ? $profile : null])->save();

        return back()->with('status', $data['consent'] ? 'Optional background saved.' : 'Optional background removed.');
    }
}
