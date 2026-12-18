<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';

$user = currentUser();
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$categoryId = $categoryId && $categoryId > 0 ? $categoryId : 0;

$stats = query("SELECT COUNT(*) AS published_courses, COUNT(DISTINCT seller_id) AS creators
    FROM courses WHERE status='published'")->fetch();
$memberCount = (int)query('SELECT COUNT(*) FROM users')->fetchColumn();
$subjectCount = (int)query("SELECT COUNT(DISTINCT category_id) FROM courses WHERE status='published'")->fetchColumn();
$subjects = query("SELECT k.id,k.name,COUNT(c.id) AS course_count
    FROM categories k JOIN courses c ON c.category_id=k.id AND c.status='published'
    GROUP BY k.id ORDER BY course_count DESC,k.name LIMIT 8")->fetchAll();

$courseSelect = "SELECT c.id,c.title,c.description,c.price,c.created_at,k.name AS subject,u.name AS instructor,
    COUNT(DISTINCT p.buyer_id) AS enrollment_count,
    (SELECT m.id FROM materials m WHERE m.course_id=c.id AND m.is_preview=1 ORDER BY m.position,m.id LIMIT 1) AS preview_id
    FROM courses c JOIN categories k ON k.id=c.category_id JOIN users u ON u.id=c.seller_id
    LEFT JOIN purchases p ON p.course_id=c.id";
$featured = query($courseSelect." WHERE c.status='published' GROUP BY c.id
    ORDER BY c.created_at DESC,c.id DESC LIMIT 3")->fetchAll();
$popular = query($courseSelect." WHERE c.status='published' GROUP BY c.id
    ORDER BY enrollment_count DESC,c.created_at DESC,c.id DESC LIMIT 3")->fetchAll();

$filters = ["c.status='published'"];
$params = [];
if ($categoryId) {
    $filters[] = 'c.category_id=?';
    $params[] = $categoryId;
}
if ($search !== '') {
    $filters[] = '(c.title LIKE ? OR k.name LIKE ? OR u.name LIKE ?)';
    $term = '%'.$search.'%';
    array_push($params, $term, $term, $term);
}
$results = query($courseSelect.' WHERE '.implode(' AND ', $filters).' GROUP BY c.id
    ORDER BY c.created_at DESC,c.id DESC LIMIT 12', $params)->fetchAll();
$selectedSubject = '';
if ($categoryId) {
    $selectedSubject = query('SELECT name FROM categories WHERE id=?', [$categoryId])->fetchColumn() ?: '';
}

function subjectMark(string $subject): string
{
    return match (mb_strtolower($subject)) {
        'programming', 'computer science' => '⌘',
        'design', 'ui/ux design' => '✦',
        'mathematics', 'math' => '∑',
        'study skills' => '✎',
        default => '▧',
    };
}

function homeCourseCard(array $course): void
{
    $mark = subjectMark($course['subject']);
    ?>
    <article class="home-course-card">
        <div class="course-art" aria-hidden="true"><span><?= esc($mark) ?></span><small><?= esc($course['subject']) ?></small></div>
        <div class="home-course-content">
            <span class="subject-tag"><?= esc($course['subject']) ?></span>
            <h3><?= esc($course['title']) ?></h3>
            <p><?= esc($course['description']) ?></p>
            <div class="course-byline"><span>By <?= esc($course['instructor']) ?></span>
                <strong><?= money((int)round((float)$course['price'] * 100)) ?></strong></div>
            <div class="course-card-action">
                <?php if (!empty($course['preview_id'])): ?>
                    <a href="material.php?id=<?= (int)$course['preview_id'] ?>">Open free preview <span aria-hidden="true">→</span></a>
                <?php else: ?><span class="no-preview">Preview not available</span><?php endif ?>
                <?php if ((int)$course['enrollment_count'] > 0): ?>
                    <small><?= (int)$course['enrollment_count'] ?> <?= (int)$course['enrollment_count'] === 1 ? 'learner' : 'learners' ?></small>
                <?php else: ?><small>Be the first learner</small><?php endif ?>
            </div>
        </div>
    </article>
    <?php
}

workspace('Home',$user);
?>
<section class="home-hero" aria-labelledby="hero-title">
    <div class="hero-copy">
        <p class="eyebrow">A marketplace built for campus</p>
        <h1 id="hero-title">Learn from students.<br><span>Teach what you know.</span></h1>
        <p class="hero-intro">Find practical courses made by students, share what you’ve learned, and grow together with your campus community.</p>
        <div class="hero-actions">
            <a class="button hero-primary" href="#featured-courses">Explore courses <span aria-hidden="true">→</span></a>
            <a class="button hero-secondary" href="<?= $user ? 'listing.php' : 'account.php?mode=register' ?>">Start selling</a>
        </div>
        <form class="home-search" action="index.php#course-results" method="get" role="search">
            <label class="visually-hidden" for="home-search-input">Search courses, subjects, or instructors</label>
            <span aria-hidden="true">⌕</span>
            <input id="home-search-input" name="q" type="search" value="<?= esc($search) ?>" placeholder="Try “Java”, “design”, or an instructor" maxlength="120">
            <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= (int)$categoryId ?>"><?php endif ?>
            <button type="submit">Search courses</button>
        </form>
    </div>
    <div class="hero-art" aria-hidden="true">
        <div class="hero-orbit orbit-one"></div><div class="hero-orbit orbit-two"></div>
        <div class="hero-note note-top"><span>✦</span><div><strong>Learn together</strong><small>Knowledge moves both ways</small></div></div>
        <div class="hero-book"><span>CC</span><small>COURSE<br>COMMONS</small></div>
        <div class="hero-note note-bottom"><span>⌘</span><div><strong>Made by students</strong><small>Built around your campus</small></div></div>
    </div>
</section>

<section class="home-stats" aria-label="Course Commons at a glance">
    <div><strong><?= number_format((int)$stats['published_courses']) ?></strong><span>published courses</span></div>
    <div><strong><?= number_format((int)$stats['creators']) ?></strong><span>student creators</span></div>
    <div><strong><?= number_format($subjectCount) ?></strong><span>active subjects</span></div>
    <div><strong><?= number_format($memberCount) ?></strong><span>community members</span></div>
</section>

<section class="home-section" id="featured-courses" aria-labelledby="featured-title">
    <div class="section-heading"><div><p class="eyebrow">Start somewhere good</p><h2 id="featured-title">Featured courses</h2>
        <p>Fresh courses shared by student instructors.</p></div><a class="text-link" href="#course-results">Explore the courses <span aria-hidden="true">→</span></a></div>
    <?php if (!$featured): ?><div class="empty-home"><h3>Courses are on the way</h3><p>Check back soon, or start selling a course of your own.</p>
        <a class="button quiet" href="<?= $user ? 'listing.php' : 'account.php?mode=register' ?>">Share your first course</a></div>
    <?php else: ?><div class="home-course-grid">
        <?php foreach ($featured as $course) homeCourseCard($course); ?>
    </div><?php endif ?>
</section>

<section class="popular-section home-section" aria-labelledby="popular-title">
    <div class="section-heading"><div><p class="eyebrow">Picked by learners</p><h2 id="popular-title">Popular courses</h2>
        <p>Ranked by course purchases from the community.</p></div></div>
    <?php if (!$popular): ?><p class="subtle-note">Published courses will appear here as learners discover them.</p>
    <?php else: ?><div class="home-course-grid">
        <?php foreach ($popular as $course) homeCourseCard($course); ?>
    </div><?php endif ?>
</section>

<section class="subject-section home-section" aria-labelledby="subjects-title">
    <div class="section-heading"><div><p class="eyebrow">Follow your curiosity</p><h2 id="subjects-title">Browse by subject</h2>
        <p>Explore the topics students are teaching right now.</p></div></div>
    <?php if (!$subjects): ?><p class="subtle-note">Subjects will appear when courses are published.</p>
    <?php else: ?><div class="subject-grid">
        <?php foreach ($subjects as $subject):
            $query = http_build_query(['category'=>(int)$subject['id']]); ?>
            <a class="subject-tile" href="index.php?<?= esc($query) ?>#course-results">
                <span class="subject-icon" aria-hidden="true"><?= esc(subjectMark($subject['name'])) ?></span>
                <span><strong><?= esc($subject['name']) ?></strong><small><?= (int)$subject['course_count'] ?> <?= (int)$subject['course_count'] === 1 ? 'course' : 'courses' ?></small></span>
                <span class="subject-arrow" aria-hidden="true">↗</span>
            </a>
        <?php endforeach ?>
    </div><?php endif ?>
</section>

<section class="how-section home-section" aria-labelledby="how-title">
    <div class="how-intro"><p class="eyebrow">Simple by design</p><h2 id="how-title">Good ideas are worth sharing.</h2>
        <p>Course Commons makes it easy to learn from classmates and turn your knowledge into something useful for others.</p>
        <a class="text-link" href="<?= $user ? 'listing.php' : 'account.php?mode=register' ?>">Get started <span aria-hidden="true">→</span></a></div>
    <div class="how-steps">
        <article><span class="step-number">01</span><div><h3>Find your next skill</h3><p>Browse practical courses made for students and their real coursework.</p></div></article>
        <article><span class="step-number">02</span><div><h3>Learn at your pace</h3><p>Preview lessons, then keep learning with notes, exercises, and videos.</p></div></article>
        <article><span class="step-number">03</span><div><h3>Share what you know</h3><p>Create a course and help someone else take their next step.</p></div></article>
    </div>
</section>

<section class="benefits-section home-section" aria-labelledby="benefits-title">
    <div class="benefit-heading"><p class="eyebrow">Made for student life</p><h2 id="benefits-title">A better way to learn from each other.</h2></div>
    <div class="benefit-grid">
        <article><span aria-hidden="true">↗</span><h3>Learn from peers</h3><p>Get explanations and examples from people who recently studied the same subjects.</p></article>
        <article><span aria-hidden="true">◎</span><h3>Teach on your terms</h3><p>Build a course around your strengths, and manage your own learning materials.</p></article>
        <article><span aria-hidden="true">⌂</span><h3>One student account</h3><p>Explore, learn, and sell courses from the same account as your interests grow.</p></article>
    </div>
</section>

<section class="results-section home-section" id="course-results" aria-labelledby="results-title">
    <div class="section-heading"><div><p class="eyebrow">Find a match</p>
        <h2 id="results-title"><?= $search || $categoryId ? 'Course results' : 'Explore published courses' ?></h2>
        <p><?= count($results) ?> <?= count($results) === 1 ? 'course' : 'courses' ?> shown<?= $selectedSubject ? ' in '.esc($selectedSubject) : '' ?><?= $search ? ' for “'.esc($search).'”' : '' ?>.</p>
    </div><?php if ($search || $categoryId): ?><a class="text-link" href="index.php#course-results">Clear search <span aria-hidden="true">×</span></a><?php endif ?></div>
    <?php if (!$results): ?><div class="empty-home"><h3>No matching courses yet</h3><p>Try another title, subject, or instructor name.</p>
        <a class="button quiet" href="index.php#featured-courses">See featured courses</a></div>
    <?php else: ?><div class="home-course-grid">
        <?php foreach ($results as $course) homeCourseCard($course); ?>
    </div><?php endif ?>
</section>

<section class="home-cta">
    <div><p class="eyebrow">Your next chapter starts here</p><h2>Learn something new.<br>Then pass it on.</h2>
        <p>Join a student marketplace where everyone has something to teach and something to learn.</p></div>
    <a class="button cta-button" href="<?= $user ? 'listing.php' : 'account.php?mode=register' ?>"><?= $user ? 'Create a course' : 'Join Course Commons' ?> <span aria-hidden="true">→</span></a>
</section>
<?php endWorkspace(); ?>
