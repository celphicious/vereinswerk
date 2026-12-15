@if ($errors->any())
    <x-ui.alert type="warning">
        <ul class="mb-0 list-disc space-y-1 pl-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif

@if (session('success'))
    <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
@endif

@if (session('error'))
    <x-ui.alert type="error">{{ session('error') }}</x-ui.alert>
@endif
