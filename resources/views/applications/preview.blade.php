<x-portal-layout title="Draft preview">
    <section class="portal-panel p-4">
        <a href="{{ route('manage.form.edit') }}">Back to form builder</a>
        <h1 class="h2 mt-2">{{ $form->title }}</h1>
        <p>Draft preview</p>
        <x-application-fields :form="$form" :preview="true" />
    </section>
</x-portal-layout>
