<?php
require_once __DIR__ . '/includes/content.php';

$profile = getProfile();
if (!$profile) {
    http_response_code(404);
    exit('The portfolio profile is unavailable.');
}
$settings = contentSettings();
$education = getEducation();
$groups = array_fill_keys(array_keys(contentTypes()), []);
foreach (contentRows() as $row) {
    $groups[$row['kind']][] = $row;
}
$photo = imageUrl($profile['photo_url']) ?? 'assets/profile.jpg';
$email = !empty($settings['show_email']) && filter_var($profile['email'], FILTER_VALIDATE_EMAIL) ? $profile['email'] : '';
$phone = !empty($settings['show_phone']) ? $profile['phone'] : '';
$github = webUrl($profile['github_url']);
$admin = !empty($_SESSION[PORTFOLIO_ADMIN_KEY]);
$sent = !empty($_SESSION['contact_sent']);
unset($_SESSION['contact_sent']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $sender = formText('sender');
    $reply = formText('email');
    $body = formText('message');
    if ($sender === '' || mb_strlen($sender) > 100 || !filter_var($reply, FILTER_VALIDATE_EMAIL)
        || strlen($reply) > 150 || mb_strlen($body) < 10 || mb_strlen($body) > 3000) {
        http_response_code(422);
        $error = 'Enter your name, a valid email, and a message between 10 and 3,000 characters.';
    } elseif (time() - ($_SESSION['last_contact'] ?? 0) < 45) {
        http_response_code(429);
        $error = 'Please wait a moment before sending another message.';
    } else {
        if (formText('website') === '') {
            $stmt = getConnection()->prepare('INSERT INTO portfolio_messages (sender, email, body) VALUES (?, ?, ?)');
            $stmt->execute([$sender, $reply, $body]);
        }
        $_SESSION['last_contact'] = time();
        $_SESSION['contact_sent'] = true;
        header('Location: ./#contact', true, 303);
        exit;
    }
}
$links = ['home'=>'Home','about'=>'About Me','education'=>'Education','skills'=>'Skills','projects'=>'Projects','experience'=>'Experience','contact'=>'Contact'];
$projectIcons = ['sprout', 'headset', 'chart-no-axes-combined', 'panels-top-left'];
$skillIcons = ['code-xml', 'cpu', 'terminal'];
$interestIcons = ['sports'=>'trophy','anime'=>'stars','video editing'=>'clapperboard','technology'=>'cpu'];
$academicSkills = array_filter($groups['skills'], static function ($row) { return $row['context'] !== 'additional'; });
$otherSkills = array_filter($groups['skills'], static function ($row) { return $row['context'] === 'additional'; });
$hasPdf = resumePdfPath($settings) !== null;
?>
<!DOCTYPE html>
<html lang="en" data-default-theme="<?= h($settings['theme'] ?? 'system') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h($settings['headline'] ?? '') ?>">
    <title><?= h($profile['full_name']) ?> | RhaiWeb</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/theme.js"></script>
    <script src="assets/lucide.js" defer></script>
    <script src="assets/site.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="#home"><span class="brand-mark"><i data-lucide="terminal"></i></span>Rhai<span>Web</span></a>
        <nav id="site-nav" aria-label="Main navigation">
            <?php foreach ($links as $anchor => $label): ?><a href="#<?= h($anchor) ?>"><?= h($label) ?></a><?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <button class="icon-btn theme-toggle" type="button" aria-label="Toggle color theme"><i data-lucide="moon"></i><i data-lucide="sun"></i></button>
            <a class="admin-link" href="admin/<?= $admin ? 'dashboard' : 'login' ?>.php"><i data-lucide="<?= $admin ? 'layout-dashboard' : 'lock-keyhole' ?>"></i><span><?= $admin ? 'Admin Dashboard' : 'Admin Login' ?></span></a>
            <button class="icon-btn menu-toggle" type="button" aria-label="Toggle navigation" aria-controls="site-nav" aria-expanded="false"><i data-lucide="menu"></i></button>
        </div>
    </div>
