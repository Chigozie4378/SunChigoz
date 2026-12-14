<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\ModuleDefinition;
use App\Shared\ModuleRegistry;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Catalogue\CatalogueServiceProvider;
use Modules\Catalogue\PublicApi\MediaAssociations;
use Modules\Catalogue\PublicApi\PurchaseProducts;
use Modules\Identity\Domain\PermissionCatalog;
use Modules\Identity\IdentityServiceProvider;
use Modules\Identity\PublicApi\CatalogueAccess;
use Modules\Identity\PublicApi\PurchaseAccess;
use Modules\Identity\PublicApi\WorkspaceAccess;
use Modules\Media\MediaServiceProvider;
use Modules\Organization\OrganizationServiceProvider;
use Modules\Organization\PublicApi\Branches;
use Modules\Platform\PlatformServiceProvider;
use Modules\Platform\PublicApi\CorrelationIdGenerator;
use Modules\Purchases\PublicApi\PricingRead;
use Modules\Purchases\PurchasesServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('identity.layout', function (\Illuminate\View\View $view): void {
            $shell = request()->attributes->get('scz.shell');
            $count = 0;
            if (is_array($shell) && in_array('pricing', array_column($shell['links'], 'id'), true)) {
                $count = $this->app->make(PricingRead::class)->pendingReviews((int) $shell['branch_id']);
            }
            $view->with('pricingNoticeCount', $count);
        });
    }

    public function register(): void
    {
        $registry = new ModuleRegistry([
            new ModuleDefinition(
                name: 'Platform',
                owner: 'Platform infrastructure',
                provider: PlatformServiceProvider::class,
                dependencies: [],
                contracts: [CorrelationIdGenerator::class],
                migrations: ['database/migrations/2026_12_03_000001_create_platform_queue_tables.php'],
                permissions: [],
                events: [],
                testOwner: 'Platform',
            ),
            new ModuleDefinition(
                name: 'Organization',
                owner: 'Organization and branch scope',
                provider: OrganizationServiceProvider::class,
                dependencies: [],
                contracts: [Branches::class],
                migrations: [
                    'database/migrations/2026_12_03_000002_create_organization_tables.php',
                    'database/migrations/2026_12_09_000011_create_organization_terminals.php',
                ],
                permissions: [],
                events: [],
                testOwner: 'Organization',
            ),
            new ModuleDefinition(
                name: 'Identity',
                owner: 'Employee identity, device registry and permissions',
                provider: IdentityServiceProvider::class,
                dependencies: ['Organization'],
                contracts: [WorkspaceAccess::class, CatalogueAccess::class, PurchaseAccess::class],
                migrations: [
                    'database/migrations/2026_12_03_000003_create_identity_tables.php',
                    'database/migrations/2026_12_03_000004_create_device_session_tables.php',
                    'database/migrations/2026_12_05_000005_create_staff_mfa_and_rate_limits.php',
                    'database/migrations/2026_12_07_000006_add_staff_usernames.php',
                    'database/migrations/2026_12_07_000007_create_staff_activation_invites.php',
                    'database/migrations/2026_12_07_000008_add_security_event_actor.php',
                    'database/migrations/2026_12_07_000009_grant_director_staff_administration.php',
                    'database/migrations/2026_12_07_000010_grant_director_workspace_administration.php',
                    'database/migrations/2026_12_09_000012_create_device_terminal_assignments.php',
                    'database/migrations/2026_12_09_000013_create_director_recovery_tokens.php',
                    'database/migrations/2026_12_09_000014_add_staff_invite_purpose.php',
                    'database/migrations/2026_12_09_000015_grant_director_branch_and_recovery_administration.php',
                    'database/migrations/2026_12_11_000021_grant_catalogue_permissions.php',
                    'database/migrations/2026_12_12_000026_grant_purchase_permissions.php',
                    'database/migrations/2026_12_14_000038_grant_pricing_permission.php',
                ],
                permissions: [PermissionCatalog::WORKSPACE, ...PermissionCatalog::PROTECTED],
                events: [],
                testOwner: 'Identity',
            ),
            new ModuleDefinition(
                name: 'Catalogue',
                owner: 'Central product master data',
                provider: CatalogueServiceProvider::class,
                dependencies: ['Identity'],
                contracts: [MediaAssociations::class, PurchaseProducts::class],
                migrations: [
                    'database/migrations/2026_12_11_000016_create_catalogue_categories.php',
                    'database/migrations/2026_12_11_000017_create_catalogue_brands.php',
                    'database/migrations/2026_12_11_000018_create_catalogue_units.php',
                    'database/migrations/2026_12_11_000019_create_catalogue_products.php',
                    'database/migrations/2026_12_11_000020_create_catalogue_events.php',
                    'database/migrations/2026_12_11_000022_create_catalogue_families.php',
                    'database/migrations/2026_12_11_000023_add_catalogue_draft_content.php',
                    'database/migrations/2026_12_11_000025_create_catalogue_media_links.php',
                ],
                permissions: [],
                events: [],
                testOwner: 'Catalogue',
            ),
            new ModuleDefinition(
                name: 'Media',
                owner: 'Private reusable media assets and gallery',
                provider: MediaServiceProvider::class,
                dependencies: ['Identity', 'Catalogue'],
                contracts: [],
                migrations: ['database/migrations/2026_12_11_000024_create_media_assets.php'],
                permissions: [],
                events: [],
                testOwner: 'Media',
            ),
            new ModuleDefinition(
                name: 'Purchases',
                owner: 'Supplier records, consignment groups and purchase drafts',
                provider: PurchasesServiceProvider::class,
                dependencies: ['Identity', 'Catalogue', 'Organization'],
                contracts: [PricingRead::class],
                migrations: [
                    'database/migrations/2026_12_12_000027_create_purchase_suppliers.php',
                    'database/migrations/2026_12_12_000028_create_purchase_drafts.php',
                    'database/migrations/2026_12_12_000029_create_purchase_draft_lines.php',
                    'database/migrations/2026_12_12_000030_create_purchase_events.php',
                    'database/migrations/2026_12_13_000031_create_purchase_groups.php',
                    'database/migrations/2026_12_13_000032_extend_purchase_drafts.php',
                    'database/migrations/2026_12_13_000033_create_purchase_receipt_reviews.php',
                    'database/migrations/2026_12_13_000034_create_purchase_group_expenses.php',
                    'database/migrations/2026_12_14_000035_extend_purchase_group_lifecycle.php',
                    'database/migrations/2026_12_14_000036_create_purchase_receiving.php',
                    'database/migrations/2026_12_14_000037_create_purchase_cost_versions.php',
                    'database/migrations/2026_12_14_000039_create_price_publications.php',
                ],
                permissions: [],
                events: [],
                testOwner: 'Purchases',
            ),
        ]);

        $this->app->instance(ModuleRegistry::class, $registry);
        foreach ($registry->ordered() as $module) {
            if (! is_subclass_of($module->provider, ServiceProvider::class)) {
                throw new \LogicException('Invalid module provider: '.$module->name);
            }
            $this->app->register($module->provider);
        }
    }
}
