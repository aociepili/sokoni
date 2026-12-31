<?php
// Champs communs à create.php et edit.php.
// Attend $input (valeurs), $image (chemin de la photo ou null), $categories, $units, $currency et $isNew.
?>
<div class="row">
  <div class="col-md-8 form-group">
    <label for="name">Nom *</label>
    <input type="text" id="name" name="name" class="form-control" maxlength="200" required value="<?= e($input['name']) ?>"<?= $isNew ? ' autofocus' : '' ?>>
  </div>
  <div class="col-md-4 form-group">
    <label for="base_unit_id">Unité de vente *</label>
    <select id="base_unit_id" name="base_unit_id" class="form-control text-dark bg-white" required>
      <option value="">Choisir…</option>
      <?php foreach ($units as $id => $name): ?>
        <option value="<?= e($id) ?>"<?= (string) $id === (string) $input['base_unit_id'] ? ' selected' : '' ?>><?= e($name) ?></option>
      <?php endforeach; ?>
    </select>
    <small class="text-muted">La plus petite unité vendue. Ne change plus une fois le produit utilisé.</small>
  </div>

  <div class="col-md-4 form-group">
    <label for="selling_price">Prix de vente (<?= e($currency) ?>) *</label>
    <input type="text" inputmode="decimal" id="selling_price" name="selling_price" class="form-control" required value="<?= e($input['selling_price']) ?>">
    <small class="text-muted">Pour une unité, hors TVA si elle s'ajoute au prix.</small>
  </div>
  <?php if (hasPermission('product.cost')): ?>
    <div class="col-md-4 form-group">
      <label for="purchase_price">Prix d'achat (<?= e($currency) ?>)</label>
      <input type="text" inputmode="decimal" id="purchase_price" name="purchase_price" class="form-control" value="<?= e($input['purchase_price']) ?>">
      <small class="text-muted">Sert à calculer la marge.</small>
    </div>
  <?php endif; ?>
  <div class="col-md-4 form-group">
    <label for="min_stock">Stock minimum</label>
    <input type="text" inputmode="decimal" id="min_stock" name="min_stock" class="form-control" value="<?= e($input['min_stock']) ?>">
    <small class="text-muted">Le produit est signalé à partir de cette quantité.</small>
  </div>

  <div class="col-md-6 form-group">
    <label for="category_id">Catégorie</label>
    <select id="category_id" name="category_id" class="form-control text-dark bg-white">
      <option value="">Aucune</option>
      <?php foreach ($categories as $id => $name): ?>
        <option value="<?= e($id) ?>"<?= (string) $id === (string) $input['category_id'] ? ' selected' : '' ?>><?= e($name) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if (hasPermission('category.manage')): ?>
    <div class="col-md-6 form-group">
      <label for="new_category">… ou nouvelle catégorie</label>
      <input type="text" id="new_category" name="new_category" class="form-control" value="<?= e(postText('new_category')) ?>">
      <small class="text-muted">Remplie, elle est créée et remplace le choix de gauche.</small>
    </div>
  <?php endif; ?>

  <div class="col-md-6 form-group">
    <label for="barcode">Code-barres</label>
    <input type="text" id="barcode" name="barcode" class="form-control" maxlength="100" value="<?= e($input['barcode']) ?>" data-scan>
  </div>
  <div class="col-md-6 form-group">
    <label for="sku">Code interne<?= $isNew ? '' : ' *' ?></label>
    <input type="text" id="sku" name="sku" class="form-control" maxlength="100" value="<?= e($input['sku']) ?>"<?= $isNew ? ' placeholder="Automatique si vide"' : ' required' ?>>
  </div>

  <div class="col-12 form-group">
    <label for="description">Description</label>
    <textarea id="description" name="description" class="form-control" rows="3" style="height: auto"><?= e($input['description']) ?></textarea>
  </div>

  <?php if (hasPermission('product.update')): ?>
    <div class="col-12 form-group">
      <label for="image">Photo</label>
      <?php if ($image): ?>
        <div class="d-flex align-items-center gap-3 mb-2">
          <img src="<?= e(apiImage($image)) ?>" alt="Photo actuelle" style="width: 96px; height: 96px; object-fit: cover; border-radius: 8px">
          <div class="form-check mb-0"><label class="form-check-label"><input type="checkbox" class="form-check-input" name="delete_image" value="1"> Retirer la photo</label></div>
        </div>
      <?php endif; ?>
      <input type="file" id="image" name="image" class="form-control" style="height: auto" accept="image/jpeg,image/png,image/webp" data-photo>
      <small class="text-muted">JPEG, PNG ou WebP. Les grandes photos sont réduites avant l'envoi.</small>
    </div>
  <?php endif; ?>
</div>
