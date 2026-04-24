<?php
function profileImgUrl(string $raw, string $fallback = 'uploads/placeholder.jpg'): string {
    if ($raw === '') return $fallback;
    return str_starts_with($raw, 'http') ? $raw : 'uploads/' . $raw;
}
?>

<?php if (isset($_GET['saved'])): ?>
<div class="profile-saved-notice"><?= t('profile_saved') ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['blog_error'])): ?>
<div class="blog-error-notice"><?= htmlspecialchars($_SESSION['blog_error']) ?></div>
<?php unset($_SESSION['blog_error']); ?>
<?php endif; ?>

<div class="profile-hero fade-in">
    <div class="hero-avatar">
        <img src="<?= htmlspecialchars(profileImgUrl($profileUser['avatar'], 'uploads/default-avatar.png')) ?>"
             alt="<?= htmlspecialchars($profileUser['username']) ?>">
    </div>
    <div class="hero-info">
        <div class="profile-name-row">
            <h1 class="profile-username"><?= htmlspecialchars($profileUser['username']) ?></h1>
            <?php if ($profileUser['is_pro']): ?>
                <span class="pro-badge">⭐ PRO</span>
            <?php endif; ?>
        </div>

        <?php if (!empty($profileUser['bio'])): ?>
            <p class="profile-bio"><?= nl2br(htmlspecialchars($profileUser['bio'])) ?></p>
        <?php else: ?>
            <p class="profile-bio profile-bio--empty"><?= t('bio_empty') ?></p>
        <?php endif; ?>

        <div class="hero-actions">
            <?php if ($isOwn): ?>
                <button id="editProfileBtn" class="action-btn btn-yellow"><?= t('profile_edit') ?></button>
            <?php else: ?>
                <?php if (!empty($profileUser['email'])): ?>
                    <a href="mailto:<?= htmlspecialchars($profileUser['email']) ?>"
                       class="action-btn btn-yellow"><?= t('profile_contact') ?></a>
                <?php endif; ?>
            <?php endif; ?>

            <?php
            $isAdmin = !empty($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
            if ($isAdmin && !$isOwn):
            ?>
                <form method="POST" action="set_pro.php" style="display:inline">
                    <input type="hidden" name="target_user_id" value="<?= (int)$profileId ?>">
                    <input type="hidden" name="is_pro" value="<?= $profileUser['is_pro'] ? '0' : '1' ?>">
                    <button type="submit" class="action-btn <?= $profileUser['is_pro'] ? 'btn-danger-soft' : 'btn-pro' ?>">
                        <?= $profileUser['is_pro'] ? t('revoke_pro') : t('grant_pro') ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($isOwn): ?>
<div id="editProfileForm" class="edit-profile-form" style="display:none;">
    <form method="POST" action="profile.php?id=<?= (int)$profileId ?>" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update_profile">
        <div class="mb-3">
            <label class="form-label"><?= t('profile_bio_label') ?></label>
            <textarea name="bio" class="form-control" rows="4"><?= htmlspecialchars($profileUser['bio'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label"><?= t('profile_avatar_label') ?></label>
            <input type="file" name="avatar" class="form-control" accept="image/*">
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="action-btn btn-yellow"><?= t('profile_save') ?></button>
            <button type="button" onclick="toggleEditForm()" class="action-btn btn-ghost"><?= t('profile_cancel') ?></button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="profile-tabs">
    <button class="tab-btn active" onclick="switchTab('works', this)">
        <?= $isOwn ? t('profile_my_works') : t('profile_works') ?> (<?= count($myWorks) ?>)
    </button>
    <button class="tab-btn" onclick="switchTab('liked', this)">
        <?= t('profile_liked') ?> (<?= count($likedWorks) ?>)
    </button>
    <button class="tab-btn" onclick="switchTab('blog', this)">
        <?= t('profile_blog') ?> (<?= count($blogPosts) ?>)
    </button>
</div>

<div id="worksTab" class="tab-content active">
    <div class="gallery-grid">
        <?php foreach ($myWorks as $work):
            $img       = profileImgUrl($work['main_image'] ?? '');
            $likeModel = new \App\Like($pdo);
            $likeCnt   = $likeModel->getLikesCount((int)$work['id'], 'artworks');
            $canManage = $isOwn || $isAdmin;
        ?>
        <div class="art-card">
            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($work['title']) ?>">
            <div class="overlay">
                <div class="art-title"><?= htmlspecialchars($work['title']) ?></div>
                <div class="art-likes muted small">👍 <?= (int)$likeCnt ?></div>
                <?php if ($canManage): ?>
                <div class="mt-2 d-flex gap-1">
                    <a href="edit_artwork.php?id=<?= (int)$work['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                    <a href="delete_artwork.php?id=<?= (int)$work['id'] ?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('<?= t('confirm_del_work') ?>')">Delete</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($myWorks)): ?>
            <p class="muted"><?= t('no_works') ?><?php if ($isOwn): ?> <a href="create_artwork.php"><?= t('add_first') ?></a><?php endif; ?></p>
        <?php endif; ?>
    </div>
</div>

<div id="likedTab" class="tab-content">
    <div class="gallery-grid">
        <?php foreach ($likedWorks as $work):
            $img       = profileImgUrl($work['main_image'] ?? '');
            $likeModel = new \App\Like($pdo);
            $likeCnt   = $likeModel->getLikesCount((int)$work['id'], 'artworks');
        ?>
        <div class="art-card">
            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($work['title']) ?>">
            <div class="overlay">
                <div class="art-title"><?= htmlspecialchars($work['title']) ?></div>
                <div class="art-author muted small">by <a href="profile.php?id=<?= (int)$work['user_id'] ?>" style="color:var(--accent)"><?= htmlspecialchars($work['username']) ?></a></div>
                <div class="art-likes muted small">👍 <?= (int)$likeCnt ?></div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($likedWorks)): ?>
            <div class="liked-empty-state">
                <div class="liked-empty-icon">💔</div>
                <h3 class="liked-empty-title"><?= t('liked_empty_title') ?></h3>
                <p class="muted"><?= t('liked_empty_sub') ?></p>
                <a href="index.php" class="action-btn btn-yellow" style="display:inline-block;margin-top:8px;"><?= t('liked_go_gallery') ?></a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="blogTab" class="tab-content">

    <?php if ($isOwn): ?>
    <div class="blog-post-form">
        <form method="POST" action="blog_post.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <textarea name="body" class="blog-textarea form-control"
                      placeholder="<?= t('blog_ph') ?>" rows="4"></textarea>

            <div class="blog-form-footer">
                <label class="blog-attach-label">
                    <?= t('blog_attach') ?>
                    <input type="file" name="attach" id="blogAttachInput" style="display:none"
                           onchange="showBlogAttachName(this)">
                </label>
                <span id="blogAttachName" class="muted small"></span>
                <button type="submit" class="action-btn btn-yellow"><?= t('blog_publish') ?></button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="blog-feed">
        <?php foreach ($blogPosts as $post):
            $hasFile = !empty($post['file_path']);
            $fileExt = $hasFile ? strtolower(pathinfo($post['file_name'] ?? '', PATHINFO_EXTENSION)) : '';
            $imgExts = ['jpg','jpeg','png','webp','gif','bmp','svg'];
            $vidExts = ['mp4','webm','ogg','avi','mov'];
            $isImg   = $hasFile && in_array($fileExt, $imgExts);
            $isVid   = $hasFile && in_array($fileExt, $vidExts);
        ?>
        <div class="blog-post" id="bpost-<?= (int)$post['id'] ?>">
            <div class="blog-post-meta">
                <span class="blog-post-date"><?= htmlspecialchars(date('d.m.Y H:i', strtotime($post['created_at']))) ?></span>
                <?php if ($isOwn || $isAdmin): ?>
                <form method="POST" action="blog_post.php" style="display:inline"
                      onsubmit="return confirm('<?= t('delete_post_confirm') ?>')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                    <button type="submit" class="blog-delete-btn">✕</button>
                </form>
                <?php endif; ?>
            </div>

            <?php if (!empty($post['body'])): ?>
                <p class="blog-post-body"><?= nl2br(htmlspecialchars($post['body'])) ?></p>
            <?php endif; ?>

            <?php if ($hasFile): ?>
                <div class="blog-post-attach">
                    <?php if ($isImg): ?>
                        <img src="<?= htmlspecialchars($post['file_path']) ?>"
                             alt="<?= htmlspecialchars($post['file_name']) ?>"
                             class="blog-attach-img"
                             onclick="window.open(this.src,'_blank')">
                    <?php elseif ($isVid): ?>
                        <video controls class="blog-attach-video">
                            <source src="<?= htmlspecialchars($post['file_path']) ?>"
                                    type="video/<?= htmlspecialchars($fileExt) ?>">
                            <?= t('blog_no_support_video') ?>
                        </video>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($post['file_path']) ?>"
                           download="<?= htmlspecialchars($post['file_name'] ?? 'file') ?>"
                           class="blog-attach-download">
                            📄 <?= htmlspecialchars($post['file_name'] ?? t('file_word')) ?>
                            <?php if (!empty($post['file_size'])): ?>
                                <span class="muted small">(<?= round($post['file_size'] / 1024 / 1024, 2) ?> MB)</span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if (empty($blogPosts)): ?>
            <div class="blog-empty">
                <p class="muted"><?= t('blog_no_posts') ?><?php if ($isOwn): ?><?= t('blog_be_first') ?><?php endif; ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="comments-section">
    <h3 class="comments-title"><?= t('profile_comments_title') ?></h3>

    <div class="comments-list" id="profileCommentsList">
        <?php foreach ($profileComments as $c):
            $cAvatar        = profileImgUrl($c['avatar'] ?? '', 'uploads/default-avatar.png');
            $isCommentOwner = !empty($_SESSION['user']) && (int)$_SESSION['user']['id'] === (int)$c['user_id'];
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
                <?php if ($isCommentOwner || $isAdmin): ?>
                <button class="comment-delete-btn"
                        onclick="deleteComment(<?= (int)$c['id'] ?>, this)">✕</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($profileComments)): ?>
            <p class="muted comment-empty"><?= t('comments_empty') ?></p>
        <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['user'])): ?>
    <div class="comment-form-wrap">
        <img src="<?= htmlspecialchars(profileImgUrl($_SESSION['user_avatar'] ?? '', 'uploads/default-avatar.png')) ?>"
             alt="" class="comment-avatar">
        <div class="comment-input-wrap">
            <textarea id="profileCommentInput" class="comment-input form-control"
                      placeholder="<?= t('comment_ph') ?>" rows="2"></textarea>
            <button class="action-btn btn-yellow comment-submit-btn"
                    onclick="submitComment('profile', <?= (int)$profileId ?>, 'profileCommentsList', 'profileCommentInput')">
                <?= t('comment_send') ?>
            </button>
        </div>
    </div>
    <?php else: ?>
        <p class="muted"><a href="login.php" style="color:var(--accent)"><?= t('nav_login') ?></a> <?= t('comment_login') ?></p>
    <?php endif; ?>
