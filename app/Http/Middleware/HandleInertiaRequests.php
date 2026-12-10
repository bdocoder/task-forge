<?php

namespace App\Http\Middleware;

use App\Models\Project;
use App\Models\User;
use App\Rules\ProjectValidationRules;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        $unreadNotificationsCount = $user?->unreadNotifications()->count() ?? 0;

        /** @var Collection<Project> $projects */
        $projects = $user?->projects;

        /** @var string|null $success */
        $success = $request->session()->get('success');

        /** @var string|null $error */
        $error = $request->session()->get('error');

        /** @var float $timestamp */
        $timestamp = microtime(true);

        return [
            ...parent::share($request),
            'user' => $user,
            'isTemporaryAccount' => $user?->isTemporaryAccount() ?? false,
            'projectValidation' => ProjectValidationRules::fieldLimits(),
            'hasNotifications' => $unreadNotificationsCount > 0,
            'unreadNotificationsCount' => $unreadNotificationsCount,
            'projects' => $projects,
            'flash' => [
                'success' => $success,
                'error' => $error,
                'timestamp' => $timestamp,
            ],
        ];
    }
}
