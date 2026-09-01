<?php

declare(strict_types=1);

namespace Synerdy\LaravelInspector\Analysis;

/**
 * Works out which starter kit an application was created with.
 *
 * Detection reads composer.json and package.json -- those two manifests only,
 * and only to name the kit. They are never reported as application files.
 * A kit is also recognised by marker paths, so an app whose manifests were
 * edited is still identified.
 *
 * Attribution of files to a kit is deliberately conservative: patterns cover
 * subtrees a kit clearly owns (its auth pages, its layouts, its tests) and
 * leave ambiguous places alone. Showing a kit file as yours is a small
 * annoyance; hiding a file you wrote is a wrong answer.
 */
final class StarterKitDetector
{
    /**
     * @param  array<string, array{label: string, packages?: string[], markers?: string[], supersedes?: string[], patterns: string[]}>  $definitions
     */
    public function __construct(
        private readonly array $definitions,
    ) {}

    public static function default(): self
    {
        return new self(self::defaultDefinitions());
    }

    /**
     * @return StarterKit[]
     */
    public function detect(string $root): array
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');
        $packages = $this->installedPackages($root);

        $detected = [];
        $superseded = [];

        foreach ($this->definitions as $key => $definition) {
            $package = $this->matchingPackage($definition['packages'] ?? [], $packages);
            $hasMarker = $this->hasMarker($definition['markers'] ?? [], $root);

            if ($package === null && ! $hasMarker) {
                continue;
            }

            $detected[$key] = new StarterKit(
                key: $key,
                label: $definition['label'],
                package: $package,
                version: $package !== null ? $packages[$package] : null,
                patterns: $definition['patterns'],
            );

            $superseded = [...$superseded, ...($definition['supersedes'] ?? [])];
        }

        foreach ($superseded as $key) {
            unset($detected[$key]);
        }

