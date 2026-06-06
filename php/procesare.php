<?php
/**
 * Process Resource Request Form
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
    $formId         = $_POST['form_id'] ?? '';
    $numeSolicitant = trim($_POST['nume_solicitant'] ?? '');
    $telefonContact = trim($_POST['telefon_contact'] ?? '');
    $emailContact   = trim($_POST['email_contact'] ?? '');
    $urlReferinta   = trim($_POST['url_referinta'] ?? '');
    $departament    = trim($_POST['departament'] ?? '');
    $resHw          = isset($_POST['res_hw']) ? 1 : 0;
    $resSw          = isset($_POST['res_sw']) ? 1 : 0;
    $resBg          = isset($_POST['res_bg']) ? 1 : 0;
    $costEstimat    = !empty($_POST['cost_estimat']) ? (float)$_POST['cost_estimat'] : null;
    $perioadaLuna   = trim($_POST['perioada_luna'] ?? '');
    $justificare    = trim($_POST['justificare'] ?? '');
    $prioritate     = in_array($_POST['prioritate'] ?? '', ['urgent', 'normal']) ? $_POST['prioritate'] : 'normal';
    $proiectDest    = trim($_POST['proiect_dest'] ?? '');
    $dataLimita     = trim($_POST['data_limita'] ?? '');
    $oraSedinta     = trim($_POST['ora_sedinta'] ?? '');
    $temporar       = in_array($_POST['temporar'] ?? '', ['da', 'nu']) ? $_POST['temporar'] : 'nu';
    $impact         = (int)($_POST['impact'] ?? 5);
    $culoareCod     = trim($_POST['culoare_cod'] ?? '#3b82f6');
    $pinConfirmare  = trim($_POST['pin_confirmare'] ?? '');

    if (empty($numeSolicitant)) {
        $error = 'Numele complet al solicitantului este obligatoriu.';
    } elseif (empty($emailContact) || !filter_var($emailContact, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresa de email este invalidă sau lipsește.';
    } else {
        // ---- UNRESTRICTED FILE UPLOAD: Vulnerable mode allows any file ----
        $documentatiePath = null;
        if (isset($_FILES['documentatie']) && $_FILES['documentatie']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['documentatie'];

            if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
                // DELIBERATELY VULNERABLE: No extension or MIME check
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'doc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = __DIR__ . '/uploads/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $documentatiePath = $filename;
                }
            } else {
                // SECURE: Only allow PDF
                if ($file['size'] > 5 * 1024 * 1024) {
                    $error = 'Fișierul de documentație este prea mare (maxim 5 MB).';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);
                    if ($mime !== 'application/pdf') {
                        $error = 'Doar fișiere PDF sunt acceptate pentru documentație.';
                    } else {
                        $filename = 'doc_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
                        $destPath = __DIR__ . '/uploads/' . $filename;
                        if (move_uploaded_file($file['tmp_name'], $destPath)) {
                            $documentatiePath = $filename;
                        }
                    }
                }
            }
        }

        if (!$error) {
            try {
                $pdo = getDatabase();
                $stmt = $pdo->prepare("
                    INSERT INTO resource_requests (
                        user_id, nume_solicitant, telefon_contact, email_contact,
                        url_referinta, departament, res_hw, res_sw, res_bg,
                        cost_estimat, perioada_luna, justificare, prioritate,
                        proiect_dest, data_limita, ora_sedinta, documentatie,
                        temporar, impact, culoare_cod, pin_confirmare
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $uid = $_SESSION['user_id'] ?? null;
                $stmt->execute([
                    $uid, $numeSolicitant, $telefonContact, $emailContact,
                    $urlReferinta, $departament, $resHw, $resSw, $resBg,
                    $costEstimat, $perioadaLuna, $justificare, $prioritate,
                    $proiectDest, $dataLimita, $oraSedinta, $documentatiePath,
                    $temporar, $impact, $culoareCod, $pinConfirmare
                ]);

                logActivity('resource_request', "Request from '$numeSolicitant' for project '$proiectDest'");

                $message = 'Cererea de resurse a fost trimisă cu succes!';
            } catch (Exception $e) {
                $error = 'Eroare la salvarea cererii: ' . $e->getMessage();
            }
        }
    }
} else {
    header('Location: /request-form.php');
    exit;
}

$pageTitle = 'Cerere Resurse - Rezultat';
require_once __DIR__ . '/includes/header.php';
?>

<main>
    <div class="result-container">
        <?php if ($error): ?>
            <div class="result-card alert alert-error">
                <h2 style="color: var(--danger);">❌ Eroare</h2>
                <p><?php echo htmlspecialchars($error); ?></p>
                <a href="/request-form.php" class="btn btn-primary" style="margin-top:16px;">← Înapoi la formular</a>
            </div>
        <?php else: ?>
            <div class="result-card alert alert-success">
                <h2 style="color: #065f46;">✅ Cerere Trimisă</h2>
                <p><?php echo htmlspecialchars($message); ?></p>
                <p style="color: var(--text-muted);">Cererea ta a fost înregistrată și va fi procesată în cel mai scurt timp.</p>
                <div class="result-actions">
                    <a href="/request-form.php" class="btn btn-primary">Trimite Altă Cerere</a>
                    <a href="/first-page.php" class="btn btn-muted">Înapoi la Dashboard</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
