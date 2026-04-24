<?php
$rawMain    = $row['main_image'] ?? '';
$mainImgSrc = $rawMain === '' ? ''
    : (str_starts_with($rawMain, 'http') ? $rawMain : 'uploads/' . $rawMain);
?>

<div class="artwork-page fade-in">

  <div class="artwork-hero">

    <div class="artwork-main-img-wrap">
      <?php if ($mainImgSrc): ?>
        <img src="<?= htmlspecialchars($mainImgSrc) ?>"
             alt="<?= htmlspecialchars($row['title']) ?>"
             class="artwork-main-img">
      <?php else: ?>
        <div class="artwork-no-img"><?= t('no_image') ?></div>
      <?php endif; ?>
    </div>

    <div class="artwork-meta">

      <h1 class="artwork-title"><?= htmlspecialchars($row['title']) ?></h1>

      <p class="artwork-author">
        by <a href="profile.php?id=<?= (int)$row['user_id'] ?>" class="accent-link">
          <?= htmlspecialchars($row['username']) ?>
        </a>
      </p>

      <p class="artwork-date muted small">
        <?= htmlspecialchars(date('d M Y', strtotime($row['created_at']))) ?>
      </p>

      <div class="artwork-likes-row">
        <button id="artLikeBtn"
                class="action-btn <?= $isLiked ? 'btn-yellow liked' : 'btn-ghost' ?>"
                data-id="<?= (int)$row['id'] ?>"
                data-type="artworks"
                <?= empty($_SESSION['user']) ? 'onclick="location.href=\'login.php\'"' : '' ?>>
          <?= $isLiked ? t('art_liked_btn') : t('art_like_btn') ?>
        </button>
        <span class="likes-badge" id="artLikesCount"><?= (int)$likesCount ?></span>
        <span class="muted small"><?= t('art_likes') ?></span>
      </div>

      <?php if (!empty($row['is_for_sale']) && $row['price'] !== null): ?>
        <?php
        $sym            = ['USD' => '$', 'EUR' => '€', 'UAH' => '₴'][$row['currency'] ?? 'USD'] ?? '$';
        $priceFormatted = $sym . ' ' . number_format((float)$row['price'], 2);
        ?>
        <div class="buy-section">
          <div class="buy-price"><?= htmlspecialchars($priceFormatted) ?></div>
          <button class="action-btn btn-buy" id="buyBtn" onclick="showBuyMsg()">
            <?= t('art_buy') ?>
          </button>
          <div class="buy-contact-msg" id="buyContactMsg" style="display:none">
            <p><?= t('art_buy_msg') ?></p>
            <?php if (!empty($row['email'] ?? '')): ?>
              <a href="mailto:<?= htmlspecialchars($row['email']) ?>"
                 class="action-btn btn-yellow"><?= t('art_contact_btn') ?></a>
            <?php else: ?>
              <a href="profile.php?id=<?= (int)$row['user_id'] ?>"
                 class="action-btn btn-yellow"><?= t('goto_author_profile') ?></a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($canManage): ?>
        <div class="artwork-actions mt-3">
          <a href="edit_artwork.php?id=<?= (int)$row['id'] ?>"
             class="action-btn btn-ghost"><?= t('art_edit') ?></a>
          <a href="delete_artwork.php?id=<?= (int)$row['id'] ?>"
             class="action-btn"
             style="background:rgba(220,38,38,0.15);border:1px solid rgba(220,38,38,0.4);color:#f87171;"
             onclick="return confirm('<?= t('confirm_delete') ?>')">
            <?= t('art_delete') ?>
          </a>
        </div>
      <?php endif; ?>

      <?php if (!empty($row['software'])): ?>
        <div class="software-section mt-3">
          <p class="section-label"><?= t('art_software') ?></p>
          <div class="software-tags">
            <?php foreach ($row['software'] as $sw): ?>
              <span class="sw-tag"><?= htmlspecialchars($sw) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($row['category'])): ?>
        <div class="artwork-category-block mt-3">
          <p class="section-label"><?= t('art_category') ?></p>
          <div class="artwork-category-badge">
            <?= htmlspecialchars($row['category']) ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($row['description'])): ?>
        <div class="artwork-description mt-3">
          <p class="section-label"><?= t('art_description') ?></p>
          <p class="muted desc-text"><?= nl2br(htmlspecialchars($row['description'])) ?></p>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <?php if (!empty($row['additional_images'])): ?>
    <div class="artwork-gallery-section">
      <h3 class="section-label" style="margin-bottom:14px;">
        <?= t('art_add_imgs') ?> (<?= count($row['additional_images']) ?>)
      </h3>
      <div class="artwork-gallery-grid">
        <?php foreach ($row['additional_images'] as $addImg):
          $addSrc = str_starts_with($addImg, 'http') ? $addImg : 'uploads/' . $addImg;
        ?>
          <a href="<?= htmlspecialchars($addSrc) ?>" target="_blank" class="gallery-thumb-link">
            <img src="<?= htmlspecialchars($addSrc) ?>" alt="" class="gallery-thumb">
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

