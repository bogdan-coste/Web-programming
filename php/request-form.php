<?php

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user       = getCurrentUser();
$isLoggedIn = true;

// ---- Fetch projects from DB for table display and dropdown ----
$pdo = getPDOConnection();
$dbProjects = $pdo->query("
    SELECT id, project_name, priority, status, reference_code, created_at
    FROM projects
    ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Build JS array for the table rendering
$jsProjects = array_map(function($p) {
    $statusLabel = match($p['status']) {
        'activ'    => 'Active',
        'inactiv'  => 'Inactive',
        'in_lucru' => 'In Progress',
        default    => $p['status'],
    };
    return [
        'id'        => $p['id'],
        'nume'      => $p['project_name'],
        'status'    => $statusLabel,
        'prioritate'=> $p['priority'] === 'high' ? 3 : ($p['priority'] === 'med' ? 2 : 1),
        'deadline'  => $p['created_at'] ? date('Y-m-d', strtotime($p['created_at'])) : 'N/A',
    ];
}, $dbProjects);

$pageTitle = 'Cereri Resurse - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function () {
    // carousel data
    const slideData = [
        { img: "img/slide_stats.png", text: "Statistici in timp real", link: "stats.php" },
        { img: "img/slide_add.png", text: "Adauga Proiecte", link: "second-page.php" },
        { img: "img/slide_res.png", text: "Gestionare Resurse", link: "request-form.php" }
    ];
    let currentIndex = 0;
    function updateSlide() {
        const slide = slideData[currentIndex];
        $("#pms-carousel").css("background-image", "url('"+slide.img+"')");
        $("#slide-text").text(slide.text);
        $("#slide-link").attr("href", slide.link);
    }
    $("#nextBtn").on("click", function () {
        currentIndex = (currentIndex + 1) % slideData.length;
        updateSlide();
    });
    $("#prevBtn").on("click", function () {
        currentIndex = (currentIndex - 1 + slideData.length) % slideData.length;
        updateSlide();
    });
    setInterval(function () { $("#nextBtn").click(); }, 4000);
    updateSlide();

    // Table data - injected from PHP/database
    var proiecteDate = <?php echo json_encode($jsProjects, JSON_UNESCAPED_UNICODE); ?>;
    let dir = 1;
    function randeazaTabele() {
        var rows = proiecteDate.map(function(p) {
            return '<tr><td>'+p.id+'</td><td>'+p.nume+'</td><td>'+p.prioritate+'</td><td>'+p.deadline+'</td></tr>';
        }).join("");
        $("#corp-tabel").html(rows || '<tr><td colspan="4" class="empty-state-cell">No projects in database yet.</td></tr>');

        var randuriDef = [
            { cheie: 'id', eticheta: 'ID' },
            { cheie: 'nume', eticheta: 'Nume Proiect' },
            { cheie: 'prioritate', eticheta: 'Prioritate' },
            { cheie: 'deadline', eticheta: 'Deadline' }
        ];
        var htmlVertical = "";
        randuriDef.forEach(function(rand) {
            htmlVertical += '<tr><th class="sort-trigger" data-sort="'+rand.cheie+'">'+rand.eticheta+'</th>';
            proiecteDate.forEach(function(p) {
                htmlVertical += '<td>'+p[rand.cheie]+'</td>';
            });
            if (proiecteDate.length === 0) {
                htmlVertical += '<td class="empty-state-cell">—</td>';
            }
            htmlVertical += '</tr>';
        });
        $("#corp-tabel-vertical").html(htmlVertical);
    }
    randeazaTabele();

    $(document).on("click", "th", function () {
        var coloana = $(this).data("sort") || $(this).text().toLowerCase().replace(" ", "");
        var mapColoana = { "id": "id", "numeproiect": "nume", "prioritate": "prioritate", "deadline": "deadline" };
        var cheieSortare = mapColoana[coloana.replace(/\s/g, "")] || coloana;
        dir *= -1;
        proiecteDate.sort(function(a, b) { return (a[cheieSortare] > b[cheieSortare] ? 1 : -1) * dir; });
        randeazaTabele();
        $(this).closest("table").find("th").removeClass("sort-asc sort-desc");
        $(this).addClass(dir === 1 ? "sort-asc" : "sort-desc");
    });

    // Form validation
    $(".animatie-intrare").on("submit", function (e) {
        var esteValid = true;
        $("input, textarea, select").removeClass("control-invalid");
        var $cost = $("#cost_estimat");
        if ($cost.length && !$cost.is(":disabled")) {
            if (parseFloat($cost.val()) <= 0 || isNaN(parseFloat($cost.val()))) {
                $cost.addClass("control-invalid");
                esteValid = false;
            }
        }
        var $email = $("#email_contact");
        var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if ($email.length && !re.test($email.val())) {
            $email.addClass("control-invalid");
            esteValid = false;
        }
        var $just = $("#justificare");
        if ($just.length && !$just.is(":disabled") && $.trim($just.val()) === "") {
            $just.addClass("control-invalid");
            esteValid = false;
        }
        if (!esteValid) {
            e.preventDefault();
            alert("Errors in the form!");
        }
    });

    var actualizeazaStari = function () {
        var nimicBifat = !$("#resurse_hardware").is(":checked") &&
            !$("#resurse_software").is(":checked") &&
            !$("#resurse_buget").is(":checked");
        $("#cost_estimat").prop("disabled", nimicBifat);
        if (nimicBifat) $("#cost_estimat").val("");
        var areCost = $.trim($("#cost_estimat").val()) !== "";
        $("#justificare").prop("disabled", !areCost);
        if (!areCost) $("#justificare").val("");
    };
    $("#resurse_hardware, #resurse_software, #resurse_buget").on("change", actualizeazaStari);
    $("#cost_estimat").on("input", actualizeazaStari);
    actualizeazaStari();
});
</script>

