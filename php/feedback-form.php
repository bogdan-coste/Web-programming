<?php

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$user       = getCurrentUser();
$isLoggedIn = true;

$pageTitle = 'Feedback - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main style="align-items: center;">
    <section class="sectiune-feedback">
        <h3>Trimite Feedback sau Raportează o Eroare</h3>
        <form id="form-feedback" class="feedback-style" action="/feedback.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="app_version" value="v3.1.2026">
            <ul>
                <li>
                    <label for="nume_feedback">Numele tău:</label>
                    <input type="text" id="nume_feedback" name="nume_feedback" placeholder="Ex: Popescu Andrei"
                           value="<?php echo $isLoggedIn ? htmlspecialchars($user['full_name'] ?? '') : ''; ?>">
                </li>
                <li>
                    <label for="email_feedback">Adresa de email:</label>
                    <input type="email" id="email_feedback" name="email_feedback" required placeholder="nume@exemplu.ro"
                           value="<?php echo $isLoggedIn ? htmlspecialchars($user['email'] ?? '') : ''; ?>">
                </li>
                <li>
                    <label for="tel_feedback">Telefon (opțional):</label>
                    <input type="tel" id="tel_feedback" name="tel_feedback" placeholder="07xxxxxxxx"
                           value="<?php echo $isLoggedIn ? htmlspecialchars($user['phone'] ?? '') : ''; ?>">
                </li>
                <li>
                    <label for="url_eroare">Link-ul paginii cu problema:</label>
                    <input type="url" id="url_eroare" name="url_eroare" placeholder="https://pms.ro/pagina-mea">
                </li>
                <li>
                    <label for="tip_mesaj">Despre ce este vorba?</label>
                    <select id="tip_mesaj" name="tip_mesaj">
                        <option value="bug">Eroare (Bug)</option>
                        <option value="sugestie">Sugestie de îmbunătățire</option>
                        <option value="intrebare">Întrebare tehnică</option>
                    </select>
                </li>
                <li>
                    <label for="browser_input">Browser folosit:</label>
                    <input list="browsere" id="browser_input" name="browser">
                    <datalist id="browsere">
                        <option value="Google Chrome">
                        <option value="Mozilla Firefox">
                        <option value="Safari">
                        <option value="Microsoft Edge">
                    </datalist>
                </li>
                <li>
                    <label for="tag_search">Caută eticheta problemă (tag):</label>
                    <input type="search" id="tag_search" name="tag_search" placeholder="Ex: login, tabel, carusel...">
                </li>
                <li>
                    <label for="subiect_mesaj">Subiect:</label>
                    <input type="text" id="subiect_mesaj" name="subiect_mesaj" placeholder="Pe scurt, despre ce e vorba?" required>
                </li>
                <li>
                    <label for="mesaj_detaliat">Mesajul tău:</label>
                    <textarea id="mesaj_detaliat" name="mesaj_detaliat" rows="4" placeholder="Descrie aici detaliile..."></textarea>
                </li>
                <li>
                    <label for="data_incident">Data la care ai observat problema:</label>
                    <input type="date" id="data_incident" name="data_incident">
                </li>
                <li>
                    <label for="ora_incident">Ora aproximativă:</label>
                    <input type="time" id="ora_incident" name="ora_incident">
                </li>
                <li>
                    <label for="luna_abonament">Luna începerii colaborării:</label>
                    <input type="month" id="luna_abonament" name="luna_abonament">
                </li>
                <li>
                    Sistem de operare:
                    <label><input type="radio" name="os" value="windows" checked> Windows</label>
                    <label><input type="radio" name="os" value="macos"> MacOS/iOS</label>
                    <label><input type="radio" name="os" value="android"> Android</label>
                </li>
                <li>
                    Se poate reproduce eroarea?
                    <label><input type="radio" name="repro" value="da"> Da</label>
                    <label><input type="radio" name="repro" value="nu"> Nu/Random</label>
                </li>
                <li>
                    <label for="satisfactie">Cât de mulțumit ești de aplicație? (1-10):</label>
                    <input type="number" id="satisfactie" name="satisfactie" min="1" max="10" value="8">
                </li>
                <li>
                    <label for="severitate">Cât de urgentă este problema? (1-5):</label>
                    <input type="range" id="severitate" name="severitate" min="1" max="5" value="3">
                </li>
                <li>
                    <label for="screenshot">Încarcă o imagine cu eroarea:</label>
                    <input type="file" id="screenshot" name="screenshot" accept="image/*">
                </li>
                <li>
                    <label for="culoare_eroare">Alege culoarea care apare greșit în UI:</label>
                    <input type="color" id="culoare_eroare" name="culoare_eroare" value="#ef4444">
                </li>
                <li>
                    <label for="cod_anonim">Cod PIN pentru feedback anonim (4 cifre):</label>
                    <input type="password" id="cod_anonim" name="cod_anonim" maxlength="4" placeholder="****">
                </li>
                <li>
                    <label>
                        <input type="checkbox" name="acord_contact" value="da">
                        Sunt de acord să fiu contactat pentru detalii tehnice.
                    </label>
                </li>
                <li>
                    <input type="submit" value="Trimite Feedback">
                    <input type="reset" value="Resetează Formular">
                </li>
            </ul>
        </form>
    </section>
</main>
</body>
</html>
