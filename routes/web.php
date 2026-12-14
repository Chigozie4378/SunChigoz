<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Catalogue\Http\CatalogueController;
use Modules\Identity\Http\AccessController;
use Modules\Identity\Http\BranchController;
use Modules\Identity\Http\ManagementController;
use Modules\Identity\Http\RecoveryController;
use Modules\Identity\Http\RequireManagementPageSession;
use Modules\Identity\Http\StaffController;
use Modules\Media\Http\GalleryController;
use Modules\Purchases\Http\PurchasesController;

Route::domain(config('sunchigoz.storefront_host'))->group(function (): void {
    Route::get('/', fn () => view('storefront'))->name('storefront.home');
});

Route::domain(config('sunchigoz.inventory_host'))->group(function (): void {
    Route::get('/', fn () => view('foundation', ['entry' => 'Management portal']))->name('management.home');
    // No trusted client certificate/active employee is provisioned by this slice.
    Route::prefix('management')->group(function (): void {
        Route::get('/device-proof', [ManagementController::class, 'deviceProof']);
        Route::get('/login', [ManagementController::class, 'loginForm']);
        Route::post('/login', [ManagementController::class, 'login']);
        Route::get('/workspace', [ManagementController::class, 'workspace'])->middleware(RequireManagementPageSession::class);
        Route::get('/enroll', [ManagementController::class, 'enrollmentForm']);
        Route::post('/enroll', [ManagementController::class, 'enroll']);
        Route::post('/devices/replace', [ManagementController::class, 'replaceDevice']);
        Route::post('/devices/invite', [ManagementController::class, 'invite']);
        Route::get('/devices', [ManagementController::class, 'devices'])->middleware(RequireManagementPageSession::class);
        Route::post('/devices/{id}/{action}', [ManagementController::class, 'deviceAction'])->where('id', '[0-9]+')->where('action', 'approve|revoke');
        Route::get('/staff', [StaffController::class, 'listing'])->middleware(RequireManagementPageSession::class);
        Route::post('/staff', [StaffController::class, 'create']);
        Route::post('/staff/{id}/branch', [StaffController::class, 'branchMembership'])->where('id', '[0-9]+');
        Route::post('/staff/{id}/{action}', [StaffController::class, 'action'])->where('id', '[0-9]+')->where('action', 'suspend|restore|reinvite|recover');
        Route::get('/staff-activate', [StaffController::class, 'activationForm']);
        Route::post('/staff-activate', [StaffController::class, 'activate']);
        Route::get('/account', [StaffController::class, 'account'])->middleware(RequireManagementPageSession::class);
        Route::post('/account/prepare-mfa', [StaffController::class, 'prepareMfa']);
        Route::post('/account/{action}', [StaffController::class, 'accountChange'])->where('action', 'password|mfa');
        Route::get('/access', [AccessController::class, 'listing'])->middleware(RequireManagementPageSession::class);
        Route::post('/access/{id}/{action}', [AccessController::class, 'change'])->where('id', '[0-9]+')->where('action', 'role|workspace|pricing');
        Route::post('/account/username', [AccessController::class, 'username']);
        Route::get('/sessions', [AccessController::class, 'sessions'])->middleware(RequireManagementPageSession::class);
        Route::post('/sessions/revoke', [AccessController::class, 'revokeSession']);
        Route::get('/branches', [BranchController::class, 'listing'])->middleware(RequireManagementPageSession::class);
        Route::post('/branches/{action}', [BranchController::class, 'change'])->where('action', 'create|terminal|assign|invite');
        Route::post('/account/recovery-key', [RecoveryController::class, 'issue']);
        Route::get('/recover-director', [RecoveryController::class, 'form']);
        Route::post('/recover-director', [RecoveryController::class, 'recover']);
        Route::get('/recover-password', [RecoveryController::class, 'passwordForm']);
        Route::post('/recover-password', [RecoveryController::class, 'passwordRecover']);
        Route::get('/gallery', [GalleryController::class, 'index'])->middleware(RequireManagementPageSession::class);
        Route::get('/gallery/file/{id}/{variant}', [GalleryController::class, 'file'])->where('id', '[a-f0-9]{32}')->where('variant', 'thumb|full');
        Route::post('/gallery/upload', [GalleryController::class, 'upload']);
        Route::post('/gallery/rename/{id}', [GalleryController::class, 'rename'])->where('id', '[a-f0-9]{32}');
        Route::get('/purchases', [PurchasesController::class, 'index'])->middleware(RequireManagementPageSession::class);
        Route::get('/purchases/pricing', [PurchasesController::class, 'pricing'])->middleware(RequireManagementPageSession::class);
        Route::post('/purchases/groups/{id}/cost-version', [PurchasesController::class, 'saveCostVersion'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/pricing/reviews/{id}', [PurchasesController::class, 'acknowledgeCost'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/pricing/proposals/{id}', [PurchasesController::class, 'proposePrices'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/pricing/publications/{id}', [PurchasesController::class, 'publishPrices'])->where('id', '[a-f0-9]{32}');
        Route::get('/purchases/products', [PurchasesController::class, 'search']);
        Route::post('/purchases/products', [PurchasesController::class, 'createProduct']);
        Route::post('/purchases/suppliers', [PurchasesController::class, 'supplier']);
        Route::post('/purchases/suppliers/{id}', [PurchasesController::class, 'supplier'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/drafts', [PurchasesController::class, 'draft']);
        Route::post('/purchases/groups', [PurchasesController::class, 'group']);
        Route::post('/purchases/groups/{id}/expenses', [PurchasesController::class, 'expense'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/groups/{id}/{action}', [PurchasesController::class, 'transitionGroup'])->where('id', '[a-f0-9]{32}')->where('action', 'finalize|reopen');
        Route::post('/purchases/drafts/{id}/receive', [PurchasesController::class, 'receive'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/drafts/{id}/verify', [PurchasesController::class, 'reviewReceipt'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/drafts/{id}', [PurchasesController::class, 'draft'])->where('id', '[a-f0-9]{32}');
        Route::post('/purchases/drafts/{id}/cancel', [PurchasesController::class, 'cancel'])->where('id', '[a-f0-9]{32}');
        Route::post('/gallery/link/{id}/{action}', [GalleryController::class, 'link'])->where('id', '[a-f0-9]{32}')->where('action', 'attach|primary|detach');
        Route::get('/catalogue', [CatalogueController::class, 'index'])->middleware(RequireManagementPageSession::class);
        Route::post('/catalogue/masters/{kind}', [CatalogueController::class, 'master'])->where('kind', 'category|brand|unit|family');
        Route::post('/catalogue/standard-units', [CatalogueController::class, 'standardUnits']);
        Route::post('/catalogue/import-products', [CatalogueController::class, 'importProducts']);
        Route::post('/catalogue/quick-products', [CatalogueController::class, 'quickProducts']);
        Route::post('/catalogue/products', [CatalogueController::class, 'product']);
        Route::post('/catalogue/products/{id}', [CatalogueController::class, 'product'])->where('id', '[a-f0-9]{32}');
        Route::post('/logout', [ManagementController::class, 'logout']);
    });
});
