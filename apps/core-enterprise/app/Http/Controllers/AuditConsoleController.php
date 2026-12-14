<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Entity;
use App\Services\AuditReconciliationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditConsoleController extends Controller
{
    public function index(Request $request, AuditReconciliationService $auditService): Response
    {
        $user = $request->user();
        $isAuditorOrAdmin = $user->isGroupAdmin()
            || $user->entityRoles()->where('role', 'auditor')->exists();

        abort_unless($isAuditorOrAdmin, 403, 'Restricted to Internal Auditors and Group Leadership.');

        $accessibleIds = $user->accessibleEntityIds();
        $selectedEntityId = $request->query('entity_id');

        $logsQuery = AuditLog::with(['user:id,name', 'entity:id,code,name'])
            ->where(function ($q) use ($accessibleIds) {
                $q->whereIn('entity_id', $accessibleIds)->orWhereNull('entity_id');
            })
            ->latest('id');

        if (! empty($selectedEntityId)) {
            $logsQuery->where('entity_id', (int) $selectedEntityId);
        }

        $reconciliation = collect($auditService->getCrossDatabaseReconciliation())
            ->whereIn('entity_id', $accessibleIds)
            ->values()
            ->all();

        return Inertia::render('Audit/Index', [
            'reconciliation' => $reconciliation,
            'financials' => $auditService->getTrialBalanceAndPnl(),
            'entities' => Entity::whereIn('id', $accessibleIds)->orderBy('id')->get(['id', 'code', 'name']),
            'selectedEntityId' => $selectedEntityId ? (int) $selectedEntityId : '',
            'auditLogs' => $logsQuery->take(40)->get(),
        ]);
    }
}
