<?php
use Core\Security;
$title = 'Manage Posts';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading"><div><span><?= $t('Content management') ?></span><h1><?= $t('Manage Posts') ?></h1></div><a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=admin/createPost"><?= $t('Create Post') ?></a></div>
<section class="admin-panel table-panel"><div class="table-wrap"><table><thead><tr><th><?= $t('ID') ?></th><th><?= $t('Title') ?></th><th><?= $t('Author') ?></th><th><?= $t('Created At') ?></th><th><?= $t('Status') ?></th><th><?= $t('Actions') ?></th></tr></thead><tbody>
<?php foreach ($posts as $post): ?><tr><td>#<?= (int)$post['id'] ?></td><td><strong><?= Security::escape($post['title']) ?></strong></td><td><?= Security::escape($post['author_name']) ?></td><td><?= date('Y-m-d', strtotime($post['created_at'])) ?></td><td><span class="badge <?= $post['status'] ?>"><?= $t(ucfirst($post['status'])) ?></span></td><td class="actions">
<a class="action view" href="<?= APP_URL ?>/index.php?route=forum/details/<?= (int)$post['id'] ?>"><?= $t('View') ?></a>
<a class="action" href="<?= APP_URL ?>/index.php?route=admin/editPost/<?= (int)$post['id'] ?>"><?= $t('Edit') ?></a>
<form method="post" action="<?= APP_URL ?>/index.php?route=admin/statusPost/<?= (int)$post['id'] ?>"><input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><input type="hidden" name="status" value="<?= $post['status']==='published'?'hidden':'published' ?>"><button class="action" type="submit"><?= $post['status']==='published'?$t('Hide'):$t('Publish') ?></button></form>
<form method="post" action="<?= APP_URL ?>/index.php?route=admin/deletePost/<?= (int)$post['id'] ?>" onsubmit="return confirm(<?= Security::escape(json_encode($t('Permanently delete this post and its comments?'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>);"><input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><button class="action delete" type="submit"><?= $t('Delete') ?></button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>

