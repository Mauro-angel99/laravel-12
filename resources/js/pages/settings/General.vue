<script setup lang="ts">
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { useModal } from '@/composables/useModal';
import { useWorkParameters, type WorkParameter } from '@/composables/useWorkParameters';

const props = defineProps<{ isAdmin?: boolean }>();

const { parameters, loading, fetchParameters, createParameter, updateParameter, deleteParameter } = useWorkParameters();
const { modalState, showSuccess, showError, closeModal } = useModal();

const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const selectedParameter = ref<WorkParameter | null>(null);
const formData = ref<{ name: string; fields: string[] }>({
    name: '',
    fields: []
});
const newFieldName = ref('');

interface FilePathSettings {
    pdf_path: string;
    opart_total_chars: number | null;
    opart_remove_before: number | null;
    opart_remove_after: number | null;
    heat_search: string | null;
    heat_replace: string | null;
    menu_link_name: string | null;
    menu_link_url: string | null;
}

interface Permission {
    id: number;
    name: string;
}

interface Role {
    id: number;
    name: string;
    permissions: Permission[];
}

const filePathSettings = ref<FilePathSettings>({
    pdf_path: '',
    opart_total_chars: null,
    opart_remove_before: null,
    opart_remove_after: null,
    heat_search: null,
    heat_replace: null,
    menu_link_name: null,
    menu_link_url: null,
});
const savingFilePaths = ref(false);
const savingMenuLink = ref(false);
const savingFormatting = ref(false);

// --- Aggiornamento applicazione ---
const updating = ref(false);
const updateResult = ref<{ success: boolean; message: string } | null>(null);
const updateOutput = ref<{ cmd: string; out: string }[]>([]);
const reloadPage = () => window.location.reload();

const runUpdate = async (): Promise<void> => {
    updating.value = true;
    updateResult.value = null;
    updateOutput.value = [];
    try {
        const res = await axios.post<{ success: boolean; message: string; output: { cmd: string; out: string }[] }>(
            '/settings/update',
            {},
            { timeout: 600000 }
        );
        updateResult.value = { success: res.data.success, message: res.data.message };
        updateOutput.value = res.data.output ?? [];
    } catch (error: any) {
        let msg = 'Errore sconosciuto';
        if (error.response) {
            msg = error.response.data?.message
                || `Errore HTTP ${error.response.status}: ${error.response.statusText}`;
        } else if (error.request) {
            msg = 'Nessuna risposta dal server (timeout o rete non raggiungibile)';
        } else {
            msg = error.message || msg;
        }
        updateResult.value = { success: false, message: msg };
        updateOutput.value = error.response?.data?.output ?? [];
    } finally {
        updating.value = false;
    }
};

const fetchFilePathSettings = async (): Promise<void> => {
    try {
        const res = await axios.get<FilePathSettings>('/api/file-path-settings');
        filePathSettings.value = {
            pdf_path: res.data?.pdf_path || '',
            opart_total_chars: res.data?.opart_total_chars ?? null,
            opart_remove_before: res.data?.opart_remove_before ?? null,
            opart_remove_after: res.data?.opart_remove_after ?? null,
            heat_search: res.data?.heat_search ?? null,
            heat_replace: res.data?.heat_replace ?? null,
            menu_link_name: res.data?.menu_link_name ?? null,
            menu_link_url: res.data?.menu_link_url ?? null,
        };
    } catch (error) {
        console.error(error);
        showError('Errore nel caricamento dei percorsi file');
    }
};

const openCreateModal = (): void => {
    formData.value = { name: '', fields: [] };
    newFieldName.value = '';
    showCreateModal.value = true;
};

const closeCreateModal = (): void => {
    showCreateModal.value = false;
};

const openEditModal = (parameter: WorkParameter): void => {
    selectedParameter.value = parameter;
    formData.value = { 
        name: parameter.name,
        fields: parameter.fields ? [...parameter.fields] : []
    };
    newFieldName.value = '';
    showEditModal.value = true;
};

const closeEditModal = (): void => {
    showEditModal.value = false;
    selectedParameter.value = null;
};

