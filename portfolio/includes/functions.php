<?php
require_once __DIR__ . '/db.php';

/* ---------------------------------------------------------
   PROFILE
--------------------------------------------------------- */

function getProfile(int $id = 1): ?array {
    $pdo = getConnection();
    $stmt = $pdo->prepare('SELECT * FROM profile WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function updateProfile(int $id, array $data): bool {
    $pdo = getConnection();
    $stmt = $pdo->prepare(
        'UPDATE profile SET
            full_name = :full_name,
            tagline = :tagline,
            about_me = :about_me,
            address = :address,
            career_objective = :career_objective,
            date_of_birth = :date_of_birth,
            gender = :gender,
            place_of_birth = :place_of_birth,
            email = :email,
            github_url = :github_url,
            phone = :phone,
            photo_url = :photo_url
         WHERE id = :id'
    );
    return $stmt->execute([
        ':full_name'         => $data['full_name'],
        ':tagline'           => $data['tagline'],
        ':about_me'          => $data['about_me'],
        ':address'           => $data['address'],
        ':career_objective'  => $data['career_objective'],
        ':date_of_birth'     => $data['date_of_birth'] ?: null,
        ':gender'            => $data['gender'],
        ':place_of_birth'    => $data['place_of_birth'],
        ':email'             => $data['email'],
        ':github_url'        => $data['github_url'],
        ':phone'             => $data['phone'],
        ':photo_url'         => $data['photo_url'],
        ':id'                => $id,
    ]);
}

/* ---------------------------------------------------------
   PHOTO UPLOAD
--------------------------------------------------------- */

/**
 * Validates and saves an uploaded photo (from $_FILES['photo_file']).
 * Returns ['success' => true, 'path' => 'assets/uploads/xxx.jpg'] on success,
 * or ['success' => false, 'error' => 'message'] on failure.
 */
function handlePhotoUpload(array $file): array {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Photo upload failed. Please try again.'];
    }
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'Photo must be smaller than 5MB.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    $dimensions = @getimagesize($file['tmp_name']);
    if (!isset($extMap[$mimeType]) || !$dimensions || $dimensions['mime'] !== $mimeType) {
        return ['success' => false, 'error' => 'Only JPG, PNG, GIF, or WEBP images are allowed.'];
    }

    $uploadDir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'profile_' . bin2hex(random_bytes(8)) . '.' . $extMap[$mimeType];
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Could not save the uploaded photo.'];
    }

    return ['success' => true, 'path' => 'assets/uploads/' . $filename];
}

/**
 * Deletes a previously uploaded photo file, but only if it lives inside
 * assets/uploads/ (never touches external URLs or the default avatar).
 */
function deleteOldUploadedPhoto(?string $photoUrl): void {
    if (!$photoUrl) return;
    if (!preg_match('~^assets/uploads/profile_[a-f0-9]{16}\.(?:jpg|png|gif|webp)$~D', $photoUrl)) return;

    $fullPath = __DIR__ . '/../' . $photoUrl;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/* ---------------------------------------------------------
   EDUCATION
--------------------------------------------------------- */

function getEducation(int $profileId = 1): array {
    $pdo = getConnection();
    $stmt = $pdo->prepare('SELECT * FROM education WHERE profile_id = :pid ORDER BY sort_order ASC, year_start ASC, id ASC');
    $stmt->execute([':pid' => $profileId]);
    return $stmt->fetchAll();
}

function addEducation(int $profileId, array $data): bool {
    $pdo = getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO education (profile_id, level, institution, year_start, year_end, sort_order, academic_status, coursework, achievements)
         VALUES (:pid, :level, :institution, :ys, :ye, :sort, :status, :coursework, :achievements)'
    );
    return $stmt->execute([
        ':pid'         => $profileId,
        ':level'       => $data['level'],
        ':institution' => $data['institution'],
        ':ys'          => $data['year_start'] ?: null,
        ':ye'          => $data['year_end'] ?: null,
        ':sort'        => $data['sort_order'] ?? 0,
        ':status'      => $data['academic_status'] ?? '',
        ':coursework'  => $data['coursework'] ?? null,
        ':achievements'=> $data['achievements'] ?? null,
    ]);
}

function updateEducation(int $id, array $data): bool {
    $pdo = getConnection();
    $stmt = $pdo->prepare(
        'UPDATE education SET level = :level, institution = :institution,
         year_start = :ys, year_end = :ye, sort_order = :sort WHERE id = :id'
    );
    return $stmt->execute([
        ':level'       => $data['level'],
        ':institution' => $data['institution'],
        ':ys'          => $data['year_start'] ?: null,
        ':ye'          => $data['year_end'] ?: null,
        ':sort'        => $data['sort_order'] ?? 0,
        ':id'          => $id,
    ]);
}

function deleteEducation(int $id): bool {
    $pdo = getConnection();
    $stmt = $pdo->prepare('DELETE FROM education WHERE id = :id');
    return $stmt->execute([':id' => $id]);
}

/* ---------------------------------------------------------
   MISC
--------------------------------------------------------- */

function calculateAge(?string $dob): ?int {
    if (!$dob) return null;
    try {
        $birth = new DateTime($dob);
        $today = new DateTime('today');
        return $birth->diff($today)->y;
    } catch (Exception $e) {
        return null;
    }
}

function h(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
