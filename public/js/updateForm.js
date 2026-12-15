

//change personedit form when type changed
function updateTypeSelect() {
	console.log("type select changed.")
	$text = $("#type").val()
    if($("#type").val() == 'b' || $("#type").val() == 'c') {
      $("#optRechnung").show();
    } else {
      $("#optRechnung").hide();
    }
}


