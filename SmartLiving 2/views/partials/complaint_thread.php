<?php
// The conversation of a complaint (its responses), used in the front and back office.
// Expects: $responses (ResponseModel[]), $complaint (ComplaintModel), $threadAdmin (bool), $csrfToken (string)
$threadAdmin = $threadAdmin ?? false;
?>
<ol class="thread">
    <?php foreach ($responses as $r):
        $type = $r->getAuthorType();
        if ($type === 'system') {
            $who = 'Smart Living';
            $role = 'Automatic message';
        } elseif ($type === 'admin') {
            $who = $r->getAuthorName() !== '' ? $r->getAuthorName() : 'Municipality';
            $role = 'Municipality';
        } else {
            $who = $r->getAuthorName() !== '' ? $r->getAuthorName() : 'Citizen';
            $role = 'Citizen';
        }
        ?>
        <li class="msg msg-<?= e($type) ?><?= $r->isFinal() ? ' msg-final' : '' ?>">
            <div class="msg-av"><?= $type === 'system' ? icon('bell', 16) : ($type === 'admin' ? icon('shield', 16) : icon('user', 16)) ?></div>
            <div class="msg-box">
                <div class="msg-head">
                    <b><?= e($who) ?></b>
                    <span class="msg-role"><?= e($role) ?></span>
                    <?php if ($r->isFinal()): ?><span class="msg-flag"><?= icon('check', 12) ?> Final answer</span><?php endif; ?>
                    <time datetime="<?= e(date('c', strtotime($r->getCreatedAt()))) ?>"><?= e(date('d M Y · H:i', strtotime($r->getCreatedAt()))) ?></time>
                    <?php if ($r->isEdited()): ?><span class="msg-edited" title="<?= e(date('d M Y · H:i', strtotime((string) $r->getUpdatedAt()))) ?>">edited</span><?php endif; ?>
                </div>
                <p><?= nl2br(e($r->getContent())) ?></p>
                <?php $canEdit = $threadAdmin && $type === 'admin' && !$complaint->isClosed();
                $canDelete = $threadAdmin && $type !== 'system' && !$complaint->isClosed() && count($responses) > 1; ?>
                <?php if ($canEdit || $canDelete): ?>
                    <div class="msg-actions">
                        <?php if ($canEdit): ?>
                            <details class="msg-edit">
                                <summary class="link-edit"><?= icon('edit', 13) ?> Edit</summary>
                                <form method="POST" action="index.php?action=admin_response_update" data-validate novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $r->getId() ?>">
                                    <div class="field">
                                        <label class="sr-only" for="msg-edit-<?= $r->getId() ?>">Message</label>
                                        <textarea id="msg-edit-<?= $r->getId() ?>" name="content" rows="4" maxlength="2000" data-rules="required|min:5|max:2000"><?= e($r->getContent()) ?></textarea>
                                        <small class="err"></small>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm"><?= icon('check', 14) ?> Save</button>
                                </form>
                            </details>
                        <?php endif; ?>
                        <?php if ($canDelete): ?>
                            <form method="POST" action="index.php?action=admin_response_delete" class="msg-del" data-confirm="Delete this response?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= $r->getId() ?>">
                                <button type="submit" class="link-del"><?= icon('trash', 13) ?> Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ol>
