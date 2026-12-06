<?php
// Back office - Green Rewards: list of rewards
// Expects: $user (UserModel), $rewards (RewardModel[]), $packs (PackModel[]), $q (string), $packFilter (int),
//          $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$hasFilters = $q !== '' || $packFilter > 0;
?>
<section class="ph">
    <div>
        <p class="crumb">Admin / Green rewards / Rewards</p>
        <h1>Rewards</h1>
        <p>Each reward belongs to one pack and is unlocked at a number of green points.</p>
    </div>
    <a href="index.php?action=admin_reward_create<?= $packFilter > 0 ? '&amp;pack=' . $packFilter : '' ?>" class="btn btn-primary"><?= icon('plus', 18) ?> Add reward</a>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="panel">
    <div class="hd">
        <div><h3>All rewards</h3><p class="sub" style="margin:0"><?= count($rewards) ?> result(s)</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_rewards">
            <label class="sr-only" for="reward-search">Search rewards</label>
            <input id="reward-search" name="q" type="search" maxlength="100" placeholder="Search a reward" value="<?= e($q) ?>">
            <label class="sr-only" for="pack-filter">Filter by pack</label>
            <select id="pack-filter" name="pack">
                <option value="0">All packs</option>
                <?php foreach ($packs as $p): ?>
                    <option value="<?= $p->getId() ?>" <?= $packFilter === $p->getId() ? 'selected' : '' ?>>P<?= $p->getLevel() ?> · <?= e($p->getName()) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-light" type="submit"><?= icon('filter', 16) ?> Apply</button>
            <?php if ($hasFilters): ?><a class="btn btn-light" href="index.php?action=admin_rewards">Clear</a><?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Points</th><th>Reward</th><th>Pack</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rewards as $r): ?>
                <tr>
                    <td class="nowrap"><b><?= $r->getRequiredPoints() ?></b> pts</td>
                    <td>
                        <div class="who">
                            <div class="av reward-av"><?= icon($r->getIcon(), 18) ?></div>
                            <div><b><?= e($r->getName()) ?></b><br><small class="muted"><?= e(mb_strimwidth($r->getDescription(), 0, 70, '...')) ?></small></div>
                        </div>
                    </td>
                    <td><a href="index.php?action=admin_rewards&amp;pack=<?= $r->getPackId() ?>"><?= e($r->getPackName()) ?></a></td>
                    <td>
                        <div class="acts">
                            <a href="index.php?action=admin_reward_edit&amp;id=<?= $r->getId() ?>" class="icon-btn e" title="Edit"><?= icon('edit', 16) ?></a>
                            <form method="POST" action="index.php?action=admin_reward_delete" class="inline"
                                  data-confirm="Delete the reward <?= e($r->getName()) ?>?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $r->getId() ?>">
                                <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($rewards)): ?>
                <tr><td colspan="4" class="empty"><?= $hasFilters ? 'No reward matches your filters.' : 'No rewards yet.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Rewards';
$activePage = 'rewards';
require __DIR__ . '/layout_admin.php';
