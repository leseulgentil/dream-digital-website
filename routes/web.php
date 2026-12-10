<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GeoDetectController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\SecurityTxtController;
use App\Http\Controllers\Sprint1TestController;
use App\Http\Controllers\laravel_example\UserManagement;
use App\Http\Controllers\dashboard\Analytics;
use App\Http\Controllers\dashboard\Crm;
use App\Http\Controllers\language\LanguageController;
use App\Http\Controllers\layouts\CollapsedMenu;
use App\Http\Controllers\layouts\ContentNavbar;
use App\Http\Controllers\layouts\ContentNavSidebar;
use App\Http\Controllers\layouts\Horizontal;
use App\Http\Controllers\layouts\Vertical;
use App\Http\Controllers\layouts\WithoutMenu;
use App\Http\Controllers\layouts\WithoutNavbar;
use App\Http\Controllers\layouts\Fluid;
use App\Http\Controllers\layouts\Container;
use App\Http\Controllers\layouts\Blank;
use App\Http\Controllers\front_pages\Landing;
use App\Http\Controllers\front_pages\Pricing;
use App\Http\Controllers\front_pages\Payment;
use App\Http\Controllers\front_pages\Checkout;
use App\Http\Controllers\front_pages\HelpCenter;
use App\Http\Controllers\front_pages\HelpCenterArticle;
use App\Http\Controllers\Front\BlogController;
use App\Http\Controllers\Front\AiChatController;
use App\Http\Controllers\Front\ContactLeadController;
use App\Http\Controllers\Front\MarketingPageController;
use App\Http\Controllers\Admin\CompanyProfileController as AdminCompanyProfileController;
use App\Http\Controllers\Admin\ContactLeadController as AdminContactLeadController;
use App\Http\Controllers\Admin\DataDeletionRequestsController as AdminDataDeletionRequestsController;
use App\Http\Controllers\Admin\ServiceStatusController as AdminServiceStatusController;
use App\Http\Controllers\Front\DataDeletionRequestController;
use App\Http\Controllers\Front\FormSubmissionController;
use App\Http\Controllers\Front\ServiceStatusController;
use App\Http\Controllers\Admin\AiChatSettingsController as AdminAiChatSettingsController;
use App\Http\Controllers\Admin\AiConversationsController as AdminAiConversationsController;
use App\Http\Controllers\Admin\AiImportController as AdminAiImportController;
use App\Http\Controllers\Admin\AiKnowledgeController as AdminAiKnowledgeController;
use App\Http\Controllers\Admin\AiWebSourcesController as AdminAiWebSourcesController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SiteImagesController as AdminSiteImagesController;
use App\Http\Controllers\Admin\AiProvidersController as AdminAiProvidersController;
use App\Http\Controllers\Admin\SeoAdminController as AdminSeoController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\NavigationController as AdminNavigationController;
use App\Http\Controllers\Admin\PagesController as AdminPagesController;
use App\Http\Controllers\Admin\PricingController as AdminPricingController;
use App\Http\Controllers\Admin\UsersController as AdminUsersController;
use App\Http\Controllers\Admin\InboxController as AdminInboxController;
use App\Http\Controllers\Admin\SecurityController as AdminSecurityController;
use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\RoleProfilesController as AdminRoleProfilesController;
use App\Http\Controllers\apps\Email;
use App\Http\Controllers\apps\Chat;
use App\Http\Controllers\apps\Calendar;
use App\Http\Controllers\apps\Kanban;
use App\Http\Controllers\apps\EcommerceDashboard;
use App\Http\Controllers\apps\EcommerceProductList;
use App\Http\Controllers\apps\EcommerceProductAdd;
use App\Http\Controllers\apps\EcommerceProductCategory;
use App\Http\Controllers\apps\EcommerceOrderList;
use App\Http\Controllers\apps\EcommerceOrderDetails;
use App\Http\Controllers\apps\EcommerceCustomerAll;
use App\Http\Controllers\apps\EcommerceCustomerDetailsOverview;
use App\Http\Controllers\apps\EcommerceCustomerDetailsSecurity;
use App\Http\Controllers\apps\EcommerceCustomerDetailsBilling;
use App\Http\Controllers\apps\EcommerceCustomerDetailsNotifications;
use App\Http\Controllers\apps\EcommerceManageReviews;
use App\Http\Controllers\apps\EcommerceReferrals;
use App\Http\Controllers\apps\EcommerceSettingsDetails;
use App\Http\Controllers\apps\EcommerceSettingsPayments;
use App\Http\Controllers\apps\EcommerceSettingsCheckout;
use App\Http\Controllers\apps\EcommerceSettingsShipping;
use App\Http\Controllers\apps\EcommerceSettingsLocations;
use App\Http\Controllers\apps\EcommerceSettingsNotifications;
use App\Http\Controllers\apps\AcademyDashboard;
use App\Http\Controllers\apps\AcademyCourse;
use App\Http\Controllers\apps\AcademyCourseDetails;
use App\Http\Controllers\apps\LogisticsDashboard;
use App\Http\Controllers\apps\LogisticsFleet;
use App\Http\Controllers\apps\InvoiceList;
use App\Http\Controllers\apps\InvoicePreview;
use App\Http\Controllers\apps\InvoicePrint;
use App\Http\Controllers\apps\InvoiceEdit;
use App\Http\Controllers\apps\InvoiceAdd;
use App\Http\Controllers\apps\UserList;
use App\Http\Controllers\apps\UserViewAccount;
use App\Http\Controllers\apps\UserViewSecurity;
use App\Http\Controllers\apps\UserViewBilling;
use App\Http\Controllers\apps\UserViewNotifications;
use App\Http\Controllers\apps\UserViewConnections;
use App\Http\Controllers\apps\AccessRoles;
use App\Http\Controllers\apps\AccessPermission;
use App\Http\Controllers\pages\UserProfile;
use App\Http\Controllers\pages\UserTeams;
use App\Http\Controllers\pages\UserProjects;
use App\Http\Controllers\pages\UserConnections;
use App\Http\Controllers\pages\AccountSettingsAccount;
use App\Http\Controllers\pages\AccountSettingsSecurity;
use App\Http\Controllers\pages\AccountSettingsBilling;
use App\Http\Controllers\pages\AccountSettingsNotifications;
use App\Http\Controllers\pages\AccountSettingsConnections;
use App\Http\Controllers\pages\Faq;
use App\Http\Controllers\pages\Pricing as PagesPricing;
use App\Http\Controllers\pages\MiscError;
use App\Http\Controllers\pages\MiscUnderMaintenance;
use App\Http\Controllers\pages\MiscComingSoon;
use App\Http\Controllers\pages\MiscNotAuthorized;
use App\Http\Controllers\authentications\LoginBasic;
use App\Http\Controllers\authentications\LoginCover;
use App\Http\Controllers\authentications\RegisterBasic;
use App\Http\Controllers\authentications\RegisterCover;
use App\Http\Controllers\authentications\RegisterMultiSteps;
use App\Http\Controllers\authentications\VerifyEmailBasic;
use App\Http\Controllers\authentications\VerifyEmailCover;
use App\Http\Controllers\authentications\ResetPasswordBasic;
use App\Http\Controllers\authentications\ResetPasswordCover;
use App\Http\Controllers\authentications\ForgotPasswordBasic;
use App\Http\Controllers\authentications\ForgotPasswordCover;
use App\Http\Controllers\authentications\TwoStepsBasic;
use App\Http\Controllers\authentications\TwoStepsCover;
use App\Http\Controllers\wizard_example\Checkout as WizardCheckout;
use App\Http\Controllers\wizard_example\PropertyListing;
use App\Http\Controllers\wizard_example\CreateDeal;
use App\Http\Controllers\modal\ModalExample;
use App\Http\Controllers\cards\CardBasic;
use App\Http\Controllers\cards\CardAdvance;
use App\Http\Controllers\cards\CardStatistics;
use App\Http\Controllers\cards\CardAnalytics;
use App\Http\Controllers\cards\CardGamifications;
use App\Http\Controllers\cards\CardActions;
use App\Http\Controllers\user_interface\Accordion;
use App\Http\Controllers\user_interface\Alerts;
use App\Http\Controllers\user_interface\Badges;
use App\Http\Controllers\user_interface\Buttons;
use App\Http\Controllers\user_interface\Carousel;
use App\Http\Controllers\user_interface\Collapse;
use App\Http\Controllers\user_interface\Dropdowns;
use App\Http\Controllers\user_interface\Footer;
use App\Http\Controllers\user_interface\ListGroups;
use App\Http\Controllers\user_interface\Modals;
use App\Http\Controllers\user_interface\Navbar;
use App\Http\Controllers\user_interface\Offcanvas;
use App\Http\Controllers\user_interface\PaginationBreadcrumbs;
use App\Http\Controllers\user_interface\Progress;
use App\Http\Controllers\user_interface\Spinners;
use App\Http\Controllers\user_interface\TabsPills;
use App\Http\Controllers\user_interface\Toasts;
use App\Http\Controllers\user_interface\TooltipsPopovers;
use App\Http\Controllers\user_interface\Typography;
use App\Http\Controllers\extended_ui\Avatar;
use App\Http\Controllers\extended_ui\BlockUI;
use App\Http\Controllers\extended_ui\DragAndDrop;
use App\Http\Controllers\extended_ui\MediaPlayer;
use App\Http\Controllers\extended_ui\PerfectScrollbar;
use App\Http\Controllers\extended_ui\StarRatings;
use App\Http\Controllers\extended_ui\SweetAlert;
use App\Http\Controllers\extended_ui\TextDivider;
use App\Http\Controllers\extended_ui\TimelineBasic;
use App\Http\Controllers\extended_ui\TimelineFullscreen;
use App\Http\Controllers\extended_ui\Tour;
use App\Http\Controllers\extended_ui\Treeview;
use App\Http\Controllers\extended_ui\Misc;
use App\Http\Controllers\icons\Boxicons;
use App\Http\Controllers\icons\FontAwesome;
use App\Http\Controllers\form_elements\BasicInput;
use App\Http\Controllers\form_elements\InputGroups;
use App\Http\Controllers\form_elements\CustomOptions;
use App\Http\Controllers\form_elements\Editors;
use App\Http\Controllers\form_elements\FileUpload;
use App\Http\Controllers\form_elements\Picker;
use App\Http\Controllers\form_elements\Selects;
use App\Http\Controllers\form_elements\Sliders;
use App\Http\Controllers\form_elements\Switches;
use App\Http\Controllers\form_elements\Extras;
use App\Http\Controllers\form_layouts\VerticalForm;
use App\Http\Controllers\form_layouts\HorizontalForm;
use App\Http\Controllers\form_layouts\StickyActions;
use App\Http\Controllers\form_wizard\Numbered as FormWizardNumbered;
use App\Http\Controllers\form_wizard\Icons as FormWizardIcons;
use App\Http\Controllers\form_validation\Validation;
use App\Http\Controllers\tables\Basic as TablesBasic;
use App\Http\Controllers\tables\DatatableBasic;
use App\Http\Controllers\tables\DatatableAdvanced;
use App\Http\Controllers\tables\DatatableExtensions;
use App\Http\Controllers\charts\ApexCharts;
use App\Http\Controllers\charts\ChartJs;
use App\Http\Controllers\maps\Leaflet;

