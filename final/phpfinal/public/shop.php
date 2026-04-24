<?php

require_once __DIR__ . '/../lang/loader.php';
require __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Like.php';
require_once __DIR__ . '/../app/Artwork.php';

use App\Database;
use App\Like;
use App\Artwork;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$categories = [
    'Characters', 'Architecture', 'Vehicles', 'Environment', 'Weapons',
    'Animals', 'Props', 'Sci-Fi', 'Fantasy', 'Abstract',
];

$currencySymbol = ['USD' => '$', 'EUR' => '€', 'UAH' => '₴'];

try {
    $pdo    = Database::getInstance()->getConnection();
    $artObj = new Artwork($pdo);

    $products = $artObj->getForSale();

    $usersRaw = $pdo->query('SELECT id, username, email FROM users')->fetchAll(\PDO::FETCH_ASSOC);
    $users    = [];
    foreach ($usersRaw as $u) { $users[$u['id']] = $u; }

} catch (Throwable $e) {
    http_response_code(500);
    echo 'Error: ' . $e->getMessage();
    exit;
}

ob_start();
?>
    <section class="hero hero--shop">
        <div class="hero-inner">
            <h1><?= t('shop_hero_title') ?></h1>
            <p class="muted"><?= t('shop_hero_sub') ?></p>
        </div>
    </section>

    <div class="content-wrap">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 style="color:#fff;margin:0"><?= t('shop_heading') ?></h2>
            <?php if (!empty($_SESSION['user'])): ?>
                <a class="action-btn btn-yellow" href="create_artwork.php"><?= t('shop_sell_btn') ?></a>
            <?php endif; ?>
        </div>

        <div class="search-bar-wrap">
            <span class="search-icon">🔍</span>
            <input type="search" id="searchInput" class="search-bar"
                   placeholder="<?= t('search_ph') ?>">
        </div>

        <div class="cat-filter" id="catFilter">
            <button class="cat-btn active" data-cat=""><?= t('cat_all') ?></button>
            <?php foreach ($categories as $cat): ?>
                <button class="cat-btn" data-cat="<?= htmlspecialchars($cat, ENT_QUOTES) ?>">
                    <?= htmlspecialchars($cat) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="gallery-grid" id="galleryGrid">
            <?php foreach ($products as $p):
                $rawImg  = $p['image_path'] ?? $p['main_image'] ?? '';
                if ($rawImg === '') {
                    $img = 'uploads/placeholder_treepack.jpg';
                } elseif (str_starts_with($rawImg, 'http')) {
                    $img = $rawImg;
                } else {
                    $img = 'uploads/' . $rawImg;
                }
                $author      = $p['username'] ?? ($users[$p['user_id']]['username'] ?? 'Unknown');
                $authorEmail = $users[$p['user_id']]['email'] ?? '';
                $desc        = $p['description'] ?? '';
                $itemCat     = $p['category'] ?? '';
                $likeModel   = new Like($pdo);
                $likesCount  = $likeModel->getLikesCount((int)$p['id'], 'artworks');

                $sym   = $currencySymbol[$p['currency'] ?? 'USD'] ?? '$';
                $price = $p['price'] !== null ? $sym . ' ' . number_format((float)$p['price'], 2) : '';
            ?>
            <div class="art-card shop-card" tabindex="0"
                 data-id="<?= (int)$p['id'] ?>"
                 data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>"
                 data-desc="<?= htmlspecialchars($desc, ENT_QUOTES) ?>"
                 data-image="<?= htmlspecialchars($img, ENT_QUOTES) ?>"
                 data-author="<?= htmlspecialchars($author, ENT_QUOTES) ?>"
                 data-author-email="<?= htmlspecialchars($authorEmail, ENT_QUOTES) ?>"
                 data-category="<?= htmlspecialchars($itemCat, ENT_QUOTES) ?>"
                 data-price="<?= htmlspecialchars($price, ENT_QUOTES) ?>">
                <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($p['title']) ?>">

                <?php if ($price): ?>
                <div class="price-badge"><?= htmlspecialchars($price) ?></div>
                <?php endif; ?>

                <div class="overlay" onclick="window.location='artwork.php?id=<?= (int)$p['id'] ?>'">
                    <div class="art-title"><?= htmlspecialchars($p['title']) ?></div>
                    <div class="art-author">
                        by <a href="profile.php?id=<?= (int)$p['user_id'] ?>"
                              style="color:var(--accent)"
                              onclick="event.stopPropagation()"><?= htmlspecialchars($author) ?></a>
                    </div>
                    <?php if ($itemCat): ?>
                        <div class="art-category"><?= htmlspecialchars($itemCat) ?></div>
                    <?php endif; ?>
                    <div class="art-likes muted small">👍 <?= (int)$likesCount ?></div>
                    <?php if ($price): ?>
                        <div class="art-price-overlay"><?= htmlspecialchars($price) ?></div>
                    <?php endif; ?>
                    <div style="margin-top:8px">
                        <a href="artwork.php?id=<?= (int)$p['id'] ?>"
                           class="action-btn btn-yellow btn-sm"
                           onclick="event.stopPropagation()"
                           style="font-size:0.8rem;padding:5px 12px;">
                            <?= t('shop_buy') ?>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="galleryEmpty"
             style="display:<?= empty($products) ? '' : 'none' ?>;text-align:center;padding:60px 0;color:var(--muted);">
            <div style="font-size:2.5rem;margin-bottom:12px;">🛒</div>
            <p><?= t('shop_empty') ?></p>
            <?php if (!empty($_SESSION['user'])): ?>
                <a href="create_artwork.php" class="action-btn btn-yellow" style="display:inline-block;margin-top:12px;">
                    <?= t('shop_be_first') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

<script>
let activeCategory = '';
let searchQuery    = '';

function applyFilters() {
    const cards = document.querySelectorAll('.art-card');
    let visible = 0;
    cards.forEach(card => {
        const title = (card.dataset.title || '').toLowerCase();
        const desc  = (card.dataset.desc  || '').toLowerCase();
        const cat   = card.dataset.category || '';
        const show  = (searchQuery === '' || title.includes(searchQuery) || desc.includes(searchQuery))
                   && (activeCategory === '' || cat === activeCategory);
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('galleryEmpty').style.display = visible === 0 ? '' : 'none';
}

document.getElementById('searchInput').addEventListener('input', function () {
    searchQuery = this.value.trim().toLowerCase();
    applyFilters();
});
document.querySelectorAll('.cat-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        activeCategory = this.dataset.cat;
        applyFilters();
    });
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';
?>
