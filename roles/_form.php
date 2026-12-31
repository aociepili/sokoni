<?php
// Nom et droits d'un rôle. Attend $input (name, description), $groups (droits par module), $checked (ids cochés) et $readonly.
$disabled = $readonly ? ' disabled' : '';
?>
<div class="row">
  <div class="col-md-5 form-group">
    <label for="name">Nom du rôle *</label>
    <input type="text" id="name" name="name" class="form-control" maxlength="100" required value="<?= e($input['name']) ?>"<?= $disabled ?>>
  </div>
  <div class="col-md-7 form-group">
    <label for="description">Description</label>
    <input type="text" id="description" name="description" class="form-control" maxlength="255" value="<?= e($input['description']) ?>"<?= $disabled ?>>
  </div>
</div>
<?php if (!$readonly): ?><p class="small text-muted">Cocher un droit coche aussi ceux dont il a besoin.</p><?php endif; ?>
<div class="row" id="permissions">
  <?php foreach ($groups as $module => $permissions): ?>
    <fieldset class="col-md-6 col-xl-4 mb-4">
      <legend class="h6 fw-bold border-bottom pb-2 mb-2"><?= e(PERMISSION_MODULES[$module] ?? $module) ?></legend>
      <?php foreach ($permissions as $permission): ?>
        <label class="d-flex gap-2 py-1 mb-0">
          <input type="checkbox" name="permissions[]" value="<?= (int) $permission['id'] ?>" data-slug="<?= e($permission['slug']) ?>" data-needs="<?= e(implode(' ', PERMISSION_NEEDS[$permission['slug']] ?? [])) ?>"<?= in_array((int) $permission['id'], $checked, true) ? ' checked' : '' ?><?= $disabled ?>>
          <span><?= e($permission['name']) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
  <?php endforeach; ?>
</div>
