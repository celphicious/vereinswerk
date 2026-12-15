window.jQuery(function ($) {
    $('.table-expandable').each(function () {
        const table = $(this);
        table.children('tbody').children('tr').filter('.personrow').hide();
        table.children('tbody').children('tr').filter('.companyrow').on('click', function () {
            const element = $(this);
            element.next('tr').toggle('slow');
            element.find('.table-expandable-arrow').toggleClass('up');
        });
    });
});
