$(document).ready(function() {

$("#finishCheck").hide();

var billProgressTimer = null;
var billProgressDone = false;

function pollBillProgress() {
    $.getJSON('/billGenerationStatus', function(e) {
        if (e.status === 'queued') {
            $('#workStatusText').html('Rechnungserstellung in der Warteschlange …');
            return;
        }
        if (e.status === 'failed') {
            $('#workStatusText').html('Fehler: ' + (e.error || 'Rechnungserstellung fehlgeschlagen'));
            if (billProgressTimer) {
                clearInterval(billProgressTimer);
                billProgressTimer = null;
            }
            return;
        }
        if (e.status !== 'running' && e.status !== 'completed') {
            return;
        }
        if (!e.total || e.total <= 0) {
            return;
        }

        var pct = Math.min(100, (e.current / e.total) * 100);
        $("#workStatus").show(200);
        $('#pBar').removeClass("bg-warning");
        $('#pBar').attr('aria-valuenow', pct).css('width', pct + '%');
        $('#workStatusText').html(e.current + "/" + e.total + " Rechnungen erstellt");
        $('#workStatusTextTop').html("Rechnungserstellung läuft im Hintergrund: " + e.current + "/" + e.total);

        if (e.status === 'completed' && !billProgressDone) {
            billProgressDone = true;
            if (billProgressTimer) {
                clearInterval(billProgressTimer);
                billProgressTimer = null;
            }
            setTimeout(function(){
                $("#workStatus").hide(200);
                $("#finishCheck").show(150);
                $('#finishCheckText').html("Fertig!");
                setTimeout(function(){
                    window.location.href = "/billing";
                }, 1000);
            }, 1000);
        }
    });
}

pollBillProgress();
billProgressTimer = setInterval(pollBillProgress, 2000);

});
