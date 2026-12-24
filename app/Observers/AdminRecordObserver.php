<?php

namespace App\Observers;

use App\Services\AdminNotificationService;
use Illuminate\Database\Eloquent\Model;

class AdminRecordObserver
{
    public function __construct(private AdminNotificationService $notifications) {}

    public function created(Model $model): void
    {
        $this->notifications->notifyRecordChange($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->notifications->notifyRecordChange($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->notifications->notifyRecordChange($model, 'deleted');
    }

    public function restored(Model $model): void
    {
        $this->notifications->notifyRecordChange($model, 'restored');
    }

    public function forceDeleted(Model $model): void
    {
        $this->notifications->notifyRecordChange($model, 'forceDeleted');
    }
}