// Main Page Route — / renders the corporate landing (front-pages/landing view)
// Dashboard remains accessible at /dashboard/analytics (and is the post-login destination)
Route::get('/', [GeoDetectController::class, 'index'])->name('home');
Route::get('/healthz', HealthController::class)->name('healthz');
Route::get('/readyz', [HealthController::class, 'ready'])->name('readyz');
Route::get('/.well-known/security.txt', SecurityTxtController::class)->name('security.txt');
Route::get('/_reset-country', [GeoDetectController::class, 'resetToGlobal'])->name('reset-country');
Route::post('/ai-chat/message', [AiChatController::class, 'message'])
  ->middleware('throttle:12,1')
  ->name('front.ai-chat.message');
Route::post('/ai-chat/lead', [AiChatController::class, 'lead'])
  ->middleware('throttle:10,1')
  ->name('front.ai-chat.lead');
Route::get('/{locale}', [Landing::class, 'index'])
  ->whereIn('locale', ['fr', 'en'])
  ->name('front.localized.home');
Route::get('/{locale}/test', [Sprint1TestController::class, 'global'])
  ->whereIn('locale', ['fr', 'en'])
  ->name('sprint1.global.test');

Route::prefix('{country}/{locale}')
  ->where(['country' => 'cd|cg|ci', 'locale' => 'fr|en'])
  ->group(function () {
    Route::get('/', [Sprint1TestController::class, 'country'])->name('sprint1.country');
    Route::get('/test', [Sprint1TestController::class, 'test'])->name('sprint1.country.test');
  });

