@extends('layouts.app')

@section('heading', 'Adminverwaltung')
@section('subheading', 'Zugänge zur Verwaltung')

@section('actions')
    <a href="{{ route('systemSettings') }}" class="vw-btn vw-btn-ghost !py-2 !text-sm">
        <i data-lucide="settings" class="h-4 w-4"></i>
        SMTP &amp; System
    </a>
    <a href="{{ url('register') }}" class="vw-btn vw-btn-primary !py-2 !text-sm">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Neuer Admin
    </a>
@endsection

@push('headscript')
<script>
    $(document).ready(function(){
        $("#myInput").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#myTable tr").filter(function() {
                $(this).toggle( $(this).text().toLowerCase().indexOf(value) > -1 );
            });
        });
    });
</script>
@endpush

@section('content')
<div class="space-y-6">
    <x-ui.list-panel
        title="Administratoren"
        tip="Zugänge für die Vereinsverwaltung."
        description="Name oder E-Mail suchen und Konten bearbeiten."
    >
        <div class="mb-3 px-1">
            <input class="vw-input" id="myInput" type="text" placeholder="Suchen…">
        </div>

        <div class="max-h-[50rem] overflow-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>E-Mail</th>
                        <th>Rolle</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody id="myTable">
                    @foreach($admins as $admin)
                        <tr>
                            <td>{{ $admin->name }}</td>
                            <td>{{ $admin->email }}</td>
                            <td>
                                @if($admin->is_finanzwart)
                                    <span class="text-sm font-medium text-vw-deep">Finanzwart</span>
                                @else
                                    <span class="text-sm text-slate-400">–</span>
                                @endif
                            </td>
                            <td>
                                <div class="vw-action-group">
                                    <a class="vw-action" href="{{ url('editAdmin/'.$admin->id) }}" title="Admin bearbeiten" aria-label="Admin bearbeiten">
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.list-panel>
</div>
@endsection