</div>

<script>
function switchTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(tab + 'Tab').classList.add('active');
    btn.classList.add('active');
}

function toggleEditForm() {
    const form    = document.getElementById('editProfileForm');
    const btn     = document.getElementById('editProfileBtn');
    const opening = form.style.display === 'none';
    form.style.display = opening ? 'block' : 'none';
    if (btn) btn.textContent = opening ? '<?= t('profile_hide') ?>' : '<?= t('profile_edit') ?>';
}

const editBtn = document.getElementById('editProfileBtn');
if (editBtn) editBtn.addEventListener('click', toggleEditForm);

function showBlogAttachName(input) {
    const span = document.getElementById('blogAttachName');
    if (span) span.textContent = input.files[0] ? input.files[0].name : '';
}

if (new URLSearchParams(location.search).get('tab') === 'blog') {
    const blogBtn = document.querySelector('[onclick*="blog"]');
    if (blogBtn) blogBtn.click();
}

async function submitComment(itemType, itemId, listId, inputId) {
    const input = document.getElementById(inputId);
    const body  = input.value.trim();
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
        prependComment(data.comment, listId);
        const empty = document.querySelector('.comment-empty');
        if (empty) empty.remove();
    } else {
        alert(data.error || '<?= t('error_generic') ?>');
    }
}

function prependComment(c, listId) {
    const list = document.getElementById(listId);
    const div  = document.createElement('div');
    div.className = 'comment-item';
    div.id = 'comment-' + c.id;

    const avatar = c.avatar ? 'uploads/' + c.avatar : 'uploads/default-avatar.png';
    div.innerHTML = `
        <img src="${avatar}" alt="" class="comment-avatar">
        <div class="comment-body-wrap">
            <div class="comment-header">
                <span class="comment-author">${escHtml(c.username)}</span>
                <span class="comment-date muted small"><?= t('comment_just_now') ?></span>
            </div>
            <p class="comment-text">${escHtml(c.body).replace(/\n/g,'<br>')}</p>
            <button class="comment-delete-btn" onclick="deleteComment(${c.id}, this)">✕</button>
        </div>`;
    list.prepend(div);
}

async function deleteComment(commentId, btn) {
    if (!confirm('<?= t('confirm_del_comment') ?>')) return;
    const fd = new FormData();
    fd.append('comment_id', commentId);
    fd.append('action', 'delete');
    const resp = await fetch('comment.php', { method: 'POST', body: fd });
    const data = await resp.json();
    if (data.ok) {
        document.getElementById('comment-' + commentId)?.remove();
    }
}

function escHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
