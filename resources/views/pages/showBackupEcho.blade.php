@extends('layouts.app')

@section('heading', 'Backup-Log')
@section('subheading', 'Live-Status der Sicherung')

@section('actions')
    <a href="{{ url('backups') }}" class="vw-btn vw-btn-ghost !py-2 !text-sm">
        <i data-lucide="arrow-left" class="h-4 w-4"></i>
        Zurück zu Backups
    </a>
@endsection

@push('headscript')
<script>
    $(document).ready(function() {
        var shownLines = 0;
        var timer = null;

        function poll() {
            $.getJSON('{{ url('/backupLogStatus') }}', function(res) {
                var lines = res.lines || [];
                for (var i = shownLines; i < lines.length; i++) {
                    $('#logbody').append(
                        $('<div class="border-b border-vw-line/70 py-1.5 font-mono text-xs text-slate-700"></div>').html(lines[i])
                    );
                }
                if (lines.length > shownLines) {
                    $('html, body').animate({ scrollTop: $(document).height() }, 'slow');
                }
                shownLines = lines.length;

                if (res.status === 'completed' || res.status === 'failed') {
                    if (timer) {
                        clearInterval(timer);
                        timer = null;
                    }
                }
            });
        }

        poll();
        timer = setInterval(poll, 1500);
    });
</script>
@endpush

@section('content')
<div class="mx-auto max-w-3xl">
    <section class="vw-panel overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-vw-line bg-slate-50/80 px-5 py-3">
            <div>
                <h2 class="text-base font-semibold text-vw-ink">Live-Log</h2>
                <p class="text-xs text-slate-500">Neue Einträge erscheinen automatisch.</p>
            </div>
            <i class="fas fa-sync fa-spin text-vw-deep" aria-hidden="true"></i>
        </div>
        <div id="logbody" class="min-h-[16rem] max-h-[40rem] overflow-auto px-5 py-4 text-sm">
            <p class="text-sm text-slate-400">Warte auf Log-Einträge…</p>
        </div>
    </section>
</div>
@endsection
