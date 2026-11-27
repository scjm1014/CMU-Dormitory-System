<x-portal-layout :title="\App\Models\ResidentConcern::TYPES[$type]">
    <section class="portal-panel p-4">
        <a href="{{ route('concerns.index') }}">Back to maintenance and complaints</a>
        <h1 class="h2 mt-2">{{ \App\Models\ResidentConcern::TYPES[$type] }}</h1>
        <form method="post" action="{{ route('concerns.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">
            <label class="d-block mb-3">Subject<input name="subject" class="form-control" maxlength="150" value="{{ old('subject') }}" required></label>
            <label class="d-block mb-3">Category
                <select name="category" class="form-select" required>
                    <option value="">Select a category</option>
                    @foreach (\App\Models\ResidentConcern::CATEGORIES[$type] as $category)
                        <option @selected(old('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label class="d-block mb-3">Description<textarea name="description" class="form-control" maxlength="4000" rows="5" required>{{ old('description') }}</textarea></label>
            <label class="d-block mb-3">Photo (optional JPEG or PNG, up to 4 MB)
                <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png">
            </label>
            <button class="btn btn-primary">Submit concern</button>
        </form>
    </section>
</x-portal-layout>
