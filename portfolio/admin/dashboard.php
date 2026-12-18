<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../includes/content.php';

header('Cache-Control: no-store');
$profile = getProfile();
$settings = contentSettings();
$types = contentTypes();
$tabs = array_merge(
    ['overview'=>['Overview','layout-dashboard'], 'profile'=>['Profile & Contact','user-round'], 'about'=>['About Me','file-text'], 'education'=>['Education','graduation-cap']],
    $types,
    ['appearance'=>['Appearance & privacy','palette'],
     'resume'=>['Résumé PDF','file-down'], 'messages'=>['Messages','mail'], 'account'=>['Change Password','key-round']]
);
$tab = $_GET['tab'] ?? 'overview';
if (!is_string($tab) || !isset($tabs[$tab])) {
    $tab = 'overview';
}
$pdo = getConnection();
$profileFields = [
    'full_name'=>['Full name','text',150], 'tagline'=>['Intro label','text',200],
    'address'=>['Address','text',255], 'date_of_birth'=>['Date of birth','date',10],
    'gender'=>['Gender','text',20], 'place_of_birth'=>['Place of birth','text',150],
    'email'=>['Public email','email',150], 'phone'=>['Phone','tel',30],
];
$message = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $uploadedPhoto = null;
    $uploadedResume = null;
    try {
        $action = formText('action');
        $id = formInteger('id', 1, PHP_INT_MAX, 0);
        if ($tab === 'socials' && $action === 'github') {
            $url = formText('github_url');
            if ($url && (strlen($url) > 255 || !webUrl($url) || strtolower(parse_url($url, PHP_URL_HOST)) !== 'github.com')) {
                throw new InvalidArgumentException('Enter a valid github.com profile URL.');
            }
            $pdo->prepare('UPDATE profile SET github_url = ? WHERE id = 1')->execute([$url]);
        } elseif (isset($types[$tab])) {
            if ($action === 'delete') {
                $pdo->prepare('DELETE FROM portfolio_content WHERE profile_id = 1 AND kind = ? AND id = ?')->execute([$tab, $id]);
            } else {
                if ($tab === 'projects' && ($_FILES['project_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $upload = handlePhotoUpload($_FILES['project_image']);
                    if (!$upload['success']) {
                        throw new InvalidArgumentException($upload['error']);
                    }
                    $uploadedPhoto = $upload['path'];
                }
                saveContent($tab, $id, $types[$tab][2], $uploadedPhoto);
                $uploadedPhoto = null;
            }
        } elseif ($tab === 'education') {
            if ($action === 'delete') {
                $pdo->prepare('DELETE FROM education WHERE profile_id = 1 AND id = ?')->execute([$id]);
            } else {
                $data = [
                    'level'=>formText('level'), 'institution'=>formText('institution'),
                    'year_start'=>formInteger('year_start', 1901, 2155),
                    'year_end'=>formInteger('year_end', 1901, 2155),
                    'sort_order'=>formInteger('sort_order', -10000, 10000, 0),
                    'academic_status'=>formText('academic_status'),
                    'coursework'=>formText('coursework'),
                    'achievements'=>formText('achievements'),
                ];
                if ($data['level'] === '' || $data['institution'] === '' || mb_strlen($data['level']) > 100
                    || mb_strlen($data['institution']) > 200 || mb_strlen($data['academic_status']) > 100
                    || max(mb_strlen($data['coursework']), mb_strlen($data['achievements'])) > 10000
                    || ($data['year_start'] && $data['year_end'] && $data['year_start'] > $data['year_end'])) {
                    throw new InvalidArgumentException('Enter a level, institution, and a valid year range.');
                }
                if ($id) {
                    $stmt = $pdo->prepare('UPDATE education SET level = ?, institution = ?, year_start = ?, year_end = ?, sort_order = ?, academic_status = ?, coursework = ?, achievements = ? WHERE profile_id = 1 AND id = ?');
                    $stmt->execute(array_merge(array_values($data), [$id]));
                } else {
                    addEducation(1, $data);
                }
            }
        } elseif ($tab === 'profile') {
            $data = $profile;
            foreach ($profileFields as $key => [$label, $input, $limit]) {
                $data[$key] = formText($key);
                if (mb_strlen($data[$key]) > $limit) {
                    throw new InvalidArgumentException($label . ' is too long.');
                }
            }
            $birth = $data['date_of_birth'];
            if ($data['full_name'] === '' || ($data['email'] && !filter_var($data['email'], FILTER_VALIDATE_EMAIL))
                || ($birth && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $birth)
                    || !checkdate((int) substr($birth, 5, 2), (int) substr($birth, 8, 2), (int) substr($birth, 0, 4))))) {
                throw new InvalidArgumentException('Enter a name, and check the email and date of birth.');
            }
            $photoUrl = formText('photo_url');
            if (mb_strlen($photoUrl) > 500 || ($photoUrl && !imageUrl($photoUrl))) {
                throw new InvalidArgumentException('Choose a valid photo URL or upload an image.');
            }
            $data['photo_url'] = $photoUrl;
            if (($_FILES['photo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = handlePhotoUpload($_FILES['photo_file']);
                if (!$upload['success']) {
                    throw new InvalidArgumentException($upload['error']);
                }
                $data['photo_url'] = $uploadedPhoto = $upload['path'];
            }
            $stmt = $pdo->prepare('UPDATE profile SET full_name = ?, tagline = ?, address = ?, date_of_birth = ?,
                gender = ?, place_of_birth = ?, email = ?, phone = ?, photo_url = ? WHERE id = 1');
            $stmt->execute([$data['full_name'], $data['tagline'], $data['address'], $birth ?: null, $data['gender'],
                $data['place_of_birth'], $data['email'], $data['phone'], $data['photo_url']]);
            $uploadedPhoto = null;
        } elseif ($tab === 'about') {
            $headline = formText('headline');
            $roles = formText('roles');
            $intro = formText('introduction');
            $about = formText('about_me');
            $summary = formText('about_summary');
            $objective = formText('career_objective');
            if (mb_strlen($headline) > 240 || mb_strlen($roles) > 500
                || max(mb_strlen($intro), mb_strlen($about), mb_strlen($summary), mb_strlen($objective)) > 10000) {
                throw new InvalidArgumentException('Shorten the headline, roles, or profile text.');
            }
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE profile SET about_me = ?, career_objective = ? WHERE id = 1')->execute([$about, $objective]);
            $pdo->prepare('UPDATE portfolio_settings SET headline = ?, roles = ?, introduction = ?, about_summary = ? WHERE profile_id = 1')->execute([$headline, $roles, $intro, $summary]);
            $pdo->commit();
        } elseif ($tab === 'appearance') {
            $theme = formText('theme');
            if (!in_array($theme, ['system','light','dark'], true)) {
                throw new InvalidArgumentException('Select a valid default theme.');
            }
            $pdo->prepare('UPDATE portfolio_settings SET theme = ?, show_email = ?, show_phone = ?, show_personal = ? WHERE profile_id = 1')
                ->execute([$theme, (int) (formText('show_email') === '1'), (int) (formText('show_phone') === '1'), (int) (formText('show_personal') === '1')]);
        } elseif ($tab === 'resume') {
            if ($action !== 'delete') {
                $uploadedResume = saveResume($_FILES['resume_file'] ?? []);
            }
            $pdo->beginTransaction();
            $old = $pdo->query('SELECT resume_filename FROM portfolio_settings WHERE profile_id = 1 FOR UPDATE')->fetchColumn();
            $pdo->prepare('UPDATE portfolio_settings SET resume_filename = ? WHERE profile_id = 1')->execute([$uploadedResume]);
            $pdo->commit();
            $uploadedResume = null;
            removeResume($old ?: null);
        } elseif ($tab === 'messages' && $action === 'delete') {
            $pdo->prepare('DELETE FROM portfolio_messages WHERE id = ?')->execute([$id]);
        } elseif ($tab === 'account') {
            $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
            $stmt->execute([$_SESSION[PORTFOLIO_ADMIN_KEY]]);
            $existing = $stmt->fetchColumn();
            $current = $_POST['current_password'] ?? null;
            $next = $_POST['new_password'] ?? null;
            if (!$existing || !is_string($current) || !password_verify($current, $existing)) {
                throw new InvalidArgumentException('Current password is incorrect.');
            }
            if (!is_string($next) || strlen($next) < 8 || strlen($next) > 72 || strpos($next, "\0") !== false
                || $next !== ($_POST['confirm_password'] ?? null)) {
                throw new InvalidArgumentException('Enter matching passwords between 8 and 72 bytes.');
            }
            $stmt = $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ? AND BINARY password_hash = ?');
            $stmt->execute([password_hash($next, PASSWORD_DEFAULT), $_SESSION[PORTFOLIO_ADMIN_KEY], $existing]);
            if ($stmt->rowCount() !== 1) {
                throw new InvalidArgumentException('The password changed in another session. Try again.');
            }
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
        } else {
            http_response_code(400);
            exit('Invalid dashboard action.');
        }
        $_SESSION['admin_notice'] = 'Changes saved.';
        header('Location: ?tab=' . $tab, true, 303);
        exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($uploadedPhoto) {
            deleteOldUploadedPhoto($uploadedPhoto);
        }
        if ($uploadedResume) {
            removeResume($uploadedResume);
        }
        if ($exception instanceof InvalidArgumentException) {
            $error = $exception->getMessage();
        } else {
            error_log((string) $exception);
            $error = 'The change could not be saved. Please try again.';
        }
        http_response_code(422);
    }
}

$rows = [];
if (isset($types[$tab])) {
    $rows = contentRows($tab);
} elseif ($tab === 'education') {
    $rows = getEducation();
} elseif ($tab === 'messages') {
    $rows = $pdo->query('SELECT * FROM portfolio_messages ORDER BY received_at DESC, id DESC')->fetchAll();
}
$edit = [];
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
foreach ($rows as $row) {
    if ((int) $row['id'] === $editId) {
        $edit = $row;
        break;
    }
}
$listFields = $types[$tab][2] ?? ($tab === 'education' ? [
    'level'=>'Level or degree','institution'=>'Institution','academic_status'=>'Academic status',
    'year_start'=>'Start year','year_end'=>'End year','coursework'=>'Relevant coursework',
    'achievements'=>'Academic achievements','sort_order'=>'Sort order',
] : []);
if (isset($types[$tab])) {
    $listFields['position'] = 'Sort order';
}

function dashboardField(string $key, string $label, string $type, ?string $value, int $length = 0, bool $required = false): void {
    ?>
    <div class="field">
        <label for="<?= h($key) ?>"><?= h($label) ?></label>
        <?php if ($type === 'textarea'): ?>
            <textarea id="<?= h($key) ?>" name="<?= h($key) ?>" <?= $length ? 'maxlength="' . $length . '"' : '' ?>><?= h($value) ?></textarea>
        <?php else: ?>
            <input id="<?= h($key) ?>" name="<?= h($key) ?>" type="<?= h($type) ?>" value="<?= h($value) ?>"
                <?= $length ? 'maxlength="' . $length . '"' : '' ?> <?= $required ? 'required' : '' ?>>
        <?php endif; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en" data-default-theme="<?= h($settings['theme']) ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($tabs[$tab][0]) ?> | RhaiWeb Admin</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/theme.js"></script>
    <script src="../assets/lucide.js" defer></script><script src="../assets/site.js" defer></script>
</head>
<body class="dashboard">
<a class="skip-link" href="#admin-main">Skip to content</a>
<aside class="admin-sidebar">
    <a class="brand" href="?tab=overview"><span class="brand-mark"><i data-lucide="terminal"></i></span>Rhai<span>Web</span></a>
    <nav aria-label="Admin navigation">
        <?php foreach ($tabs as $key => [$label, $icon]): ?>
            <a href="?tab=<?= h($key) ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>><i data-lucide="<?= h($icon) ?>"></i><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="logout.php"><?= csrfField() ?><button class="side-logout" type="submit"><i data-lucide="log-out"></i> Log out</button></form>
</aside>
<main class="admin-main" id="admin-main">
    <header class="admin-top">
        <div><p class="eyebrow"><span></span>Portfolio Studio</p><h1><?= h($tabs[$tab][0]) ?></h1></div>
        <div class="header-actions">
            <button class="icon-btn theme-toggle" type="button" aria-label="Toggle color theme"><i data-lucide="moon"></i><i data-lucide="sun"></i></button>
            <a class="btn secondary" href="../" target="_blank" rel="noopener noreferrer">Preview Portfolio <i data-lucide="arrow-up-right"></i></a>
        </div>
    </header>
    <?php if ($message): ?><p class="alert success" role="status"><?= h($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="alert error" role="alert"><?= h($error) ?></p><?php endif; ?>

    <?php if ($tab === 'overview'):
        $counts = array_count_values(array_column(contentRows(), 'kind'));
        $counts['education'] = count(getEducation());
        $counts['messages'] = (int) $pdo->query('SELECT COUNT(*) FROM portfolio_messages')->fetchColumn();
    ?>
        <div class="admin-banner"><h2><?= h($profile['full_name']) ?></h2><p><?= h($settings['headline']) ?></p><a class="btn" href="?tab=profile">Edit Profile <i data-lucide="arrow-right"></i></a></div>
        <div class="overview-grid">
        <?php foreach (['education','projects','skills','messages'] as $key): ?>
            <a class="stat" href="?tab=<?= h($key) ?>"><i data-lucide="<?= h($tabs[$key][1]) ?>"></i><strong><?= $counts[$key] ?? 0 ?></strong><?= h($tabs[$key][0]) ?></a>
        <?php endforeach; ?>
        </div>
    <?php elseif ($listFields): ?>
        <div class="editor-grid">
            <div class="admin-panel">
                <h2><?= $edit ? 'Edit entry' : 'New entry' ?></h2>
                <form method="post" <?= $tab === 'projects' ? 'enctype="multipart/form-data"' : '' ?>>
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= h((string) ($edit['id'] ?? '')) ?>">
                    <?php foreach ($listFields as $key => $label):
                        $type = ['details'=>'textarea','coursework'=>'textarea','achievements'=>'textarea','url'=>'url','position'=>'number','year_start'=>'number','year_end'=>'number','sort_order'=>'number'][$key] ?? 'text';
                        $value = $error ? formText($key) : (string) ($edit[$key] ?? '');
                        $choices = contentChoices($tab, $key);
                        if ($choices): ?>
                            <div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label><select id="<?= h($key) ?>" name="<?= h($key) ?>">
                                <?php foreach ($choices as $option => $caption): ?><option value="<?= h($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= h($caption) ?></option><?php endforeach; ?>
                            </select></div>
                        <?php else:
                            dashboardField($key, $label, $type, $value, 0, in_array($key, ['title','level','institution'], true) || ($key === 'url' && $tab === 'socials'));
                        endif;
                    endforeach; ?>
                    <?php if ($tab === 'projects'): ?><div class="field"><label for="project_image">Upload screenshot</label><input id="project_image" name="project_image" type="file" accept="image/jpeg,image/png,image/gif,image/webp"><small>JPEG, PNG, GIF, or WebP up to 5 MB.</small></div><?php endif; ?>
                    <div class="form-actions"><button class="btn" type="submit">Save Entry</button><?php if ($edit): ?><a class="btn secondary" href="?tab=<?= h($tab) ?>">Cancel</a><?php endif; ?></div>
                </form>
            </div>
            <div class="admin-panel">
                <h2>Entries</h2>
                <?php if (!$rows): ?><p class="muted">No entries yet.</p><?php endif; ?>
                <?php foreach ($rows as $row): ?>
                    <div class="record">
                        <div><strong><?= h($row['title'] ?? $row['level']) ?></strong><p><?= h($row['institution'] ?? ($tab === 'socials' ? $row['url'] : $row['subtitle'])) ?></p></div>
                        <div class="form-actions">
                            <a class="btn secondary compact" href="?tab=<?= h($tab) ?>&amp;edit=<?= (int) $row['id'] ?>">Edit</a>
                            <form method="post" data-confirm="Delete this entry?"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn danger compact" type="submit">Delete</button></form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($tab === 'socials'): ?>
            <div class="admin-panel">
                <h2>GitHub profile</h2>
                <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="github"><?php dashboardField('github_url', 'GitHub URL', 'url', $profile['github_url'], 255); ?><button class="btn" type="submit">Save GitHub</button></form>
            </div>
        <?php endif; ?>
    <?php elseif ($tab === 'profile'): ?>
        <form class="admin-panel" method="post" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="two-col"><?php foreach ($profileFields as $key => [$label,$type,$limit]) {
                dashboardField($key, $label, $type, $profile[$key], $limit, $key === 'full_name');
            } ?></div>
            <?php $photo = imageUrl($profile['photo_url']) ?? 'assets/profile.jpg'; ?>
            <img class="admin-photo" src="<?= h(webUrl($photo) ? $photo : '../' . $photo) ?>" alt="Current profile photo">
            <?php dashboardField('photo_url', 'Profile photo URL', 'text', $profile['photo_url'], 500); ?>
            <div class="field"><label for="photo_file">Upload profile photo</label><input id="photo_file" name="photo_file" type="file" accept="image/jpeg,image/png,image/gif,image/webp"><small>JPEG, PNG, GIF or WebP, up to 5 MB.</small></div>
            <button class="btn" type="submit">Save Profile</button>
        </form>
    <?php elseif ($tab === 'about'): ?>
        <form class="admin-panel" method="post"><?= csrfField() ?>
            <?php
            dashboardField('headline', 'Professional headline', 'text', $settings['headline'], 240);
            dashboardField('roles', 'Rotating roles (separate with |)', 'text', $settings['roles'], 500);
            dashboardField('introduction', 'Hero introduction', 'textarea', $settings['introduction'], 10000);
            dashboardField('about_me', 'About Me', 'textarea', $profile['about_me'], 10000);
            dashboardField('about_summary', 'Professional background', 'textarea', $settings['about_summary'] ?? '', 10000);
            dashboardField('career_objective', 'Career objective', 'textarea', $profile['career_objective'], 10000);
            ?>
            <button class="btn" type="submit">Save About Me</button>
        </form>
    <?php elseif ($tab === 'appearance'): ?>
        <form class="admin-panel" method="post"><?= csrfField() ?>
            <div class="field"><label for="theme">Default theme</label><select id="theme" name="theme">
                <?php foreach (['system'=>'Follow device','light'=>'Light','dark'=>'Dark'] as $value=>$label): ?><option value="<?= h($value) ?>" <?= $settings['theme'] === $value ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
            </select></div>
            <?php foreach (['show_email'=>'Show email address','show_phone'=>'Show phone number','show_personal'=>'Show personal details (address, birth date, gender and birthplace)'] as $key=>$label): ?>
                <label class="checkbox"><input type="checkbox" name="<?= h($key) ?>" value="1" <?= $settings[$key] ? 'checked' : '' ?>> <?= h($label) ?></label>
            <?php endforeach; ?>
            <button class="btn" type="submit">Save Appearance</button>
        </form>
    <?php elseif ($tab === 'resume'): ?>
        <div class="admin-panel">
            <?php if (resumePdfPath($settings)): ?><p><a href="../resume.php">Download current résumé PDF</a></p><?php else: ?><p class="muted">Visitors can download a printable HTML résumé. Publish a PDF to offer it instead.</p><?php endif; ?>
            <form method="post" enctype="multipart/form-data"><?= csrfField() ?><div class="field"><label for="resume_file">Upload a public résumé PDF</label><input id="resume_file" type="file" name="resume_file" accept="application/pdf" required></div><button class="btn" type="submit">Publish PDF</button></form>
            <?php if ($settings['resume_filename']): ?><form class="spaced" method="post" data-confirm="Remove the public résumé PDF?"><?= csrfField() ?><input type="hidden" name="action" value="delete"><button class="btn danger" type="submit">Remove PDF</button></form><?php endif; ?>
        </div>
    <?php elseif ($tab === 'messages'): ?>
        <div class="admin-panel">
            <?php if (!$rows): ?><p class="muted">There are no contact messages yet.</p><?php endif; ?>
            <?php foreach ($rows as $row): ?><article class="record message">
                <div><h2><?= h($row['sender']) ?></h2><p><a href="mailto:<?= h($row['email']) ?>"><?= h($row['email']) ?></a> · <?= h($row['received_at']) ?></p><p><?= nl2br(h($row['body'])) ?></p></div>
                <form method="post" data-confirm="Delete this message?"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn danger compact" type="submit">Delete</button></form>
            </article><?php endforeach; ?>
        </div>
    <?php elseif ($tab === 'account'): ?>
        <form class="admin-panel" method="post"><?= csrfField() ?>
            <?php foreach (['current_password'=>'Current password','new_password'=>'New password','confirm_password'=>'Confirm new password'] as $key=>$label): ?>
                <div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label><input id="<?= h($key) ?>" name="<?= h($key) ?>" type="password" autocomplete="<?= $key === 'current_password' ? 'current-password' : 'new-password' ?>" required></div>
            <?php endforeach; ?>
            <button class="btn" type="submit">Update Password</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