const addField = (): void => {
    if (newFieldName.value.trim()) {
        formData.value.fields.push(newFieldName.value.trim());
        newFieldName.value = '';
    } else {
        formData.value.fields.push('');
    }
};

const removeField = (index: number): void => {
    formData.value.fields.splice(index, 1);
};

const openDeleteModal = (parameter: WorkParameter): void => {
    selectedParameter.value = parameter;
    showDeleteModal.value = true;
};

const closeDeleteModal = (): void => {
    showDeleteModal.value = false;
    selectedParameter.value = null;
};

const saveParameter = async (): Promise<void> => {
    if (newFieldName.value.trim()) {
        formData.value.fields.push(newFieldName.value.trim());
        newFieldName.value = '';
    }
    try {
        await createParameter(formData.value);
        closeCreateModal();
        showSuccess('Parametro creato con successo');
    } catch (error: any) {
        const errorMessage = error.response?.data?.message || 'Errore durante il salvataggio';
        showError(errorMessage);
    }
};

const updateParameterHandler = async (): Promise<void> => {
    if (!selectedParameter.value) return;
    if (newFieldName.value.trim()) {
        formData.value.fields.push(newFieldName.value.trim());
        newFieldName.value = '';
    }
    try {
        await updateParameter(selectedParameter.value.id, formData.value);
        closeEditModal();
        showSuccess('Parametro aggiornato con successo');
    } catch (error: any) {
        const errorMessage = error.response?.data?.message || 'Errore durante l\'aggiornamento';
        showError(errorMessage);
    }
};

const deleteParameterHandler = async (): Promise<void> => {
    if (!selectedParameter.value) return;
    
    try {
        await deleteParameter(selectedParameter.value.id);
        closeDeleteModal();
        showSuccess('Parametro eliminato con successo');
    } catch (error: any) {
        const errorMessage = error.response?.data?.message || 'Errore durante l\'eliminazione';
        showError(errorMessage);
    }
};

const saveFilePathSettings = async (): Promise<void> => {
    savingFilePaths.value = true;
    try {
        const res = await axios.put('/api/file-path-settings', { pdf_path: filePathSettings.value.pdf_path });
        showSuccess(res.data.message || 'Percorsi aggiornati');
    } catch (error: any) {
        const errorMessage = error.response?.data?.message || 'Errore durante il salvataggio dei percorsi';
        showError(errorMessage);
    } finally {
        savingFilePaths.value = false;
    }
};

const saveFormattingSettings = async (): Promise<void> => {
    savingFormatting.value = true;
    try {
        const res = await axios.put('/api/file-path-settings/formatting', {
            opart_total_chars: filePathSettings.value.opart_total_chars,
            opart_remove_before: filePathSettings.value.opart_remove_before,
            opart_remove_after: filePathSettings.value.opart_remove_after,
            heat_search: filePathSettings.value.heat_search,
            heat_replace: filePathSettings.value.heat_replace,
        });
        showSuccess(res.data.message || 'Formattazione aggiornata');
    } catch (error: any) {
        const errorMessage = error.response?.data?.message || 'Errore durante il salvataggio della formattazione';
        showError(errorMessage);
    } finally {
        savingFormatting.value = false;
    }
};

const saveMenuLinkSettings = async (): Promise<void> => {
    savingMenuLink.value = true;
    try {
        // Stringhe vuote -> null: con entrambi i campi vuoti la voce sparisce dal menù.
        const res = await axios.put('/api/file-path-settings/menu-link', {
            menu_link_name: filePathSettings.value.menu_link_name?.trim() || null,
            menu_link_url: filePathSettings.value.menu_link_url?.trim() || null,
        });
        showSuccess(res.data.message || 'Link menù aggiornato');
        // La sidebar è renderizzata lato server: ricarico per mostrare la voce aggiornata.
        setTimeout(() => window.location.reload(), 800);
    } catch (error: any) {
        const errorMessage = error.response?.data?.message || 'Errore durante il salvataggio del link';
        showError(errorMessage);
    } finally {
        savingMenuLink.value = false;
    }
};

