(function () {
    'use strict';

    var PER_PAGE = 5;

    var API_URL = '/api/projects_xml.php';

    var TABLE_BODY_ID = 'pagination-xml-table';

    var BTN_PREV_ID = 'btn-prev-xml';

    var BTN_NEXT_ID = 'btn-next-xml';

    var PAGE_INFO_ID = 'page-info-xml';

    var currentPage  = 1;
    var totalPages   = 1;

    var tbody    = document.getElementById(TABLE_BODY_ID);
    var btnPrev  = document.getElementById(BTN_PREV_ID);
    var btnNext  = document.getElementById(BTN_NEXT_ID);
    var pageInfo = document.getElementById(PAGE_INFO_ID);

    var parser = new DOMParser();

    function getXmlText(parent, tagName) {
        var el = parent.getElementsByTagName(tagName)[0];
        return el ? (el.textContent || '') : '';
    }

    function createCell(text) {
        var td = document.createElement('td');
        td.textContent = text;
        return td;
    }

    function renderFromXml(xmlText) {
        var xmlDoc = parser.parseFromString(xmlText, 'application/xml');

        var parseError = xmlDoc.getElementsByTagName('parsererror');
        if (parseError.length > 0) {
            throw new Error('XML parse error: ' + parseError[0].textContent);
        }

        var root = xmlDoc.documentElement;

        var errorEl = root.getElementsByTagName('error')[0];
        if (errorEl) {
            throw new Error(errorEl.textContent || 'Server error');
        }

        currentPage = parseInt(root.getAttribute('page'), 10) || 1;
        totalPages  = parseInt(root.getAttribute('total_pages'), 10) || 0;

        var projectNodes = root.getElementsByTagName('project');

        tbody.innerHTML = '';

        if (projectNodes.length === 0) {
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

        Array.prototype.forEach.call(projectNodes, function (projectEl) {
            var tr = document.createElement('tr');

            var id            = getXmlText(projectEl, 'id');
            var projectName   = getXmlText(projectEl, 'project_name');
            var refCode       = getXmlText(projectEl, 'reference_code');
            var department    = getXmlText(projectEl, 'department');
            var ownerName     = getXmlText(projectEl, 'owner_name');

            tr.appendChild(createCell(refCode || 'PRJ-' + id));

            tr.appendChild(createCell(projectName || '\u2014'));

            tr.appendChild(createCell(ownerName || ownerUsername || '\u2014'));

            tr.appendChild(createCell(department || '\u2014'));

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
                'Accept': 'application/xml',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status + ' ' + response.statusText);
            }
            return response.text();
        })
        .then(function (xmlText) {
            renderFromXml(xmlText);
            updateButtons();
        })
        .catch(function (err) {
            console.error('Pagination XML fetch error:', err);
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
