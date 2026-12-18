<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Settings\PermissionsController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WorkPhaseController;
use App\Http\Controllers\WorkPhaseAssignmentController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ProcessingParametersController;
use App\Http\Controllers\FilePathSettingController;
use App\Http\Controllers\WorkPhaseImageController;
use App\Http\Controllers\NonConformityController;
use App\Http\Controllers\WorkParameterController;
use App\Http\Controllers\WorkPhasePdfController;
use App\Http\Controllers\UserController as ApiUserController;
use App\Http\Controllers\BillOfMaterialsController;
use App\Http\Controllers\ArticleSearchController;
use App\Http\Controllers\ArticleAlertController;
use App\Http\Controllers\SheetsController;
use App\Http\Controllers\ProductionOrdersController;
use App\Http\Controllers\WorkPhaseAcknowledgementController;
use App\Http\Controllers\CommunicationController;

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::prefix('admin')->group(function () {
        // Name routes as users.* while keeping URL under /admin/users
        Route::resource('users', UserController::class)->names('users');
    });

    // API Gestione Permessi (solo admin)
    Route::get('/api/permissions', [PermissionsController::class, 'index']);
    Route::post('/api/permissions/roles', [PermissionsController::class, 'storeRole']);
    Route::put('/api/permissions/roles/{role}', [PermissionsController::class, 'updateRolePermissions']);
    Route::delete('/api/permissions/roles/{role}', [PermissionsController::class, 'destroyRole']);
    Route::post('/api/permissions', [PermissionsController::class, 'storePermission']);
    Route::delete('/api/permissions/{permission}', [PermissionsController::class, 'destroyPermission']);

    // Log inizio lavoro fasi di lavoro (solo admin)
    Route::get('/admin/acknowledgements', [WorkPhaseAcknowledgementController::class, 'index'])
        ->name('acknowledgements.index');
    Route::get('/api/work-phase-acknowledgements', [WorkPhaseAcknowledgementController::class, 'list'])
        ->name('acknowledgements.list');
    Route::get('/api/work-phase-acknowledgements/export', [WorkPhaseAcknowledgementController::class, 'export'])
        ->name('acknowledgements.export');
    Route::delete('/api/work-phase-acknowledgements/{acknowledgement}', [WorkPhaseAcknowledgementController::class, 'destroy'])
        ->name('acknowledgements.destroy');
});

// API routes
Route::middleware(['auth'])->group(function () {
    Route::get('/api/users', [ApiUserController::class, 'index']);
});

Route::get('/', function () {
    return redirect()->route('workphases.index');
})->middleware(['auth', 'verified']);

Route::get('/dashboard', function () {
    return redirect()->route('workphases.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/production-orders', [ProductionOrdersController::class, 'index'])->name('production-orders.index');
    Route::get('/api/production-orders/select-all', [ProductionOrdersController::class, 'selectAll'])->name('production-orders.select-all');
    Route::get('/api/production-orders', [ProductionOrdersController::class, 'list'])->name('production-orders.list');
});


Route::middleware('auth')->group(function () {
    // Pagina principale con Vue
    Route::get('/work-phases', [WorkPhaseController::class, 'index'])->name('workphases.index');

    // API per Vue: restituisce dati JSON
    Route::get('/api/work-phases', [WorkPhaseController::class, 'list'])->name('workphases.list');

    // API per esportare tutti i record filtrati (senza paginazione)
    Route::get('/api/work-phases/export', [WorkPhaseController::class, 'exportAll'])->name('workphases.export');
});

Route::middleware('auth')->group(function () {
    Route::get('/bill-of-materials', [BillOfMaterialsController::class, 'index'])->name('distinta-base.index');
    Route::get('/api/bill-of-materials', [BillOfMaterialsController::class, 'list'])->name('distinta-base.list');
    Route::put('/api/bom-parameter-values', [BillOfMaterialsController::class, 'updateParameters']);
    Route::get('/api/bom-parameter-values', [BillOfMaterialsController::class, 'getParameters']);
});

Route::middleware('auth')->group(function () {
    Route::get('/articles', [ArticleSearchController::class, 'index'])->name('articles.index');
    Route::redirect('/article-search', '/articles', 301);
    Route::get('/api/article-search', [ArticleSearchController::class, 'list'])->name('article-search.list');
    Route::get('/api/article-alerts', [ArticleAlertController::class, 'index'])->name('article-alerts.index');
    Route::post('/api/article-alerts', [ArticleAlertController::class, 'store'])->name('article-alerts.store');
    Route::put('/api/article-alerts/{alert}', [ArticleAlertController::class, 'update'])->name('article-alerts.update');
    Route::delete('/api/article-alerts/{alert}', [ArticleAlertController::class, 'destroy'])->name('article-alerts.destroy');
});

