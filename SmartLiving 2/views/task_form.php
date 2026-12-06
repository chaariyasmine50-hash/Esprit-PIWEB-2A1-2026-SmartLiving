<?php
require_once __DIR__ . '/partials/helpers.php';
ob_start();
$isEdit = $task instanceof Task;
$titleValue = is_string($old['title'] ?? null) ? $old['title'] : ($isEdit ? $task->getTitle() : '');
$descriptionValue = is_string($old['description'] ?? null)
    ? $old['description']
    : ($isEdit ? ($task->getDescription() ?? '') : '');
$teamValue = is_string($old['assignedTeam'] ?? null)
    ? $old['assignedTeam']
    : ($isEdit ? ($task->getAssignedTeam() ?? '') : '');
$dueDateValue = is_string($old['dueDate'] ?? null)
    ? $old['dueDate']
    : ($isEdit && $task->getDueDate()
        ? (new DateTimeImmutable($task->getDueDate()))->format('Y-m-d\TH:i')
        : '');
$statusValue = is_string($old['status'] ?? null)
    ? $old['status']
    : ($isEdit ? $task->getStatus() : 'TODO');
$formAction = $isEdit
    ? 'index.php?action=task_edit&amp;incident_id=' . $incident->getId() . '&amp;id=' . $task->getId()
    : 'index.php?action=task_create&amp;incident_id=' . $incident->getId();
?>
<div class="urban-reporting-page urban-reporting-admin ur-task-editor">
    <header class="ph ur-admin-heading">
        <div>
            <p class="crumb"><?= i18n_text('Admin / Incident Management / Incident #') ?><?= $incident->getId() ?></p>
            <h1><?= i18n_text($isEdit ? 'Edit Task' : 'Add Task') ?></h1>
            <p><?= i18n_text('Task for:') ?> <?= e($incident->getTitle()) ?></p>
        </div>
    </header>

    <div class="ur-task-layout">
        <div class="grid-form task-form-grid">
            <div class="panel ur-task-form-panel">
                <h3><?= i18n_text($isEdit ? 'Task details' : 'New task') ?></h3>
                <?php $alertErrors = $errors ?? []; require __DIR__ . '/partials/alerts.php'; ?>

                <form method="POST" action="<?= $formAction ?>" novalidate data-validate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="field">
                        <label for="task-title"><?= i18n_text('Title') ?></label>
                        <input id="task-title" name="title" value="<?= e($titleValue) ?>"
                               maxlength="150" required data-rules="required|max:150">
                        <small class="err"></small>
                    </div>

                    <div class="field">
                        <label for="task-description"><?= i18n_text('Description') ?> <span class="muted"><?= i18n_text('(optional)') ?></span></label>
                        <textarea id="task-description" name="description" rows="5"
                                  data-rules="max:65535"><?= e($descriptionValue) ?></textarea>
                        <small class="err"></small>
                    </div>

                    <div class="form-row">
                        <div class="field">
                            <label for="task-team"><?= i18n_text('Assigned Team') ?> <span class="muted"><?= i18n_text('(optional)') ?></span></label>
                            <input id="task-team" name="assignedTeam" value="<?= e($teamValue) ?>"
                                   maxlength="100" data-rules="max:100">
                            <small class="err"></small>
                        </div>
                        <div class="field">
                            <label for="task-due-date"><?= i18n_text('Due Date') ?> <span class="muted"><?= i18n_text('(optional)') ?></span></label>
                            <input id="task-due-date" name="dueDate" type="datetime-local"
                                   value="<?= e($dueDateValue) ?>" data-rules="datetime">
                            <small class="err"></small>
                        </div>
                    </div>

                    <?php if ($isEdit): ?>
                        <div class="field">
                            <label for="task-status"><?= i18n_text('Status') ?></label>
                            <select id="task-status" name="status" required data-rules="required|taskstatus">
                                <?php foreach (TaskController::STATUSES as $status): ?>
                                    <?php $statusKey = i18n_enum_key($status); ?>
                                    <option value="<?= e($status) ?>" data-i18n-key="<?= e($statusKey) ?>" <?= $statusValue === $status ? 'selected' : '' ?>>
                                        <?= e(i18n_translate($statusKey)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="err"></small>
                        </div>
                    <?php else: ?>
                        <p class="hint"><?= i18n_text('A new task starts with status TODO.') ?></p>
                    <?php endif; ?>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?= icon('check', 18) ?> <?= i18n_text($isEdit ? 'Save Task' : 'Add Task') ?>
                        </button>
                        <a href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>"
                           class="btn btn-light"><?= i18n_text('Cancel') ?></a>
                    </div>
                </form>
            </div>
        </div>
        <aside class="panel ur-task-context">
            <span class="ur-task-context-icon" aria-hidden="true"><?= icon('alert', 23) ?></span>
            <p class="ur-category-reference"><?= i18n_text('Incident #') ?><?= $incident->getId() ?></p>
            <h2><?= e($incident->getTitle()) ?></h2>
            <p><?= i18n_text('Tasks assigned to this incident.') ?></p>
            <dl>
                <div><dt><?= i18n_text('Status') ?></dt><dd><?= i18n_enum($incident->getStatus()) ?></dd></div>
                <div><dt><?= i18n_text('Priority') ?></dt><dd><?= $incident->getPriority() !== null ? i18n_enum($incident->getPriority()) : i18n_text('Not assigned') ?></dd></div>
            </dl>
            <a href="index.php?action=incident_show&amp;id=<?= $incident->getId() ?>" class="btn btn-light">
                <?= i18n_text('Back to Incident') ?>
            </a>
        </aside>
    </div>
</div>
<?php
$content = ob_get_clean();
$title = $isEdit ? 'Edit Task' : 'Add Task';
$activePage = 'incidents';
$layoutBodyClass = 'admin-incident-detail admin-urban-reporting';
require __DIR__ . '/layout_admin.php';