<div class="comments-section">
    <h3 class="comments-title"><?= t('comments_title') ?></h3>

    <div class="comments-list" id="artworkCommentsList">
        <?php foreach ($artworkComments as $c):
            $cAvatar = ($c['avatar'] ?? '') === ''
                ? 'uploads/default-avatar.png'
                : (str_starts_with($c['avatar'], 'http') ? $c['avatar'] : 'uploads/' . $c['avatar']);
            $isAdmin = !empty($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
            $isOwner = !empty($_SESSION['user']) && (int)$_SESSION['user']['id'] === (int)$c['user_id'];
        ?>
        <div class="comment-item" id="comment-<?= (int)$c['id'] ?>">
            <img src="<?= htmlspecialchars($cAvatar) ?>" alt="" class="comment-avatar">
            <div class="comment-body-wrap">
                <div class="comment-header">
                    <a href="profile.php?id=<?= (int)$c['user_id'] ?>" class="comment-author">
                        <?= htmlspecialchars($c['username']) ?>
                    </a>
                    <span class="comment-date muted small">
                        <?= htmlspecialchars(date('d.m.Y H:i', strtotime($c['created_at']))) ?>
                    </span>
                </div>
                <p class="comment-text"><?= nl2br(htmlspecialchars($c['body'])) ?></p>
                <?php if ($isOwner || $isAdmin): ?>
                <button class="comment-delete-btn"
                        onclick="deleteComment(<?= (int)$c['id'] ?>, this)">✕</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($artworkComments)): ?>
            <p class="muted comment-empty"><?= t('comments_empty') ?></p>
        <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['user'])): ?>
    <div class="comment-form-wrap">
        <?php
        $myAvatar    = $_SESSION['user_avatar'] ?? '';
        $myAvatarSrc = $myAvatar === '' ? 'uploads/default-avatar.png'
            : (str_starts_with($myAvatar, 'http') ? $myAvatar : 'uploads/' . $myAvatar);
        ?>
        <img src="<?= htmlspecialchars($myAvatarSrc) ?>" alt="" class="comment-avatar">
        <div class="comment-input-wrap">
            <textarea id="artCommentInput" class="comment-input form-control"
                      placeholder="<?= t('comment_ph') ?>" rows="2"></textarea>
            <button class="action-btn btn-yellow comment-submit-btn"
                    onclick="submitComment('artwork', <?= (int)$row['id'] ?>, 'artworkCommentsList', 'artCommentInput')">
                <?= t('comment_send') ?>
            </button>
        </div>
    </div>
    <?php else: ?>
        <p class="muted" style="margin-top:12px">
            <a href="login.php" style="color:var(--accent)"><?= t('nav_login') ?></a> <?= t('comment_login') ?>
        </p>
    <?php endif; ?>
</div>

</div>

<?php if (!empty($_SESSION['user'])): ?>
<script>
document.getElementById('artLikeBtn').addEventListener('click', async function () {
    const btn    = this;
    const itemId = btn.dataset.id;
    btn.disabled = true;

    try {
        const resp = await fetch('like.php', {
            method:  'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body:    `item_id=${itemId}&item_type=artworks`
        });
        const data = await resp.json();

        document.getElementById('artLikesCount').textContent = data.likes;
        btn.textContent = data.liked ? '<?= t('art_liked_btn') ?>' : '<?= t('art_like_btn') ?>';
        btn.classList.toggle('btn-yellow', data.liked);
        btn.classList.toggle('btn-ghost',  !data.liked);
    } catch (e) {
        console.error('Like request failed', e);
    } finally {
        btn.disabled = false;
    }
});
</script>
<?php endif; ?>

<style>
.artwork-page { max-width: 1100px; margin: 0 auto; padding: 24px 0 60px; }

.artwork-hero {
  display: grid;
  grid-template-columns: 1fr 360px;
  gap: 32px;
  align-items: start;
  margin-bottom: 40px;
}
@media (max-width: 768px) {
  .artwork-hero { grid-template-columns: 1fr; }
}

.artwork-main-img-wrap {
  background: var(--card);
  border-radius: var(--radius);
  overflow: hidden;
  box-shadow: var(--card-elev);
}
.artwork-main-img {
  width: 100%;
  max-height: 640px;
  object-fit: contain;
  display: block;
  background: #0d0d0d;
}
.artwork-no-img {
  display: flex; align-items: center; justify-content: center;
  height: 300px; color: var(--muted);
}

