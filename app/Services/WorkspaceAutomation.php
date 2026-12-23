<?php

namespace App\Services;

use App\Models\Company;
use App\Models\WorkspaceRecord as Record;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkspaceAutomation
{
    public function run(?int $companyId = null, ?array $kinds = null): void
    {
        Record::query()->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($kinds, fn ($q) => $q->whereIn('kind', $kinds))
            ->whereIn('kind', ['campaign', 'asset', 'license', 'service', 'backup'])
            ->whereIn('company_id', Company::where('is_active', true)->select('id'))
            ->where(function ($query) {
                $query->whereDate('due_on', '<=', today()->toDateString())
                    ->orWhere(fn ($query) => $query->where('status', 'planned')->whereDate('starts_on', '<=', today()->toDateString()))
                    ->orWhereIn('status', ['down', 'failed', 'degraded']);
            })->select('id')->eachById(function ($row) {
                DB::transaction(function () use ($row) {
                    $record = Record::lockForUpdate()->find($row->id);
                    if ($record) {
                        $this->process($record);
                    }
                });
            });
    }

    public function process(Record $record): void
    {
        $due = $record->due_on?->lte(today());
        $state = match (true) {
            $record->kind === 'campaign' && $record->due_on?->lt(today()) => 'finished',
            $record->status === 'planned' && $record->starts_on?->lte(today()) => 'running',
            $record->kind === 'license' && $record->status === 'active' && $record->due_on?->lt(today()) => 'expired',
            default => null,
        };
        if ($state && $state !== $record->status) {
            $record->status = $state;
            $record->revision++;
            $record->save();
            $record->logEvent('Cambio automático · '.Record::STATES[$record->kind][$state]);
        }

        $incident = in_array($record->status, ['down', 'degraded', 'failed'], true);
        $task = match (true) {
            $incident => 'Revisar incidencia',
            ! $due || in_array($record->status, Record::COMPLETE, true) => null,
            $record->kind === 'asset' => 'Mantenimiento preventivo',
            $record->kind === 'license' => 'Renovar licencia',
            $record->kind === 'backup' => 'Verificar respaldo',
            $record->kind === 'service' => 'Revisar servicio',
            default => null,
        };
        if (! $task) {
            return;
        }

        $key = $incident ? 'incident-'.$record->id : 'review-'.$record->id.'-'.$record->due_on->toDateString();
        $tickets = Record::where('company_id', $record->company_id)->where('kind', 'ticket')->where('related_id', $record->id);
        if ($incident ? $tickets->where('priority', 'urgent')->whereNotIn('status', Record::COMPLETE)->exists()
            : $tickets->where('code', $key)->exists()) {
            return;
        }

        $ticket = Record::create([
            'kind' => 'ticket', 'code' => $incident ? null : $key,
            'company_id' => $record->company_id, 'related_id' => $record->id,
            'title' => Str::limit($task.' · '.$record->title, 175),
            'status' => 'open', 'priority' => $incident ? 'urgent' : 'normal',
            'due_on' => $incident ? today() : $record->due_on,
            'owner_id' => $record->kind === 'asset' ? null : $record->owner_id,
        ]);
        $ticket->logEvent('Ticket automático · '.$task);
        $record->logEvent('Ticket #'.$ticket->id.' · '.$task);
    }
}
