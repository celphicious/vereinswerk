(function ($) {
    $(function () {
        $('.table-expandable').each(function () {
            var table = $(this);
            //table.children('thead').children('tr').append('<th></th>');
            table.children('tbody').children('tr').filter(document.getElementsByClassName("personrow")).hide();
            table.children('tbody').children('tr').filter(document.getElementsByClassName("companyrow")).click(function () {
                var element = $(this);
                element.next('tr').toggle('slow');
                element.find(".table-expandable-arrow").toggleClass("up");
            });
            /*table.children('tbody').children('tr').filter(':even').each(function () {
                var element = $(this);
                element.append('<td><div class="table-expandable-arrow"></div></td>');
            });*/
				/*var elements = document.getElementsByClassName("arrowed"); // get all elements with class 'B'
				for (var i = 0; i < elements.length; i++) { // for every element with class 'B':
				    elements[i].insertAdjacentHTML("beforeend", "<div class='table-expandable-arrow'></div>");
				    // insert text just inside the element
				}*/
				
        });
    });
})(jQuery);