.artwork-meta {
  background: var(--card);
  border: 1px solid rgba(255,255,255,0.05);
  border-radius: var(--radius);
  padding: 24px;
  box-shadow: var(--shadow);
  position: sticky;
  top: 88px;
}

.artwork-category-badge {
  display: inline-block;
  background: rgba(255,215,0,0.1);
  border: 1px solid rgba(255,215,0,0.35);
  color: var(--accent);
  border-radius: 20px;
  padding: 4px 14px;
  font-size: 0.78rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  margin-bottom: 10px;
}

.artwork-title  { font-size: 1.6rem; font-weight: 700; color: #fff; margin: 0 0 8px; }
.artwork-author { color: var(--muted); margin: 0 0 4px; }
.artwork-date   { margin: 0 0 16px; }
.accent-link    { color: var(--accent); text-decoration: none; }
.accent-link:hover { color: #ffec80; }

.artwork-likes-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 16px;
}
.likes-badge {
  font-size: 1.4rem;
  font-weight: 700;
  color: #fff;
}

.artwork-actions { display: flex; flex-direction: column; gap: 8px; }

.section-label {
  font-weight: 700;
  color: var(--text);
  margin: 0 0 8px;
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  opacity: 0.7;
}

.software-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.sw-tag {
  background: rgba(255,215,0,0.08);
  border: 1px solid rgba(255,215,0,0.28);
  color: var(--accent);
  border-radius: 6px;
  padding: 4px 11px;
  font-size: 0.82rem;
  font-weight: 600;
  letter-spacing: 0.01em;
}

.desc-text { line-height: 1.75; letter-spacing: 0.013em; color: var(--muted); }

.artwork-gallery-section { margin-top: 16px; }
.artwork-gallery-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 12px;
}
.gallery-thumb-link {
  display: block;
  border-radius: 10px;
  overflow: hidden;
  background: var(--card);
}
.gallery-thumb {
  width: 100%;
  height: 160px;
  object-fit: cover;
  display: block;
  transition: transform 0.28s ease, box-shadow 0.28s ease;
}
.gallery-thumb:hover {
  transform: scale(1.04);
  box-shadow: 0 10px 32px rgba(0,0,0,0.55);
}

.mt-3 { margin-top: 16px; }
</style>

<script>
async function submitComment(itemType, itemId, listId, inputId) {
    const input = document.getElementById(inputId);
    const body  = input ? input.value.trim() : '';
    if (!body) return;

    const fd = new FormData();
    fd.append('item_type', itemType);
    fd.append('item_id',   itemId);
    fd.append('body',      body);
    fd.append('action',    'add');

    const resp = await fetch('comment.php', { method: 'POST', body: fd });
    const data = await resp.json();

    if (data.ok) {
        input.value = '';
        const list = document.getElementById(listId);
        const div  = document.createElement('div');
        div.className = 'comment-item';
        div.id = 'comment-' + data.comment.id;
        const av = data.comment.avatar
            ? 'uploads/' + data.comment.avatar
            : 'uploads/default-avatar.png';
        div.innerHTML = `
            <img src="${av}" alt="" class="comment-avatar">
            <div class="comment-body-wrap">
                <div class="comment-header">
                    <span class="comment-author">${escHtml(data.comment.username)}</span>
                    <span class="comment-date muted small"><?= t('comment_just_now') ?></span>
                </div>
                <p class="comment-text">${escHtml(data.comment.body).replace(/\n/g,'<br>')}</p>
                <button class="comment-delete-btn" onclick="deleteComment(${data.comment.id}, this)">✕</button>
            </div>`;
        list.prepend(div);
        document.querySelector('.comment-empty')?.remove();
    } else {
        alert(data.error || '<?= t('error_generic') ?>');
    }
}

async function deleteComment(id, btn) {
    if (!confirm('<?= t('confirm_generic') ?>')) return;
    const fd = new FormData();
    fd.append('comment_id', id);
    fd.append('action', 'delete');
    const r = await fetch('comment.php', { method: 'POST', body: fd });
    const d = await r.json();
    if (d.ok) document.getElementById('comment-' + id)?.remove();
}

function escHtml(s) {
    return String(s)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function showBuyMsg() {
    const msg = document.getElementById('buyContactMsg');
    const btn = document.getElementById('buyBtn');
    if (!msg) return;
    const isVisible = msg.style.display !== 'none';
    msg.style.display = isVisible ? 'none' : 'block';
    if (btn) btn.textContent = isVisible ? '<?= t('art_buy') ?>' : '<?= t('close') ?>';
}
</script>
