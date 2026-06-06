<?php
/**
 * Process Feedback Form
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
autoLoginFromCookie();
requireAuth();

$error   = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numeFeedback  = trim($_POST['nume_feedback'] ?? '');
    $emailFeedback = trim($_POST['email_feedback'] ?? '');
    $telFeedback   = trim($_POST['tel_feedback'] ?? '');
    $urlEroare     = trim($_POST['url_eroare'] ?? '');
    $tipMesaj      = in_array($_POST['tip_mesaj'] ?? '', ['bug', 'sugestie', 'intrebare']) ? $_POST['tip_mesaj'] : 'bug';
    $browser       = trim($_POST['browser'] ?? '');
    $tagSearch     = trim($_POST['tag_search'] ?? '');
    $subiectMesaj  = trim($_POST['subiect_mesaj'] ?? '');
    $mesajDetaliat = trim($_POST['mesaj_detaliat'] ?? '');
    $dataIncident  = trim($_POST['data_incident'] ?? '');
    $oraIncident   = trim($_POST['ora_incident'] ?? '');
    $lunaAbonament = trim($_POST['luna_abonament'] ?? '');
    $os            = trim($_POST['os'] ?? 'windows');
    $repro         = in_array($_POST['repro'] ?? '', ['da', 'nu']) ? $_POST['repro'] : 'nu';
    $satisfactie   = (int)($_POST['satisfactie'] ?? 8);
    $severitate    = (int)($_POST['severitate'] ?? 3);
    $culoareEroare = trim($_POST['culoare_eroare'] ?? '#ff0000');
    $codAnonim     = trim($_POST['cod_anonim'] ?? '');
    $acordContact  = isset($_POST['acord_contact']) ? 1 : 0;

    if (empty($emailFeedback) || !filter_var($emailFeedback, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresa de email este invalidă sau lipsește.';
    } elseif (empty($subiectMesaj)) {
        $error = 'Subiectul mesajului este obligatoriu.';
    } else {
        $screenshotPath = null;
        if (isset($_FILES['screenshot']) && $_FILES['screenshot']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['screenshot'];

            if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
                // DELIBERATELY VULNERABLE
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                if (empty($ext)) $ext = 'jpg';
                $filename = 'screenshot_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = __DIR__ . '/uploads/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $screenshotPath = $filename;
                }
            } else {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                if (!in_array($mimeType, $allowedTypes)) {
                    $error = 'Formatul imaginii nu este suportat (JPEG, PNG, GIF, WebP acceptate).';
                } elseif ($file['size'] > 3 * 1024 * 1024) {
                    $error = 'Imaginea este prea mare (maxim 3 MB).';
                } else {
                    $ext = match($mimeType) {
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/gif'  => 'gif',
                        'image/webp' => 'webp',
                        default => 'jpg',
                    };
                    $filename = 'screenshot_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $destPath = __DIR__ . '/uploads/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $destPath)) {
                        $screenshotPath = $filename;
                    }
                }
            }
        }

        if (!$error) {
            try {
                $pdo = getDatabase();
                $stmt = $pdo->prepare("
                    INSERT INTO feedback (
                        user_id, nume_feedback, email_feedback, tel_feedback,
                        url_eroare, tip_mesaj, browser, tag_search,
                        subiect_mesaj, mesaj_detaliat, data_incident, ora_incident,
                        luna_abonament, os, repro, satisfactie, severitate,
                        screenshot, culoare_eroare, cod_anonim, acord_contact
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $uid = $_SESSION['user_id'] ?? null;
                $stmt->execute([
                    $uid, $numeFeedback, $emailFeedback, $telFeedback,
                    $urlEroare, $tipMesaj, $browser, $tagSearch,
                    $subiectMesaj, $mesajDetaliat, $dataIncident, $oraIncident,
                    $lunaAbonament, $os, $repro, $satisfactie, $severitate,
                    $screenshotPath, $culoareEroare, $codAnonim, $acordContact
                ]);

                logActivity('feedback', "Feedback from '$numeFeedback' - '$subiectMesaj'");

                $message = 'Feedback-ul tău a fost trimis cu succes! Îți mulțumim!';
            } catch (Exception $e) {
                $error = 'Eroare la salvarea feedback-ului: ' . $e->getMessage();
            }
        }
    }
} else {
    header('Location: /feedback-form.php');
    exit;
}

$pageTitle = 'Feedback - Rezultat';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <div class="result-container">
        <?php if ($error): ?>
            <div class="result-card alert alert-error">
                <h2 style="color: var(--danger);">❌ Eroare</h2>
                <p><?php echo htmlspecialchars($error); ?></p>
                <a href="/feedback-form.php" class="btn btn-primary" style="margin-top:16px;">← Înapoi la formular</a>
            </div>
        <?php else: ?>
            <div class="result-card alert alert-success">
                <h2 style="color: #065f46;">✅ Feedback Trimis</h2>
                <p><?php echo htmlspecialchars($message); ?></p>
                <p style="color: var(--text-muted);">Feedback-ul tău ne ajută să îmbunătățim aplicația.</p>
                <div class="result-actions">
                    <a href="/feedback-form.php" class="btn btn-success">Trimite Alt Feedback</a>
                    <a href="/first-page.php" class="btn btn-muted">Dashboard</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
