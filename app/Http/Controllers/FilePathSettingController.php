<?php

namespace App\Http\Controllers;

use App\Models\FilePathSetting;
use App\Http\Requests\UpdateFilePathSettingsRequest;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FilePathSettingController extends Controller
{
    public function __construct(
        private AuditLogger $auditLogger
    ) {}

    /**
     * Display the file path settings.
     */
    public function index(): JsonResponse
    {
        try {
            $setting = FilePathSetting::first();

            return response()->json($setting ?? [
                'pdf_path' => '',
                'opart_total_chars' => null,
                'opart_remove_before' => null,
                'opart_remove_after' => null,
                'heat_search' => null,
                'heat_replace' => null,
                'menu_link_name' => null,
                'menu_link_url' => null,
            ]);
        } catch (\Exception $e) {
            Log::error('File path settings fetch error', ['error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Errore nel caricamento delle impostazioni'
            ], 500);
        }
    }

    /**
     * Update the file path settings.
     */
    public function update(UpdateFilePathSettingsRequest $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $validated = $request->validated();
            $setting = FilePathSetting::first();

            if (!$setting) {
                $setting = FilePathSetting::create($validated);
                $action = 'created';
            } else {
                $setting->update($validated);
                $action = 'updated';
            }

            $this->auditLogger->logSecurity("File path settings {$action}", [
                'settings' => $validated
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Impostazioni aggiornate con successo',
                'data' => $setting,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            $this->auditLogger->logCritical('File path settings update failed', [
                'error' => $e->getMessage(),
                'data' => $request->validated()
            ]);

            return response()->json([
                'error' => 'Errore durante l\'aggiornamento dei percorsi'
            ], 500);
        }
    }

    /**
     * Update only formatting settings.
     */
    public function updateFormatting(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opart_total_chars'  => ['nullable', 'integer', 'min:0'],
            'opart_remove_before' => ['nullable', 'integer', 'min:0'],
            'opart_remove_after'  => ['nullable', 'integer', 'min:0'],
            'heat_search'  => ['nullable', 'string', 'max:100'],
            'heat_replace' => ['nullable', 'string', 'max:100'],
        ]);

        DB::beginTransaction();

        try {
            $setting = FilePathSetting::first();

            if (!$setting) {
                $setting = FilePathSetting::create($validated);
            } else {
                $setting->update($validated);
            }

            $this->auditLogger->logSecurity('Formatting settings updated', ['settings' => $validated]);

            DB::commit();

            return response()->json([
                'message' => 'Formattazione aggiornata con successo',
                'data' => $setting,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Formatting settings update failed', ['error' => $e->getMessage()]);

            return response()->json([
                'error' => 'Errore durante l\'aggiornamento della formattazione'
            ], 500);
        }
    }

    /**
     * Update the custom sidebar menu link (name + URL).
     */
    public function updateMenuLink(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasRole('admin'), 403);

        $validated = $request->validate([
            'menu_link_name' => ['nullable', 'string', 'max:100', 'required_with:menu_link_url'],
            'menu_link_url'  => ['nullable', 'url:http,https', 'max:500', 'required_with:menu_link_name'],
        ], [
            'menu_link_name.required_with' => 'Inserisci il nome del link',
            'menu_link_url.required_with' => "Inserisci l'URL del link",
            'menu_link_url.url' => "L'URL deve iniziare con http:// o https://",
        ]);

        try {
            $setting = FilePathSetting::first();

            if (!$setting) {
                $setting = FilePathSetting::create($validated);
            } else {
                $setting->update($validated);
            }

            $this->auditLogger->logSecurity('Menu link settings updated', ['settings' => $validated]);

            return response()->json([
                'message' => 'Link menù aggiornato con successo',
                'data' => $setting,
            ]);
        } catch (\Exception $e) {
            Log::error('Menu link settings update failed', ['error' => $e->getMessage()]);

            return response()->json([
                'error' => "Errore durante l'aggiornamento del link menù"
            ], 500);
        }
    }
}
