<?php
/**
 * Шаблон формы редактирования публикации.
 * Переменные из edit_artwork.php (контроллер):
 *   $row          — текущие данные работы (title, description, main_image,
 *                   additional_images[], software[], category)
 *   $errors       — ошибки валидации
 *   $softwareList — полный список программ
 *   $categoryList — список 10 категорий
 *
 * Исправления относительно старой версии:
 * 1. Главное и доп. изображения отображаются корректно для внешних URL (picsum/unsplash):
 *    str_starts_with($path, 'http') ? $path : 'uploads/' . $path
 *    Ранее всегда добавлялся "uploads/" prefix, что ломало внешние ссылки.
 * 2. Plus Icon UI для замены изображений — аналогично create_artwork.php.
 * 3. Категория отображается как radio-pill со значением из БД.
 */

// ── Нормализуем пути к текущим изображениям ──────────────────────────────────
$existingMainRaw = $row['main_image'] ?? '';
$existingMainSrc = $existingMainRaw === '' ? ''
    : (str_starts_with($existingMainRaw, 'http') ? $existingMainRaw : 'uploads/' . $existingMainRaw);

// additional_images уже декодированы в PHP-массив через Artwork::getById()
$existingAdditional = $row['additional_images'] ?? [];
?>

<div class="content-wrap fade-in">
  <div class="create-form-wrap">

    <h2 class="form-page-title"><?= t('form_edit_pub') ?></h2>

    <?php if (!empty($errors)): ?>
      <div class="alert-error">
        <?php foreach ($errors as $e): ?>
          <div>⚠ <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" novalidate>

      <!-- ── Название ──────────────────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_title_label') ?> <span class="req">*</span></label>
        <input name="title" class="form-control"
               value="<?= htmlspecialchars($row['title']) ?>" required>
      </div>

      <!-- ── Описание ──────────────────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_desc_label') ?></label>
        <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($row['description'] ?? '') ?></textarea>
      </div>

      <!-- ── Категория (radio-pills) ────────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_category_label') ?></label>
        <div class="cat-select-grid">
          <?php
          $currentCat = $row['category'] ?? '';
          foreach ($categoryList as $cat):
              $isSel = ($currentCat === $cat);
          ?>
            <label class="cat-select-item <?= $isSel ? 'selected' : '' ?>">
              <input type="radio" name="category" value="<?= htmlspecialchars($cat) ?>"
                     <?= $isSel ? 'checked' : '' ?>>
              <?= htmlspecialchars($cat) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ── Куда публиковать + цена ──────────────────────────────────── -->
      <?php
      $curDest     = ($row['is_for_sale'] ?? 0) ? 'shop' : 'gallery';
      $curPrice    = $row['price']    ?? '';
      $curCurrency = $row['currency'] ?? 'USD';
      ?>
      <div class="form-group">
        <label class="form-label"><?= t('form_destination') ?></label>
        <div class="dest-choice">
          <label class="dest-option <?= $curDest !== 'shop' ? 'dest-option--active' : '' ?>">
            <input type="radio" name="destination" value="gallery"
                   <?= $curDest !== 'shop' ? 'checked' : '' ?>>
            <span class="dest-icon">🖼</span>
            <div>
              <span class="dest-label"><?= t('dest_gallery') ?></span>
              <span class="dest-desc"><?= t('dest_gallery_sub') ?></span>
            </div>
          </label>
          <label class="dest-option <?= $curDest === 'shop' ? 'dest-option--active' : '' ?>">
            <input type="radio" name="destination" value="shop"
                   <?= $curDest === 'shop' ? 'checked' : '' ?>>
            <span class="dest-icon">🛒</span>
            <div>
              <span class="dest-label"><?= t('dest_shop') ?></span>
              <span class="dest-desc"><?= t('dest_shop_sub') ?></span>
            </div>
          </label>
        </div>
      </div>
      <div class="form-group" id="priceBlock"
           style="display:<?= $curDest === 'shop' ? 'block' : 'none' ?>">
        <label class="form-label"><?= t('form_price_label') ?></label>
        <div class="price-input-row">
          <input type="number" name="price" class="form-control price-input"
                 min="0.01" step="0.01" placeholder="0.00"
                 value="<?= htmlspecialchars((string)$curPrice) ?>">
          <select name="currency" class="currency-select form-control">
            <?php foreach ($currencyList as $code => $label): ?>
              <option value="<?= $code ?>"
                <?= $curCurrency === $code ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- ═══════════════════════════════════════════════════════════════
           ГЛАВНОЕ ИЗОБРАЖЕНИЕ — Plus Icon слот
           Если есть текущее изображение — показываем его в слоте.
           Клик по слоту открывает файловый диалог для замены.
           Оставьте пустым — изображение не изменится.
      ═══════════════════════════════════════════════════════════════ -->
      <div class="form-group">
        <label class="form-label">
          <?= t('form_main_img') ?>
          <span class="hint"><?= t('form_replace_main') ?></span>
        </label>

        <div class="upload-main-area">
          <input type="file" name="main_image" id="mainImageInput"
                 accept="image/jpeg,image/png,image/webp"
                 style="display:none">

          <!-- Круглый слот — если есть текущее фото, показываем его -->
          <div class="upload-slot upload-slot-main <?= $existingMainSrc ? 'has-image' : '' ?>"
               id="mainSlot"
               onclick="document.getElementById('mainImageInput').click()"
               title="<?= t('form_main_img') ?>">
            <?php if ($existingMainSrc): ?>
              <!-- src уже нормализован выше — работает для локальных и внешних URL -->
              <img src="<?= htmlspecialchars($existingMainSrc) ?>"
                   alt="Текущее главное изображение"
                   class="slot-preview" style="display:block">
            <?php else: ?>
              <img id="mainPreviewImg" src="" alt="" class="slot-preview">
            <?php endif; ?>
            <div class="slot-placeholder">
              <span class="slot-plus">+</span>
              <span class="slot-hint-text"><?= t('slot_main_photo') ?></span>
            </div>
          </div>

          <div class="upload-main-tip muted small">
            <?php if ($existingMainSrc): ?>
              <?= t('form_current_img') ?>
            <?php else: ?>
              <?= t('form_no_img') ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- ═══════════════════════════════════════════════════════════════
           ДОПОЛНИТЕЛЬНЫЕ ИЗОБРАЖЕНИЯ — 5 слотов
           Существующие изображения заполняют слоты слева направо.
           Загрузка новых файлов заменяет все предыдущие дополнительные.
      ═══════════════════════════════════════════════════════════════ -->
      <div class="form-group">
        <label class="form-label">
          <?= t('form_add_img_label') ?>
          <span class="hint"><?= t('form_max5') ?></span>
        </label>

        <div class="upload-slots-row">
          <?php for ($i = 0; $i < 5; $i++):
            // Нормализуем путь к существующему доп. изображению для этого слота
            $existAdd    = $existingAdditional[$i] ?? '';
            $existAddSrc = $existAdd === '' ? ''
                : (str_starts_with($existAdd, 'http') ? $existAdd : 'uploads/' . $existAdd);
          ?>
            <input type="file" name="additional_images[]"
                   id="addInput<?= $i ?>"
                   accept="image/jpeg,image/png,image/webp"
                   style="display:none">

            <div class="upload-slot upload-slot-add <?= $existAddSrc ? 'has-image' : '' ?>"
                 id="addSlot<?= $i ?>"
                 onclick="document.getElementById('addInput<?= $i ?>').click()"
                 title="Фото <?= $i + 1 ?>">
              <?php if ($existAddSrc): ?>
                <!-- Текущее доп. фото — отображаем в слоте -->
                <img src="<?= htmlspecialchars($existAddSrc) ?>"
                     alt=""
                     class="slot-preview" style="display:block">
              <?php else: ?>
                <img id="addPreview<?= $i ?>" src="" alt="" class="slot-preview">
              <?php endif; ?>
              <div class="slot-placeholder">
                <span class="slot-plus">+</span>
                <span class="slot-num"><?= $i + 1 ?></span>
              </div>
            </div>
          <?php endfor; ?>
        </div>

        <?php if (!empty($existingAdditional)): ?>
          <div class="hint" style="margin-left:0;margin-top:8px;">
            <?= t('form_cur_add_photos') ?> <?= count($existingAdditional) ?>.
            <?= t('form_cur_add_replace') ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- ── Используемое ПО (чекбоксы) ────────────────────────────────── -->
      <div class="form-group">
        <label class="form-label"><?= t('form_software_label') ?></label>
        <div class="software-grid">
          <?php
          // $row['software'] — уже декодированный массив из Artwork::getById()
          // Раньше: если software-колонка отсутствовала, JSON мог не декодироваться.
          // Сейчас getById() гарантирует пустой массив [] в этом случае.
          $currentSoftware = $row['software'] ?? [];
          foreach ($softwareList as $sw):
              $checked = in_array($sw, $currentSoftware, true) ? 'checked' : '';
          ?>
            <label class="sw-checkbox">
              <input type="checkbox" name="software[]"
                     value="<?= htmlspecialchars($sw) ?>" <?= $checked ?>>
              <span><?= htmlspecialchars($sw) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-submit-row">
        <button type="submit" class="action-btn btn-yellow"><?= t('form_save') ?></button>
        <a href="artwork.php?id=<?= (int)$row['id'] ?>" class="action-btn btn-ghost"><?= t('form_cancel') ?></a>
      </div>

    </form>
  </div>
