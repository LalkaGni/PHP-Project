<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!function_exists('t')) {
    require_once __DIR__ . '/../lang/loader.php';
}
?>
<!doctype html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>3dfreemarket</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/phpfinal/public/css/style.css">
</head>
<body>
  <?php
  $notifList   = [];
  $unreadCount = 0;
  if (!empty($_SESSION['user'])) {
      try {
          require_once __DIR__ . '/../app/Database.php';
          require_once __DIR__ . '/../app/Notification.php';
          $notifPdo    = App\Database::getInstance()->getConnection();
          $notifModel  = new App\Notification($notifPdo);
          $unreadCount = $notifModel->getUnreadCount((int)$_SESSION['user']['id']);
          $notifList   = $notifModel->getForUser((int)$_SESSION['user']['id'], 25);
      } catch (Throwable $e) {
          $notifList   = [];
          $unreadCount = 0;
      }
  }

  $curLang = currentLang();
  ?>

  <header class="site-header">
    <div class="container">

      <span class="site-logo">3DFreeMarket</span>

      <nav class="site-nav">
        <a class="site-nav-link" href="/phpfinal/public/index.php"><?= t('nav_gallery') ?></a>
        <a class="site-nav-link" href="/phpfinal/public/shop.php"><?= t('nav_shop') ?></a>
      </nav>

      <div class="site-actions">
        <?php if (!empty($_SESSION['user'])): ?>

          <a href="profile.php?id=<?= (int)$_SESSION['user']['id'] ?>"
             title="Profile"
             style="color:var(--text);text-decoration:none;display:flex;align-items:center;gap:8px">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
              <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zM4 20c0-3.313 2.687-6 6-6h4c3.313 0 6 2.687 6 6v1H4v-1z" fill="currentColor"/>
            </svg>
            <span class="muted small"><?= htmlspecialchars($_SESSION['user']['username']) ?></span>
          </a>

          <div class="notif-wrap" id="notifWrap">
            <button class="notif-bell" id="notifBell"
                    aria-label="<?= t('notif_title') ?>"
                    title="<?= t('notif_title') ?><?= $unreadCount > 0 ? ' (' . $unreadCount . ')' : '' ?>">
              <svg class="bell-icon" width="20" height="20" viewBox="0 0 24 24" fill="none">
                <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2z" fill="currentColor"/>
                <path d="M18 16v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z" fill="currentColor"/>
              </svg>
              <span class="notif-dot <?= $unreadCount > 0 ? 'notif-dot--active' : '' ?>" id="notifDot"></span>
            </button>

            <div class="notif-dropdown" id="notifDropdown" aria-hidden="true">
              <div class="notif-dropdown-hdr">
                <span class="notif-dropdown-title"><?= t('notif_title') ?></span>
                <?php if (!empty($notifList)): ?>
                  <button class="notif-mark-read" id="notifMarkRead"><?= t('notif_mark_read') ?></button>
                <?php endif; ?>
              </div>

              <div class="notif-list" id="notifList">
                <?php if (empty($notifList)): ?>
                  <div class="notif-empty"><?= t('notif_empty') ?></div>
                <?php else: ?>
                  <?php foreach ($notifList as $n):
                    $icon = '🔔'; $text = ''; $link = '#';
                    $author = htmlspecialchars($n['from_username']);
                    $title  = htmlspecialchars($n['item_title'] ?? '');
                    if ($n['type'] === 'like') {
                        $icon = '👍';
                        $link = 'artwork.php?id=' . (int)$n['item_id'];
                        $text = "<strong>{$author}</strong> " . t('notif_liked');
                    } elseif ($n['type'] === 'comment_artwork') {
                        $icon = '💬';
                        $link = 'artwork.php?id=' . (int)$n['item_id'];
                        $text = "<strong>{$author}</strong> " . t('notif_comment_art');
                    } elseif ($n['type'] === 'comment_profile') {
                        $icon = '💬';
                        $link = 'profile.php?id=' . (int)$_SESSION['user']['id'];
                        $text = "<strong>{$author}</strong> " . t('notif_comment_prof');
                    }
                    $timeAgo = date('d.m H:i', strtotime($n['created_at']));
                  ?>
                  <a class="notif-item <?= $n['is_read'] ? '' : 'notif-item--unread' ?>"
                     href="<?= htmlspecialchars($link) ?>">
                    <span class="notif-item-icon"><?= $icon ?></span>
                    <div class="notif-item-body">
                      <p class="notif-item-text"><?= $text ?></p>
                      <?php if ($title && $n['type'] !== 'comment_profile'): ?>
                        <span class="notif-item-ref">«<?= $title ?>»</span>
                      <?php endif; ?>
                      <span class="notif-item-time"><?= $timeAgo ?></span>
                    </div>
                  </a>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="lang-wrap" id="langWrap">
            <button class="lang-btn" id="langBtn" aria-label="Language / Jazyk">
              <span class="lang-flag"><?= $curLang === 'sk' ? '🇸🇰' : '🇬🇧' ?></span>
              <span class="lang-code"><?= strtoupper($curLang) ?></span>
              <svg width="10" height="6" viewBox="0 0 10 6" fill="none" class="lang-chevron">
                <path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
              </svg>
            </button>
            <div class="lang-dropdown-menu" id="langMenu" aria-hidden="true">
              <a class="lang-option <?= $curLang === 'en' ? 'lang-option--active' : '' ?>"
                 href="/phpfinal/public/set_lang.php?lang=en&back=<?= urlencode($_SERVER['REQUEST_URI']) ?>">
                🇬🇧 English
              </a>
              <a class="lang-option <?= $curLang === 'sk' ? 'lang-option--active' : '' ?>"
                 href="/phpfinal/public/set_lang.php?lang=sk&back=<?= urlencode($_SERVER['REQUEST_URI']) ?>">
                🇸🇰 Slovenčina
              </a>
            </div>
          </div>

          <a class="action-btn btn-ghost" href="logout.php"><?= t('nav_logout') ?></a>

        <?php else: ?>
          <a class="action-btn btn-ghost" href="login.php"><?= t('nav_login') ?></a>
          <a class="action-btn btn-yellow" href="register.php"><?= t('nav_register') ?></a>

          <div class="lang-wrap" id="langWrap">
            <button class="lang-btn" id="langBtn" aria-label="Language / Jazyk">
              <span class="lang-flag"><?= $curLang === 'sk' ? '🇸🇰' : '🇬🇧' ?></span>
              <span class="lang-code"><?= strtoupper($curLang) ?></span>
              <svg width="10" height="6" viewBox="0 0 10 6" fill="none" class="lang-chevron">
                <path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
              </svg>
            </button>
            <div class="lang-dropdown-menu" id="langMenu" aria-hidden="true">
              <a class="lang-option <?= $curLang === 'en' ? 'lang-option--active' : '' ?>"
                 href="/phpfinal/public/set_lang.php?lang=en&back=<?= urlencode($_SERVER['REQUEST_URI']) ?>">
                🇬🇧 English
              </a>
              <a class="lang-option <?= $curLang === 'sk' ? 'lang-option--active' : '' ?>"
                 href="/phpfinal/public/set_lang.php?lang=sk&back=<?= urlencode($_SERVER['REQUEST_URI']) ?>">
                🇸🇰 Slovenčina
              </a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="site-main">
    <div class="container">
      <?php if (isset($content)) echo $content; ?>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <span class="site-logo" style="font-size:1.25rem;">3DFreeMarket</span>
          <p class="footer-desc">Platforma pre 3D umelcov / Platform for 3D artists.</p>
        </div>
        <div class="footer-col" style="grid-column: 2 / -1; display:flex; align-items:center;">
          <p class="footer-desc" style="max-width:100%;font-size:1rem;color:var(--muted);">
            <?= t('footer_made_by') ?> <strong style="color:#fff;">Oleksandr Kuchyk</strong>
            <?= t('footer_subject') === 'scripting languages' ? 'for' : 'pre predmet' ?>
            <strong style="color:var(--accent);"><?= t('footer_subject') ?></strong>
          </p>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> 3DFreeMarket</p>
        <span class="footer-badge"><?= t('footer_subject') ?> — Oleksandr Kuchyk</span>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  (function () {
    const bell     = document.getElementById('notifBell');
    const dropdown = document.getElementById('notifDropdown');
    const dot      = document.getElementById('notifDot');
    const markBtn  = document.getElementById('notifMarkRead');
    if (!bell || !dropdown) return;
    let isOpen = false;

    function toggleDropdown(force) {
      isOpen = force !== undefined ? force : !isOpen;
      dropdown.classList.toggle('notif-dropdown--open', isOpen);
      dropdown.setAttribute('aria-hidden', String(!isOpen));
      if (isOpen && dot && dot.classList.contains('notif-dot--active')) markRead();
    }

    function markRead() {
      fetch('notifications_read.php', { method: 'POST' }).catch(() => {});
      dot.classList.remove('notif-dot--active');
      document.querySelectorAll('.notif-item--unread').forEach(el => el.classList.remove('notif-item--unread'));
    }

    bell.addEventListener('click', e => { e.stopPropagation(); toggleDropdown(); });
    if (markBtn) markBtn.addEventListener('click', e => { e.stopPropagation(); markRead(); });
    document.addEventListener('click', e => {
      if (isOpen && !document.getElementById('notifWrap').contains(e.target)) toggleDropdown(false);
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && isOpen) toggleDropdown(false); });
  })();

  (function () {
    const btn  = document.getElementById('langBtn');
    const menu = document.getElementById('langMenu');
    const wrap = document.getElementById('langWrap');
    if (!btn || !menu) return;
    let open = false;

    function toggleMenu(force) {
      open = force !== undefined ? force : !open;
      menu.classList.toggle('lang-dropdown-menu--open', open);
      menu.setAttribute('aria-hidden', String(!open));
    }

    btn.addEventListener('click', e => { e.stopPropagation(); toggleMenu(); });
    document.addEventListener('click', e => {
      if (open && !wrap.contains(e.target)) toggleMenu(false);
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && open) toggleMenu(false); });
  })();
  </script>
</body>
</html>
