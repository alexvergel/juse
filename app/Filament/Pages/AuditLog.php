<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class AuditLog extends Page
{
    protected static ?string $slug = 'auditoria';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Auditoría';

    protected static string|\UnitEnum|null $navigationGroup = 'Accesos';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Auditoría del sistema';

    protected string $view = 'filament.pages.audit-log';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public function mount(): void
    {
        $this->redirect(GlobalQuotationSettings::getUrl().'#auditoria');
    }
}
