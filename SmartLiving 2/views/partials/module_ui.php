<?php
// Small display helpers shared by the Urban Reporting, Forum and Donations views.

if (!function_exists('mbadge')) {
    /** Colored badge. $tone: red | orange | blue | green | gray | teal | purple */
    function mbadge(string $label, string $tone = 'gray'): string
    {
        return '<span class="mb mb-' . e($tone) . '">' . e($label) . '</span>';
    }

    /** Badge for the status of an incident, a task or a campaign */
    function status_badge(string $status): string
    {
        $map = [
            'reported' => ['Reported', 'red'], 'in_progress' => ['In progress', 'blue'], 'resolved' => ['Resolved', 'green'],
            'rejected' => ['Rejected', 'gray'], 'todo' => ['To do', 'orange'], 'done' => ['Done', 'green'],
            'active' => ['Active', 'green'], 'closed' => ['Closed', 'gray'], 'ended' => ['Ended', 'gray'],
        ];
        [$label, $tone] = $map[$status] ?? [$status, 'gray'];
        return mbadge($label, $tone);
    }

    function priority_badge(string $priority): string
    {
        $map = ['high' => ['High', 'red'], 'medium' => ['Medium', 'orange'], 'low' => ['Low', 'gray']];
        [$label, $tone] = $map[$priority] ?? [$priority, 'gray'];
        return mbadge($label, $tone);
    }

    /** Progress bar 0..100 */
    function progress_bar(int $percent, string $color = ''): string
    {
        $p = max(0, min(100, $percent));
        $style = 'width:' . $p . '%' . ($color !== '' ? ';background:' . e($color) : '');
        return '<div class="mbar" role="progressbar" aria-valuenow="' . $p . '" aria-valuemin="0" aria-valuemax="100"><span style="' . $style . '"></span></div>';
    }
}