Route::get('/products/{service}', [MarketingPageController::class, 'product'])
  ->name('front.product');
Route::get('/{locale}/products/{service}', [MarketingPageController::class, 'localizedProduct'])
  ->whereIn('locale', ['fr', 'en'])
  ->name('front.localized.product');

Route::get('/blog', [BlogController::class, 'index'])->name('front.blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])
  ->where('slug', '[a-z0-9-]+')
  ->name('front.blog.show');
Route::get('/{locale}/blog', [BlogController::class, 'localizedIndex'])
  ->whereIn('locale', ['fr', 'en'])
  ->name('front.localized.blog.index');
Route::get('/{locale}/blog/{slug}', [BlogController::class, 'localizedShow'])
  ->whereIn('locale', ['fr', 'en'])
  ->where('slug', '[a-z0-9-]+')
  ->name('front.localized.blog.show');

Route::post('/{locale}/contact', [ContactLeadController::class, 'store'])
  ->whereIn('locale', ['fr', 'en'])
  ->middleware('throttle:8,1')
  ->name('front.contact-leads.store');

// Formulaires typés du nouveau design (commercial, support, interconnexion, tarif).
Route::post('/{locale}/forms/{form}', [FormSubmissionController::class, 'store'])
  ->whereIn('locale', ['fr', 'en'])
  ->where('form', '[a-z-]+')
  ->middleware('throttle:8,1')
  ->name('front.forms.store');
Route::post('/{locale}/data-deletion', [DataDeletionRequestController::class, 'store'])
  ->whereIn('locale', ['fr', 'en'])
  ->middleware('throttle:5,1')
  ->name('front.data-deletion.store');
Route::get('/api/status', [ServiceStatusController::class, 'index'])
  ->middleware('throttle:60,1')
  ->name('front.service-status');

Route::get('/{page}', [MarketingPageController::class, 'show'])
  ->whereIn('page', ['products', 'developers', 'solutions', 'coverage', 'pricing', 'company', 'contact'])
  ->name('front.page');
Route::get('/{locale}/{page}', [MarketingPageController::class, 'localized'])
  ->whereIn('locale', ['fr', 'en'])
  ->whereIn('page', ['products', 'developers', 'solutions', 'coverage', 'pricing', 'company', 'contact'])
  ->name('front.localized.page');

// Pages legales (avant DD_PUBLIC_INDEXABLE=true)
Route::get('/{locale}/legal/{slug}', [\App\Http\Controllers\Front\LegalController::class, 'show'])
  ->whereIn('locale', ['fr', 'en'])
  ->whereIn('slug', array_keys(config('dream-digital.legal.pages', [])))
  ->name('front.localized.legal');

// locale
Route::get('/lang/{locale}', [LanguageController::class, 'swap']);

// Admin back-office : auth Laravel reelle (Breeze-derived) requise.
// internal.demo n'est plus applique pour permettre l'acces en prod aux
// utilisateurs authentifies. Les routes Sneat de demo (lignes plus bas)
// restent sous internal.demo.
Route::middleware(['auth', 'admin.access', 'throttle:120,1'])->group(function () {
    Route::get('/admin', [AdminDashboardController::class, 'index'])
        ->middleware('admin.permission:dashboard.view')
        ->name('admin.dashboard');

    Route::get('/admin/company-profile', [AdminCompanyProfileController::class, 'edit'])
        ->middleware('admin.permission:company_profile.manage')
        ->name('admin.company-profile.edit');
    Route::put('/admin/company-profile', [AdminCompanyProfileController::class, 'update'])
        ->middleware('admin.permission:company_profile.manage')
        ->name('admin.company-profile.update');
    // Boite de reception unifiee (demandes + suppressions) : permissions verifiees dans le controleur.
    Route::prefix('admin/inbox')
        ->name('admin.inbox.')
        ->controller(AdminInboxController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export')->middleware('throttle:10,1');
            Route::put('/settings', 'updateSettings')->name('settings.update');
            Route::put('/{kind}/{id}/assign', 'assign')->whereIn('kind', ['lead', 'deletion'])->whereNumber('id')->name('assign');
        });

    Route::get('/admin/contact-leads', [AdminContactLeadController::class, 'index'])
        ->middleware('admin.permission:contact_leads.view')
        ->name('admin.contact-leads.index');
    Route::get('/admin/contact-leads/{lead}', [AdminContactLeadController::class, 'show'])
        ->middleware('admin.permission:contact_leads.view')
        ->name('admin.contact-leads.show');
    Route::put('/admin/contact-leads/{lead}', [AdminContactLeadController::class, 'update'])
        ->middleware('admin.permission:contact_leads.manage')
        ->name('admin.contact-leads.update');
    Route::delete('/admin/contact-leads/{lead}', [AdminContactLeadController::class, 'destroy'])
        ->middleware('admin.permission:contact_leads.manage')
        ->name('admin.contact-leads.destroy');

    Route::prefix('admin/data-deletion')
        ->name('admin.data-deletion.')
        ->controller(AdminDataDeletionRequestsController::class)
        ->middleware('admin.permission:data_deletion.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{deletionRequest}', 'show')->name('show');
            Route::put('/{deletionRequest}', 'update')->name('update');
        });

    Route::prefix('admin/service-status')
        ->name('admin.service-status.')
        ->controller(AdminServiceStatusController::class)
        ->middleware('admin.permission:service_status.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/services/{service}', 'updateService')->name('services.update');
            Route::get('/incidents/create', 'createIncident')->name('incidents.create');
            Route::post('/incidents', 'storeIncident')->name('incidents.store');
            Route::get('/incidents/{incident}/edit', 'editIncident')->name('incidents.edit');
            Route::put('/incidents/{incident}', 'updateIncident')->name('incidents.update');
        });

    Route::prefix('admin/pricing')->name('admin.pricing.')->controller(AdminPricingController::class)->group(function () {
        Route::get('/', 'index')->middleware('admin.permission:pricing.view')->name('index');

        Route::middleware('admin.permission:pricing.manage')->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{pricing}/edit', 'edit')->name('edit');
            Route::put('/{pricing}', 'update')->name('update');
            Route::delete('/{pricing}', 'destroy')->name('destroy');
        });
    });

    Route::prefix('admin/navigation')
        ->name('admin.navigation.')
        ->controller(AdminNavigationController::class)
        ->middleware('admin.permission:navigation.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{navigation}/edit', 'edit')->name('edit');
            Route::put('/{navigation}', 'update')->name('update');
            Route::delete('/{navigation}', 'destroy')->name('destroy');
        });

    Route::prefix('admin/pages')->name('admin.pages.')->controller(AdminPagesController::class)->group(function () {
        Route::get('/', 'index')->middleware('admin.permission:pages.view')->name('index');

        Route::middleware('admin.permission:pages.manage')->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/generate-article', 'generateArticle')->middleware('throttle:6,1')->name('generate-article');
            Route::post('/generate-image', 'generateImage')->middleware(['throttle:6,1', 'admin.permission:media.manage'])->name('generate-image');
            Route::post('/suggest-keywords', 'suggestKeywords')->middleware('throttle:20,1')->name('suggest-keywords');
            Route::post('/', 'store')->name('store');
            Route::get('/{page}/preview', 'preview')->name('preview');
            Route::post('/{page}/duplicate-locale', 'duplicateLocale')->name('duplicate-locale');
            Route::get('/{page}/edit', 'edit')->name('edit');
            Route::put('/{page}', 'update')->name('update');
            Route::delete('/{page}', 'destroy')->name('destroy');
        });
    });

    Route::prefix('admin/ai')
        ->name('admin.ai.')
        ->group(function () {
            Route::get('/conversations', [AdminAiConversationsController::class, 'index'])
                ->middleware('admin.permission:ai_chat.view')
                ->name('conversations.index');
            Route::get('/conversations/{session}', [AdminAiConversationsController::class, 'show'])
                ->middleware('admin.permission:ai_chat.view')
                ->name('conversations.show');
            Route::get('/settings', [AdminAiChatSettingsController::class, 'edit'])
                ->middleware('admin.permission:ai_chat.manage')
                ->name('settings.edit');
            Route::put('/settings', [AdminAiChatSettingsController::class, 'update'])
                ->middleware('admin.permission:ai_chat.manage')
                ->name('settings.update');
            Route::get('/knowledge', [AdminAiKnowledgeController::class, 'index'])
                ->middleware('admin.permission:ai_knowledge.view')
                ->name('knowledge.index');
            Route::post('/knowledge', [AdminAiKnowledgeController::class, 'store'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('knowledge.store');
            Route::get('/knowledge/{chunk}/edit', [AdminAiKnowledgeController::class, 'edit'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('knowledge.edit');
            Route::put('/knowledge/{chunk}', [AdminAiKnowledgeController::class, 'update'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('knowledge.update');
            Route::delete('/knowledge/{chunk}', [AdminAiKnowledgeController::class, 'destroy'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('knowledge.destroy');
            Route::get('/import', [AdminAiImportController::class, 'create'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('import.create');
            Route::post('/import', [AdminAiImportController::class, 'store'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('import.store');
            Route::post('/web-sources', [AdminAiWebSourcesController::class, 'store'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('web-sources.store');
            Route::post('/web-sources/{webSource}/sync', [AdminAiWebSourcesController::class, 'sync'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('web-sources.sync');
            Route::delete('/web-sources/{webSource}', [AdminAiWebSourcesController::class, 'destroy'])
                ->middleware('admin.permission:ai_knowledge.manage')
                ->name('web-sources.destroy');
        });

    Route::prefix('admin/media')
        ->name('admin.media.')
        ->controller(AdminMediaController::class)
        ->middleware('admin.permission:media.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/library', 'library')->name('library');
            Route::post('/', 'store')->name('store');
            Route::post('/{media}/replace', 'replace')->name('replace');
            Route::put('/{media}', 'update')->name('update');
            Route::delete('/{media}', 'destroy')->name('destroy');
        });

    Route::prefix('admin/site-images')
        ->name('admin.site-images.')
        ->controller(AdminSiteImagesController::class)
        ->middleware('admin.permission:media.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/{siteImage}', 'update')->name('update');
            Route::post('/{siteImage}/reset', 'reset')->name('reset');
        });

    Route::prefix('admin/ai-providers')
        ->name('admin.ai-providers.')
        ->controller(AdminAiProvidersController::class)
        ->middleware('admin.permission:ai_providers.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{aiProvider}/edit', 'edit')->name('edit');
            Route::put('/{aiProvider}', 'update')->name('update');
            Route::delete('/{aiProvider}', 'destroy')->name('destroy');
            Route::post('/{aiProvider}/test', 'test')->middleware('throttle:10,1')->name('test');
        });
    Route::put('/admin/ai-usages', [AdminAiProvidersController::class, 'updateUsages'])
        ->middleware('admin.permission:ai_providers.manage')
        ->name('admin.ai-usages.update');

    Route::prefix('admin/seo')
        ->name('admin.seo.')
        ->controller(AdminSeoController::class)
        ->middleware('admin.permission:seo.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/settings', 'updateSettings')->name('settings.update');
            Route::get('/redirects', 'redirects')->name('redirects');
            Route::post('/redirects', 'storeRedirect')->name('redirects.store');
            Route::post('/redirects/import', 'importRedirects')->name('redirects.import');
            Route::get('/redirects/export', 'exportRedirects')->name('redirects.export');
            Route::put('/redirects/{redirect}', 'updateRedirect')->name('redirects.update');
            Route::delete('/redirects/{redirect}', 'destroyRedirect')->name('redirects.destroy');
        });

    // Securite du compte connecte : ouverte a tout utilisateur de l'admin.
    Route::prefix('admin/security/two-factor')
        ->name('admin.security.two-factor.')
        ->controller(AdminSecurityController::class)
        ->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/', 'enable')->name('enable')->middleware('throttle:6,1');
            Route::post('/confirm', 'confirm')->name('confirm')->middleware('throttle:10,1');
            Route::post('/recovery-codes', 'regenerateRecoveryCodes')->name('recovery-codes')->middleware('throttle:6,1');
            Route::delete('/', 'disable')->name('disable')->middleware('throttle:6,1');
        });

    Route::get('admin/activity-log', [AdminActivityLogController::class, 'index'])
        ->middleware('admin.permission:activity_log.view')
        ->name('admin.activity-log.index');

    Route::prefix('admin/users')
        ->name('admin.users.')
        ->controller(AdminUsersController::class)
        ->middleware('admin.permission:users.manage')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/{user}/reset-password', 'resetPassword')->name('reset-password');
            Route::post('/{user}/reset-two-factor', 'resetTwoFactor')->name('reset-two-factor');
            Route::get('/{user}/edit', 'edit')->name('edit');
            Route::put('/{user}', 'update')->name('update');
            Route::delete('/{user}', 'destroy')->name('destroy');
    });

    Route::prefix('admin/role-profiles')
        ->name('admin.role-profiles.')
        ->controller(AdminRoleProfilesController::class)
        ->middleware('admin.permission:profiles.manage')
        ->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });
});

