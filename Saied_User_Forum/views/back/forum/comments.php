<?php
use Core\Security;
$title = 'Manage Comments';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading"><div><span><?= $t('Content management') ?></span><h1><?= $t('Manage Comments') ?></h1></div><a class="btn btn-primary" href="<?= APP_URL ?>/index.php?route=admin/createComment"><?= $t('Create Comment') ?></a></div>
<section class="admin-panel table-panel"><div class="table-wrap"><table><thead><tr><th><?= $t('ID') ?></th><th><?= $t('Content') ?></th><th><?= $t('Related Post') ?></th><th><?= $t('Author') ?></th><th><?= $t('Date') ?></th><th><?= $t('Status') ?></th><th><?= $t('Actions') ?></th></tr></thead><tbody>
<?php foreach ($comments as $comment): ?><tr><td>#<?= (int)$comment['id'] ?></td><td class="content-cell"><?= Security::escape(mb_substr($comment['content'],0,75)) ?></td><td><?= Security::escape($comment['post_title']) ?></td><td><?= Security::escape($comment['author_name']) ?></td><td><?= date('Y-m-d', strtotime($comment['created_at'])) ?></td><td><span class="badge <?= $comment['status'] ?>"><?= $t(ucfirst($comment['status'])) ?></span></td><td class="actions">
<a class="action view" href="<?= APP_URL ?>/index.php?route=forum/details/<?= (int)$comment['post_id'] ?>#comment-<?= (int)$comment['id'] ?>"><?= $t('View') ?></a>
<a class="action" href="<?= APP_URL ?>/index.php?route=admin/editComment/<?= (int)$comment['id'] ?>"><?= $t('Edit') ?></a>
<form method="post" action="<?= APP_URL ?>/index.php?route=admin/statusComment/<?= (int)$comment['id'] ?>"><input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><input type="hidden" name="status" value="<?= $comment['status']==='published'?'hidden':'published' ?>"><button class="action" type="submit"><?= $comment['status']==='published'?$t('Hide'):$t('Publish') ?></button></form>
<form method="post" action="<?= APP_URL ?>/index.php?route=admin/deleteComment/<?= (int)$comment['id'] ?>" onsubmit="return confirm(<?= Security::escape(json_encode($t('Permanently delete this comment?'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>);"><input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>"><button class="action delete" type="submit"><?= $t('Delete') ?></button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>

