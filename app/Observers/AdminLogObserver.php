<?php

namespace Pterodactyl\Observers;

use Pterodactyl\Models\AdminLog;

class AdminLogObserver
{
    /**
     * Handle the AdminLog "created" event.
     * Automatically remove oldest logs if count exceeds 100.
     */
    public function created(AdminLog $adminLog): void
    {
        $count = AdminLog::count();
        
        if ($count > 100) {
            $toDelete = $count - 100;
            AdminLog::orderBy('created_at', 'asc')
                ->limit($toDelete)
                ->delete();
        }
    }
}