<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Retention (days)
    |--------------------------------------------------------------------------
    |
    | Daily dumps older than this are deleted after a successful backup.
    | Set BACKUP_KEEP_DAYS=0 to keep every dump forever.
    |
    */

    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

];
