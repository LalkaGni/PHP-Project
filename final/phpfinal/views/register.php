<div class="row justify-content-center mt-4 fade-in">
  <div class="col-md-6">
    <div class="card">
      <div class="card-body">
        <h2 class="card-title"><?= t('reg_title') ?></h2>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" novalidate>
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input name="username" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= currentLang() === 'sk' ? 'Heslo' : 'Password' ?></label>
            <input name="password" type="password" class="form-control" required>
            <div class="form-text">
              <?= currentLang() === 'sk'
                  ? 'Heslo musí mať viac ako 2 znaky.'
                  : 'Password must be longer than 2 characters.' ?>
            </div>
          </div>
          <button class="btn btn-primary"><?= t('reg_title') ?></button>
        </form>
      </div>
    </div>
  </div>
</div>