<main>
    <div id="pms-carousel" class="carousel-container">
        <button id="prevBtn" class="carousel-nav-btn"><</button>
        <button id="nextBtn" class="carousel-nav-btn">></button>
        <div id="carousel-content" class="carousel-slide-content">
            <h2 id="slide-text"></h2>
            <a id="slide-link" href="#" class="carousel-link">Află mai multe</a>
        </div>
    </div>

    <div class="table-responsive-wrapper animatie-intrare" style="background: var(--surface); padding: 32px;">
        <h3 style="margin-top: 0; margin-bottom: 20px; font-size: 1.25rem;">Lista Proiecte Active</h3>
        <table id="tabel-proiecte">
            <thead>
            <tr>
                <th data-sort="id">ID</th>
                <th data-sort="nume">Nume Proiect</th>
                <th data-sort="prioritate">Prioritate</th>
                <th data-sort="deadline">Deadline</th>
            </tr>
            </thead>
            <tbody id="corp-tabel"></tbody>
        </table>
    </div>

    <div class="table-responsive-wrapper animatie-intrare" style="background: var(--surface); padding: 32px;">
        <h3 style="margin-top: 0; margin-bottom: 20px; font-size: 1.25rem;">Vizualizare Tabel Vertical</h3>
        <table id="tabel-vertical">
            <tbody id="corp-tabel-vertical"></tbody>
        </table>
    </div>

    <form class="animatie-intrare" action="/procesare.php" method="POST" enctype="multipart/form-data">
        <h3 style="margin-top: 0; margin-bottom: 24px; font-size: 1.25rem;">Formular Cerere Resurse</h3>
        <input type="hidden" name="form_id" value="pms_request_2026" />

        <ul class="form-grid">
            <li>
                <label for="nume_solicitant">Nume complet solicitant:</label>
                <input type="text" id="nume_solicitant" name="nume_solicitant" required placeholder="Ex: Popescu Ion"
                       value="<?php echo $isLoggedIn ? htmlspecialchars($user['full_name'] ?? '') : ''; ?>" />
            </li>
            <li>
                <label for="telefon_contact">Telefon contact (urgențe):</label>
                <input type="tel" id="telefon_contact" name="telefon_contact" placeholder="07xx xxx xxx"
                       value="<?php echo $isLoggedIn ? htmlspecialchars($user['phone'] ?? '') : ''; ?>" />
            </li>
            <li>
                <label for="email_contact">Email persoană de contact:</label>
                <input type="email" id="email_contact" name="email_contact" required placeholder="nume@companie.ro"
                       value="<?php echo $isLoggedIn ? htmlspecialchars($user['email'] ?? '') : ''; ?>" />
            </li>
            <li>
                <label for="url_referinta">Link către ticket extern (URL):</label>
                <input type="url" id="url_referinta" name="url_referinta" placeholder="https://jira.companie.ro/task-001" />
            </li>
            <li class="full-width">
                <label for="departament">Departament:</label>
                <input list="departamente" id="departament" name="departament" placeholder="Caută sau selectează..."
                       value="<?php echo $isLoggedIn ? htmlspecialchars($user['department'] ?? '') : ''; ?>" />
                <datalist id="departamente">
                    <option value="IT">
                    <option value="Producție">
                    <option value="Resurse Umane">
                    <option value="Marketing">
                </datalist>
            </li>
            <li class="full-width">
                <label style="margin-bottom: 12px;">De ce tip(uri) de resurse aveți nevoie?</label>
                <div>
                    <label><input type="checkbox" id="resurse_hardware" name="res_hw" value="hardware" /> Hardware</label>
                    <label><input type="checkbox" id="resurse_software" name="res_sw" value="software" /> Software</label>
                    <label><input type="checkbox" id="resurse_buget" name="res_bg" value="budget" /> Buget</label>
                </div>
            </li>
            <li>
                <label for="cost_estimat">Cost estimat (în EUR):</label>
                <input type="number" id="cost_estimat" name="cost_estimat" step="0.5" min="0" placeholder="0.00" />
            </li>
            <li>
                <label for="perioada_luna">Luna planificată pentru proiect:</label>
                <input type="month" id="perioada_luna" name="perioada_luna" />
            </li>
            <li class="full-width">
                <label for="justificare">Justificare detaliată:</label>
                <textarea id="justificare" name="justificare" rows="3" placeholder="Explică necesitatea resurselor solicitate..."></textarea>
            </li>
            <li class="full-width">
                <label style="margin-bottom: 12px;">Selectați prioritatea:</label>
                <div>
                    <label><input type="radio" name="prioritate" value="urgent" /> Urgent</label>
                    <label><input type="radio" name="prioritate" value="normal" checked /> Normal</label>
                </div>
            </li>
            <li>
                <label for="proiect_dest">Proiect destinație:</label>
                <select id="proiect_dest" name="proiect_dest">
                    <option value="">— Select a project —</option>
                    <?php foreach ($dbProjects as $p): ?>
                    <option value="<?php echo (int)$p['id']; ?>">
                        <?php echo htmlspecialchars($p['project_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </li>
            <li>
                <label for="data_limita">Data limită pentru resurse:</label>
                <input type="date" id="data_limita" name="data_limita" />
            </li>
            <li>
                <label for="ora_sedinta">Ora preferată pentru ședința tehnică:</label>
                <input type="time" id="ora_sedinta" name="ora_sedinta" />
            </li>
            <li>
                <label for="documentatie">Încarcă documentație/ofertă (PDF):</label>
                <input type="file" id="documentatie" name="documentatie" accept=".pdf" />
            </li>
            <li class="full-width">
                <label style="margin-bottom: 12px;">Este resursa temporară?</label>
                <div>
                    <label><input type="radio" name="temporar" value="da" /> Da</label>
                    <label><input type="radio" name="temporar" value="nu" checked /> Nu</label>
                </div>
            </li>
            <li>
                <label for="impact">Nivel de impact (1-10):</label>
                <input type="range" id="impact" name="impact" min="1" max="10" value="5" />
            </li>
            <li>
                <label for="culoare_cod">Culoare identificare (Dashboard):</label>
                <input type="color" id="culoare_cod" name="culoare_cod" value="#3b82f6" />
            </li>
            <li>
                <label for="pin_confirmare">Cod PIN confirmare (4 cifre):</label>
                <input type="password" id="pin_confirmare" name="pin_confirmare" maxlength="4" placeholder="••••" />
            </li>
            <li class="full-width" style="display: flex; align-items: center; gap: 12px; margin-top: 10px;">
                <input type="submit" value="Trimite Cererea" />
                <input type="reset" value="Resetează" />
            </li>
        </ul>
    </form>
</main>
</body>
</html>
