<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Candidats
            'candidates.view', 'candidates.view_own', 'candidates.edit_own',
            'candidates.view_full', 'candidates.export',

            // CV
            'cvs.generate', 'cvs.download', 'cvs.import',

            // Offres
            'jobs.view', 'jobs.create', 'jobs.edit', 'jobs.delete', 'jobs.publish',
            'jobs.validate', 'jobs.manage_all',

            // Candidatures
            'applications.create', 'applications.view_own',
            'applications.view_all', 'applications.manage',

            // Messagerie
            'messages.send', 'messages.view',

            // Entreprises
            'companies.create', 'companies.edit', 'companies.validate', 'companies.manage',

            // Administration
            'admin.dashboard', 'admin.users', 'admin.reports',
            'admin.audit', 'admin.gdpr', 'admin.settings',

            // RGPD
            'gdpr.request_export', 'gdpr.request_deletion',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ─── Rôles ────────────────────────────────────────────────────────────
        $candidate = Role::firstOrCreate(['name' => 'candidate']);
        $candidate->syncPermissions([
            'candidates.view', 'candidates.view_own', 'candidates.edit_own',
            'cvs.generate', 'cvs.download', 'cvs.import',
            'jobs.view', 'applications.create', 'applications.view_own',
            'messages.send', 'messages.view',
            'gdpr.request_export', 'gdpr.request_deletion',
        ]);

        $recruiter = Role::firstOrCreate(['name' => 'recruiter']);
        $recruiter->syncPermissions([
            'candidates.view', 'candidates.view_full',
            'jobs.view', 'jobs.create', 'jobs.edit', 'jobs.delete', 'jobs.publish',
            'applications.view_all', 'applications.manage',
            'messages.send', 'messages.view',
            'companies.create', 'companies.edit',
            'cvs.download',
        ]);

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            'candidates.view', 'candidates.view_full', 'candidates.export',
            'jobs.view', 'jobs.validate', 'jobs.manage_all',
            'applications.view_all', 'applications.manage',
            'messages.send', 'messages.view',
            'companies.validate', 'companies.manage',
            'admin.dashboard', 'admin.users', 'admin.reports', 'admin.audit', 'admin.gdpr',
            'gdpr.request_export',
        ]);

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->syncPermissions(Permission::all());
    }
}
