$(function () {
    'use strict';

    var PER_PAGE = 5;

    var API_URL = '/api/projects.php';

    var currentPage  = 1;
    var totalPages   = 1;

    var $tbody    = $('#pagination-jquery-table');
    var $btnPrev  = $('#btn-prev-jquery');
    var $btnNext  = $('#btn-next-jquery');
    var $pageInfo = $('#page-info-jquery');

    function renderTable(records) {
        $tbody.empty();

        if (!records || records.length === 0) {
            var $tr = $('<tr>');
            var $td = $('<td>')
                .attr('colspan', 7)
                .text('No projects found.')
                .css({ textAlign: 'center', padding: '24px' });
            $tr.append($td);
            $tbody.append($tr);
            return;
        }

        $.each(records, function (index, p) {
            var $tr = $('<tr>');

            $tr.append($('<td>').text(p.reference_code || 'PRJ-' + p.id));

            var $tdName = $('<td>');
            $tdName.append($('<strong>').text(p.project_name || ''));
            if (p.description) {
                $tdName.append('<br>');
                var desc = p.description.length > 60
                    ? p.description.substring(0, 60) + '\u2026'
                    : p.description;
                $tdName.append($('<small>').addClass('text-muted').text(desc));
            }
            $tr.append($tdName);

            $tr.append($('<td>').text(p.priority || '\u2014'));

            $tr.append($('<td>').text(p.status || '\u2014'));

            $tr.append($('<td>').text(p.owner_name || p.owner_username || '\u2014'));

            $tr.append($('<td>').text(String(p.team_members || 1)));

            $tr.append($('<td>').text(p.department || '\u2014'));

            $tbody.append($tr);
        });
    }

    function updateButtons() {
        $btnPrev.prop('disabled', currentPage <= 1);

        $btnNext.prop('disabled', currentPage >= totalPages);

        if (totalPages === 0) {
            $pageInfo.text('No records');
        } else {
            $pageInfo.text('Page ' + currentPage + ' of ' + totalPages);
        }
    }

    function fetchPage(page) {
        $tbody.html(
            '<tr><td colspan="7" style="text-align:center;padding:24px;">Loading\u2026</td></tr>'
        );

        $.getJSON(API_URL, { page: page, per_page: PER_PAGE })
            .done(function (json) {
                currentPage  = json.page;
                totalPages   = json.total_pages;

                renderTable(json.data);
                updateButtons();
            })
            .fail(function (jqxhr, textStatus, errorThrown) {
                console.error('Pagination jQuery fetch error:', textStatus, errorThrown);
                $tbody.html(
                    '<tr><td colspan="7" style="text-align:center;padding:24px;color:var(--danger,#dc3545);">'
                    + 'Error loading data. Please try again.</td></tr>'
                );

                $btnPrev.prop('disabled', true);
                $btnNext.prop('disabled', true);
            });
    }

    $btnPrev.on('click', function () {
        if (currentPage > 1) {
            fetchPage(currentPage - 1);
        }
    });

    $btnNext.on('click', function () {
        if (currentPage < totalPages) {
            fetchPage(currentPage + 1);
        }
    });

    $btnPrev.prop('disabled', true);
    $btnNext.prop('disabled', true);

    fetchPage(1);

});
