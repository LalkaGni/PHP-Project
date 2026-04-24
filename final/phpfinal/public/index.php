<?php

require_once __DIR__ . '/../lang/loader.php';
require __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Like.php';

use App\Database;
use App\Like;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$categories = [
    'Characters', 'Architecture', 'Vehicles', 'Environment', 'Weapons',
    'Animals', 'Props', 'Sci-Fi', 'Fantasy', 'Abstract',
];

try {
    $pdo = Database::getInstance()->getConnection();

    $stmt   = $pdo->query(
        "SELECT id, title, description, main_image AS image_path,
                user_id, created_at, COALESCE(category, '') AS category
         FROM artworks
         ORDER BY created_at DESC"
    );
    $models = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $usersRaw = $pdo->query('SELECT id, username, email FROM users')->fetchAll(PDO::FETCH_ASSOC);
    $users    = [];
    foreach ($usersRaw as $u) { $users[$u['id']] = $u; }

} catch (Throwable $e) {
    http_response_code(500);
    echo "Error: " . $e->getMessage();
    exit;
}

ob_start();
?>
    <section class="hero">
        <div class="hero-editors" aria-hidden="true">
            <span class="he" style="top:12%;left:4%;font-size:0.8rem;">Blender</span>
            <span class="he" style="top:9%;right:7%;font-size:0.75rem;opacity:.5;">Maya</span>
            <span class="he" style="top:28%;left:2%;font-size:0.7rem;opacity:.45;">ZBrush</span>
            <span class="he" style="top:22%;right:3%;font-size:0.82rem;opacity:.6;">3ds Max</span>
            <span class="he" style="bottom:22%;left:5%;font-size:0.78rem;opacity:.5;">Houdini</span>
            <span class="he" style="bottom:14%;right:5%;font-size:0.75rem;opacity:.55;">Cinema 4D</span>
            <span class="he" style="bottom:32%;left:1%;font-size:0.7rem;opacity:.4;">Unreal Engine</span>
            <span class="he" style="top:60%;right:4%;font-size:0.74rem;opacity:.5;">Substance Painter</span>
            <span class="he" style="top:72%;left:3%;font-size:0.7rem;opacity:.4;">Unity</span>
            <span class="he" style="bottom:7%;right:8%;font-size:0.72rem;opacity:.45;">KeyShot</span>
            <span class="he" style="bottom:5%;left:14%;font-size:0.7rem;opacity:.4;">Marmoset</span>
            <span class="he" style="top:42%;left:0%;font-size:0.68rem;opacity:.35;">Rhino</span>
        </div>
        <div class="hero-inner">
            <h1><?= t('hero_title') ?></h1>
            <p class="muted"><?= t('hero_sub') ?></p>
        </div>
    </section>

    <div class="content-wrap">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 style="color:#fff;margin:0"><?= t('gallery_heading') ?></h2>
            <?php if (!empty($_SESSION['user'])): ?>
                <a class="action-btn btn-yellow" href="create_artwork.php"><?= t('btn_add_work') ?></a>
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
            <?php
            $likeModel = new Like($pdo);
            foreach ($models as $m):
                $rawImg = $m['image_path'] ?? '';
                if ($rawImg === '') {
                    $img = 'uploads/placeholder_treepack.jpg';
                } elseif (str_starts_with($rawImg, 'http') || str_contains($rawImg, '/')) {
                    $img = $rawImg;
                } else {
                    $img = 'uploads/' . $rawImg;
                }
                $author      = $users[$m['user_id']]['username'] ?? 'Unknown';
                $authorEmail = $users[$m['user_id']]['email'] ?? '';
                $desc        = $m['description'] ?? '';
                $itemCat     = $m['category'] ?? '';
                $likesCount  = $likeModel->getLikesCount((int)$m['id'], 'artworks');
                $isLiked     = !empty($_SESSION['user'])
                    ? $likeModel->isLikedByUser((int)$_SESSION['user']['id'], (int)$m['id'], 'artworks')
                    : false;
                $canManage   = !empty($_SESSION['user']) && (
                    $_SESSION['user']['role'] === 'admin' ||
                    (int)$_SESSION['user']['id'] === (int)$m['user_id']
                );
            ?>
                <div class="art-card" tabindex="0"
                     data-id="<?= (int)$m['id'] ?>"
                     data-title="<?= htmlspecialchars($m['title'], ENT_QUOTES) ?>"
                     data-desc="<?= htmlspecialchars($desc, ENT_QUOTES) ?>"
                     data-image="<?= htmlspecialchars($img, ENT_QUOTES) ?>"
                     data-author="<?= htmlspecialchars($author, ENT_QUOTES) ?>"
                     data-author-email="<?= htmlspecialchars($authorEmail, ENT_QUOTES) ?>"
                     data-user-id="<?= (int)$m['user_id'] ?>"
                     data-item-type="artworks"
                     data-category="<?= htmlspecialchars($itemCat, ENT_QUOTES) ?>"
                     data-likes="<?= (int)$likesCount ?>"
                     data-liked="<?= $isLiked ? 'true' : 'false' ?>">
                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($m['title']) ?>">
                    <div class="overlay" onclick="openModalFromCard(event, this.parentNode)">
                        <div class="art-title"><?= htmlspecialchars($m['title']) ?></div>
                        <div class="art-author">
                            by <a href="profile.php?id=<?= (int)$m['user_id'] ?>"
                                  style="color:var(--accent)"
                                  onclick="event.stopPropagation()"><?= htmlspecialchars($author) ?></a>
                        </div>
                        <?php if ($itemCat !== ''): ?>
                            <div class="art-category"><?= htmlspecialchars($itemCat) ?></div>
                        <?php endif; ?>
                        <div class="art-likes muted small">👍 <span class="likes-count"><?= $likesCount ?></span></div>
                        <?php if ($canManage): ?>
                            <div class="mt-2">
                                <a class="btn btn-sm btn-outline-secondary" href="edit_artwork.php?id=<?= (int)$m['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-danger" href="delete_artwork.php?id=<?= (int)$m['id'] ?>" onclick="return confirm('Delete?')">Delete</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="galleryEmpty" style="display:none;text-align:center;padding:60px 0;color:var(--muted);">
            <div style="font-size:2.5rem;margin-bottom:12px;">🔍</div>
            <p><?= t('nothing_found') ?></p>
        </div>

        <div id="modelModal" class="model-modal" aria-hidden="true">
            <div class="modal-box">
                <button class="modal-close" aria-label="Close" onclick="closeModal()">×</button>
                <div class="modal-body">
                    <img id="modalImage" src="" alt="">
                    <div class="modal-side">
                        <h3 id="modalTitle"></h3>
                        <p id="modalDesc" class="muted small"></p>
                        <p class="mt-2">Author: <a id="modalAuthorLink" href="#"></a></p>
                        <p class="mt-2">Likes: <span id="modalLikesCount">0</span></p>
                        <div class="mt-2" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <button id="modalLikeBtn" class="action-btn btn-ghost like-btn"><?= t('modal_like_btn') ?></button>
                            <a id="modalContact" class="action-btn btn-yellow" href="#"><?= t('modal_contact') ?></a>
                            <a id="modalFullPage" class="action-btn btn-ghost" href="#"
                               style="display:none;"><?= t('modal_open_page') ?></a>
                        </div>
                        <div id="modalAdminActions" class="mt-2"></div>
                        <div class="model-gallery" id="modalGallery"></div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            let currentCard   = null;
            const isLogged    = <?= !empty($_SESSION['user']) ? 'true' : 'false' ?>;
            const isAdmin     = <?= (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') ? 'true' : 'false' ?>;
            const currentUserId = <?= !empty($_SESSION['user']) ? (int)$_SESSION['user']['id'] : 0 ?>;

            let activeCategory = '';
            let searchQuery    = '';

            function applyFilters() {
                const cards     = document.querySelectorAll('.art-card');
                const isFiltering = searchQuery !== '' || activeCategory !== '';

                let visible = 0;
                cards.forEach(card => {
                    const title = (card.dataset.title || '').toLowerCase();
                    const desc  = (card.dataset.desc  || '').toLowerCase();
                    const cat   = card.dataset.category || '';

                    const matchSearch = searchQuery === ''
                        || title.includes(searchQuery)
                        || desc.includes(searchQuery);
                    const matchCat = activeCategory === '' || cat === activeCategory;

                    const show = matchSearch && matchCat;
                    card.style.display = show ? '' : 'none';
                    if (show) visible++;
                });

                document.getElementById('galleryEmpty').style.display = visible === 0 ? '' : 'none';
            }

            function openModal(data, card) {
                currentCard = card;
                document.getElementById('modalImage').src = data.image;
                document.getElementById('modalTitle').textContent = data.title;
                document.getElementById('modalDesc').textContent = data.desc;
                document.getElementById('modalLikesCount').textContent = data.likes;
                document.getElementById('modalAuthorLink').textContent = data.author;
                document.getElementById('modalAuthorLink').href = 'profile.php?id=' + data.userId;
                document.getElementById('modalContact').href = data.authorEmail ? 'mailto:' + data.authorEmail : '#';

                const fullPageBtn = document.getElementById('modalFullPage');
                if (data.itemType === 'artworks') {
                    fullPageBtn.href = 'artwork.php?id=' + data.id;
                    fullPageBtn.style.display = '';
                } else {
                    fullPageBtn.style.display = 'none';
                }

                document.getElementById('modalAdminActions').innerHTML = '';
                const cardUserId = card ? parseInt(card.dataset.userId, 10) : 0;
                const canManage  = isAdmin || (isLogged && cardUserId === currentUserId);
                if (canManage && card) {
                    const id = card.dataset.id;
                    document.getElementById('modalAdminActions').innerHTML =
                        `<a class="btn btn-sm btn-outline-secondary" href="edit_artwork.php?id=${id}">Edit</a> ` +
                        `<a class="btn btn-sm btn-danger" href="delete_artwork.php?id=${id}" onclick="return confirm('Delete?')">Delete</a>`;
                }
                document.getElementById('modalGallery').innerHTML = '';
                document.getElementById('modelModal').classList.add('active');
                updateModalLikeBtn();
            }

            function closeModal() {
                document.getElementById('modelModal').classList.remove('active');
            }

            function openModalFromCard(e, card) {
                e.preventDefault();
                e.stopPropagation();
                const data = {
                    id:          card.dataset.id,
                    title:       card.dataset.title,
                    desc:        card.dataset.desc,
                    image:       card.dataset.image,
                    author:      card.dataset.author,
                    authorEmail: card.dataset.authorEmail,
                    userId:      card.dataset.userId,
                    likes:       card.dataset.likes,
                    itemType:    card.dataset.itemType,
                };
                openModal(data, card);
            }

            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('.art-card').forEach(card => {
                    card.addEventListener('click', e => {
                        if (e.target.closest('.btn-danger, .btn-outline-secondary')) return;
                        openModalFromCard(e, card);
                    });
                });

                document.getElementById('modalLikeBtn').addEventListener('click', handleModalLike);

                document.getElementById('modelModal').addEventListener('click', e => {
                    if (e.target === e.currentTarget) closeModal();
                });
                document.addEventListener('keydown', e => {
                    if (e.key === 'Escape') closeModal();
                });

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
            });

            async function handleModalLike() {
                if (!isLogged || !currentCard) {
                    window.location.href = 'login.php';
                    return;
                }
                const itemId   = currentCard.dataset.id;
                const itemType = currentCard.dataset.itemType;
                const btn      = document.getElementById('modalLikeBtn');
                btn.disabled   = true;

                const response = await fetch('like.php', {
                    method:  'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body:    `item_id=${itemId}&item_type=${itemType}`
                });
                const data = await response.json();

                document.getElementById('modalLikesCount').textContent = data.likes;
                updateModalLikeBtn(data.liked);

                currentCard.dataset.likes = data.likes;
                currentCard.dataset.liked = data.liked ? 'true' : 'false';
                const span = currentCard.querySelector('.likes-count');
                if (span) span.textContent = data.likes;

                btn.disabled = false;
            }

            function updateModalLikeBtn(liked = null) {
                const btn = document.getElementById('modalLikeBtn');
                if (currentCard) {
                    liked = liked !== null ? liked : currentCard.dataset.liked === 'true';
                }
                btn.textContent = liked ? '<?= t('modal_unlike_btn') ?>' : '<?= t('modal_like_btn') ?>';
                btn.classList.toggle('liked', liked);
            }
        </script>
    </div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';
?>