</header>
<main id="main">
    <section id="home" class="hero shell">
        <div class="hero-content">
            <?php if ($profile['tagline']): ?><p class="eyebrow"><span></span><?= h($profile['tagline']) ?></p><?php endif; ?>
            <h1><?= h($profile['full_name']) ?><span>.</span></h1>
            <p class="hero-role"><span class="role-text" data-roles="<?= h($settings['roles'] ?? '') ?>"><?= h(explode('|', $settings['roles'] ?? '')[0]) ?></span></p>
            <p class="hero-headline"><?= h($settings['headline'] ?? '') ?></p>
            <p class="hero-intro"><?= h($settings['introduction'] ?? '') ?></p>
            <div class="hero-actions">
                <a class="btn" href="#projects">Explore My Projects <i data-lucide="arrow-up-right"></i></a>
                <a class="btn secondary" href="resume.php"><i data-lucide="download"></i> Download Résumé<?php if (!$hasPdf): ?><small class="file-format">HTML</small><?php endif; ?></a>
                <a class="text-link" href="#contact">Contact Me <i data-lucide="arrow-right"></i></a>
            </div>
            <?php if ($github || $groups['socials']): ?>
            <div class="hero-socials">
                <?php if ($github): ?><a href="<?= h($github) ?>" target="_blank" rel="noopener noreferrer"><i data-lucide="github"></i> GitHub</a><?php endif; ?>
                <?php foreach ($groups['socials'] as $social): if ($url = webUrl($social['url'])): ?>
                    <a href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer"><i data-lucide="link"></i> <?= h($social['title']) ?></a>
                <?php endif; endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="portrait">
            <img src="<?= h($photo) ?>" alt="Portrait of <?= h($profile['full_name']) ?>" fetchpriority="high">
        </div>
    </section>

    <section class="section shell split reveal" id="about">
        <div><p class="eyebrow"><span></span>About Me</p><h2>Curious by nature.</h2></div>
        <div class="about-copy">
            <p><?= nl2br(h($profile['about_me'])) ?></p>
            <?php if (!empty($settings['about_summary'])): ?><p><?= nl2br(h($settings['about_summary'])) ?></p><?php endif; ?>
            <?php if ($profile['career_objective']): ?><p><?= nl2br(h($profile['career_objective'])) ?></p><?php endif; ?>
            <?php if (!empty($settings['show_personal'])): ?>
                <dl class="personal">
                <?php foreach (['address'=>'Address','date_of_birth'=>'Date of birth','gender'=>'Gender','place_of_birth'=>'Place of birth'] as $key=>$label): if ($profile[$key]): ?>
                    <div><dt><?= h($label) ?></dt><dd><?= h($profile[$key]) ?></dd></div>
                <?php endif; endforeach; ?>
                </dl>
            <?php endif; ?>
            <?php if ($groups['interests']): ?>
                <div class="interests">
                    <h3>Beyond the classroom</h3>
                    <ul><?php foreach ($groups['interests'] as $row): ?>
                        <li><i data-lucide="<?= h($interestIcons[strtolower($row['title'])] ?? 'heart') ?>"></i><div><strong><?= h($row['title']) ?></strong><?php if ($row['details']): ?><p><?= nl2br(h($row['details'])) ?></p><?php endif; ?></div></li>
                    <?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section-band academic-band" id="education"><div class="section shell split reveal">
        <div><p class="eyebrow"><span></span>Education</p><h2>Learning<br>journey.</h2></div>
        <div class="timeline">
            <?php foreach ($education as $edu): ?>
                <article class="timeline-item <?= $edu['academic_status'] ? 'with-status' : '' ?>">
                    <?php if ($edu['year_start'] || $edu['year_end']): ?><p class="period"><?= h(implode(' – ', array_filter([$edu['year_start'], $edu['year_end']]))) ?></p><?php endif; ?>
                    <?php if ($edu['academic_status']): ?><p class="period"><?= h($edu['academic_status']) ?></p><?php endif; ?>
                    <h3><?= h($edu['level']) ?></h3><p><?= h($edu['institution']) ?></p>
                    <?php if ($edu['coursework']): ?><p><strong>Relevant coursework</strong><br><?= nl2br(h($edu['coursework'])) ?></p><?php endif; ?>
                    <?php if ($edu['achievements']): ?><p><strong>Academic achievements</strong><br><?= nl2br(h($edu['achievements'])) ?></p><?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?php foreach ($groups['certifications'] as $row): ?>
                <article class="timeline-item">
                    <?php if ($row['period']): ?><p class="period"><?= h($row['period']) ?></p><?php endif; ?>
                    <h3><?= h($row['title']) ?></h3><p><?= h($row['subtitle']) ?></p><p><?= nl2br(h($row['details'])) ?></p>
                    <?php if ($url = webUrl($row['url'])): ?><a class="text-link" href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer">View credential <i data-lucide="arrow-up-right"></i></a><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div></section>

    <section class="section shell reveal" id="skills">
        <p class="eyebrow"><span></span>Skills</p><h2>My technical toolkit.</h2>
        <p class="section-note">Technologies I’ve studied or used in academic projects.</p>
        <div class="skill-list">
        <?php foreach (array_values($academicSkills) as $index => $row): ?>
            <article class="skill-row">
                <h3><span class="skill-icon"><i data-lucide="<?= $skillIcons[$index % count($skillIcons)] ?>"></i></span><?= h($row['title']) ?></h3>
                <div class="chips"><?php foreach (contentTags($row['subtitle']) as $tag): ?><span><?= h($tag) ?></span><?php endforeach; ?></div>
            </article>
        <?php endforeach; ?>
        </div>
        <?php if ($otherSkills): ?><details class="more-skills"><summary>Additional tools and professional skills</summary>
            <?php foreach ($otherSkills as $row): ?><div class="skill-row"><h3><?= h($row['title']) ?></h3><div class="chips"><?php foreach (contentTags($row['subtitle']) as $tag): ?><span><?= h($tag) ?></span><?php endforeach; ?></div></div><?php endforeach; ?>
        </details><?php endif; ?>
    </section>

    <section class="section-band" id="projects"><div class="section shell reveal">
        <p class="eyebrow"><span></span>Projects</p><h2>Built while learning.</h2>
        <div class="project-grid">
        <?php foreach ($groups['projects'] as $index => $row): ?>
            <article class="project">
                <?php if ($image = imageUrl($row['image'])): ?>
                    <img class="project-shot" src="<?= h($image) ?>" alt="<?= h($row['title']) ?> screenshot" loading="lazy">
                <?php else: ?>
                    <div class="project-art art-<?= $index % 4 ?>" aria-hidden="true"><i data-lucide="<?= $projectIcons[$index % count($projectIcons)] ?>"></i></div>
                <?php endif; ?>
                <div class="project-info">
                    <?php $labels = array_filter([contentChoices('projects', 'context')[$row['context']] ?? '', contentChoices('projects', 'collaboration')[$row['collaboration']] ?? ''], static function ($label) { return $label !== '' && $label !== 'Unspecified'; }); ?>
                    <?php if ($labels): ?><p class="project-context"><?= h(implode(' · ', $labels)) ?></p><?php endif; ?>
                    <h3><?= h($row['title']) ?></h3>
                    <?php if ($row['subtitle']): ?><p class="organization"><?= h($row['subtitle']) ?></p><?php endif; ?>
                    <p><?= nl2br(h($row['details'])) ?></p>
                    <div class="chips"><?php foreach (contentTags($row['tags']) as $tag): ?><span><?= h($tag) ?></span><?php endforeach; ?></div>
                    <?php if ($url = webUrl($row['url'])): ?><a class="text-link" href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer">Repository <i data-lucide="arrow-up-right"></i></a><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    </div></section>

    <section class="section shell split reveal" id="experience">
        <div><p class="eyebrow"><span></span>Experience</p><h2>Beyond the<br>classroom.</h2></div>
        <div class="experience-list">
            <?php foreach ($groups['experience'] as $row): ?>
                <article class="experience-item">
                    <?php if ($row['period']): ?><p class="period"><?= h($row['period']) ?></p><?php endif; ?>
                    <h3><?= h($row['title']) ?></h3>
                    <?php if ($row['subtitle']): ?><p class="organization"><?= h($row['subtitle']) ?></p><?php endif; ?>
                    <?php if ($row['tags']): ?><div class="chips"><?php foreach (contentTags($row['tags']) as $tag): ?><span><?= h($tag) ?></span><?php endforeach; ?></div><?php endif; ?>
                    <?php if ($row['details']): ?><details><summary>Responsibilities</summary><ul><?php foreach (preg_split('/\R/', $row['details'], -1, PREG_SPLIT_NO_EMPTY) as $detail): ?><li><?= h($detail) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section shell" id="contact">
        <div class="contact-panel split">
            <div>
                <p class="eyebrow"><span></span>Contact</p><h2>Let’s connect.</h2>
                <div class="contact-links">
                    <?php if ($email): ?><div><i data-lucide="mail"></i><a href="mailto:<?= h($email) ?>"><?= h($email) ?></a><button class="icon-btn copy-email" type="button" data-email="<?= h($email) ?>" aria-label="Copy email"><i data-lucide="copy"></i></button></div><span id="copy-status" role="status"></span><?php endif; ?>
                    <?php if ($phone): ?><div><i data-lucide="phone"></i><a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= h($phone) ?></a></div><?php endif; ?>
                    <?php if ($github): ?><div><i data-lucide="github"></i><a href="<?= h($github) ?>" target="_blank" rel="noopener noreferrer">GitHub</a></div><?php endif; ?>
                    <?php foreach ($groups['socials'] as $social): if ($url = webUrl($social['url'])): ?><div><i data-lucide="link"></i><a href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer"><?= h($social['title']) ?></a></div><?php endif; endforeach; ?>
                </div>
            </div>
            <form method="post" action="#contact" aria-label="Contact form">
                <?= csrfField() ?>
                <?php if ($error): ?><p class="alert error" role="alert"><?= h($error) ?></p><?php endif; ?>
                <?php if ($sent): ?><p class="alert success" role="status">Your message was received.</p><?php endif; ?>
                <div class="two-col">
                    <div class="field"><label for="sender">Name</label><input id="sender" name="sender" autocomplete="name" maxlength="100" value="<?= h($sender ?? '') ?>" required></div>
                    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" maxlength="150" value="<?= h($reply ?? '') ?>" required></div>
                </div>
                <div class="field trap" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
                <div class="field"><label for="message">Message</label><textarea id="message" name="message" minlength="10" maxlength="3000" required><?= h($body ?? '') ?></textarea></div>
                <button class="btn" type="submit">Send Message <i data-lucide="send"></i></button>
            </form>
        </div>
    </section>
</main>
<footer class="shell footer"><a class="brand" href="#home"><span class="brand-mark"><i data-lucide="terminal"></i></span>Rhai<span>Web</span></a><small>© <?= date('Y') ?> RhaiWeb</small></footer>
<a class="back-top icon-btn" href="#home" aria-label="Back to top" hidden><i data-lucide="arrow-up"></i></a>
</body>
</html>