// --- Gestione Permessi ---
const roles = ref<Role[]>([]);
const permissions = ref<Permission[]>([]);
const loadingPermissions = ref(false);
const savingPermissions = ref(false);
const permissionMatrix = ref<Record<number, number[]>>({});
const showAddPermissionModal = ref(false);
const showAddRoleModal = ref(false);
const newPermissionName = ref('');
const newRoleName = ref('');
const deletingPermissionId = ref<number | null>(null);
const deletingRoleId = ref<number | null>(null);

const initMatrix = (): void => {
    const matrix: Record<number, number[]> = {};
    roles.value.forEach(role => {
        matrix[role.id] = role.permissions.map(p => p.id);
    });
    permissionMatrix.value = matrix;
};

const fetchRolesAndPermissions = async (): Promise<void> => {
    loadingPermissions.value = true;
    try {
        const res = await axios.get<{ roles: Role[]; permissions: Permission[] }>('/api/permissions');
        roles.value = res.data.roles;
        permissions.value = res.data.permissions;
        initMatrix();
    } catch (error: any) {
        showError('Errore nel caricamento dei permessi');
    } finally {
        loadingPermissions.value = false;
    }
};

const roleHasPermission = (roleId: number, permId: number): boolean => {
    return (permissionMatrix.value[roleId] ?? []).includes(permId);
};

const togglePermission = (roleId: number, permId: number): void => {
    if (!permissionMatrix.value[roleId]) {
        permissionMatrix.value[roleId] = [];
    }
    const arr = permissionMatrix.value[roleId];
    const idx = arr.indexOf(permId);
    if (idx >= 0) {
        arr.splice(idx, 1);
    } else {
        arr.push(permId);
    }
};

const saveAllPermissions = async (): Promise<void> => {
    savingPermissions.value = true;
    try {
        const promises = roles.value.map(role => {
            const permIds = permissionMatrix.value[role.id] ?? [];
            return axios.put(`/api/permissions/roles/${role.id}`, { permissions: permIds });
        });
        await Promise.all(promises);
        showSuccess('Permessi aggiornati con successo');
        await fetchRolesAndPermissions();
    } catch (error: any) {
        showError(error.response?.data?.message || 'Errore durante il salvataggio');
    } finally {
        savingPermissions.value = false;
    }
};

const saveNewPermission = async (): Promise<void> => {
    if (!newPermissionName.value.trim()) return;
    try {
        await axios.post('/api/permissions', { name: newPermissionName.value.trim() });
        showSuccess('Permesso creato con successo');
        newPermissionName.value = '';
        showAddPermissionModal.value = false;
        await fetchRolesAndPermissions();
    } catch (error: any) {
        showError(error.response?.data?.message || 'Errore durante la creazione del permesso');
    }
};

const confirmDeletePermission = async (perm: Permission): Promise<void> => {
    deletingPermissionId.value = perm.id;
    try {
        await axios.delete(`/api/permissions/${perm.id}`);
        showSuccess('Permesso eliminato con successo');
        await fetchRolesAndPermissions();
    } catch (error: any) {
        showError(error.response?.data?.message || 'Errore durante l\'eliminazione del permesso');
    } finally {
        deletingPermissionId.value = null;
    }
};

const saveNewRole = async (): Promise<void> => {
    if (!newRoleName.value.trim()) return;
    try {
        await axios.post('/api/permissions/roles', { name: newRoleName.value.trim() });
        showSuccess('Ruolo creato con successo');
        newRoleName.value = '';
        showAddRoleModal.value = false;
        await fetchRolesAndPermissions();
    } catch (error: any) {
        showError(error.response?.data?.message || 'Errore durante la creazione del ruolo');
    }
};

const confirmDeleteRole = async (role: Role): Promise<void> => {
    deletingRoleId.value = role.id;
    try {
        await axios.delete(`/api/permissions/roles/${role.id}`);
        showSuccess('Ruolo eliminato con successo');
        await fetchRolesAndPermissions();
    } catch (error: any) {
        showError(error.response?.data?.message || 'Errore durante l\'eliminazione del ruolo');
    } finally {
        deletingRoleId.value = null;
    }
};

// --- Manutenzione Magazzino ---
const showRemoveTerminatedModal = ref(false);
const isRemovingTerminated = ref(false);
const removeTerminatedResult = ref<{ success: boolean; message: string } | null>(null);