</div>

<script>
/* Plus Icon Upload — логика слотов для формы редактирования */

// ── Главное изображение ──────────────────────────────
const mainInput     = document.getElementById('mainImageInput');
const mainSlot      = document.getElementById('mainSlot');

mainInput.addEventListener('change', function () {
    if (this.files[0]) {
        // Ищем существующий или создаём новый img в слоте для превью
        let previewEl = mainSlot.querySelector('.slot-preview');
        if (!previewEl) {
            previewEl = document.createElement('img');
            previewEl.className = 'slot-preview';
            mainSlot.insertBefore(previewEl, mainSlot.firstChild);
        }
        previewEl.src = URL.createObjectURL(this.files[0]);
        previewEl.style.display = 'block';
        mainSlot.classList.add('has-image');
    }
});

// ── Дополнительные слоты ────────────────────────────
for (let i = 0; i < 5; i++) {
    const input = document.getElementById(`addInput${i}`);
    const slot  = document.getElementById(`addSlot${i}`);

    input.addEventListener('change', function () {
        if (this.files[0]) {
            let previewEl = slot.querySelector('.slot-preview');
            if (!previewEl) {
                previewEl = document.createElement('img');
                previewEl.className = 'slot-preview';
                slot.insertBefore(previewEl, slot.firstChild);
            }
            previewEl.src = URL.createObjectURL(this.files[0]);
            previewEl.style.display = 'block';
            slot.classList.add('has-image');
        }
    });
}

