<?php
/**
 * Шаблон формы создания публикации.
 * Переменные из create_artwork.php:
 *   $errors           — массив ошибок валидации
 *   $softwareList     — полный список программ для чекбоксов
 *   $categoryList     — список 10 категорий
 *   $selectedSoftware — программы, выбранные при повторном показе после ошибки
 *   $selectedCategory — категория, выбранная при повторном показе после ошибки
 *
 * UI изменения:
 *   Главное изображение — большой круглый слот с «+», клик триггерит скрытый input.
 *   Дополнительные фото (до 5) — 5 отдельных квадратных слотов с «+».
 *   Каждый слот независим: можно заполнить 2 из 5, остальные останутся пустыми.
 *   PHP-бэкенд получает те же $_FILES['additional_images'][] — изменений не требуется.
 */
?>
<div class="content-wrap fade-in">
  <div class="create-form-wrap">

    <h2 class="form-page-title"><?= t('form_new_pub') ?></h2>

    <?php if (!empty($errors)): ?>
      <div class="alert-error">
        <?php foreach ($errors as $e): ?>
          <div>⚠ <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="createForm" novalidate>

      <!-- ── Название ──────────────────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_title_label') ?> <span class="req">*</span></label>
        <input name="title" class="form-control"
               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
               placeholder="<?= t('form_title_ph') ?>" required>
      </div>

      <!-- ── Описание ──────────────────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_desc_label') ?></label>
        <textarea name="description" class="form-control" rows="4"
                  placeholder="<?= t('form_desc_ph') ?>"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
      </div>

      <!-- ═══════════════════════════════════════════════════════════════
           КУДА ПУБЛИКОВАТЬ — галерея или магазин
           При выборе "shop" появляется блок с ценой и валютой.
      ═══════════════════════════════════════════════════════════════ -->
      <div class="form-group">
        <label class="form-label"><?= t('form_destination') ?></label>
        <div class="dest-choice">
          <label class="dest-option <?= $selectedDestination !== 'shop' ? 'dest-option--active' : '' ?>">
            <input type="radio" name="destination" value="gallery"
                   <?= $selectedDestination !== 'shop' ? 'checked' : '' ?>>
            <span class="dest-icon">🖼</span>
            <div>
              <span class="dest-label"><?= t('dest_gallery') ?></span>
              <span class="dest-desc"><?= t('dest_gallery_sub') ?></span>
            </div>
          </label>
          <label class="dest-option <?= $selectedDestination === 'shop' ? 'dest-option--active' : '' ?>">
            <input type="radio" name="destination" value="shop"
                   <?= $selectedDestination === 'shop' ? 'checked' : '' ?>>
            <span class="dest-icon">🛒</span>
            <div>
              <span class="dest-label"><?= t('dest_shop') ?></span>
              <span class="dest-desc"><?= t('dest_shop_sub') ?></span>
            </div>
          </label>
        </div>
      </div>

      <!-- Блок цены — виден только при выборе "shop" -->
      <div class="form-group" id="priceBlock"
           style="display:<?= $selectedDestination === 'shop' ? 'block' : 'none' ?>">
        <label class="form-label"><?= t('form_price_label') ?> <span class="req">*</span></label>
        <div class="price-input-row">
          <input type="number" name="price" class="form-control price-input"
                 min="0.01" step="0.01" placeholder="0.00"
                 value="<?= htmlspecialchars($selectedPrice) ?>">
          <select name="currency" class="currency-select form-control">
            <?php foreach ($currencyList as $code => $label): ?>
              <option value="<?= $code ?>"
                <?= $selectedCurrency === $code ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- ── Категория ──────────────────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_category_label') ?></label>
        <div class="cat-select-grid">
          <?php foreach ($categoryList as $cat): ?>
            <label class="cat-select-item <?= ($selectedCategory === $cat) ? 'selected' : '' ?>">
              <input type="radio" name="category" value="<?= htmlspecialchars($cat) ?>"
                     <?= ($selectedCategory === $cat) ? 'checked' : '' ?>>
              <?= htmlspecialchars($cat) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ═══════════════════════════════════════════════════════════════
           ЗАГРУЗКА ИЗОБРАЖЕНИЙ — Plus Icon UI
           Главное фото: круглый слот, клик → hidden input.
           Доп. фото: 5 квадратных слотов, каждый независим.
      ═══════════════════════════════════════════════════════════════ -->

      <!-- ── Главное изображение ───────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label">
          <?= t('form_main_img') ?> <span class="req">*</span>
          <span class="hint">JPG / PNG / WebP, max 5 MB</span>
        </label>

        <div class="upload-main-area">
          <!-- Скрытый input — триггерится кликом по .upload-slot-main -->
          <input type="file" name="main_image" id="mainImageInput"
                 accept="image/jpeg,image/png,image/webp" required
                 style="display:none">

          <!-- Круглый кликабельный слот -->
          <div class="upload-slot upload-slot-main" id="mainSlot"
               onclick="document.getElementById('mainImageInput').click()"
               title="<?= t('form_main_img') ?>">
            <img id="mainPreviewImg" src="" alt="" class="slot-preview">
            <div class="slot-placeholder">
              <span class="slot-plus">+</span>
              <span class="slot-hint-text"><?= t('slot_main_photo') ?></span>
            </div>
          </div>

          <div class="upload-main-tip muted small">
            <?= t('form_upload_tip') ?>
          </div>
        </div>
      </div>

      <!-- ── Дополнительные изображения (5 слотов) ─────────────────────── -->
      <div class="form-group">
        <label class="form-label">
          <?= t('form_add_img_label') ?>
          <span class="hint"><?= t('form_max5') ?></span>
        </label>

        <div class="upload-slots-row">
          <?php for ($i = 0; $i < 5; $i++): ?>
            <!-- Каждый слот — отдельный input: name="additional_images[]"
                 PHP получит их как обычный массив, пустые (незаполненные) будут отфильтрованы
                 по error === UPLOAD_ERR_NO_FILE в create_artwork.php -->
            <input type="file" name="additional_images[]"
                   id="addInput<?= $i ?>"
                   accept="image/jpeg,image/png,image/webp"
                   style="display:none">

            <div class="upload-slot upload-slot-add" id="addSlot<?= $i ?>"
                 onclick="document.getElementById('addInput<?= $i ?>').click()"
                 title="Фото <?= $i + 1 ?>">
              <img id="addPreview<?= $i ?>" src="" alt="" class="slot-preview">
              <div class="slot-placeholder">
                <span class="slot-plus">+</span>
                <span class="slot-num"><?= $i + 1 ?></span>
              </div>
            </div>
          <?php endfor; ?>
        </div>
        <div class="hint" style="margin-left:0;margin-top:8px;">
          <?= t('form_add_hint') ?>
        </div>
      </div>

      <!-- ── Используемое ПО (чекбоксы) ────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_software_label') ?></label>
        <div class="software-grid">
          <?php foreach ($softwareList as $sw): ?>
            <label class="sw-checkbox">
              <input type="checkbox" name="software[]" value="<?= htmlspecialchars($sw) ?>"
                <?= in_array($sw, $selectedSoftware ?? [], true) ? 'checked' : '' ?>>
              <span><?= htmlspecialchars($sw) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-submit-row">
        <button type="submit" class="action-btn btn-yellow"><?= t('form_publish') ?></button>
        <a href="index.php" class="action-btn btn-ghost"><?= t('form_cancel') ?></a>
      </div>

    </form>
  </div>
