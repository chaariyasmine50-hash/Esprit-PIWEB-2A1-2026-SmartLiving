<?php
// Back office - Green Rewards: list of packs
// Expects: $user (UserModel), $packs (PackModel[]), $q (string), $totalRewards (int), $flash (?array), $csrfToken (string)
require_once __DIR__ . '/partials/helpers.php';
ob_start();
?>
<section class="ph">
    <div>
        <p class="crumb">Admin / Green rewards / Packs</p>
        <h1>Reward packs</h1>
        <p>Packs are unlocked one after the other by the citizens' green points.</p>
    </div>
    <a href="index.php?action=admin_pack_create" class="btn btn-primary"><?= icon('plus', 18) ?> Add pack</a>
</section>

<?php $alertErrors = []; require __DIR__ . '/partials/alerts.php'; ?>

<section class="kpis kpis-3">
    <article class="kpi"><div class="i" style="background:#E7F6EC;color:#16A34A"><?= icon('grid', 26) ?></div><div><b><?= count($packs) ?></b><span>Packs</span></div></article>
    <article class="kpi"><div class="i" style="background:#FFF7E6;color:#B45309"><?= icon('gift', 26) ?></div><div><b><?= $totalRewards ?></b><span>Rewards</span></div></article>
    <article class="kpi"><div class="i" style="background:#E6F2EF;color:#0F766E"><?= icon('star', 26) ?></div><div><b><?= empty($packs) ? 0 : max(array_map(fn($p) => $p->getGoal(), $packs)) ?></b><span>Points to finish every pack</span></div></article>
</section>

<section class="panel">
    <div class="hd">
        <div><h3>All packs</h3><p class="sub" style="margin:0">Ordered by level (P1 is the first pack a citizen sees).</p></div>
        <form class="filters" method="GET" action="index.php" role="search">
            <input type="hidden" name="action" value="admin_packs">
            <label class="sr-only" for="pack-search">Search packs</label>
            <input id="pack-search" name="q" type="search" maxlength="100" placeholder="Search a pack" value="<?= e($q) ?>">
            <button class="btn btn-light" type="submit"><?= icon('search', 16) ?> Search</button>
            <?php if ($q !== ''): ?><a class="btn btn-light" href="index.php?action=admin_packs">Clear</a><?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Level</th><th>Pack</th><th>Rewards</th><th>Goal</th><th>Color</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($packs as $p): ?>
                <tr>
                    <td><span class="level-chip" style="background:<?= e($p->getColor()) ?>">P<?= $p->getLevel() ?></span></td>
                    <td><b><?= e($p->getName()) ?></b><br><small class="muted"><?= e(mb_strimwidth($p->getDescription(), 0, 70, '...')) ?></small></td>
                    <td><a href="index.php?action=admin_rewards&amp;pack=<?= $p->getId() ?>"><?= $p->getRewardCount() ?> rewards</a></td>
                    <td class="nowrap"><?= $p->getGoal() ?> pts</td>
                    <td><span class="swatch" style="background:<?= e($p->getColor()) ?>"></span> <small class="muted"><?= e($p->getColor()) ?></small></td>
                    <td>
                        <div class="acts">
                            <a href="index.php?action=admin_reward_create&amp;pack=<?= $p->getId() ?>" class="icon-btn" title="Add a reward to this pack"><?= icon('plus', 16) ?></a>
                            <a href="index.php?action=admin_pack_edit&amp;id=<?= $p->getId() ?>" class="icon-btn e" title="Edit"><?= icon('edit', 16) ?></a>
                            <form method="POST" action="index.php?action=admin_pack_delete" class="inline"
                                  data-confirm="Delete the pack <?= e($p->getName()) ?> and its <?= $p->getRewardCount() ?> rewards?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                <button type="submit" class="icon-btn d" title="Delete"><?= icon('trash', 16) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($packs)): ?>
                <tr><td colspan="6" class="empty"><?= $q !== '' ? 'No pack matches your search.' : 'No packs yet. Create the first one.' ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
$content = ob_get_clean();
$title = 'Reward packs';
$activePage = 'packs';
require __DIR__ . '/layout_admin.php';
