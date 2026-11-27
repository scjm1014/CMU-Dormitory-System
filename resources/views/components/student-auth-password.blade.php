@props(['id', 'label'])

<div>
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <div class="student-auth-password position-relative">
        <input {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($id)]) }} id="{{ $id }}" name="{{ $id }}" type="password" required>
        <button type="button" class="btn student-auth-toggle" data-password-toggle hidden aria-controls="{{ $id }}">Show</button>
    </div>
    {{ $slot }}
</div>