// ── Выбор назначения ─────────────────────────────────
const priceBlock = document.getElementById('priceBlock');
document.querySelectorAll('[name="destination"]').forEach(radio => {
    radio.addEventListener('change', function () {
        priceBlock.style.display = this.value === 'shop' ? 'block' : 'none';
        document.querySelectorAll('.dest-option').forEach(o => o.classList.remove('dest-option--active'));
        this.closest('.dest-option').classList.add('dest-option--active');
    });
});

// ── Категории: визуальный выбор ─────────────────────
document.querySelectorAll('.cat-select-item').forEach(item => {
    item.addEventListener('click', () => {
        document.querySelectorAll('.cat-select-item').forEach(i => i.classList.remove('selected'));
        item.classList.add('selected');
    });
});
</script>

<style>
/* Переиспользуем стили из create_artwork.php */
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
  border-radius: 10px; padding: 14px 18px; margin-bottom: 24px;
  color: #ff4d6d; line-height: 1.7;
}
.form-control {
  width: 100%; box-sizing: border-box;
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  color: var(--text); border-radius: 10px;
  padding: 10px 14px; font-family: inherit; font-size: 0.95rem;
  transition: border-color 0.2s;
}
.form-control:focus { outline: none; border-color: rgba(255,215,0,0.45); }

