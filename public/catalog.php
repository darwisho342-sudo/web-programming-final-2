<?php
declare(strict_types=1);
require_once __DIR__.'/../src/workspace.php';

$user = currentUser();
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$categoryId = filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT);
$categoryId = $categoryId && $categoryId > 0 ? $categoryId : 0;
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'newest';
$sortOptions = [
    'newest'=>'c.created_at DESC,c.id DESC',
    'oldest'=>'c.created_at ASC,c.id ASC',
    'price_low'=>'c.price ASC,c.id DESC',
    'price_high'=>'c.price DESC,c.id DESC',
    'rating'=>'COALESCE(r.average_rating,0) DESC,COALESCE(r.review_count,0) DESC,c.created_at DESC',
    'popular'=>'COALESCE(p.enrollment_count,0) DESC,c.created_at DESC',
    'az'=>'c.title ASC,c.id ASC',
    'za'=>'c.title DESC,c.id DESC',
];
if (!isset($sortOptions[$sort])) $sort = 'newest';
$minPrice = is_string($_GET['min_price'] ?? null) && preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $_GET['min_price']) ? $_GET['min_price'] : '';
$maxPrice = is_string($_GET['max_price'] ?? null) && preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $_GET['max_price']) ? $_GET['max_price'] : '';
$minRating = filter_var($_GET['rating'] ?? 0, FILTER_VALIDATE_INT);
$minRating = $minRating >= 1 && $minRating <= 5 ? $minRating : 0;
$page = max(1, (int)(filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1));
$perPage = 9;

$categories = query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$conditions = ["c.status='published'"];
$params = [];
if ($categoryId) {
    $conditions[] = 'c.category_id=?';
    $params[] = $categoryId;
}
if ($search !== '') {
    $conditions[] = '(c.title LIKE ? OR k.name LIKE ? OR u.name LIKE ?)';
    $term = '%'.$search.'%';
    array_push($params, $term, $term, $term);
}
if ($minPrice !== '') {
    $conditions[] = 'c.price>=?';
    $params[] = $minPrice;
}
if ($maxPrice !== '') {
    $conditions[] = 'c.price<=?';
    $params[] = $maxPrice;
}
if ($minRating) {
    $conditions[] = 'COALESCE(r.average_rating,0)>=?';
    $params[] = $minRating;
}
$from = "FROM courses c JOIN categories k ON k.id=c.category_id JOIN users u ON u.id=c.seller_id
    LEFT JOIN (SELECT course_id,AVG(rating) average_rating,COUNT(*) review_count FROM course_reviews GROUP BY course_id) r ON r.course_id=c.id
    LEFT JOIN (SELECT course_id,COUNT(*) enrollment_count FROM purchases GROUP BY course_id) p ON p.course_id=c.id";
$where = ' WHERE '.implode(' AND ', $conditions);
$total = (int)query('SELECT COUNT(*) '.$from.$where, $params)->fetchColumn();
$pageCount = max(1,(int)ceil($total/$perPage));
$page = min($page,$pageCount);
$offset = ($page-1)*$perPage;
$courses = query('SELECT c.id,c.title,c.description,c.price,c.created_at,c.cover_image,k.name AS subject,u.name AS instructor,
        COALESCE(r.average_rating,0) AS average_rating,COALESCE(r.review_count,0) AS review_count,
        COALESCE(p.enrollment_count,0) AS enrollment_count,
        (SELECT m.id FROM materials m WHERE m.course_id=c.id AND m.is_preview=1 ORDER BY m.position,m.id LIMIT 1) AS preview_id '
        .$from.$where.' ORDER BY '.$sortOptions[$sort]." LIMIT {$perPage} OFFSET {$offset}",$params)->fetchAll();

$queryValues = $_GET;
unset($queryValues['page']);
$queryString = http_build_query($queryValues);
$pageUrl = static fn(int $number): string => 'catalog.php?'.($queryString ? $queryString.'&' : '').'page='.$number;
$hasFilters = $search!=='' || $categoryId || $minPrice!=='' || $maxPrice!=='' || $minRating;

function catalogMark(string $subject): string
{
    return match (mb_strtolower($subject)) {
        'programming','computer science' => '⌘',
        'design','ui/ux design' => '✦',
        'mathematics','math' => '∑',
        default => '▧',
    };
}

workspace('Explore courses',$user);
?>
<section class="catalog-heading">
    <div><p class="eyebrow">Find your next skill</p><h1>Explore courses</h1>
        <p>Search practical lessons shared by students in your community.</p></div>
    <form class="catalog-search" role="search" method="get" action="catalog.php">
        <label class="visually-hidden" for="catalog-query">Search course, subject, or instructor</label>
        <input id="catalog-query" type="search" name="q" value="<?= esc($search) ?>" placeholder="Course, subject, or instructor">
        <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif ?>
        <?php if ($minPrice!==''): ?><input type="hidden" name="min_price" value="<?= esc($minPrice) ?>"><?php endif ?>
        <?php if ($maxPrice!==''): ?><input type="hidden" name="max_price" value="<?= esc($maxPrice) ?>"><?php endif ?>
        <?php if ($minRating): ?><input type="hidden" name="rating" value="<?= $minRating ?>"><?php endif ?>
        <input type="hidden" name="sort" value="<?= esc($sort) ?>">
        <button type="submit">Search</button>
    </form>
