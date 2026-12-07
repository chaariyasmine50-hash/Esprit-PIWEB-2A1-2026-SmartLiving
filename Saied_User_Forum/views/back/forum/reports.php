<?php
use Core\Security;
$title = 'Content reports';
require dirname(__DIR__, 2) . '/layouts/admin-header.php';
?>
<div class="page-heading">
  <div><span><?= $t('Community administration') ?></span><h1><?= $t('Content Reports') ?></h1></div>
  <p><?= $t('Review reports submitted by community members.') ?></p>
</div>
<section class="admin-panel table-panel">
  <div class="panel-heading"><h2><?= $t('Reported content') ?></h2><span><?= count($reports) ?> <?= $t('reports') ?></span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= $t('Report') ?></th><th><?= $t('Reported content') ?></th><th><?= $t('Details') ?></th><th><?= $t('Submitted') ?></th><th><?= $t('Status') ?></th></tr></thead>
      <tbody>
      <?php foreach ($reports as $report): ?>
        <tr>
          <td><strong><?= Security::escape($t(ucfirst($report['reason']))) ?></strong><br><span><?= $t('By') ?> <?= Security::escape($report['reporter_name']) ?></span></td>
          <td>
            <a href="<?= APP_URL ?>/index.php?route=forum/details/<?= (int) $report['discussion_id'] ?>"><?= $t('Open discussion') ?></a>
            <p class="report-excerpt"><?= Security::escape(mb_substr($report['post_title'] ?? $report['comment_content'] ?? '', 0, 180)) ?></p>
            <small><?= $report['post_id'] ? $t('Discussion') : $t('Comment') ?></small>
          </td>
          <td class="content-cell"><?= $report['details'] !== null && $report['details'] !== '' ? nl2br(Security::escape($report['details'])) : $t('No additional details') ?></td>
          <td><?= date('Y-m-d H:i', strtotime($report['created_at'])) ?></td>
          <td>
            <form method="post" action="<?= APP_URL ?>/index.php?route=admin/reviewReport/<?= (int) $report['id'] ?>" class="report-review-form">
              <input type="hidden" name="csrf_token" value="<?= Security::escape($csrf) ?>">
              <select name="status" aria-label="<?= Security::escape($t('Report status')) ?>">
                <?php foreach (['open', 'reviewed', 'resolved', 'dismissed'] as $value): ?>
                  <option value="<?= $value ?>" <?= $report['status'] === $value ? 'selected' : '' ?>><?= $t(ucfirst($value)) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="action view" type="submit"><?= $t('Update') ?></button>
              <?php if (!empty($report['reviewer_name'])): ?><small><?= $t('Last reviewed by') ?> <?= Security::escape($report['reviewer_name']) ?></small><?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$reports): ?><tr><td colspan="5"><?= $t('No community reports have been submitted.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require dirname(__DIR__, 2) . '/layouts/admin-footer.php'; ?>
