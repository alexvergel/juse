<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceRecord extends Model
{
    protected $fillable = ['company_id', 'kind', 'title', 'status', 'owner_id', 'related_id', 'quotation_id',
        'company_client_id', 'code', 'segment', 'contact', 'priority', 'amount', 'starts_on', 'due_on', 'details'];

    public const MARKETING = ['lead' => 'Oportunidades', 'campaign' => 'Campañas'];

    public const SYSTEMS = ['ticket' => 'Tickets', 'asset' => 'Equipos', 'license' => 'Licencias', 'service' => 'Servicios', 'backup' => 'Respaldos'];

    public const CREATE = [
        'lead' => 'Nueva oportunidad', 'campaign' => 'Nueva campaña', 'ticket' => 'Nuevo ticket',
        'asset' => 'Registrar equipo', 'license' => 'Registrar licencia', 'service' => 'Registrar servicio', 'backup' => 'Registrar respaldo',
    ];

    public const STATES = [
        'lead' => ['new' => 'Prospecto', 'contacted' => 'Contactado', 'proposal' => 'Propuesta', 'negotiating' => 'Negociación', 'won' => 'Ganada', 'lost' => 'Perdida'],
        'campaign' => ['planned' => 'Programada', 'running' => 'Activa', 'paused' => 'Pausada', 'finished' => 'Finalizada'],
        'ticket' => ['open' => 'Abierto', 'working' => 'En atención', 'waiting' => 'En espera', 'resolved' => 'Resuelto', 'closed' => 'Cerrado'],
        'asset' => ['available' => 'Disponible', 'assigned' => 'Asignado', 'maintenance' => 'En mantenimiento', 'retired' => 'De baja'],
        'license' => ['active' => 'Activa', 'expired' => 'Vencida', 'cancelled' => 'Cancelada'],
        'service' => ['online' => 'Operativo', 'degraded' => 'Degradado', 'down' => 'Interrumpido', 'maintenance' => 'En mantenimiento'],
        'backup' => ['pending' => 'Pendiente', 'verified' => 'Verificado', 'failed' => 'Fallido'],
    ];

    public const COMPLETE = ['won', 'lost', 'finished', 'resolved', 'closed', 'retired', 'cancelled'];

    public const PRIORITIES = ['low' => 'Baja', 'normal' => 'Normal', 'high' => 'Alta', 'urgent' => 'Urgente'];

    public const DATES = ['lead' => 'Próximo contacto', 'campaign' => 'Fin de campaña', 'asset' => 'Próximo mantenimiento',
        'ticket' => 'Fecha límite', 'license' => 'Vencimiento', 'service' => 'Próxima revisión', 'backup' => 'Próxima verificación'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'starts_on' => 'date', 'amount' => 'decimal:2'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function related(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(WorkspaceEntry::class)->latest('id');
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->whereNotIn('status', self::COMPLETE)->whereDate('due_on', '<=', today()->toDateString());
    }

    public function logEvent(string $event, ?User $user = null, ?string $body = null): void
    {
        $this->entries()->create(['user_id' => $user?->id, 'event' => $event, 'body' => $body]);
    }
}
