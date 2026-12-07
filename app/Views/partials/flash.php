<?php
$messages = flash_messages();
?>
<?php foreach ($messages as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show alert-auto" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endforeach; ?>