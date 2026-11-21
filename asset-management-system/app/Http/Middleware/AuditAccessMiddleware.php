<?php

namespace App\Http\Middleware;

use App\Support\AuditLogger;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditAccessMiddleware
{
    public function __construct(private AuditLogger $logger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $route = $request->route();
        $routeName = $route?->getName();
        if (! $routeName || str_contains($routeName, 'audit-logs')) {
            return $response;
        }

        $module = $this->logger->moduleForRoute($routeName);
        $safeMethod = in_array($request->method(), ['GET', 'HEAD'], true);
        $failed = $response->getStatusCode() >= 400
            || $request->session()->has('error')
            || $request->session()->has('errors');
        if (! $module || (! $safeMethod && ! $failed)) {
            return $response;
        }

        $subject = collect($route->parameters())
            ->first(fn (mixed $parameter): bool => $parameter instanceof Model);
        $action = $failed ? 'failed_access' : ($this->isExportRoute($routeName) ? 'exported' : 'viewed');
        $actorName = $request->user()?->name ?? 'An unauthenticated visitor';
        $description = $failed
            ? "{$actorName} attempted to access {$this->moduleLabel($module)}; the request failed with status {$response->getStatusCode()}."
            : $this->successfulDescription($actorName, $module, $routeName, $subject);

        $this->logger->record(
            actor: $request->user(),
            module: $module,
            action: $action,
            description: $description,
            result: $failed ? 'failed' : 'success',
            subject: $subject,
            details: ['http_method' => $request->method(), 'http_status' => $response->getStatusCode()],
            request: $request,
        );

        return $response;
    }

    private function isExportRoute(string $routeName): bool
    {
        return str_contains($routeName, 'export') || str_contains($routeName, 'download') || str_contains($routeName, 'pdf');
    }

    private function successfulDescription(string $actorName, string $module, string $routeName, ?Model $subject): string
    {
        if ($this->isExportRoute($routeName)) {
            return "{$actorName} exported {$this->moduleLabel($module)}.";
        }
        if ($subject) {
            return "{$actorName} viewed {$this->logger->subjectLabel($subject)}.";
        }

        $page = match ($routeName) {
            'admin.dashboard' => 'the Admin dashboard',
            'manager.dashboard' => 'the Manager dashboard',
            'department.dashboard' => 'the department dashboard',
            'asset-controller.dashboard' => 'the asset controller dashboard',
            'finance.dashboard' => 'the finance dashboard',
            'operations.assets', 'viewer.assets' => 'the asset inventory',
            'operations.purchases' => 'purchase records',
            'operations.maintenance' => 'maintenance records',
            'operations.assignments' => 'asset assignments',
            'operations.analytics', 'operations.reports' => 'asset reports',
            'admin.users' => 'user accounts',
            'admin.departments' => 'departments',
            'admin.categories', 'operations.categories' => 'asset categories',
            'it.reports' => 'IT reports',
            'viewer.dashboard' => 'the asset dashboard',
            default => $this->moduleLabel($module),
        };

        return "{$actorName} viewed {$page}.";
    }

    private function moduleLabel(string $module): string
    {
        return match ($module) {
            'assets' => 'asset records',
            'purchasing' => 'purchasing records',
            'maintenance' => 'maintenance records',
            'assignments' => 'assignment records',
            'requests' => 'request records',
            'disposals' => 'disposal records',
            'people' => 'people records',
            'administration' => 'administration records',
            'reports' => 'reports',
            'account' => 'account settings',
            default => 'system records',
        };
    }
}
