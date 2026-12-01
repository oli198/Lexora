<?php

if (! function_exists('notifications_non_lues')) {
    function notifications_non_lues(int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }

        return model(\App\Models\NotificationModel::class)->countUnread($userId);
    }
}