Route::middleware('auth')->group(function () {
    Route::post('/api/work-phases/assign', [WorkPhaseController::class, 'assign'])->name('workphases.assign');
});

// Rotta per la vista (Vue)
Route::middleware('auth')->group(function () {
    Route::get('/assigned-work-phases', [WorkPhaseAssignmentController::class, 'index'])
        ->name('assigned-work-phases.index');

    // API per restituire i dati JSON
    Route::get('/api/assigned-work-phases', [WorkPhaseAssignmentController::class, 'list'])
        ->name('assigned-work-phases.list');

    // API per esportare tutti i record filtrati (senza paginazione)
    Route::get('/api/assigned-work-phases/export', [WorkPhaseAssignmentController::class, 'exportAll'])
        ->name('assigned-work-phases.export');

    // API per rimuovere un'assegnazione
    Route::delete('/api/work-phase-assignments/{id}', [WorkPhaseAssignmentController::class, 'destroy'])
        ->name('work-phase-assignments.destroy');

    // API per aggiornare i parametri di una lavorazione
    Route::put('/api/work-phase-assignments/{id}/parameters', [WorkPhaseAssignmentController::class, 'updateParameters'])
        ->name('work-phase-assignments.update-parameters');

    // API per recuperare i parametri di un job/articolo
    Route::get('/api/job-parameter-values', [WorkPhaseAssignmentController::class, 'getParameters'])
        ->name('job-parameter-values.get');

    // API per verificare lo stato di inizio lavoro di una fase di lavoro
    Route::get('/api/work-phase-acknowledgements/status', [WorkPhaseAcknowledgementController::class, 'status'])
        ->name('acknowledgements.status');

    // API per registrare l'inizio lavoro di una fase di lavoro
    Route::post('/api/work-phase-acknowledgements', [WorkPhaseAcknowledgementController::class, 'store'])
        ->name('acknowledgements.store');
});

// Comunicazioni fasi di lavoro
Route::middleware('auth')->group(function () {
    // Pagina comunicazioni ricevute dall'utente
    Route::get('/communications', [CommunicationController::class, 'inbox'])
        ->name('communications.inbox');
    Route::get('/api/communications/inbox', [CommunicationController::class, 'inboxList'])
        ->name('communications.inbox-list');
    Route::get('/api/communications/unread-count', [CommunicationController::class, 'unreadCount'])
        ->name('communications.unread-count');
    Route::post('/api/communications/{communication}/read', [CommunicationController::class, 'markRead'])
        ->name('communications.mark-read');

    // Comunicazioni dalla modal Fase di Lavoro
    Route::get('/api/communications/work-phase', [CommunicationController::class, 'forWorkPhase'])
        ->name('communications.work-phase');
    Route::post('/api/communications', [CommunicationController::class, 'store'])
        ->name('communications.store');
    Route::put('/api/communications/{communication}', [CommunicationController::class, 'update'])
        ->name('communications.update');
    Route::delete('/api/communications/{communication}', [CommunicationController::class, 'destroy'])
        ->name('communications.destroy');
});

// Gestione comunicazioni (solo moderatori)
Route::middleware(['auth', 'moderator'])->group(function () {
    Route::get('/communications/manage', [CommunicationController::class, 'manage'])
        ->name('communications.manage');
    Route::get('/api/communications/manage', [CommunicationController::class, 'manageList'])
        ->name('communications.manage-list');
    Route::put('/api/communications/{communication}/recipients', [CommunicationController::class, 'assign'])
        ->name('communications.assign');
});

