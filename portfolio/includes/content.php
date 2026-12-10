<?php
require_once __DIR__ . '/functions.php';

function formText(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function csrfToken(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrfField(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrfToken()) . '">';
}

function requireCsrf(): void {
    if (!hash_equals(csrfToken(), formText('csrf'))) {
        http_response_code(403);
        exit('This form expired. Reload the page and try again.');
    }
}

function webUrl(?string $url): ?string {
    if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    return in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true) ? $url : null;
}

function imageUrl(?string $url): ?string {
    if ($url && preg_match('~^assets/(?:profile\.jpg|(?:uploads|projects)/[a-z0-9_-]+\.(?:jpg|png|gif|webp))$~D', $url)) {
        return is_file(__DIR__ . '/../' . $url) ? $url : null;
    }
    return webUrl($url);
}

function contentTypes(): array {
    return [
        'experience' => ['Experience', 'briefcase-business', ['title'=>'Role','subtitle'=>'Organization','period'=>'Dates','tags'=>'Transferable skills (comma-separated)','details'=>'Responsibilities (one per line)']],
        'skills' => ['Technical Skills', 'layers', ['title'=>'Category','subtitle'=>'Tools or skills (comma-separated)','context'=>'Skill group']],
        'projects' => ['Projects', 'layout-grid', ['title'=>'Project name','subtitle'=>'Project subtitle','context'=>'Project context','collaboration'=>'Collaboration','details'=>'Description','tags'=>'Technologies (comma-separated)','url'=>'Repository URL','image'=>'Screenshot URL or uploaded path']],
        'interests' => ['Personal Interests', 'heart', ['title'=>'Interest','details'=>'Description']],
        'certifications' => ['Certifications', 'badge-check', ['title'=>'Credential or training name','subtitle'=>'Issuer','period'=>'Date','details'=>'Details','url'=>'Credential URL']],
        'socials' => ['Social links', 'link', ['title'=>'Label','url'=>'Profile URL']],
    ];
}

function contentChoices(string $kind, string $key): array {
    if ($kind === 'skills' && $key === 'context') {
        return [''=>'Technical skills', 'academic'=>'Academic skills', 'additional'=>'Additional skills'];
    }
    if ($kind === 'projects' && $key === 'context') {
        return [''=>'Unspecified', 'academic'=>'Academic project', 'personal'=>'Personal project'];
    }
    if ($kind === 'projects' && $key === 'collaboration') {
        return [''=>'Unspecified', 'collaborative'=>'Collaborative project', 'individual'=>'Individual project'];
    }
    return [];
}

function contentTags(?string $value): array {
    return array_filter(array_map('trim', explode(',', $value ?? '')), 'strlen');
}

function contentRows(?string $kind = null): array {
    $sql = 'SELECT * FROM portfolio_content WHERE profile_id = 1';
    $stmt = getConnection()->prepare($sql . ($kind === null ? '' : ' AND kind = ?') . ' ORDER BY position, id');
    $stmt->execute($kind === null ? [] : [$kind]);
    return $stmt->fetchAll();
}

function contentSettings(): array {
    return getConnection()->query('SELECT * FROM portfolio_settings WHERE profile_id = 1')->fetch() ?: [];
}

function resumePdfPath(array $settings): ?string {
    $name = $settings['resume_filename'] ?? '';
    $path = __DIR__ . '/../storage/' . $name;
    return preg_match('/^[a-f0-9]{40}\.pdf$/D', $name) && is_file($path) ? $path : null;
}

function formInteger(string $name, int $min, int $max, ?int $fallback = null): ?int {
    $value = formText($name);
    if ($value === '') {
        return $fallback;
    }
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($number === false) {
        throw new InvalidArgumentException('Enter a valid number for ' . str_replace('_', ' ', $name) . '.');
    }
    return $number;
}

function saveContent(string $kind, int $id, array $fields, ?string $uploadedImage = null): void {
    $values = [];
    foreach ($fields as $key => $label) {
        $value = $key === 'image' && $uploadedImage !== null ? $uploadedImage : formText($key);
        $limit = ['details'=>10000,'title'=>255,'period'=>255][$key] ?? 500;
        if (mb_strlen($value) > $limit) {
            throw new InvalidArgumentException($label . ' is too long.');
        }
        if ($key === 'url' && $value !== '' && !webUrl($value)) {
            throw new InvalidArgumentException($label . ' must be a valid HTTP or HTTPS URL.');
        }
        if ($key === 'image' && $value !== '' && !imageUrl($value)) {
            throw new InvalidArgumentException('Choose a valid image URL or upload a screenshot.');
        }
        $choices = contentChoices($kind, $key);
        if ($choices && !array_key_exists($value, $choices)) {
            throw new InvalidArgumentException('Select a valid option for ' . $label . '.');
        }
        $values[$key] = $value;
    }
    if ($values['title'] === '' || ($kind === 'socials' && $values['url'] === '')) {
        throw new InvalidArgumentException('Complete the required fields.');
    }
    $values['position'] = formInteger('position', -10000, 10000, 0);
    $keys = array_keys($values);
    $pdo = getConnection();
    if ($id) {
        $assignments = implode(', ', array_map(static function ($key) { return "$key = ?"; }, $keys));
        $stmt = $pdo->prepare("UPDATE portfolio_content SET $assignments WHERE profile_id = 1 AND kind = ? AND id = ?");
        $stmt->execute(array_merge(array_values($values), [$kind, $id]));
        return;
    }
    $placeholders = implode(', ', array_fill(0, count($keys), '?'));
    $columns = implode(', ', $keys);
    $stmt = $pdo->prepare("INSERT INTO portfolio_content (profile_id, kind, $columns) VALUES (1, ?, $placeholders)");
    $stmt->execute(array_merge([$kind], array_values($values)));
}

function saveResume(array $file): string {
    $path = $file['tmp_name'] ?? '';
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || ($file['size'] ?? 0) > 10 * 1024 * 1024
        || !is_uploaded_file($path)
        || (new finfo(FILEINFO_MIME_TYPE))->file($path) !== 'application/pdf'
        || file_get_contents($path, false, null, 0, 5) !== '%PDF-') {
        throw new InvalidArgumentException('Upload a valid PDF up to 10 MB.');
    }
    $name = bin2hex(random_bytes(20)) . '.pdf';
    if (!move_uploaded_file($path, __DIR__ . '/../storage/' . $name)) {
        throw new RuntimeException('The PDF could not be saved.');
    }
    return $name;
}

function removeResume(?string $name): void {
    if ($name && preg_match('/^[a-f0-9]{40}\.pdf$/D', $name)) {
        $path = __DIR__ . '/../storage/' . $name;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
