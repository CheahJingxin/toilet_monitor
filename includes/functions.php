<?php
require_once __DIR__ . '/../config.php';

/** Escape output for safe HTML display */
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/** Set a one-time flash message */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Retrieve and clear the flash message */
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit;
}

/** Must be logged in to view page. Also enforces forced password change. */
function require_login() {
    if (empty($_SESSION['user_id'])) {
        redirect('/login.php');
    }
    $script = $_SERVER['SCRIPT_NAME'];
    $exempt = (strpos($script, 'change_password.php') !== false) || (strpos($script, 'logout.php') !== false);
    if (!$exempt && !empty($_SESSION['must_change_password'])) {
        redirect('/change_password.php');
    }
}

function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        redirect('/index.php');
    }
}

function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Save uploaded photos for a session.
 * $fileField is the name of the <input type="file" multiple> field.
 */
function save_session_photos(mysqli $conn, $session_id, $type, $fileField) {
    if (empty($_FILES[$fileField]) || empty($_FILES[$fileField]['name'][0])) {
        return ['count' => 0, 'errors' => []];
    }
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $files = $_FILES[$fileField];
    $count = 0;
    $errors = [];

    $stmt = $conn->prepare("INSERT INTO session_photos (session_id, photo_type, file_path) VALUES (?, ?, ?)");

    foreach ($files['name'] as $i => $name) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            if ($files['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                $errors[] = "Upload error for $name";
            }
            continue;
        }
        if ($files['size'][$i] > MAX_PHOTO_SIZE) {
            $errors[] = "$name is too large (max 5MB)";
            continue;
        }
        $tmpPath = $files['tmp_name'][$i];
        $mime = mime_content_type($tmpPath);
        if (!in_array($mime, $allowed, true)) {
            $errors[] = "$name is not a valid image";
            continue;
        }
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $ext = preg_replace('/[^a-zA-Z0-9]/', '', $ext);
        if ($ext === '') { $ext = 'jpg'; }
        $newName = 'sess' . $session_id . '_' . $type . '_' . uniqid() . '.' . strtolower($ext);
        $destPath = UPLOAD_DIR . $newName;

        if (move_uploaded_file($tmpPath, $destPath)) {
            $relPath = 'uploads/' . $newName;
            $stmt->bind_param('iss', $session_id, $type, $relPath);
            $stmt->execute();
            $count++;
        } else {
            $errors[] = "Could not save $name";
        }
    }
    $stmt->close();
    return ['count' => $count, 'errors' => $errors];
}

/** Fetch toilets assigned to a given user */
function get_assigned_toilets(mysqli $conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT t.* FROM toilets t
        JOIN user_toilets ut ON ut.toilet_id = t.id
        WHERE ut.user_id = ? AND t.status = 'active'
        ORDER BY t.name
    ");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/** Check whether a user is assigned to a toilet */
function is_user_assigned(mysqli $conn, $user_id, $toilet_id) {
    $stmt = $conn->prepare("SELECT id FROM user_toilets WHERE user_id = ? AND toilet_id = ?");
    $stmt->bind_param('ii', $user_id, $toilet_id);
    $stmt->execute();
    $stmt->store_result();
    $ok = $stmt->num_rows > 0;
    $stmt->close();
    return $ok;
}

/** Get the current active session (if any) for a user + toilet */
function get_active_session(mysqli $conn, $user_id, $toilet_id) {
    $stmt = $conn->prepare("
        SELECT * FROM toilet_sessions
        WHERE user_id = ? AND toilet_id = ? AND status = 'active'
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->bind_param('ii', $user_id, $toilet_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/** Fetch photos for a session, grouped by type */
function get_session_photos(mysqli $conn, $session_id) {
    $stmt = $conn->prepare("SELECT * FROM session_photos WHERE session_id = ? ORDER BY id");
    $stmt->bind_param('i', $session_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $checkin = [];
    $checkout = [];
    while ($row = $res->fetch_assoc()) {
        if ($row['photo_type'] === 'checkin') $checkin[] = $row;
        else $checkout[] = $row;
    }
    $stmt->close();
    return ['checkin' => $checkin, 'checkout' => $checkout];
}

function format_dt($dt) {
    if (!$dt) return '-';
    return date('d M Y, h:i A', strtotime($dt));
}
