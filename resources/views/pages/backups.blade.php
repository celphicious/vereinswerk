@extends('layouts.app')

@section('heading', 'Backups')
@section('subheading', 'Sichern und Wiederherstellen')

@section('actions')
    <a href="{{ url('doBackup') }}" class="vw-btn vw-btn-primary !py-2 !text-sm">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Neues Backup
    </a>
@endsection

@push('headscript')
<script>
    $(document).ready(function() {
        $('.confirmation').on('click', function () {
            return confirm('ACHTUNG!!\n\nWollen Sie dieses Backup wirklich wiederherstellen? Der momentane Zustand von Rechnungen, E-Mails, Journal und Mitgliederbasis wird verworfen!');
        });

        $('#uploadManager').hide();

        $("#uploadButton").click(function(){
            $('#uploadManager').toggle("slow");
        });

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
        title="Backup-Management"
        tip="Alte Backups werden automatisch bereinigt. Wiederherstellen überschreibt den aktuellen Stand."
    >
        <x-slot:actions>
            <button id="uploadButton" type="button" class="vw-btn vw-btn-ghost !py-2 !text-sm">
                <i data-lucide="upload" class="h-4 w-4"></i>
                Backup-Upload
            </button>
        </x-slot:actions>

        <p class="mb-4 px-1 text-sm text-slate-600">
            Vorhandene Backups. Der runde Pfeil stellt das gewählte Backup wieder her.
        </p>

        <div id="uploadManager" class="mb-5 rounded-xl border border-vw-line bg-slate-50/80 p-4">
            <form class="space-y-4" method="POST" action="{{ url('uploadBackup') }}" enctype="multipart/form-data">
                @csrf
                <p class="text-sm text-slate-600">
                    Die Datei erhält automatisch einen neuen Dateinamen mit dem aktuellen Datum, um Dopplungen zu vermeiden.
                </p>
                <div>
                    <label class="mb-1 block text-sm font-medium text-vw-ink" for="backupFile">Zip-Datei wählen</label>
                    <input id="backupFile" name="backupFile" class="vw-input" type="file">
                </div>
                <button type="submit" class="vw-btn vw-btn-primary !py-2 !text-sm" style="cursor:pointer">
                    Backup hochladen
                </button>
            </form>
        </div>

        <div class="mb-3 px-1">
            <input class="vw-input" id="myInput" type="text" placeholder="Suchen…">
        </div>

        <div class="max-h-[50rem] overflow-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Sicherungszeitpunkt</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody id="myTable">
                    @foreach($files as $file)
                        <tr>
                            <td>{{ Carbon\Carbon::createFromFormat('Y-m-d-H-i-s', basename(basename($file), '.zip'))->format('d.m.Y - H:i') }}</td>
                            <td>
                                <div class="vw-action-group">
                                    <a class="vw-action confirmation" href="{{ url('restore/'.basename($file)) }}" title="Backup wiederherstellen" aria-label="Backup wiederherstellen">
                                        <i class="fas fa-undo" aria-hidden="true"></i>
                                    </a>
                                    <a class="vw-action" href="{{ url('downloadBackup/'.basename($file)) }}" title="Backup herunterladen" aria-label="Backup herunterladen">
                                        <i class="fas fa-download" aria-hidden="true"></i>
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
