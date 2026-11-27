<x-portal-layout title="Payment instructions">
    <h1 class="h2 mb-4">Payment instructions</h1>
    @foreach (\App\Models\PaymentMethod::LABELS as $code => $name)
        <section class="portal-panel p-4 mb-3">
            <h2 class="h5">{{ $name }}</h2>
            <form method="post" action="{{ route('manage.payment-methods.update', $code) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <label class="d-block mb-3">Instructions<textarea name="instructions" maxlength="2000" class="form-control">{{ $methods[$code]->instructions ?? '' }}</textarea></label>
                <label class="d-block mb-3">Authorized QR image (optional)
                    <input type="file" name="qr_image" accept=".jpg,.jpeg,.png" class="form-control">
                </label>
                <label class="d-block mb-3">Availability
                    <select name="is_active" class="form-select">
                        <option value="0" @selected(! ($methods[$code]->is_active ?? false))>Disabled</option>
                        <option value="1" @selected($methods[$code]->is_active ?? false)>Enabled</option>
                    </select>
                </label>
                <button class="btn btn-primary">Save {{ $name }} instructions</button>
            </form>
        </section>
    @endforeach
</x-portal-layout>
