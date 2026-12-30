<?php

namespace App\Http\Controllers;

use App\Models\CompanyFormat;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CompanyFormatPreviewController extends Controller
{
    public function __invoke(CompanyFormat $format): Response
    {
        $user = request()->user();
        abort_unless($user->canAccessPanel(Filament::getPanel('marketing'))
            && $user->workspaceCompanies('marketing')->whereKey($format->company_id)->exists(), 404);

        return Storage::disk('local')->response($format->path.'.html', null, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'self'; sandbox",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
