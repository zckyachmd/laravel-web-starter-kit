@props(['title', 'description' => null])

<x-layouts::public :title="$title" :description="$description" :show-sign-in="false">
    <div class="public-auth">
        <aside class="public-auth__brand" aria-hidden="true">
            <x-ui.icon :name="config('app.brand_icon') ?: 'layers'" />
            <p>{{ config('app.name') }}</p>
        </aside>
        <div class="public-auth__body">
            {{ $slot }}
        </div>
    </div>
</x-layouts::public>