</div>

<script>
/* ═══════════════════════════════════════════════════
   Plus Icon Upload — логика слотов
   ═══════════════════════════════════════════════════ */

// ── Главное изображение ──────────────────────────────
const mainInput = document.getElementById('mainImageInput');
const mainSlot  = document.getElementById('mainSlot');
const mainPreviewImg = document.getElementById('mainPreviewImg');

mainInput.addEventListener('change', function () {
    if (this.files[0]) {
        // Создаём ObjectURL — браузер читает файл без загрузки на сервер
        mainPreviewImg.src = URL.createObjectURL(this.files[0]);
        mainPreviewImg.style.display = 'block';
        mainSlot.classList.add('has-image');
    }
});

// ── Дополнительные слоты (0..4) ─────────────────────
for (let i = 0; i < 5; i++) {
    const input   = document.getElementById(`addInput${i}`);
    const slot    = document.getElementById(`addSlot${i}`);
    const preview = document.getElementById(`addPreview${i}`);

    input.addEventListener('change', function () {
        if (this.files[0]) {
            preview.src = URL.createObjectURL(this.files[0]);
            preview.style.display = 'block';
            slot.classList.add('has-image');
        } else {
            // Пользователь отменил выбор — сбрасываем слот
            preview.style.display = 'none';
            slot.classList.remove('has-image');
        }
    });
}

// ── Выбор назначения (галерея / магазин) ─────────────
const priceBlock = document.getElementById('priceBlock');
document.querySelectorAll('[name="destination"]').forEach(radio => {
    radio.addEventListener('change', function () {
        const isShop = this.value === 'shop';
        priceBlock.style.display = isShop ? 'block' : 'none';
        // Визуальная активация выбранной карточки
        document.querySelectorAll('.dest-option').forEach(o => o.classList.remove('dest-option--active'));
        this.closest('.dest-option').classList.add('dest-option--active');
    });
});
// Синхронизируем визуал при повторном показе после ошибки
document.querySelectorAll('[name="destination"]').forEach(r => {
    if (r.checked) r.closest('.dest-option').classList.add('dest-option--active');
});

// ── Радио-кнопки категории — визуальный выбор ────────
document.querySelectorAll('.cat-select-item').forEach(item => {
    item.addEventListener('click', () => {
        document.querySelectorAll('.cat-select-item').forEach(i => i.classList.remove('selected'));
        item.classList.add('selected');
    });
});
</script>

<style>
/* ═══════════════════════════════════════════
   Форма публикации — Premium Dark UI
   ═══════════════════════════════════════════ */