Route::middleware('internal.demo')->group(function () {

Route::get('/dashboard/analytics', [Analytics::class, 'index'])->name('dashboard-analytics');
Route::get('/dashboard/crm', [Crm::class, 'index'])->name('dashboard-crm');

// layout
Route::get('/layouts/collapsed-menu', [CollapsedMenu::class, 'index'])->name('layouts-collapsed-menu');
Route::get('/layouts/content-navbar', [ContentNavbar::class, 'index'])->name('layouts-content-navbar');
Route::get('/layouts/content-nav-sidebar', [ContentNavSidebar::class, 'index'])->name('layouts-content-nav-sidebar');
Route::get('/layouts/horizontal', [Horizontal::class, 'index'])->name('layouts-horizontal');
Route::get('/layouts/vertical', [Vertical::class, 'index'])->name('layouts-vertical');
Route::get('/layouts/without-menu', [WithoutMenu::class, 'index'])->name('layouts-without-menu');
Route::get('/layouts/without-navbar', [WithoutNavbar::class, 'index'])->name('layouts-without-navbar');
Route::get('/layouts/fluid', [Fluid::class, 'index'])->name('layouts-fluid');
Route::get('/layouts/container', [Container::class, 'index'])->name('layouts-container');
Route::get('/layouts/blank', [Blank::class, 'index'])->name('layouts-blank');

// Sprint 1.5 — Design System Preview (internal dev page, remove before prod)
Route::get('/preview/design-tokens', [PreviewController::class, 'designTokens'])->name('preview.design-tokens');

// Front Pages
Route::get('/front-pages/landing', [Landing::class, 'index'])->name('front-pages-landing');
Route::get('/front-pages/pricing', [Pricing::class, 'index'])->name('front-pages-pricing');
Route::get('/front-pages/payment', [Payment::class, 'index'])->name('front-pages-payment');
Route::get('/front-pages/checkout', [Checkout::class, 'index'])->name('front-pages-checkout');
Route::get('/front-pages/help-center', [HelpCenter::class, 'index'])->name('front-pages-help-center');
Route::get('/front-pages/help-center-article', [HelpCenterArticle::class, 'index'])->name('front-pages-help-center-article');

// apps
Route::get('/app/email', [Email::class, 'index'])->name('app-email');
Route::get('/app/chat', [Chat::class, 'index'])->name('app-chat');
Route::get('/app/calendar', [Calendar::class, 'index'])->name('app-calendar');
Route::get('/app/kanban', [Kanban::class, 'index'])->name('app-kanban');
Route::get('/app/ecommerce/dashboard', [EcommerceDashboard::class, 'index'])->name('app-ecommerce-dashboard');
Route::get('/app/ecommerce/product/list', [EcommerceProductList::class, 'index'])->name('app-ecommerce-product-list');
Route::get('/app/ecommerce/product/add', [EcommerceProductAdd::class, 'index'])->name('app-ecommerce-product-add');
Route::get('/app/ecommerce/product/category', [EcommerceProductCategory::class, 'index'])->name('app-ecommerce-product-category');
Route::get('/app/ecommerce/order/list', [EcommerceOrderList::class, 'index'])->name('app-ecommerce-order-list');
Route::get('/app/ecommerce/order/details', [EcommerceOrderDetails::class, 'index'])->name('app-ecommerce-order-details');
Route::get('/app/ecommerce/customer/all', [EcommerceCustomerAll::class, 'index'])->name('app-ecommerce-customer-all');
Route::get('/app/ecommerce/customer/details/overview', [EcommerceCustomerDetailsOverview::class, 'index'])->name('app-ecommerce-customer-details-overview');
Route::get('/app/ecommerce/customer/details/security', [EcommerceCustomerDetailsSecurity::class, 'index'])->name('app-ecommerce-customer-details-security');
Route::get('/app/ecommerce/customer/details/billing', [EcommerceCustomerDetailsBilling::class, 'index'])->name('app-ecommerce-customer-details-billing');
Route::get('/app/ecommerce/customer/details/notifications', [EcommerceCustomerDetailsNotifications::class, 'index'])->name('app-ecommerce-customer-details-notifications');
Route::get('/app/ecommerce/manage/reviews', [EcommerceManageReviews::class, 'index'])->name('app-ecommerce-manage-reviews');
Route::get('/app/ecommerce/referrals', [EcommerceReferrals::class, 'index'])->name('app-ecommerce-referrals');
Route::get('/app/ecommerce/settings/details', [EcommerceSettingsDetails::class, 'index'])->name('app-ecommerce-settings-details');
Route::get('/app/ecommerce/settings/payments', [EcommerceSettingsPayments::class, 'index'])->name('app-ecommerce-settings-payments');
Route::get('/app/ecommerce/settings/checkout', [EcommerceSettingsCheckout::class, 'index'])->name('app-ecommerce-settings-checkout');
Route::get('/app/ecommerce/settings/shipping', [EcommerceSettingsShipping::class, 'index'])->name('app-ecommerce-settings-shipping');
Route::get('/app/ecommerce/settings/locations', [EcommerceSettingsLocations::class, 'index'])->name('app-ecommerce-settings-locations');
Route::get('/app/ecommerce/settings/notifications', [EcommerceSettingsNotifications::class, 'index'])->name('app-ecommerce-settings-notifications');
Route::get('/app/academy/dashboard', [AcademyDashboard::class, 'index'])->name('app-academy-dashboard');
Route::get('/app/academy/course', [AcademyCourse::class, 'index'])->name('app-academy-course');
Route::get('/app/academy/course-details', [AcademyCourseDetails::class, 'index'])->name('app-academy-course-details');
Route::get('/app/logistics/dashboard', [LogisticsDashboard::class, 'index'])->name('app-logistics-dashboard');
Route::get('/app/logistics/fleet', [LogisticsFleet::class, 'index'])->name('app-logistics-fleet');
Route::get('/app/invoice/list', [InvoiceList::class, 'index'])->name('app-invoice-list');
Route::get('/app/invoice/preview', [InvoicePreview::class, 'index'])->name('app-invoice-preview');
Route::get('/app/invoice/print', [InvoicePrint::class, 'index'])->name('app-invoice-print');
Route::get('/app/invoice/edit', [InvoiceEdit::class, 'index'])->name('app-invoice-edit');
Route::get('/app/invoice/add', [InvoiceAdd::class, 'index'])->name('app-invoice-add');
Route::get('/app/user/list', [UserList::class, 'index'])->name('app-user-list');
Route::get('/app/user/view/account', [UserViewAccount::class, 'index'])->name('app-user-view-account');
Route::get('/app/user/view/security', [UserViewSecurity::class, 'index'])->name('app-user-view-security');
Route::get('/app/user/view/billing', [UserViewBilling::class, 'index'])->name('app-user-view-billing');
Route::get('/app/user/view/notifications', [UserViewNotifications::class, 'index'])->name('app-user-view-notifications');
Route::get('/app/user/view/connections', [UserViewConnections::class, 'index'])->name('app-user-view-connections');
Route::get('/app/access-roles', [AccessRoles::class, 'index'])->name('app-access-roles');
Route::get('/app/access-permission', [AccessPermission::class, 'index'])->name('app-access-permission');

// pages
Route::get('/pages/profile-user', [UserProfile::class, 'index'])->name('pages-profile-user');
Route::get('/pages/profile-teams', [UserTeams::class, 'index'])->name('pages-profile-teams');
Route::get('/pages/profile-projects', [UserProjects::class, 'index'])->name('pages-profile-projects');
Route::get('/pages/profile-connections', [UserConnections::class, 'index'])->name('pages-profile-connections');
Route::get('/pages/account-settings-account', [AccountSettingsAccount::class, 'index'])->name('pages-account-settings-account');
Route::get('/pages/account-settings-security', [AccountSettingsSecurity::class, 'index'])->name('pages-account-settings-security');
Route::get('/pages/account-settings-billing', [AccountSettingsBilling::class, 'index'])->name('pages-account-settings-billing');
Route::get('/pages/account-settings-notifications', [AccountSettingsNotifications::class, 'index'])->name('pages-account-settings-notifications');
Route::get('/pages/account-settings-connections', [AccountSettingsConnections::class, 'index'])->name('pages-account-settings-connections');
Route::get('/pages/faq', [Faq::class, 'index'])->name('pages-faq');
Route::get('/pages/pricing', [PagesPricing::class, 'index'])->name('pages-pricing');
Route::get('/pages/misc-error', [MiscError::class, 'index'])->name('pages-misc-error');
Route::get('/pages/misc-under-maintenance', [MiscUnderMaintenance::class, 'index'])->name('pages-misc-under-maintenance');
Route::get('/pages/misc-comingsoon', [MiscComingSoon::class, 'index'])->name('pages-misc-comingsoon');
Route::get('/pages/misc-not-authorized', [MiscNotAuthorized::class, 'index'])->name('pages-misc-not-authorized');

// authentication
Route::get('/auth/login-basic', [LoginBasic::class, 'index'])->name('auth-login-basic');
Route::get('/auth/login-cover', [LoginCover::class, 'index'])->name('auth-login-cover');
Route::get('/auth/register-basic', [RegisterBasic::class, 'index'])->name('auth-register-basic');
Route::get('/auth/register-cover', [RegisterCover::class, 'index'])->name('auth-register-cover');
Route::get('/auth/register-multisteps', [RegisterMultiSteps::class, 'index'])->name('auth-register-multisteps');
Route::get('/auth/verify-email-basic', [VerifyEmailBasic::class, 'index'])->name('auth-verify-email-basic');
Route::get('/auth/verify-email-cover', [VerifyEmailCover::class, 'index'])->name('auth-verify-email-cover');
Route::get('/auth/reset-password-basic', [ResetPasswordBasic::class, 'index'])->name('auth-reset-password-basic');
Route::get('/auth/reset-password-cover', [ResetPasswordCover::class, 'index'])->name('auth-reset-password-cover');
Route::get('/auth/forgot-password-basic', [ForgotPasswordBasic::class, 'index'])->name('auth-forgot-password-basic');
Route::get('/auth/forgot-password-cover', [ForgotPasswordCover::class, 'index'])->name('auth-forgot-password-cover');
Route::get('/auth/two-steps-basic', [TwoStepsBasic::class, 'index'])->name('auth-two-steps-basic');
Route::get('/auth/two-steps-cover', [TwoStepsCover::class, 'index'])->name('auth-two-steps-cover');

// wizard example
Route::get('/wizard/ex-checkout', [WizardCheckout::class, 'index'])->name('wizard-ex-checkout');
Route::get('/wizard/ex-property-listing', [PropertyListing::class, 'index'])->name('wizard-ex-property-listing');
Route::get('/wizard/ex-create-deal', [CreateDeal::class, 'index'])->name('wizard-ex-create-deal');

// modal
Route::get('/modal-examples', [ModalExample::class, 'index'])->name('modal-examples');

// cards
Route::get('/cards/basic', [CardBasic::class, 'index'])->name('cards-basic');
Route::get('/cards/advance', [CardAdvance::class, 'index'])->name('cards-advance');
Route::get('/cards/statistics', [CardStatistics::class, 'index'])->name('cards-statistics');
Route::get('/cards/analytics', [CardAnalytics::class, 'index'])->name('cards-analytics');
Route::get('/cards/gamifications', [CardGamifications::class, 'index'])->name('cards-gamifications');
Route::get('/cards/actions', [CardActions::class, 'index'])->name('cards-actions');

// User Interface
Route::get('/ui/accordion', [Accordion::class, 'index'])->name('ui-accordion');
Route::get('/ui/alerts', [Alerts::class, 'index'])->name('ui-alerts');
Route::get('/ui/badges', [Badges::class, 'index'])->name('ui-badges');
Route::get('/ui/buttons', [Buttons::class, 'index'])->name('ui-buttons');
Route::get('/ui/carousel', [Carousel::class, 'index'])->name('ui-carousel');
Route::get('/ui/collapse', [Collapse::class, 'index'])->name('ui-collapse');
Route::get('/ui/dropdowns', [Dropdowns::class, 'index'])->name('ui-dropdowns');
Route::get('/ui/footer', [Footer::class, 'index'])->name('ui-footer');
Route::get('/ui/list-groups', [ListGroups::class, 'index'])->name('ui-list-groups');
Route::get('/ui/modals', [Modals::class, 'index'])->name('ui-modals');
Route::get('/ui/navbar', [Navbar::class, 'index'])->name('ui-navbar');
Route::get('/ui/offcanvas', [Offcanvas::class, 'index'])->name('ui-offcanvas');
Route::get('/ui/pagination-breadcrumbs', [PaginationBreadcrumbs::class, 'index'])->name('ui-pagination-breadcrumbs');
Route::get('/ui/progress', [Progress::class, 'index'])->name('ui-progress');
Route::get('/ui/spinners', [Spinners::class, 'index'])->name('ui-spinners');
Route::get('/ui/tabs-pills', [TabsPills::class, 'index'])->name('ui-tabs-pills');
Route::get('/ui/toasts', [Toasts::class, 'index'])->name('ui-toasts');
Route::get('/ui/tooltips-popovers', [TooltipsPopovers::class, 'index'])->name('ui-tooltips-popovers');
Route::get('/ui/typography', [Typography::class, 'index'])->name('ui-typography');

// extended ui
Route::get('/extended/ui-avatar', [Avatar::class, 'index'])->name('extended-ui-avatar');
Route::get('/extended/ui-blockui', [BlockUI::class, 'index'])->name('extended-ui-blockui');
Route::get('/extended/ui-drag-and-drop', [DragAndDrop::class, 'index'])->name('extended-ui-drag-and-drop');
Route::get('/extended/ui-media-player', [MediaPlayer::class, 'index'])->name('extended-ui-media-player');
Route::get('/extended/ui-perfect-scrollbar', [PerfectScrollbar::class, 'index'])->name('extended-ui-perfect-scrollbar');
Route::get('/extended/ui-star-ratings', [StarRatings::class, 'index'])->name('extended-ui-star-ratings');
Route::get('/extended/ui-sweetalert2', [SweetAlert::class, 'index'])->name('extended-ui-sweetalert2');
Route::get('/extended/ui-text-divider', [TextDivider::class, 'index'])->name('extended-ui-text-divider');
Route::get('/extended/ui-timeline-basic', [TimelineBasic::class, 'index'])->name('extended-ui-timeline-basic');
Route::get('/extended/ui-timeline-fullscreen', [TimelineFullscreen::class, 'index'])->name('extended-ui-timeline-fullscreen');
Route::get('/extended/ui-tour', [Tour::class, 'index'])->name('extended-ui-tour');
Route::get('/extended/ui-treeview', [Treeview::class, 'index'])->name('extended-ui-treeview');
Route::get('/extended/ui-misc', [Misc::class, 'index'])->name('extended-ui-misc');

// icons
Route::get('/icons/boxicons', [Boxicons::class, 'index'])->name('icons-boxicons');
Route::get('/icons/font-awesome', [FontAwesome::class, 'index'])->name('icons-font-awesome');

// form elements
Route::get('/forms/basic-inputs', [BasicInput::class, 'index'])->name('forms-basic-inputs');
Route::get('/forms/input-groups', [InputGroups::class, 'index'])->name('forms-input-groups');
Route::get('/forms/custom-options', [CustomOptions::class, 'index'])->name('forms-custom-options');
Route::get('/forms/editors', [Editors::class, 'index'])->name('forms-editors');
Route::get('/forms/file-upload', [FileUpload::class, 'index'])->name('forms-file-upload');
Route::get('/forms/pickers', [Picker::class, 'index'])->name('forms-pickers');
Route::get('/forms/selects', [Selects::class, 'index'])->name('forms-selects');
Route::get('/forms/sliders', [Sliders::class, 'index'])->name('forms-sliders');
Route::get('/forms/switches', [Switches::class, 'index'])->name('forms-switches');
Route::get('/forms/extras', [Extras::class, 'index'])->name('forms-extras');

// form layouts
Route::get('/form/layouts-vertical', [VerticalForm::class, 'index'])->name('form-layouts-vertical');
Route::get('/form/layouts-horizontal', [HorizontalForm::class, 'index'])->name('form-layouts-horizontal');
Route::get('/form/layouts-sticky', [StickyActions::class, 'index'])->name('form-layouts-sticky');

// form wizards
Route::get('/form/wizard-numbered', [FormWizardNumbered::class, 'index'])->name('form-wizard-numbered');
Route::get('/form/wizard-icons', [FormWizardIcons::class, 'index'])->name('form-wizard-icons');
Route::get('/form/validation', [Validation::class, 'index'])->name('form-validation');

// tables
Route::get('/tables/basic', [TablesBasic::class, 'index'])->name('tables-basic');
Route::get('/tables/datatables-basic', [DatatableBasic::class, 'index'])->name('tables-datatables-basic');
Route::get('/tables/datatables-advanced', [DatatableAdvanced::class, 'index'])->name('tables-datatables-advanced');
Route::get('/tables/datatables-extensions', [DatatableExtensions::class, 'index'])->name('tables-datatables-extensions');

// charts
Route::get('/charts/apex', [ApexCharts::class, 'index'])->name('charts-apex');
Route::get('/charts/chartjs', [ChartJs::class, 'index'])->name('charts-chartjs');

// maps
Route::get('/maps/leaflet', [Leaflet::class, 'index'])->name('maps-leaflet');

// laravel example
Route::get('/laravel/user-management', [UserManagement::class, 'UserManagement'])->name('laravel-example-user-management');
Route::resource('/user-list', UserManagement::class);
});

// SEO public routes (robots.txt + sitemap.xml dynamiques selon
// DD_PUBLIC_INDEXABLE). DOIVENT etre accessibles en prod sans auth ni
// internal.demo pour que les crawlers les lisent quand le site sera
// public.
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');

// Auth (login/logout) -- routes publiques (le login DOIT etre accessible
// meme hors local/staging sinon impossible de se connecter en prod)
require __DIR__.'/auth.php';
