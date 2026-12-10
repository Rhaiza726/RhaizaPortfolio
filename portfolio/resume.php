<?php
require_once __DIR__ . '/includes/content.php';

$settings = contentSettings();
$path = resumePdfPath($settings);
header('X-Content-Type-Options: nosniff');
if ($path !== null) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="RhaiWeb-Resume.pdf"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

$profile = getProfile();
if (!$profile) {
    http_response_code(404);
    exit('The résumé is unavailable.');
}

$contact = [];
if (!empty($settings['show_email']) && filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
    $contact[] = $profile['email'];
}
if (!empty($settings['show_phone']) && $profile['phone']) {
    $contact[] = $profile['phone'];
}
if ($github = webUrl($profile['github_url'])) {
    $contact[] = $github;
}
foreach (contentRows('socials') as $social) {
    if ($link = webUrl($social['url'])) {
        $contact[] = $social['title'] . ' · ' . $link;
    }
}

header('Content-Type: text/html; charset=UTF-8');
header('Content-Disposition: attachment; filename="RhaiWeb-Resume.html"');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($profile['full_name']) ?> | Résumé</title>
    <style>
        body{font:1rem/1.5 system-ui,sans-serif;color:#1d1734;max-width:760px;margin:2rem auto;padding:0 1rem;overflow-wrap:anywhere}
        h1{margin-bottom:.2rem}h2{color:#52329a;border-bottom:1px solid #dfd6ee;margin-top:1.35rem}h3,p{margin:.3rem 0}article{margin-bottom:.75rem;break-inside:avoid}
        @media print{body{margin:0;padding:0;font-size:10pt}}
    </style>
</head>
<body>
    <h1><?= h($profile['full_name']) ?></h1>
    <p><?= h($settings['headline'] ?? '') ?></p>
    <?php if ($contact): ?><p><?= h(implode(' | ', $contact)) ?></p><?php endif; ?>
    <?php if (!empty($settings['introduction'])): ?><h2>Profile</h2><p><?= nl2br(h($settings['introduction'])) ?></p><?php endif; ?>
    <h2>Education</h2>
    <?php foreach (getEducation() as $row): ?>
        <article>
            <h3><?= h($row['level']) ?></h3>
            <p><?= h(implode(' · ', array_filter([$row['institution'], $row['academic_status'], implode('–', array_filter([$row['year_start'], $row['year_end']]))]))) ?></p>
            <?php if ($row['coursework']): ?><p><?= nl2br(h($row['coursework'])) ?></p><?php endif; ?>
            <?php if ($row['achievements']): ?><p><?= nl2br(h($row['achievements'])) ?></p><?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php foreach (['skills'=>'Technical Skills','projects'=>'Projects','experience'=>'Experience','certifications'=>'Certifications'] as $kind => $label):
        $records = contentRows($kind);
        if ($kind === 'skills') {
            $records = array_filter($records, static function ($row) { return $row['context'] !== 'additional'; });
        }
        if (!$records) {
            continue;
        }
        ?>
        <h2><?= h($label) ?></h2>
        <?php foreach ($records as $row): ?>
            <article><h3><?= h($row['title']) ?></h3>
                <?php if ($row['subtitle'] || $row['period']): ?><p><?= h(implode(' · ', array_filter([$row['subtitle'], $row['period']]))) ?></p><?php endif; ?>
                <?php if ($row['collaboration'] === 'collaborative'): ?><p>Collaborative project</p><?php endif; ?>
                <?php if ($row['details']): ?><p><?= nl2br(h($row['details'])) ?></p><?php endif; ?>
                <?php if ($row['tags']): ?><p><?= h($row['tags']) ?></p><?php endif; ?>
                <?php if ($link = webUrl($row['url'])): ?><p><a href="<?= h($link) ?>"><?= h($link) ?></a></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endforeach; ?>
</body>
</html>