.create-form-wrap { max-width: 720px; margin: 0 auto; }
.form-page-title  { color: #fff; margin-bottom: 28px; font-size: 1.6rem; font-weight: 700; }
.form-group       { margin-bottom: 24px; }
.form-label       { display: block; color: var(--text); font-weight: 600; margin-bottom: 10px; font-size: 0.95rem; }
.req              { color: #ff4d6d; margin-left: 2px; }
.hint             { color: var(--muted); font-size: 0.82rem; margin-left: 6px; }
.form-submit-row  { display: flex; gap: 12px; margin-top: 32px; }

.alert-error {
  background: rgba(255,77,109,0.12);
  border: 1px solid rgba(255,77,109,0.4);
  border-radius: 10px;
  padding: 14px 18px;
  margin-bottom: 24px;
  color: #ff4d6d;
  line-height: 1.7;
}

/* Текстовые поля */
.form-control {
  width: 100%;
  box-sizing: border-box;
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  color: var(--text);
  border-radius: 10px;
  padding: 10px 14px;
  font-family: inherit;
  font-size: 0.95rem;
  transition: border-color 0.2s;
}
.form-control:focus { outline: none; border-color: rgba(255,215,0,0.45); }
.form-control::placeholder { color: var(--muted); }

/* ── Категории: Radio-pill сетка ────────────────────── */
.cat-select-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.cat-select-item {
  display: inline-block;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 20px;
  padding: 6px 16px;
  color: var(--muted);
  font-size: 0.86rem;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.15s, border-color 0.15s, color 0.15s;
  user-select: none;
}
.cat-select-item input[type=radio] { display: none; } /* скрываем нативный radio */
.cat-select-item:hover {
  background: rgba(255,215,0,0.08);
  border-color: rgba(255,215,0,0.3);
  color: var(--text);
}
.cat-select-item.selected {
  background: rgba(255,215,0,0.14);
  border-color: rgba(255,215,0,0.55);
  color: var(--accent);
  font-weight: 700;
}

/* ══ Plus Icon Upload Slots ══════════════════════════
   Общие стили для всех слотов загрузки (главный + доп.)
*/
.upload-slot {
  position: relative;
  border: 2px dashed rgba(255,215,0,0.28);
  border-radius: 12px;
  cursor: pointer;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255,255,255,0.02);
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
  flex-shrink: 0;
}
.upload-slot:hover {
  border-color: rgba(255,215,0,0.65);
  background: rgba(255,215,0,0.06);
  transform: translateY(-2px);
}
/* Когда изображение выбрано — рамка становится сплошной, золотой */
.upload-slot.has-image {
  border-style: solid;
  border-color: rgba(255,215,0,0.45);
  background: transparent;
}

/* Превью-изображение внутри слота (абсолютно поверх всего) */
.slot-preview {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: none; /* показывается через JS после выбора файла */
}

/* Плейсхолдер (крест + подпись) — скрывается когда есть изображение */
.slot-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  pointer-events: none; /* клики проходят к родителю .upload-slot */
  position: relative;
  z-index: 1;
}
.upload-slot.has-image .slot-placeholder { display: none; }

/* Символ «+» */
.slot-plus {
  font-size: 2.4rem;
  line-height: 1;
  color: rgba(255,215,0,0.55);
  font-weight: 300;
  transition: color 0.2s;
}
.upload-slot:hover .slot-plus { color: rgba(255,215,0,0.9); }

/* ── Главный слот — большой, круглый ─────────────────── */
.upload-main-area {
  display: flex;
  align-items: center;
  gap: 24px;
}
.upload-slot-main {
  width: 180px;
  height: 180px;
  border-radius: 50%; /* круглый */
  flex-shrink: 0;
}
.slot-hint-text {
  font-size: 0.72rem;
  color: var(--muted);
  text-align: center;
}
.upload-main-tip {
  max-width: 240px;
  line-height: 1.55;
}

/* ── Дополнительные слоты — ряд квадратов ────────────── */
.upload-slots-row {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}
.upload-slot-add {
  width: 96px;
  height: 96px;
}
.slot-num {
  font-size: 0.65rem;
  color: rgba(255,215,0,0.4);
  font-weight: 600;
}

/* ── Сетка чекбоксов ПО ──────────────────────────────── */
.software-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(155px, 1fr));
  gap: 8px;
}
.sw-checkbox {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.06);
  border-radius: 8px;
  padding: 8px 10px;
  cursor: pointer;
  transition: background 0.15s, border-color 0.15s;
  color: var(--text);
  font-size: 0.88rem;
  user-select: none;
}
.sw-checkbox:hover {
  background: rgba(255,215,0,0.06);
  border-color: rgba(255,215,0,0.25);
}
.sw-checkbox:has(input:checked) {
  background: rgba(255,215,0,0.09);
  border-color: rgba(255,215,0,0.38);
}
.sw-checkbox input:checked + span { color: var(--accent); }
.sw-checkbox input[type=checkbox] {
  accent-color: var(--accent);
  width: 15px;
  height: 15px;
  flex-shrink: 0;
}

@media (max-width: 520px) {
  .upload-main-area { flex-direction: column; align-items: flex-start; }
  .upload-slot-add  { width: 80px; height: 80px; }
  .upload-slot-main { width: 150px; height: 150px; }
}
</style>