        return array_values($detected);
    }

    /**
     * @param  string[]  $candidates
     * @param  array<string, string>  $packages
     */
    private function matchingPackage(array $candidates, array $packages): ?string
    {
        foreach ($candidates as $candidate) {
            if (isset($packages[$candidate])) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  string[]  $markers
     */
    private function hasMarker(array $markers, string $root): bool
    {
        foreach ($markers as $marker) {
            if (is_file($root . '/' . $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Package name => declared version constraint, from both manifests.
     *
     * @return array<string, string>
     */
    private function installedPackages(string $root): array
    {
        $packages = [];

        foreach ([
            'composer.json' => ['require', 'require-dev'],
            'package.json' => ['dependencies', 'devDependencies'],
        ] as $file => $sections) {
            $manifest = $this->readJson($root . '/' . $file);

            foreach ($sections as $section) {
                foreach ($manifest[$section] ?? [] as $name => $constraint) {
                    if (is_string($name) && is_string($constraint)) {
                        $packages[$name] = $constraint;
                    }
                }
            }
        }

        return $packages;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJson(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, array{label: string, packages?: string[], markers?: string[], supersedes?: string[], patterns: string[]}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            'jetstream' => [
                'label' => 'Jetstream',
                'packages' => ['laravel/jetstream'],
                'markers' => ['config/jetstream.php', 'app/Actions/Jetstream/CreateTeam.php'],
                'supersedes' => ['fortify', 'breeze', 'livewire-starter-kit'],
                'patterns' => [
                    'app/Actions/Fortify/**',
                    'app/Actions/Jetstream/**',
                    'app/Models/Membership.php',
                    'app/Models/Team.php',
                    'app/Models/TeamInvitation.php',
                    'app/Policies/TeamPolicy.php',
                    'app/Providers/FortifyServiceProvider.php',
                    'app/Providers/JetstreamServiceProvider.php',
                    'config/fortify.php',
                    'config/jetstream.php',
                    'database/migrations/*_add_two_factor_columns_to_users_table.php',
                    'database/migrations/*_create_teams_table.php',
                    'database/migrations/*_create_team_user_table.php',
                    'database/migrations/*_create_team_invitations_table.php',
                    'resources/markdown/**',
                    'resources/views/api/**',
                    'resources/views/auth/**',
                    'resources/views/profile/**',
                    'resources/views/teams/**',
                    ...self::layoutFiles('resources/views/layouts'),
                    'resources/views/navigation-menu.blade.php',
                    'resources/views/dashboard.blade.php',
                    'resources/views/policy.blade.php',
                    'resources/views/terms.blade.php',
                    'resources/js/Layouts/**',
                    'resources/js/Pages/API/**',
                    'resources/js/Pages/Auth/**',
                    'resources/js/Pages/Profile/**',
                    'resources/js/Pages/Teams/**',
                    'tests/Feature/Auth/**',
                    'tests/Feature/ApiTokenPermissionsTest.php',
                    'tests/Feature/BrowserSessionsTest.php',
                    'tests/Feature/CreateApiTokenTest.php',
                    'tests/Feature/CreateTeamTest.php',
                    'tests/Feature/DeleteAccountTest.php',
                    'tests/Feature/DeleteApiTokenTest.php',
                    'tests/Feature/DeleteTeamTest.php',
                    'tests/Feature/InviteTeamMemberTest.php',
                    'tests/Feature/LeaveTeamTest.php',
                    'tests/Feature/ProfileInformationTest.php',
                    'tests/Feature/RemoveTeamMemberTest.php',
                    'tests/Feature/TwoFactorAuthenticationSettingsTest.php',
                    'tests/Feature/UpdatePasswordTest.php',
                    'tests/Feature/UpdateTeamMemberRoleTest.php',
                    'tests/Feature/UpdateTeamNameTest.php',
                ],
            ],

            'breeze' => [
                'label' => 'Breeze',
                'packages' => ['laravel/breeze'],
                'markers' => ['app/Http/Controllers/Auth/AuthenticatedSessionController.php'],
                'supersedes' => ['fortify'],
                'patterns' => [
                    'app/Http/Controllers/Auth/**',
                    'app/Http/Controllers/ProfileController.php',
                    'app/Http/Requests/Auth/**',
                    'app/Http/Requests/ProfileUpdateRequest.php',
                    'app/Http/Middleware/HandleInertiaRequests.php',
                    'app/View/Components/AppLayout.php',
                    'app/View/Components/GuestLayout.php',
                    'resources/views/auth/**',
                    ...self::layoutFiles('resources/views/layouts'),
                    'resources/views/profile/**',
                    'resources/views/dashboard.blade.php',
                    'resources/js/Layouts/**',
                    'resources/js/Pages/Auth/**',
                    'resources/js/Pages/Profile/**',
                    'resources/js/Pages/Dashboard.jsx',
                    'resources/js/Pages/Dashboard.vue',
                    'resources/js/Pages/Welcome.jsx',
                    'resources/js/Pages/Welcome.vue',
                    'routes/auth.php',
                    'tests/Feature/Auth/**',
                    'tests/Feature/ProfileTest.php',
                    'tests/Feature/ExampleTest.php',
                ],
            ],

            'react-starter-kit' => [
                'label' => 'React starter kit',
                'packages' => ['@inertiajs/react'],
                'markers' => ['resources/js/pages/dashboard.tsx', 'resources/js/layouts/app-layout.tsx'],
                'supersedes' => ['fortify'],
                'patterns' => self::inertiaStarterKitPatterns([
                    'resources/js/pages/auth/**',
                    'resources/js/pages/settings/**',
                    'resources/js/pages/dashboard.tsx',
                    'resources/js/pages/welcome.tsx',
                ]),
            ],

            'vue-starter-kit' => [
                'label' => 'Vue starter kit',
                'packages' => ['@inertiajs/vue3'],
                'markers' => ['resources/js/pages/Dashboard.vue', 'resources/js/layouts/AppLayout.vue'],
                'supersedes' => ['fortify'],
                'patterns' => self::inertiaStarterKitPatterns([
                    'resources/js/pages/auth/**',
                    'resources/js/pages/settings/**',
                    'resources/js/pages/Dashboard.vue',
                    'resources/js/pages/Welcome.vue',
                ]),
            ],

            'livewire-starter-kit' => [
                'label' => 'Livewire starter kit',
                'packages' => ['livewire/flux', 'livewire/volt'],
                'markers' => [
                    'app/Livewire/Actions/Logout.php',
                    'resources/views/livewire/auth/login.blade.php',
                    'resources/views/pages/auth/login.blade.php',
                ],
                'supersedes' => ['fortify'],
                'patterns' => [
                    'app/Actions/Fortify/**',
                    'app/Concerns/PasswordValidationRules.php',
                    'app/Concerns/ProfileValidationRules.php',
                    'app/Livewire/Actions/Logout.php',
                    'app/Livewire/Auth/**',
                    'app/Livewire/Settings/**',
                    'app/Http/Controllers/Settings/**',
                    'app/Providers/FortifyServiceProvider.php',
                    'app/Providers/VoltServiceProvider.php',
                    'config/fortify.php',
                    'database/migrations/*_add_two_factor_columns_to_users_table.php',
                    'resources/views/components/action-message.blade.php',
                    'resources/views/components/app-logo.blade.php',
                    'resources/views/components/app-logo-icon.blade.php',
                    'resources/views/components/auth-header.blade.php',
                    'resources/views/components/auth-session-status.blade.php',
                    'resources/views/components/desktop-user-menu.blade.php',
                    'resources/views/components/placeholder-pattern.blade.php',
                    'resources/views/components/settings/**',
                    'resources/views/components/ui/**',
                    'resources/views/flux/**',
                    // layouts/, partials/ and livewire/ are ordinary Laravel
                    // conventions that every developer uses, so only the kit's
                    // own files are claimed -- never the whole directory.
                    ...self::layoutFiles('resources/views/layouts'),
                    // Where the Laravel 12 kits keep their layouts instead.
                    ...self::layoutFiles('resources/views/components/layouts'),
                    'resources/views/partials/head.blade.php',
                    'resources/views/partials/settings-heading.blade.php',
                    'resources/views/livewire/auth/**',
                    'resources/views/livewire/settings/**',
                    'resources/views/pages/auth/**',
                    'resources/views/pages/settings/**',
                    'resources/views/auth/**',
                    'resources/views/settings/**',
                    'resources/views/dashboard.blade.php',
                    'routes/auth.php',
                    'routes/settings.php',
                    'tests/Feature/Auth/**',
                    'tests/Feature/Settings/**',
                    'tests/Feature/DashboardTest.php',
                ],
            ],

            // Fortify on its own, when none of the kits above claimed it.
            'fortify' => [
                'label' => 'Fortify scaffolding',
                'packages' => ['laravel/fortify'],
                'markers' => ['config/fortify.php', 'app/Actions/Fortify/CreateNewUser.php'],
                'patterns' => [
                    'app/Actions/Fortify/**',
                    'app/Providers/FortifyServiceProvider.php',
                    'config/fortify.php',
                    'database/migrations/*_add_two_factor_columns_to_users_table.php',
                ],
            ],
        ];
    }

    /**
     * The app and auth layouts a kit ships under a layout directory, without
     * claiming the directory itself -- a developer's own layouts live there too.
     *
     * @return string[]
     */
    private static function layoutFiles(string $directory): array
    {
        return [
            $directory . '/app.blade.php',
            $directory . '/app/**',
            $directory . '/auth.blade.php',
            $directory . '/auth/**',
            $directory . '/guest.blade.php',
            $directory . '/navigation.blade.php',
        ];
    }

    /**
     * Shared skeleton of the Inertia based starter kits. The page globs differ
     * per kit and are passed in; a developer's own pages sit next to them in
     * resources/js/pages and stay visible.
     *
     * @param  string[]  $pages
     * @return string[]
     */
    private static function inertiaStarterKitPatterns(array $pages): array
    {
        return [
            ...$pages,
            'app/Http/Controllers/Auth/**',
            'app/Http/Controllers/Settings/**',
            'app/Http/Middleware/HandleAppearance.php',
            'app/Http/Middleware/HandleInertiaRequests.php',
            'app/Http/Requests/Auth/**',
            'app/Http/Requests/Settings/**',
            'resources/js/components/ui/**',
            'resources/js/hooks/**',
            'resources/js/layouts/**',
            'resources/js/lib/**',
            'resources/js/types/**',
            'resources/js/ssr.tsx',
            'resources/js/ssr.ts',
            'resources/views/app.blade.php',
            'routes/auth.php',
            'routes/settings.php',
            'tests/Feature/Auth/**',
            'tests/Feature/Settings/**',
            'tests/Feature/DashboardTest.php',
        ];
    }
}