const removeTerminated = async (): Promise<void> => {
    isRemovingTerminated.value = true;
    showRemoveTerminatedModal.value = false;
    removeTerminatedResult.value = null;
    try {
        const res = await axios.delete<{ message: string }>('/api/warehouse-remove-terminated');
        removeTerminatedResult.value = { success: true, message: res.data.message || 'Merci terminate rimosse con successo' };
    } catch (error: any) {
        const msg = error.response?.data?.message || 'Errore durante la rimozione';
        removeTerminatedResult.value = { success: false, message: msg };
    } finally {
        isRemovingTerminated.value = false;
    }
};

onMounted(() => {
    fetchParameters();
    fetchFilePathSettings();
    if (props.isAdmin) {
        fetchRolesAndPermissions();
    }
});
</script>

<template>
  <!-- Blocco Link Menù -->
  <div class="bg-white shadow rounded-lg p-3 mb-6">
    <div class="mb-3">
      <h3 class="text-lg font-medium leading-6 text-gray-900">
        Link Menù
      </h3>
      <p class="mt-1 text-xs text-gray-500">
        Se compilati, nel menù laterale compare una voce che apre questo indirizzo in una nuova scheda. Lascia entrambi i campi vuoti per nasconderla.
      </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
          Nome link
        </label>
        <input
          v-model="filePathSettings.menu_link_name"
          type="text"
          maxlength="100"
          placeholder="es. Portale aziendale"
          class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
        />
      </div>
      <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
          URL
        </label>
        <input
          v-model="filePathSettings.menu_link_url"
          type="url"
          maxlength="500"
          placeholder="https://..."
          class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
        />
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <button
        type="button"
        @click.stop="saveMenuLinkSettings"
        :disabled="savingMenuLink"
        class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue disabled:opacity-60 disabled:cursor-not-allowed"
      >
        {{ savingMenuLink ? 'Salvataggio...' : 'Salva Link' }}
      </button>
    </div>
  </div>

  <div class="bg-white shadow rounded-lg p-3">
    <!-- Header con bottone Aggiungi -->
    <div class="mb-3 flex justify-between items-center">
      <h3 class="text-lg font-medium leading-6 text-gray-900">
        Parametri di Lavorazione
      </h3>
      <button
        @click="openCreateModal"
        class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue"
      >
        Aggiungi Lavorazione
      </button>
    </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr class="border-b border-gray-200">
                                <th class="px-3 py-2 text-left text-xs font-bold uppercase tracking-wider">Nome Parametro</th>
                                <th class="px-3 py-2 text-right text-xs font-bold uppercase tracking-wider">Azioni</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white">
                            <tr v-if="loading">
                                <td colspan="2" class="px-3 py-2 text-center text-xs text-gray-500">
                                    <div class="flex items-center justify-center">
                                        <svg class="animate-spin h-5 w-5 mr-3 text-gray-500" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        Caricamento...
                                    </div>
                                </td>
                            </tr>
                            <tr v-else-if="parameters.length === 0">
                                <td colspan="2" class="px-3 py-2 text-center">
                                    <div class="text-center py-12">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                        </svg>
                                        <h3 class="mt-2 text-xs font-medium text-gray-900">
                                            Nessun parametro creato
                                        </h3>
                                        <p class="mt-1 text-xs text-gray-500">
                                            Inizia creando un nuova Lavorazione.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-else
                                v-for="parameter in parameters"
                                :key="parameter.id"
                                class="hover:bg-gray-100 border-b border-gray-200 transition-colors"
                            >
                                <td class="px-3 py-2 whitespace-nowrap text-xs text-gray-900">
                                    {{ parameter.name }}
                                </td>
                                <td class="px-3 py-2 whitespace-nowrap text-right text-xs">
                                    <button
                                        @click="openEditModal(parameter)"
                                        class="text-white hover:text-white bg-copam-blue hover:bg-copam-blue-hover px-3 py-1 rounded-md text-sm font-medium transition duration-150 ease-in-out"
                                    >
                                        Modifica
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
    </div>

    <div class="bg-white shadow rounded-lg p-3 mt-6">
        <div class="mb-3 flex justify-between items-center">
            <div>
                <h3 class="text-lg font-medium leading-6 text-gray-900">
                    Percorso PDF
                </h3>
                <p class="mt-1 text-xs text-gray-500">
                    Imposta la cartella che contiene i PDF articoli. Su Windows conviene usare il percorso UNC invece della sola unità mappata.
                </p>
            </div>
        </div>

        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
            Cartella PDF articoli
        </label>
        <input
            v-model="filePathSettings.pdf_path"
            type="text"
            placeholder="\\\\FILESERVER\\Ufficio_Tecnico\\Archivio Tecnico\\Articoli"
            class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
        />

        <div class="mt-4 flex justify-end">
            <button
                type="button"
                @click.stop="saveFilePathSettings"
                :disabled="savingFilePaths"
                class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue disabled:opacity-60 disabled:cursor-not-allowed"
            >
                {{ savingFilePaths ? 'Salvataggio...' : 'Salva Percorso PDF' }}
            </button>
        </div>
    </div>

    <!-- Blocco Formattazione Codice Ord. Prod. -->
    <div class="bg-white shadow rounded-lg p-3 mt-6">
        <div class="mb-3 flex justify-between items-center">
            <h3 class="text-lg font-medium leading-6 text-gray-900">
                Formattazione "Codice Ord. Prod."
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                    N. caratteri codice formattato
                </label>
                <input
                    v-model.number="filePathSettings.opart_total_chars"
                    type="number"
                    min="0"
                    class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                />
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                    N. caratteri da rimuovere prima
                </label>
                <input
                    v-model.number="filePathSettings.opart_remove_before"
                    type="number"
                    min="0"
                    class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                />
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                    N. caratteri da rimuovere dopo
                </label>
                <input
                    v-model.number="filePathSettings.opart_remove_after"
                    type="number"
                    min="0"
                    class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                />
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <button
                type="button"
                @click.stop="saveFormattingSettings"
                :disabled="savingFormatting"
                class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue disabled:opacity-60 disabled:cursor-not-allowed"
            >
                {{ savingFormatting ? 'Salvataggio...' : 'Salva Formattazione' }}
            </button>
        </div>
    </div>

    <!-- Blocco Formattazione Colata -->
    <div class="bg-white shadow rounded-lg p-3 mt-6">
        <div class="mb-3 flex justify-between items-center">
            <h3 class="text-lg font-medium leading-6 text-gray-900">
                Formattazione "Colata"
            </h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Campo
                </label>
                <input
                    v-model="filePathSettings.heat_search"
                    type="text"
                    placeholder="Testo da cercare..."
                    class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                />
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                    Sostituisci con
                </label>
                <input
                    v-model="filePathSettings.heat_replace"
                    type="text"
                    placeholder="Testo sostitutivo..."
                    class="w-full px-3 py-2 text-xs border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                />
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <button
                type="button"
                @click.stop="saveFormattingSettings"
                :disabled="savingFormatting"
                class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue disabled:opacity-60 disabled:cursor-not-allowed"
            >
                {{ savingFormatting ? 'Salvataggio...' : 'Salva Formattazione' }}
            </button>
        </div>
    </div>

    <!-- Sezione Manutenzione Magazzino -->
    <div class="bg-white shadow rounded-lg p-3 mt-6">
        <div class="mb-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900">
                Manutenzione Magazzino
            </h3>
            <p class="mt-1 text-xs text-gray-500">
                Operazioni di pulizia dei dati del magazzino.
            </p>
        </div>

        <div class="flex items-center gap-4">
            <button
                type="button"
                @click="showRemoveTerminatedModal = true"
                :disabled="isRemovingTerminated"
                class="px-5 py-2 bg-red-600 text-white text-sm font-semibold rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:opacity-60 disabled:cursor-not-allowed flex items-center gap-2"
            >
                <svg v-if="isRemovingTerminated" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                {{ isRemovingTerminated ? 'Rimozione in corso...' : 'Rimuovi terminati' }}
            </button>
            <span class="text-xs text-gray-500">
                Elimina tutte le merci il cui ordine di produzione risulta terminato.
            </span>
        </div>

        <span v-if="removeTerminatedResult" :class="removeTerminatedResult.success ? 'text-green-700' : 'text-red-600'" class="mt-3 block text-sm font-medium">
            {{ removeTerminatedResult.message }}
        </span>
    </div>

    <!-- Sezione Aggiornamento Applicazione -->
    <div class="bg-white shadow rounded-lg p-3 mt-6">
        <div class="mb-3 flex justify-between items-center">
            <div>
                <h3 class="text-lg font-medium leading-6 text-gray-900">
                    Aggiornamento Applicazione
                </h3>
                <p class="mt-1 text-xs text-gray-500">
                    Scarica automaticamente le ultime modifiche, aggiorna il database e riavvia l'applicazione.
                </p>
            </div>
        </div>

        <div class="mt-4 flex items-center gap-4">
            <button
                type="button"
                @click="runUpdate"
                :disabled="updating"
                class="px-5 py-2 bg-green-600 text-white text-sm font-semibold rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 disabled:opacity-60 disabled:cursor-not-allowed flex items-center gap-2"
            >
                <svg v-if="updating" class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                {{ updating ? 'Aggiornamento in corso...' : 'Aggiorna' }}
            </button>

            <!-- Successo: messaggio + pulsante ricarica inline -->
            <template v-if="updateResult?.success">
                <span class="flex items-center gap-1.5 text-sm text-green-700 font-medium">
                    <svg class="h-4 w-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Aggiornamento completato, ricaricare la pagina.
                </span>
                <button @click="reloadPage" class="px-3 py-1.5 bg-green-600 text-white text-xs font-semibold rounded-md hover:bg-green-700">
                    Ricarica
                </button>
            </template>

            <!-- Errore -->
            <span v-if="updateResult && !updateResult.success" class="text-red-600 text-sm font-medium">
                {{ updateResult.message }}
            </span>
        </div>

        <!-- Log di output -->
        <div v-if="updateOutput.length > 0" class="mt-4">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">Log operazioni</h4>
            <div class="bg-gray-900 rounded-md p-3 overflow-x-auto max-h-60 overflow-y-auto">
                <div v-for="(step, i) in updateOutput" :key="i" class="mb-2">
                    <span class="text-green-400 text-xs font-mono font-bold">$ {{ step.cmd }}</span>
                    <pre v-if="step.out" class="text-gray-300 text-xs font-mono whitespace-pre-wrap mt-0.5">{{ step.out }}</pre>
                </div>
            </div>
        </div>
    </div>

    <!-- Sezione Gestione Permessi (solo admin) -->
    <div v-if="false" class="bg-white shadow rounded-lg p-3 mt-6">
        <div class="mb-3 flex justify-between items-center">
            <div>
                <h3 class="text-lg font-medium leading-6 text-gray-900">Gestione Permessi</h3>
                <p class="mt-1 text-xs text-gray-500">
                    Assegna i permessi ai ruoli. Le modifiche si applicano al prossimo accesso degli utenti.
                </p>
            </div>
            <div class="flex gap-2">
                <button
                    @click="showAddRoleModal = true"
                    class="px-3 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200 focus:outline-none border border-gray-300"
                >
                    + Ruolo
                </button>
                <button
                    @click="showAddPermissionModal = true"
                    class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue"
                >
                    + Permesso
                </button>
            </div>
        </div>

        <div v-if="loadingPermissions" class="flex items-center justify-center py-8">
            <svg class="animate-spin h-5 w-5 mr-2 text-gray-400" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-xs text-gray-500">Caricamento...</span>
        </div>

        <div v-else-if="permissions.length === 0 && roles.length === 0" class="text-center py-8">
            <p class="text-xs text-gray-500">Nessun permesso o ruolo definito. Inizia aggiungendo un permesso e un ruolo.</p>
        </div>

        <div v-else class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50">
                        <th class="px-3 py-2 text-left text-xs font-bold uppercase tracking-wider text-gray-700 min-w-[160px]">
                            Permesso
                        </th>
                        <th
                            v-for="role in roles"
                            :key="role.id"
                            class="px-3 py-2 text-center text-xs font-bold uppercase tracking-wider text-gray-700 min-w-[100px]"
                        >
                            <div class="flex flex-col items-center gap-1">
                                <span class="capitalize">{{ role.name }}</span>
                                <button
                                    @click="confirmDeleteRole(role)"
                                    :disabled="deletingRoleId === role.id"
                                    class="text-red-400 hover:text-red-600 disabled:opacity-40"
                                    title="Elimina ruolo"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </th>
                        <th class="px-3 py-2 text-right text-xs font-bold uppercase tracking-wider text-gray-700">
                            Azioni
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <tr v-if="permissions.length === 0">
                        <td :colspan="roles.length + 2" class="px-3 py-4 text-center text-xs text-gray-400">
                            Nessun permesso creato
                        </td>
                    </tr>
                    <tr
                        v-else
                        v-for="perm in permissions"
                        :key="perm.id"
                        class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                    >
                        <td class="px-3 py-2 text-gray-900 font-medium">{{ perm.name }}</td>
                        <td
                            v-for="role in roles"
                            :key="role.id"
                            class="px-3 py-2 text-center"
                        >
                            <input
                                type="checkbox"
                                :checked="roleHasPermission(role.id, perm.id)"
                                @change="togglePermission(role.id, perm.id)"
                                class="h-4 w-4 rounded border-gray-300 cursor-pointer"
                            />
                        </td>
                        <td class="px-3 py-2 text-right">
                            <button
                                @click="confirmDeletePermission(perm)"
                                :disabled="deletingPermissionId === perm.id"
                                class="inline-flex items-center gap-1 text-red-500 hover:text-red-700 text-xs font-medium disabled:opacity-40"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                Elimina
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="!loadingPermissions && (permissions.length > 0 || roles.length > 0)" class="mt-4 flex justify-end">
            <button
                type="button"
                @click="saveAllPermissions"
                :disabled="savingPermissions"
                class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue disabled:opacity-60 disabled:cursor-not-allowed"
            >
                {{ savingPermissions ? 'Salvataggio...' : 'Salva Permessi' }}
            </button>
        </div>
    </div>

    <!-- Modal Aggiungi Permesso -->
    <div v-if="showAddPermissionModal" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" @click="showAddPermissionModal = false"></div>
            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-sm sm:w-full sm:p-6">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Nuovo Permesso</h3>
                <form @submit.prevent="saveNewPermission" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome permesso *</label>
                        <input
                            v-model="newPermissionName"
                            type="text"
                            required
                            placeholder="es. gestione magazzino"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue text-sm"
                        />
                    </div>
                    <div class="flex justify-end space-x-3 pt-2">
                        <button
                            type="button"
                            @click="showAddPermissionModal = false"
                            class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300"
                        >
                            Annulla
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90"
                        >
                            Crea
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Aggiungi Ruolo -->
    <div v-if="showAddRoleModal" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" @click="showAddRoleModal = false"></div>
            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-sm sm:w-full sm:p-6">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Nuovo Ruolo</h3>
                <form @submit.prevent="saveNewRole" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome ruolo *</label>
                        <input
                            v-model="newRoleName"
                            type="text"
                            required
                            placeholder="es. supervisore"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue text-sm"
                        />
                    </div>
                    <div class="flex justify-end space-x-3 pt-2">
                        <button
                            type="button"
                            @click="showAddRoleModal = false"
                            class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300"
                        >
                            Annulla
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90"
                        >
                            Crea
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Conferma Rimozione Terminati -->
    <div v-if="showRemoveTerminatedModal" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75"></div>
            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">Rimuovi terminati</h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500">
                                Verranno eliminate tutte le merci il cui ordine di produzione risulta terminato. Questa azione non può essere annullata.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-2">
                    <button
                        type="button"
                        @click="removeTerminated"
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm"
                    >
                        Rimuovi
                    </button>
                    <button
                        type="button"
                        @click="showRemoveTerminatedModal = false"
                        class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-copam-blue sm:mt-0 sm:w-auto sm:text-sm"
                    >
                        Annulla
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Crea Parametro -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" @click="closeCreateModal"></div>

            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">
                    Nuova Lavorazione
                </h3>

                <form @submit.prevent="saveParameter" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome *</label>
                        <input
                            v-model="formData.name"
                            type="text"
                            required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                        />
                    </div>

                    <!-- Sezione Campi Dinamici -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Campi del Parametro</label>
                        
                        <!-- Lista campi esistenti -->
                        <div v-if="formData.fields.length > 0" class="space-y-2 mb-3">
                            <div
                                v-for="(field, index) in formData.fields"
                                :key="index"
                                class="flex items-center gap-2"
                            >
                                <input
                                    v-model="formData.fields[index]"
                                    type="text"
                                    class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                                />
                                <button
                                    type="button"
                                    @click="removeField(index)"
                                    class="p-2 text-red-600 hover:text-red-800"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Aggiungi nuovo campo -->
                        <div class="flex gap-2">
                            <input
                                v-model="newFieldName"
                                type="text"
                                placeholder="Nome del campo"
                                @keypress.enter.prevent="addField"
                                class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                            />
                            <button
                                type="button"
                                @click="addField"
                                class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700 focus:outline-none"
                            >
                                +
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4">
                        <button
                            type="button"
                            @click="closeCreateModal"
                            class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300"
                        >
                            Annulla
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700"
                        >
                            Salva
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifica Parametro -->
    <div v-if="showEditModal" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" @click="closeEditModal"></div>
            
            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">
                    Modifica Parametro
                </h3>
                
                <form @submit.prevent="updateParameterHandler" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nome *</label>
                        <input
                            v-model="formData.name"
                            type="text"
                            required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                        />
                    </div>

                    <!-- Sezione Campi Dinamici -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Campi del Parametro</label>
                        
                        <!-- Lista campi esistenti -->
                        <div v-if="formData.fields.length > 0" class="space-y-2 mb-3">
                            <div
                                v-for="(field, index) in formData.fields"
                                :key="index"
                                class="flex items-center gap-2"
                            >
                                <input
                                    v-model="formData.fields[index]"
                                    type="text"
                                    class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                                />
                                <button
                                    type="button"
                                    @click="removeField(index)"
                                    class="p-2 text-red-600 hover:text-red-800"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Aggiungi nuovo campo -->
                        <div class="flex gap-2">
                            <input
                                v-model="newFieldName"
                                type="text"
                                placeholder="Nome del campo"
                                @keypress.enter.prevent="addField"
                                class="flex-1 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"
                            />
                            <button
                                type="button"
                                @click="addField"
                                class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700 focus:outline-none"
                            >
                                +
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col space-y-2 pt-4">
                        <button
                            type="submit"
                            class="w-full px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-md hover:bg-copam-blue/90"
                        >
                            Salva modifiche
                        </button>
                        <button
                            type="button"
                            @click="openDeleteModal(selectedParameter)"
                            class="w-full px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-md hover:bg-red-700"
                        >
                            Elimina
                        </button>
                        <button
                            type="button"
                            @click="closeEditModal"
                            class="w-full px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300"
                        >
                            Chiudi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Conferma Eliminazione -->
    <div v-if="showDeleteModal" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" @click="closeDeleteModal"></div>
            
            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                        <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            Conferma Eliminazione
                        </h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500">
                                Sei sicuro di voler eliminare questo parametro? Questa azione non può essere annullata.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
                    <button
                        @click="deleteParameterHandler"
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm"
                    >
                        Elimina
                    </button>
                    <button
                        @click="closeDeleteModal"
                        class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:w-auto sm:text-sm"
                    >
                        Annulla
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Messaggio -->
    <div v-if="modalState.show" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" @click="closeModal"></div>
            
            <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-sm sm:w-full sm:p-6">
                <div>
                    <div :class="[
                        'mx-auto flex items-center justify-center h-12 w-12 rounded-full',
                        modalState.type === 'success' ? 'bg-green-100' : 'bg-red-100'
                    ]">
                        <svg v-if="modalState.type === 'success'" class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <svg v-else class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </div>
                    <div class="mt-3 text-center">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            {{ modalState.title }}
                        </h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500">
                                {{ modalState.message }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="mt-5">
                    <button
                        @click="closeModal"
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-copam-blue text-base font-medium text-white hover:bg-copam-blue/90 focus:outline-none"
                    >
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