// Warehouse routes
Route::middleware('auth')->group(function () {
    Route::get('/warehouse', [WarehouseController::class, 'index'])
        ->name('warehouse.index');

    // API per restituire i dati JSON
    Route::get('/api/warehouse', [WarehouseController::class, 'list'])
        ->name('warehouse.list');

    // API per esportare tutte le posizioni filtrate (senza paginazione)
    Route::get('/api/warehouse/export', [WarehouseController::class, 'export'])
        ->name('warehouse.export');

    // API per ottenere i prodotti di una posizione
    Route::get('/api/warehouse/positions/{position}/products', [WarehouseController::class, 'getPositionProducts'])
        ->name('warehouse.position.products');

    // API per cercare la posizione di magazzino per ordine di produzione
    Route::get('/api/warehouse/position-by-order', [WarehouseController::class, 'getPositionByProductionOrder'])
        ->name('warehouse.position.by-order');

    // API per ricerca articolo da colata
    Route::get('/api/warehouse/heat-lookup', [WarehouseController::class, 'lookupHeat'])
        ->name('warehouse.heat-lookup');

    // API per creare una nuova posizione
    Route::post('/api/warehouse/positions', [WarehouseController::class, 'storePosition'])
        ->name('warehouse.position.store');

    // API per aggiornare il nome di una posizione
    Route::put('/api/warehouse/positions/{position}', [WarehouseController::class, 'updatePosition'])
        ->name('warehouse.position.update');

    // API per creare un nuovo elemento
    Route::post('/api/warehouse', [WarehouseController::class, 'store'])
        ->name('warehouse.store');

    // API per aggiornare un elemento
    Route::put('/api/warehouse/{warehouse}', [WarehouseController::class, 'update'])
        ->name('warehouse.update');

    // API per eliminare un elemento
    Route::delete('/api/warehouse/{warehouse}', [WarehouseController::class, 'destroy'])
        ->name('warehouse.destroy');

    Route::delete('/api/warehouse/positions/{position}', [WarehouseController::class, 'destroyPosition'])
        ->name('warehouse.position.destroy');

    // API per rimuovere le merci con ordini di produzione terminati (OPSTA = 'TE')
    Route::delete('/api/warehouse-remove-terminated', [WarehouseController::class, 'removeTerminated'])
        ->name('warehouse.remove-terminated');
});

// Sheets routes
Route::middleware('auth')->group(function () {
    Route::get('/sheets', [SheetsController::class, 'index'])
        ->name('sheets.index');

    Route::get('/api/sheets', [SheetsController::class, 'list'])
        ->name('sheets.list');

    // API per esportare tutte le merci filtrate (senza paginazione)
    Route::get('/api/sheets/export', [SheetsController::class, 'export'])
        ->name('sheets.export');

    Route::post('/api/sheets', [SheetsController::class, 'store'])
        ->name('sheets.store');

    Route::put('/api/sheets/{id}', [SheetsController::class, 'update'])
        ->name('sheets.update');

    Route::delete('/api/sheets/{id}', [SheetsController::class, 'destroy'])
        ->name('sheets.destroy');
});

// Processing Parameters routes
// Route::middleware('auth')->group(function () {
//     Route::get('/processing-parameters', [ProcessingParametersController::class, 'index'])
//         ->name('processing-parameters.index');
// });

// Work Parameters routes
Route::middleware('auth')->group(function () {
    Route::get('/settings/general', function () {
        return view('settings.general');
    })->name('general.edit');

    Route::get('/api/work-parameters', [WorkParameterController::class, 'index'])
        ->name('work-parameters.index');

    Route::post('/api/work-parameters', [WorkParameterController::class, 'store'])
        ->name('work-parameters.store');

    Route::put('/api/work-parameters/{workParameter}', [WorkParameterController::class, 'update'])
        ->name('work-parameters.update');

    Route::delete('/api/work-parameters/{workParameter}', [WorkParameterController::class, 'destroy'])
        ->name('work-parameters.destroy');

    Route::get('/api/file-path-settings', [FilePathSettingController::class, 'index'])
        ->name('file-path-settings.index');

    Route::put('/api/file-path-settings', [FilePathSettingController::class, 'update'])
        ->name('file-path-settings.update');

    Route::put('/api/file-path-settings/formatting', [FilePathSettingController::class, 'updateFormatting'])
        ->name('file-path-settings.update-formatting');

    Route::put('/api/file-path-settings/menu-link', [FilePathSettingController::class, 'updateMenuLink'])
        ->name('file-path-settings.update-menu-link');

    // Work Phase Images routes
    Route::get('/api/work-phase-images', [WorkPhaseImageController::class, 'index'])
        ->name('work-phase-images.index');
    Route::get('/api/article-images', [WorkPhaseImageController::class, 'byArticle'])
        ->name('article-images.index');

    Route::get('/api/work-phase-pdf/check', [WorkPhasePdfController::class, 'check'])
        ->name('work-phase-pdf.check');
    Route::get('/api/work-phase-pdf', [WorkPhasePdfController::class, 'show'])
        ->name('work-phase-pdf.show');

    Route::get('/work-phase-images/{workPhaseImage}/file', [WorkPhaseImageController::class, 'file'])
        ->name('work-phase-images.file');

    Route::post('/api/work-phase-images', [WorkPhaseImageController::class, 'store'])
        ->name('work-phase-images.store');

    Route::delete('/api/work-phase-images/{workPhaseImage}', [WorkPhaseImageController::class, 'destroy'])
        ->name('work-phase-images.destroy');

    // Non Conformity routes
    Route::get('/api/non-conformities', [NonConformityController::class, 'index'])
        ->name('non-conformities.index');
});
