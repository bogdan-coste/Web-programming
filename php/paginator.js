
(function () {
    'use strict';

    var PER_PAGE = 5;

    var API_URL = '/api/projects.php';

    var TABLE_BODY_ID = 'pagination-table';

    var BTN_PREV_ID = 'btn-prev';

    var BTN_NEXT_ID = 'btn-next';

    var PAGE_INFO_ID = 'page-info';

    var currentPage  = 1;
    var totalPages   = 1;

    var tbody   = document.getElementById(TABLE_BODY_ID);
    var btnPrev = document.getElementById(BTN_PREV_ID);
    var btnNext = document.getElementById(BTN_NEXT_ID);
    var pageInfo = document.getElementById(PAGE_INFO_ID);

    function createCell(text, bold) {
        var td = document.createElement('td');

        if (bold) {
            var strong = document.createElement('strong');
            strong.textContent = text;
            td.appendChild(strong);
        } else {
            td.textContent = text;
        }

        return td;
    }

    function renderTable(records) {
        tbody.innerHTML = '';

        if (!records || records.length === 0) {
            var tr = document.createElement('tr');
            var td = document.createElement('td');
            td.colSpan = 7;
            td.textContent = 'No projects found.';
            td.style.textAlign = 'center';
            td.style.padding = '24px';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        records.forEach(function (p) {
            var tr = document.createElement('tr');

            tr.appendChild(createCell(p.reference_code || 'PRJ-' + p.id));

            var tdName = document.createElement('td');
            var strong = document.createElement('strong');
            strong.textContent = p.project_name || '';
            tdName.appendChild(strong);

            if (p.description) {
                var br = document.createElement('br');
                var small = document.createElement('small');
                small.className = 'text-muted';
                var desc = p.description.length > 60
                    ? p.description.substring(0, 60) + '\u2026'
                    : p.description;
                small.textContent = desc;
                tdName.appendChild(br);
                tdName.appendChild(small);
            }
            tr.appendChild(tdName);

            tr.appendChild(createCell(p.priority || '\u2014'));

            tr.appendChild(createCell(p.status || '\u2014'));

            tr.appendChild(createCell(p.owner_name || p.owner_username || '\u2014'));

            tr.appendChild(createCell(String(p.team_members || 1)));

            tr.appendChild(createCell(p.department || '\u2014'));

            tbody.appendChild(tr);
        });
    }

    function updateButtons() {
        btnPrev.disabled = (currentPage <= 1);

        btnNext.disabled = (currentPage >= totalPages);

        if (pageInfo) {
            if (totalPages === 0) {
                pageInfo.textContent = 'No records';
            } else {
                pageInfo.textContent = 'Page ' + currentPage + ' of ' + totalPages;
            }
        }
    }

    function fetchPage(page) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;">Loading\u2026</td></tr>';

        var url = API_URL + '?page=' + page + '&per_page=' + PER_PAGE;

        fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status + ' ' + response.statusText);
            }
            return response.json();
        })
        .then(function (json) {
            if (json.error) {
                throw new Error(json.error);
            }

            currentPage  = json.page;
            totalPages   = json.total_pages;

            renderTable(json.data);
            updateButtons();
        })
        .catch(function (err) {
            console.error('Pagination fetch error:', err);
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;color:var(--danger,#dc3545);">'
                + 'Error loading data. Please try again.</td></tr>';

            btnPrev.disabled = true;
            btnNext.disabled = true;
        });
    }

    btnPrev.addEventListener('click', function () {
        if (currentPage > 1) {
            fetchPage(currentPage - 1);
        }
    });

    btnNext.addEventListener('click', function () {
        if (currentPage < totalPages) {
            fetchPage(currentPage + 1);
        }
    });

    btnPrev.disabled = true;
    btnNext.disabled = true;

    fetchPage(1);

})();
