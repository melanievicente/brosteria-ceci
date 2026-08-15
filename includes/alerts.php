<?php
$success = get_flash_message('success');
$error = get_flash_message('error');
$warning = get_flash_message('warning');
$info = get_flash_message('info');
?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if ($warning): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($warning) ?>
    </div>
<?php endif; ?>

<?php if ($info): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> <?= htmlspecialchars($info) ?>
    </div>
<?php endif; ?>