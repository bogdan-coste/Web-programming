<?php
/**
 * Profile Page - View/Edit profile, upload pictures, manage gallery.
 * Contains: Unrestricted File Upload vulnerability, XSS in bio, CSRF weakness.
 */

require_once __DIR__ . '/includes/session.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

autoLoginFromCookie();
requireAuth();

$user    = getCurrentUser();
$message = '';
$error   = '';

$galleryDir = __DIR__ . '/uploads/gallery/';
if (!is_dir($galleryDir)) {
    mkdir($galleryDir, 0755, true);
}

// Ensure profile_pics dir exists
$profileDir = __DIR__ . '/uploads/profile_pics/';
if (!is_dir($profileDir)) {
    mkdir($profileDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'upload_picture' && isset($_FILES['profile_picture'])) {
        $file = $_FILES['profile_picture'];

        if ($file['error'] === UPLOAD_ERR_OK) {
            // --- VULNERABLE: Skip MIME check ---
            if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
                $maxSize = 10 * 1024 * 1024; // Larger size allowed
                // MIME check removed entirely
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                if (empty($ext)) $ext = 'jpg';
            } else {
                // SECURE: Strict validation
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $maxSize = 2 * 1024 * 1024;
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                if (!in_array($mimeType, $allowedTypes)) {
                    $error = 'File type not allowed. Only JPEG, PNG, GIF, and WebP are accepted.';
                } elseif ($file['size'] > $maxSize) {
                    $error = 'File is too large. Maximum size is 2 MB.';
                }

                $ext = match($mimeType ?? '') {
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/gif'  => 'gif',
                    'image/webp' => 'webp',
                    default => 'jpg',
                };
            }

            if (!$error) {
                if ($file['size'] > $maxSize) {
                    $error = 'File is too large. Maximum size is ' . ($maxSize / 1024 / 1024) . ' MB.';
                } else {
                    $filename = 'profile_' . $user['id'] . '_' . time() . '.' . $ext;
                    $destPath = $profileDir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $destPath)) {
                        if ($user['profile_picture'] && file_exists($profileDir . $user['profile_picture'])) {
                            unlink($profileDir . $user['profile_picture']);
                        }

                        try {
                            $pdo = getDatabase();
                            $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                            $stmt->execute([$filename, $user['id']]);

                            $stmt2 = $pdo->prepare("INSERT INTO uploaded_files (user_id, file_name, file_path, mime_type, file_size) VALUES (?, ?, ?, ?, ?)");
                            $stmt2->execute([$user['id'], $filename, $destPath, $mimeType ?? 'application/octet-stream', $file['size']]);

                            $message = 'Profile picture uploaded successfully!';
                            logActivity('upload_picture', "Uploaded profile picture: $filename");
                            $user = getCurrentUser();
                        } catch (Exception $e) {
                            $error = 'Database error while updating profile picture.';
                        }
                    } else {
                        $error = 'Failed to save the uploaded file.';
                    }
                }
            }
        } else {
            $error = 'File upload error (code: ' . $file['error'] . ').';
        }
    }

    elseif ($_POST['action'] === 'delete_picture') {
        if ($user['profile_picture']) {
            $picPath = $profileDir . $user['profile_picture'];
            if (file_exists($picPath)) {
                unlink($picPath);
            }

            try {
                $pdo = getDatabase();
                $stmt = $pdo->prepare("UPDATE users SET profile_picture = NULL WHERE id = ?");
                $stmt->execute([$user['id']]);
                $message = 'Profile picture deleted.';
                logActivity('delete_picture', 'Deleted profile picture');
                $user = getCurrentUser();
            } catch (Exception $e) {
                $error = 'Database error while deleting profile picture.';
            }
        }
    }

    elseif ($_POST['action'] === 'upload_gallery' && isset($_FILES['gallery_photo'])) {
        $file = $_FILES['gallery_photo'];

        if ($file['error'] === UPLOAD_ERR_OK) {
            // --- VULNERABLE: Skip MIME check, allow PHP ---
            if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
                $maxSize = 10 * 1024 * 1024;
                // No MIME check — accept anything
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                if (empty($ext)) $ext = 'jpg';
                $mimeType = mime_content_type($file['tmp_name']) ?: 'application/octet-stream';
            } else {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $maxSize = 5 * 1024 * 1024;
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                if (!in_array($mimeType, $allowedTypes)) {
                    $error = 'File type not allowed. Only JPEG, PNG, GIF, and WebP are accepted.';
                } elseif ($file['size'] > $maxSize) {
                    $error = 'File is too large. Maximum size is 5 MB.';
                }

                $ext = match($mimeType ?? '') {
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/gif'  => 'gif',
                    'image/webp' => 'webp',
                    default => 'jpg',
                };
            }

            if (!$error) {
                if ($file['size'] > $maxSize) {
                    $error = 'File is too large. Maximum size is ' . ($maxSize / 1024 / 1024) . ' MB.';
                } else {
                    $filename = 'gallery_' . $user['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $destPath = $galleryDir . $filename;

                    if (move_uploaded_file($file['tmp_name'], $destPath)) {
                        try {
                            $pdo = getDatabase();
                            $stmt = $pdo->prepare("INSERT INTO uploaded_files (user_id, file_name, file_path, mime_type, file_size) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$user['id'], $filename, $destPath, $mimeType, $file['size']]);
                            $message = 'Gallery photo uploaded successfully!';
                            logActivity('upload_gallery', "Uploaded gallery photo: $filename");
                        } catch (Exception $e) {
                            $error = 'Database error while saving gallery photo.';
                            if (file_exists($destPath)) unlink($destPath);
                        }
                    } else {
                        $error = 'Failed to save the uploaded file.';
                    }
                }
            }
        } else {
            $error = 'File upload error (code: ' . $file['error'] . ').';
        }
    }

    elseif ($_POST['action'] === 'delete_gallery' && !empty($_POST['file_id'])) {
        $fileId = (int)$_POST['file_id'];
        try {
            $pdo = getDatabase();
            $stmt = $pdo->prepare("SELECT * FROM uploaded_files WHERE id = ? AND user_id = ?");
            $stmt->execute([$fileId, $user['id']]);
            $file = $stmt->fetch();

            if ($file) {
                if (file_exists($file['file_path'])) {
                    unlink($file['file_path']);
                }
                $pdo->prepare("DELETE FROM uploaded_files WHERE id = ?")->execute([$fileId]);
                $message = 'Gallery photo deleted.';
                logActivity('delete_gallery', "Deleted gallery photo: {$file['file_name']}");
            } else {
                $error = 'File not found or access denied.';
            }
        } catch (Exception $e) {
            $error = 'Database error while deleting gallery photo.';
        }
    }

    elseif ($_POST['action'] === 'update_profile') {
        // CSRF validation (skipped in vulnerable mode)
        validateCsrf();

        $fullName   = trim($_POST['full_name'] ?? '');
        $bio        = trim($_POST['bio'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');

        if (empty($fullName)) {
            $error = 'Full name is required.';
        } else {
            try {
                $pdo = getDatabase();
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, bio = ?, department = ?, phone = ? WHERE id = ?");
                $stmt->execute([$fullName, $bio, $department, $phone, $user['id']]);
                $message = 'Profile updated successfully!';
                logActivity('update_profile', 'Updated profile information');
                $user = getCurrentUser();
            } catch (Exception $e) {
                $error = 'Database error while updating profile.';
            }
        }
    }
}

// ---- Fetch user's gallery photos ----
$galleryPhotos = [];
try {
    $pdo = getDatabase();
    $stmt = $pdo->prepare("
        SELECT id, file_name, file_path, mime_type, file_size, uploaded_at 
        FROM uploaded_files 
        WHERE user_id = ? 
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$user['id']]);
    $galleryPhotos = $stmt->fetchAll();
} catch (Exception $e) {
    // Gallery unavailable — non-fatal
}

$pageTitle = 'My Profile - Project Management System';
require_once __DIR__ . '/includes/header.php';
?>

<main class="profile-container">
    <h1>👤 My Profile</h1>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Profile Header with Avatar -->
    <section class="profile-header">
        <div class="profile-avatar">
            <?php if ($user['profile_picture'] && file_exists($profileDir . $user['profile_picture'])): ?>
                <img src="/uploads/profile_pics/<?php echo htmlspecialchars($user['profile_picture']); ?>"
                     alt="Profile Picture">
            <?php else: ?>
                <div class="profile-avatar-placeholder">
                    <?php echo strtoupper(substr($user['username'] ?? 'U', 0, 1)); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="profile-info">
            <h3><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h3>
            <p class="profile-meta">@<?php echo htmlspecialchars($user['username']); ?> &middot; <?php echo htmlspecialchars($user['role']); ?></p>
            <p class="profile-meta"><?php echo htmlspecialchars($user['email']); ?></p>

            <div class="profile-actions">
                <form method="post" action="/profile.php" enctype="multipart/form-data">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="upload_picture">
                    <label class="btn btn-primary btn-upload">
                        Upload Picture
                        <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/gif,image/webp"
                               onchange="this.form.submit()">
                    </label>
                </form>

                <?php if ($user['profile_picture']): ?>
                    <form method="post" action="/profile.php">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="delete_picture">
                        <button type="submit" class="btn btn-danger"
                                onclick="return confirm('Delete profile picture?')">
                            Delete Picture
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Profile Edit Form -->
    <section class="profile-form-section">
        <h3>Edit Profile Information</h3>

        <form method="post" action="/profile.php">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label for="username_display">Username:</label>
                <input type="text" id="username_display" readonly class="readonly-field"
                       value="<?php echo htmlspecialchars($user['username']); ?>">
            </div>

            <div class="form-group">
                <label for="email_display">Email:</label>
                <input type="text" id="email_display" readonly class="readonly-field"
                       value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>

            <div class="form-group">
                <label for="role_display">Role:</label>
                <input type="text" id="role_display" readonly class="readonly-field"
                       value="<?php echo htmlspecialchars(ucfirst($user['role'])); ?>">
            </div>

            <div class="form-group">
                <label for="full_name">Full Name:</label>
                <input type="text" id="full_name" name="full_name"
                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                       placeholder="Your full name">
            </div>

            <div class="form-group">
                <label for="department">Department:</label>
                <select id="department" name="department">
                    <option value="">-- Select Department --</option>
                    <?php
                    $departments = ['IT Department', 'Human Resources', 'Marketing', 'Sales Team', 'Finance', 'Operations', 'Computer Science'];
                    foreach ($departments as $dept):
                        $selected = ($user['department'] === $dept) ? ' selected' : '';
                    ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>"<?php echo $selected; ?>>
                            <?php echo htmlspecialchars($dept); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="phone">Phone:</label>
                <input type="text" id="phone" name="phone"
                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                       placeholder="07xx xxx xxx">
            </div>

            <div class="form-group">
                <label for="bio">Bio:</label>
                <textarea id="bio" name="bio" rows="4"
                          placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
            </div>

            <div style="text-align:right; margin-top:20px;">
                <button type="submit" class="btn btn-success">
                    Save Changes
                </button>
            </div>
        </form>
    </section>

    <!-- Bio Display Section (XSS Vector) -->
    <section class="profile-form-section">
        <h3>📝 About Me</h3>
        <div style="padding: 16px; background: var(--bg); border-radius: 8px; border: 1px solid var(--border);">
            <?php
            // --- XSS VULNERABILITY: Unescaped bio output ---
            if ($user['bio']) {
                if (defined('SECURITY_MODE') && SECURITY_MODE === 'vulnerable') {
                    // DELIBERATELY VULNERABLE: Raw output (stored XSS)
                    echo $user['bio'];
                } else {
                    // SECURE: Escaped output
                    echo nl2br(htmlspecialchars($user['bio'], ENT_QUOTES, 'UTF-8'));
                }
            } else {
                echo '<p style="color: var(--text-muted);">No bio yet. Edit your profile above.</p>';
            }
            ?>
        </div>
    </section>

    <!-- Photo Gallery Section -->
    <section class="profile-form-section">
        <h3>📸 Photo Gallery</h3>
        <p style="color: var(--text-muted); margin: 0 0 20px 0; font-size: 0.9rem;">
            Upload additional photos to your gallery. These are separate from your profile picture.
        </p>

        <form method="post" action="/profile.php" enctype="multipart/form-data" style="margin-bottom: 24px;">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="upload_gallery">
            <label class="btn btn-primary btn-upload">
                + Add Photo to Gallery
                <input type="file" name="gallery_photo" accept="image/jpeg,image/png,image/gif,image/webp"
                       onchange="this.form.submit()">
            </label>
            <span style="margin-left: 12px; font-size: 0.85rem; color: var(--text-muted);">JPEG, PNG, GIF, WebP — max 5 MB</span>
        </form>

        <?php
        $galleryOnly = array_filter($galleryPhotos, function($p) use ($galleryDir) {
            return str_starts_with($p['file_path'], $galleryDir);
        });
        ?>

        <?php if (empty($galleryOnly)): ?>
            <div class="empty-state" style="padding: 32px;">
                <div class="empty-state-icon">🖼️</div>
                <h3>No gallery photos yet</h3>
                <p>Upload your first photo using the button above.</p>
            </div>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($galleryOnly as $photo):
                    $webPath = '/uploads/gallery/' . basename($photo['file_path']);
                    $sizeKB = round(($photo['file_size'] ?? 0) / 1024, 1);
                ?>
                <div class="gallery-item">
                    <div class="gallery-img-wrapper">
                        <img src="<?php echo htmlspecialchars($webPath); ?>" 
                             alt="Gallery photo" 
                             loading="lazy">
                        <div class="gallery-overlay">
                            <form method="post" action="/profile.php" style="margin:0;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="delete_gallery">
                                <input type="hidden" name="file_id" value="<?php echo (int)$photo['id']; ?>">
                                <button type="submit" class="btn btn-danger"
                                        onclick="return confirm('Delete this photo?')"
                                        title="Delete photo">
                                    🗑️
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="gallery-meta">
                        <span class="gallery-date"><?php echo htmlspecialchars(date('M j, Y', strtotime($photo['uploaded_at'] ?? ''))); ?></span>
                        <span class="gallery-size"><?php echo $sizeKB; ?> KB</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php
        $nonGallery = array_filter($galleryPhotos, function($p) use ($galleryDir) {
            return !str_starts_with($p['file_path'], $galleryDir);
        });
        ?>
        <?php if (!empty($nonGallery)): ?>
            <div style="margin-top: 32px;">
                <h4 style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 12px;">Upload History</h4>
                <div class="table-responsive-wrapper">
                    <table>
                        <thead>
                            <tr><th>File</th><th>Size</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($nonGallery as $f): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(basename($f['file_path'])); ?></td>
                                <td><?php echo round(($f['file_size'] ?? 0) / 1024, 1); ?> KB</td>
                                <td><?php echo htmlspecialchars($f['uploaded_at'] ?? ''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