/* Категории */
.cat-select-grid  { display: flex; flex-wrap: wrap; gap: 8px; }
.cat-select-item  {
  display: inline-block; background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08); border-radius: 20px;
  padding: 6px 16px; color: var(--muted); font-size: 0.86rem;
  font-weight: 500; cursor: pointer; user-select: none;
  transition: background 0.15s, border-color 0.15s, color 0.15s;
}
.cat-select-item input[type=radio] { display: none; }
.cat-select-item:hover { background: rgba(255,215,0,0.08); border-color: rgba(255,215,0,0.3); color: var(--text); }
.cat-select-item.selected { background: rgba(255,215,0,0.14); border-color: rgba(255,215,0,0.55); color: var(--accent); font-weight: 700; }

/* Upload slots */
.upload-slot {
  position: relative; border: 2px dashed rgba(255,215,0,0.28); border-radius: 12px;
  cursor: pointer; overflow: hidden; display: flex; align-items: center;
  justify-content: center; background: rgba(255,255,255,0.02);
  transition: border-color 0.2s, background 0.2s, transform 0.2s; flex-shrink: 0;
}
.upload-slot:hover { border-color: rgba(255,215,0,0.65); background: rgba(255,215,0,0.06); transform: translateY(-2px); }
.upload-slot.has-image { border-style: solid; border-color: rgba(255,215,0,0.45); background: transparent; }
.slot-preview { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.slot-placeholder { display: flex; flex-direction: column; align-items: center; gap: 6px; pointer-events: none; position: relative; z-index: 1; }
.upload-slot.has-image .slot-placeholder { display: none; }
.slot-plus { font-size: 2.4rem; line-height: 1; color: rgba(255,215,0,0.55); font-weight: 300; transition: color 0.2s; }
.upload-slot:hover .slot-plus { color: rgba(255,215,0,0.9); }
.upload-main-area { display: flex; align-items: center; gap: 24px; }
.upload-slot-main { width: 180px; height: 180px; border-radius: 50%; }
.slot-hint-text { font-size: 0.72rem; color: var(--muted); text-align: center; }
.upload-main-tip { max-width: 240px; line-height: 1.55; }
.upload-slots-row { display: flex; gap: 12px; flex-wrap: wrap; }
.upload-slot-add { width: 96px; height: 96px; }
.slot-num { font-size: 0.65rem; color: rgba(255,215,0,0.4); font-weight: 600; }

/* ПО */
.software-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(155px, 1fr)); gap: 8px; }
.sw-checkbox { display: flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 8px; padding: 8px 10px; cursor: pointer; transition: background .15s, border-color .15s; color: var(--text); font-size: 0.88rem; user-select: none; }
.sw-checkbox:hover { background: rgba(255,215,0,0.06); border-color: rgba(255,215,0,0.25); }
.sw-checkbox:has(input:checked) { background: rgba(255,215,0,0.09); border-color: rgba(255,215,0,0.38); }
.sw-checkbox input:checked + span { color: var(--accent); }
.sw-checkbox input[type=checkbox] { accent-color: var(--accent); width: 15px; height: 15px; flex-shrink: 0; }

@media (max-width: 520px) {
  .upload-main-area { flex-direction: column; align-items: flex-start; }
  .upload-slot-add  { width: 80px; height: 80px; }
  .upload-slot-main { width: 150px; height: 150px; }
}
</style>