</section>

<div class="catalog-layout">
    <aside class="filter-panel panel" aria-label="Course filters">
        <div class="filter-title"><h2>Filters</h2><?php if ($hasFilters): ?><a href="catalog.php">Clear all</a><?php endif ?></div>
        <form method="get" action="catalog.php" class="filter-form">
            <label>Search<input type="search" name="q" value="<?= esc($search) ?>" placeholder="Title or instructor"></label>
            <label>Subject<select name="category"><option value="">All subjects</option>
                <?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $categoryId===(int)$category['id']?'selected':'' ?>><?= esc($category['name']) ?></option><?php endforeach ?>
            </select></label>
            <fieldset><legend>Price range (USD)</legend><div class="price-fields">
                <label><span>Minimum</span><input type="number" min="0" max="999999.99" step="0.01" name="min_price" value="<?= esc($minPrice) ?>" placeholder="0"></label>
                <label><span>Maximum</span><input type="number" min="0" max="999999.99" step="0.01" name="max_price" value="<?= esc($maxPrice) ?>" placeholder="Any"></label>
            </div></fieldset>
            <label>Minimum rating<select name="rating"><option value="">Any rating</option>
                <?php for ($star=5;$star>=1;$star--): ?><option value="<?= $star ?>" <?= $minRating===$star?'selected':'' ?>><?= $star ?> stars &amp; up</option><?php endfor ?>
            </select></label>
            <label>Sort by<select name="sort">
                <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest first</option>
                <option value="oldest" <?= $sort==='oldest'?'selected':'' ?>>Oldest first</option>
                <option value="price_low" <?= $sort==='price_low'?'selected':'' ?>>Price: low to high</option>
                <option value="price_high" <?= $sort==='price_high'?'selected':'' ?>>Price: high to low</option>
                <option value="rating" <?= $sort==='rating'?'selected':'' ?>>Highest rated</option>
                <option value="popular" <?= $sort==='popular'?'selected':'' ?>>Most popular</option>
                <option value="az" <?= $sort==='az'?'selected':'' ?>>Alphabetical A–Z</option>
                <option value="za" <?= $sort==='za'?'selected':'' ?>>Alphabetical Z–A</option>
            </select></label>
            <button type="submit">Apply filters</button>
        </form>
    </aside>

    <section class="catalog-results" aria-labelledby="catalog-results-title">
        <div class="catalog-result-heading"><div><p class="eyebrow">Student-created learning</p><h2 id="catalog-results-title">Published courses</h2></div>
            <p><?= number_format($total) ?> <?= $total===1?'course':'courses' ?> found</p></div>
        <?php if (!$courses): ?><div class="empty-home panel"><h3>No courses match these filters</h3><p>Try a different search or clear some filters.</p><a class="button quiet" href="catalog.php">Clear filters</a></div>
        <?php else: ?><div class="catalog-grid">
            <?php foreach ($courses as $course): $mark=catalogMark($course['subject']); ?>
                <article class="catalog-card panel">
                    <div class="catalog-art" aria-hidden="true"><span><?= esc($mark) ?></span><small><?= esc($course['subject']) ?></small></div>
                    <div class="catalog-card-body"><span class="subject-tag"><?= esc($course['subject']) ?></span>
                        <h3><?= esc($course['title']) ?></h3><p><?= esc($course['description']) ?></p>
                        <p class="catalog-instructor">By <?= esc($course['instructor']) ?></p>
                        <p class="catalog-rating"><span class="stars" aria-hidden="true"><?= (int)$course['review_count'] ? str_repeat('★',(int)round((float)$course['average_rating'])) : '☆☆☆☆☆' ?></span>
                            <span><?= (int)$course['review_count'] ? number_format((float)$course['average_rating'],1).' ('.(int)$course['review_count'].')' : 'No reviews yet' ?></span></p>
                        <div class="catalog-card-bottom"><strong><?= money((int)round((float)$course['price']*100)) ?></strong>
                            <?php if ($course['preview_id']): ?><a class="button quiet" href="material.php?id=<?= (int)$course['preview_id'] ?>">Open preview</a><?php else: ?><span class="no-preview">No preview</span><?php endif ?>
                        </div>
                    </div>
                </article>
            <?php endforeach ?>
        </div><?php endif ?>

        <?php if ($pageCount>1): ?><nav class="catalog-pagination" aria-label="Course result pages">
            <?php if ($page>1): ?><a href="<?= esc($pageUrl($page-1)) ?>" rel="prev">← Previous</a><?php endif ?>
            <span>Page <?= $page ?> of <?= $pageCount ?></span>
            <?php if ($page<$pageCount): ?><a href="<?= esc($pageUrl($page+1)) ?>" rel="next">Next →</a><?php endif ?>
        </nav><?php endif ?>
    </section>
</div>
<?php endWorkspace(); ?>
