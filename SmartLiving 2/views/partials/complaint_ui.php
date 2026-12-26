<?php
// Small display helpers shared by the views of the Complaints module.

if (!function_exists('complaint_status_badge')) {
    /** HTML badge for a complaint status */
    function complaint_status_badge(string $status): string
    {
        $map = [
            'open'        => ['Open', 'cs-open'],
            'in_progress' => ['In progress', 'cs-progress'],
            'resolved'    => ['Resolved', 'cs-resolved'],
            'closed'      => ['Closed', 'cs-closed'],
        ];
        [$label, $cls] = $map[$status] ?? [$status, 'cs-closed'];
        return '<span class="cs-badge ' . $cls . '">' . e($label) . '</span>';
    }

    /** HTML badge for a priority */
    function complaint_priority_badge(string $priority): string
    {
        $map = ['high' => ['High', 'cp-high'], 'medium' => ['Medium', 'cp-medium'], 'low' => ['Low', 'cp-low']];
        [$label, $cls] = $map[$priority] ?? [$priority, 'cp-low'];
        return '<span class="cp-badge ' . $cls . '">' . e($label) . '</span>';
    }

    /** "★★★★☆" */
    function complaint_stars(int $rating): string
    {
        return '<span class="stars" aria-label="' . $rating . ' out of 5">' . str_repeat('★', $rating) . '<i>' . str_repeat('★', 5 - $rating) . '</i></span>';
    }
}
