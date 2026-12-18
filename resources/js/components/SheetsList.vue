<script setup>
import { ref, onMounted, watch } from 'vue'
import axios from 'axios'
import * as XLSX from 'xlsx'

const items = ref([])
const loading = ref(false)
const currentPage = ref(1)
const pagination = ref({
  current_page: 1,
  per_page: 20,
  total: 0,
  last_page: 1,
  from: 0,
  to: 0,
})

// --- Formattazione "Colata" (da impostazioni generali) ---
const heatFormatSettings = ref({ heat_search: null, heat_replace: null })

const formatHeat = (value) => {
  if (!value) return value
  const { heat_search, heat_replace } = heatFormatSettings.value
  if (!heat_search) return value
  return value.replaceAll(heat_search, heat_replace || '')
}

const searchQuery = ref('')

// --- Modal aggiungi merce ---
const showAddModal = ref(false)
const isSaving = ref(false)
const addForm = ref({ pending: false, heat: '', quantity: null, pending_code: '', position: '', product_code: '', production_order: '', format: '' })
const isLoadingHeat = ref(false)
const filterPending = ref(false)

// --- Messaggio ---
const messageModal = ref({ show: false, type: 'success', title: '', message: '' })

const showMessageModal = (type, title, message) => {
  messageModal.value = { show: true, type, title, message }
}
const closeMessageModal = () => {
  messageModal.value.show = false
}

// --- Fetch ---
const fetchItems = async (page = 1) => {
  loading.value = true
  try {
    const res = await axios.get('/api/sheets', {
      params: { page, search: searchQuery.value, pending: filterPending.value ? 1 : 0 },
    })
    items.value = res.data.data
    pagination.value = res.data.pagination
    currentPage.value = page
  } catch {
    showMessageModal('error', 'Errore', 'Errore nel caricamento delle lamiere.')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => fetchItems(1)

// --- Esportazione XLSX ---
const exportLoading = ref(false)

const exportExcel = async () => {
  exportLoading.value = true
  try {
    const res = await axios.get('/api/sheets/export', {
      params: { search: searchQuery.value, pending: filterPending.value ? 1 : 0 },
    })
    const records = res.data.data
    if (!records.length) return

    const columns = [
      { label: 'Codice Merce',  fmt: (r) => r.product_code ?? '' },
      { label: 'Colata',        fmt: (r) => r.heat ?? '' },
      { label: 'Quantità',      fmt: (r) => r.quantity ?? '' },
      { label: 'Posizione',     fmt: (r) => r.position ?? '' },
      { label: 'Ord. Prod.',    fmt: (r) => r.production_order ?? '' },
      { label: 'Formato',       fmt: (r) => r.format ?? '' },
      { label: 'In Attesa',     fmt: (r) => (r.pending ? 'Sì' : 'No') },
      { label: 'Codice Attesa', fmt: (r) => r.pending_code ?? '' },
      { label: 'Iniziato',      fmt: (r) => (r.started ? 'Sì' : 'No') },
    ]

    const rows = records.map(r => {
      const obj = {}
      columns.forEach(c => { obj[c.label] = c.fmt(r) })
      return obj
    })

    const ws = XLSX.utils.json_to_sheet(rows, { header: columns.map(c => c.label) })

    ws['!cols'] = columns.map(c => {
      const maxLen = Math.max(c.label.length, ...records.map(r => String(c.fmt(r) ?? '').length))
      return { wch: Math.min(maxLen + 2, 60) }
    })

    const headerStyle = {
      font: { bold: true, color: { rgb: 'FFFFFF' } },
      fill: { fgColor: { rgb: '1E3A5F' } },
      alignment: { horizontal: 'center', vertical: 'center' },
      border: { bottom: { style: 'thin', color: { rgb: 'CCCCCC' } }, right: { style: 'thin', color: { rgb: 'CCCCCC' } } },
    }
    columns.forEach((_, i) => {
      const cellRef = XLSX.utils.encode_cell({ r: 0, c: i })
      if (ws[cellRef]) ws[cellRef].s = headerStyle
    })

    const wb = XLSX.utils.book_new()
    XLSX.utils.book_append_sheet(wb, ws, 'Lamiere')
    XLSX.writeFile(wb, `lamiere_${new Date().toISOString().slice(0, 10)}.xlsx`)
  } catch {
    showMessageModal('error', 'Errore', 'Errore durante l\'esportazione.')
  } finally {
    exportLoading.value = false
  }
}

const goToPage = (page) => {
  if (page >= 1 && page <= pagination.value.last_page) fetchItems(page)
}

// --- Modifica merce ---
const showEditModal = ref(false)
const showDeleteModal = ref(false)
const editingItem = ref(null)
const editForm = ref({ pending: false, pending_code: '', heat: '', quantity: null, product_code: '', position: '', production_order: '', format: '', started: false })

const openEditModal = (item) => {
  editingItem.value = item
  editForm.value = {
    pending: item.pending ?? false,
    pending_code: item.pending_code || '',
    heat: item.heat || '',
    quantity: item.quantity ?? null,
    product_code: item.product_code || '',
    position: item.position || '',
    production_order: item.production_order || '',
    format: item.format || '',
    started: item.started ?? false,
  }
  showEditModal.value = true
}

const closeEditModal = () => {
  showEditModal.value = false
  showDeleteModal.value = false
  editingItem.value = null
}

const openDeleteModal = () => { showDeleteModal.value = true }
const closeDeleteModal = () => { showDeleteModal.value = false }

const updateItem = async () => {
  isSaving.value = true
  try {
    const res = await axios.put(`/api/sheets/${editingItem.value.id}`, {
      ...editForm.value,
      heat: formatHeat(editForm.value.heat),
    })
    closeEditModal()
    showMessageModal('success', 'Successo', res.data.message || 'Merce aggiornata con successo.')
    await fetchItems(currentPage.value)
  } catch (error) {
    const msg = error.response?.data?.message || 'Errore durante l\'aggiornamento.'
    showMessageModal('error', 'Errore', msg)
  } finally {
    isSaving.value = false
  }
}

const deleteItem = async () => {
  closeDeleteModal()
  try {
    const res = await axios.delete(`/api/sheets/${editingItem.value.id}`)
    closeEditModal()
    showMessageModal('success', 'Successo', res.data.message || 'Merce eliminata con successo.')
    await fetchItems(currentPage.value)
  } catch (error) {
    const msg = error.response?.data?.message || 'Errore durante l\'eliminazione.'
    showMessageModal('error', 'Errore', msg)
  }
}

// --- Aggiungi merce ---
const openAddModal = () => {
  addForm.value = { pending: false, heat: '', quantity: null, pending_code: '', position: '', product_code: '', production_order: '', format: '' }
  showAddModal.value = true
}

const closeAddModal = () => {
  showAddModal.value = false
}

const saveItem = async () => {
  isSaving.value = true
  try {
    const res = await axios.post('/api/sheets', {
      ...addForm.value,
      heat: formatHeat(addForm.value.heat),
    })
    closeAddModal()
    showMessageModal('success', 'Successo', res.data.message || 'Merce aggiunta con successo.')
    await fetchItems(currentPage.value)
  } catch (error) {
    const msg = error.response?.data?.message || 'Errore durante il salvataggio.'
    showMessageModal('error', 'Errore', msg)
  } finally {
    isSaving.value = false
  }
}

onMounted(async () => {
  fetchItems()
  try {
    const res = await axios.get('/api/file-path-settings')
    heatFormatSettings.value = {
      heat_search: res.data?.heat_search ?? null,
      heat_replace: res.data?.heat_replace ?? null,
    }
  } catch (e) {
    console.error('Errore caricamento impostazioni formattazione', e)
  }
})

let heatLookupTimer = null
const lookupHeat = async (val, form) => {
  const formatted = formatHeat(val)
  if (!formatted) return
  isLoadingHeat.value = true
  try {
    const res = await axios.get('/api/warehouse/heat-lookup', { params: { cddet: formatted } })
    if (res.data.cdart != null) form.product_code = res.data.cdart ?? ''
    if (res.data.cdfmt != null) form.format = res.data.cdfmt ?? ''
  } catch { /* fallback silenzioso */ } finally {
    isLoadingHeat.value = false
  }
}
watch(() => editForm.value.heat, (v) => { clearTimeout(heatLookupTimer); heatLookupTimer = setTimeout(() => lookupHeat(v, editForm.value), 400) })
watch(() => addForm.value.heat, (v) => { clearTimeout(heatLookupTimer); heatLookupTimer = setTimeout(() => lookupHeat(v, addForm.value), 400) })
</script>

<template>
  <div class="space-y-3">

    <!-- Header card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
      <!-- Titolo barra -->
      <div class="bg-copam-blue px-4 py-2.5 flex items-center gap-2">
        <svg class="w-4 h-4 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
        </svg>
        <span class="text-sm font-semibold text-white">Lamiere</span>
      </div>

      <!-- Toolbar: bottone + ricerca -->
      <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-3">
        <button
          @click="openAddModal"
          class="inline-flex items-center gap-2 px-4 py-2 bg-copam-blue text-white text-sm font-medium rounded-lg hover:bg-copam-blue/90 focus:outline-none focus:ring-2 focus:ring-copam-blue transition-colors w-full sm:w-auto justify-center"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
          </svg>
          Aggiungi Merce
        </button>

        <label class="flex items-center gap-2 cursor-pointer select-none">
          <input
            v-model="filterPending"
            @change="fetchItems(1)"
            type="checkbox"
            class="sr-only peer"
          />
          <div class="relative w-10 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-copam-blue"></div>
          <span class="text-sm text-gray-700 font-medium">In Attesa</span>
        </label>

        <button
          @click="exportExcel"
          :disabled="exportLoading || pagination.total === 0"
          class="hidden sm:inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold shadow transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
        >
          <svg v-if="exportLoading" class="animate-spin h-4 w-4" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
          </svg>
          {{ exportLoading ? 'Esportazione...' : 'Esporta XLSX' }}
          <span v-if="!exportLoading && pagination.total > 0" class="bg-emerald-900 text-white text-xs rounded-full px-1.5 py-0.5">{{ pagination.total }}</span>
        </button>

        <div class="sm:ml-auto sm:max-w-md w-full">
          <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"
              fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input
              v-model="searchQuery"
              @input="handleSearch"
              type="text"
              placeholder="Cerca per codice merce..."
              class="w-full pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-transparent bg-gray-50"
            />
          </div>
        </div>
      </div>

      <!-- Tabella -->
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-copam-blue text-white">
              <th class="px-4 py-2.5 text-left font-semibold uppercase tracking-wider text-xs border-r border-blue-400/40">
                Codice Merce
              </th>
              <th class="px-4 py-2.5 text-left font-semibold uppercase tracking-wider text-xs border-r border-blue-400/40">
                Posizione
              </th>
              <th class="px-4 py-2.5 text-left font-semibold uppercase tracking-wider text-xs border-r border-blue-400/40">
                Formato
              </th>
              <th class="px-4 py-2.5 text-right font-semibold uppercase tracking-wider text-xs border-r border-blue-400/40">
                Quantità
              </th>
              <th class="px-4 py-2.5 text-left font-semibold uppercase tracking-wider text-xs">
                Iniziato
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <!-- Loading -->
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-10 text-center text-gray-400">
                <svg class="animate-spin h-6 w-6 text-copam-blue mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                </svg>
                Caricamento...
              </td>
            </tr>
            <!-- Nessun risultato -->
            <tr v-else-if="!items.length">
              <td colspan="5" class="px-4 py-16 text-center text-gray-400 text-sm">
                Nessuna merce trovata.
              </td>
            </tr>
            <!-- Righe dati -->
            <tr
              v-else
              v-for="(item, index) in items"
              :key="item.id"
              @click="openEditModal(item)"
              class="cursor-pointer"
              :class="[
                index % 2 === 0 ? 'bg-white hover:bg-blue-50' : 'bg-gray-50/60 hover:bg-blue-50',
              ]"
            >
              <td class="px-4 py-2.5 whitespace-nowrap font-medium text-gray-800 border-r border-gray-100">
                {{ item.product_code || '&mdash;' }}
              </td>
              <td class="px-4 py-2.5 text-gray-600 border-r border-gray-100">
                {{ item.position || '&mdash;' }}
              </td>
              <td class="px-4 py-2.5 text-gray-600 border-r border-gray-100">
                {{ item.format || '&mdash;' }}
              </td>
              <td class="px-4 py-2.5 text-right tabular-nums text-gray-600 border-r border-gray-100">
                {{ item.quantity ?? '&mdash;' }}
              </td>
              <td class="px-4 py-2.5">
                <span v-if="item.started" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Sì</span>
                <span v-else class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-500">No</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginazione -->
      <div class="border-t border-gray-100 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-gray-50/50">
        <p class="text-xs text-gray-500">
          Mostrando
          <span class="font-medium text-gray-700">{{ pagination.from }}</span>
          &ndash;
          <span class="font-medium text-gray-700">{{ pagination.to }}</span>
          di
          <span class="font-medium text-gray-700">{{ pagination.total }}</span>
          merci
        </p>
        <div class="flex items-center gap-1">
          <button
            @click="goToPage(1)"
            :disabled="currentPage === 1"
            class="px-2 py-1 text-xs rounded border border-gray-200 bg-white text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
          >&laquo;</button>
          <button
            @click="goToPage(currentPage - 1)"
            :disabled="currentPage === 1"
            class="px-2 py-1 text-xs rounded border border-gray-200 bg-white text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
          >&lsaquo; Prec.</button>
          <span class="px-3 py-1 text-xs bg-copam-blue text-white rounded font-medium">
            {{ currentPage }} / {{ pagination.last_page }}
          </span>
          <button
            @click="goToPage(currentPage + 1)"
            :disabled="currentPage === pagination.last_page"
            class="px-2 py-1 text-xs rounded border border-gray-200 bg-white text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
          >Succ. &rsaquo;</button>
          <button
            @click="goToPage(pagination.last_page)"
            :disabled="currentPage === pagination.last_page"
            class="px-2 py-1 text-xs rounded border border-gray-200 bg-white text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
          >&raquo;</button>
        </div>
      </div>
    </div>

    <!-- Modal Aggiungi Merce -->
    <div v-if="showAddModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
          <!-- Header -->
          <div class="bg-copam-blue px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Aggiungi Nuova Merce</h3>
            <button @click="closeAddModal" class="text-white/70 hover:text-white transition-colors">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>
          <!-- Body -->
          <form @submit.prevent="saveItem" class="px-6 py-5 space-y-4">
            <div class="flex items-center gap-3">
              <label class="flex items-center gap-2 cursor-pointer select-none">
                <input v-model="addForm.pending" type="checkbox" class="sr-only peer"/>
                <div class="relative w-10 h-5 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-copam-blue"></div>
                <span class="text-sm font-medium text-gray-700">In Attesa</span>
              </label>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Colata</label>
              <div class="relative">
                <input v-model="addForm.heat" type="text"
                  class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue pr-8"/>
                <svg v-if="isLoadingHeat" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-copam-blue animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Quantità</label>
              <input v-model.number="addForm.quantity" type="number" min="0" step="1"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Codice Attesa</label>
              <input v-model="addForm.pending_code" type="text" :disabled="!addForm.pending"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue disabled:bg-gray-100 disabled:cursor-not-allowed"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
                Posizione {{ !addForm.pending ? '*' : '' }}
              </label>
              <input v-model="addForm.position" type="text" :required="!addForm.pending" :disabled="addForm.pending"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue disabled:bg-gray-100 disabled:cursor-not-allowed"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Codice Merce</label>
              <input v-model="addForm.product_code" type="text"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Ord. Prod.</label>
              <input v-model="addForm.production_order" type="text"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div class="flex gap-3">
              <div class="flex-1">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Formato</label>
                <input v-model="addForm.format" type="text"
                  class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
              </div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
              <button type="button" @click="closeAddModal"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Annulla
              </button>
              <button type="submit" :disabled="isSaving"
                class="px-4 py-2 text-sm font-medium text-white bg-copam-blue rounded-lg hover:bg-copam-blue/90 transition-colors focus:outline-none focus:ring-2 focus:ring-copam-blue disabled:opacity-50 disabled:cursor-not-allowed">
                Salva
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal Modifica Merce -->
    <div v-if="showEditModal" class="fixed inset-0 z-[60] overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
          <!-- Header -->
          <div class="bg-copam-blue px-6 py-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">Modifica Merce</h3>
            <button @click="closeEditModal" class="text-white/70 hover:text-white transition-colors">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>
          <!-- Body -->
          <form @submit.prevent="updateItem" class="px-6 py-5 space-y-4">
            <div class="flex items-center gap-3">
              <label class="flex items-center gap-2 cursor-pointer select-none">
                <input v-model="editForm.started" type="checkbox" class="sr-only peer"/>
                <div class="relative w-10 h-5 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-copam-blue"></div>
                <span class="text-sm font-medium text-gray-700">Iniziato</span>
              </label>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Colata</label>
              <div class="relative">
                <input v-model="editForm.heat" type="text"
                  class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue pr-8"/>
                <svg v-if="isLoadingHeat" class="absolute right-2 top-1/2 -translate-y-1/2 w-4 h-4 text-copam-blue animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Quantità</label>
              <input v-model.number="editForm.quantity" type="number" min="0" step="1"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Codice Attesa</label>
              <input v-model="editForm.pending_code" type="text"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Posizione *</label>
              <input v-model="editForm.position" type="text" required
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Codice Merce</label>
              <input v-model="editForm.product_code" type="text"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Ord. Prod.</label>
              <input v-model="editForm.production_order" type="text"
                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
            </div>
            <div class="flex gap-3">
              <div class="flex-1">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Formato</label>
                <input v-model="editForm.format" type="text"
                  class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-copam-blue focus:border-copam-blue"/>
              </div>
            </div>
            <div class="flex flex-col sm:flex-row sm:justify-end gap-2 pt-2 border-t border-gray-100">
              <button type="button" @click="openDeleteModal"
                class="w-full sm:w-auto px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors focus:outline-none focus:ring-2 focus:ring-red-500">
                Elimina
              </button>
              <button type="submit" :disabled="isSaving"
                class="w-full sm:w-auto px-4 py-2 text-sm font-medium text-white bg-copam-blue rounded-lg hover:bg-copam-blue/90 transition-colors focus:outline-none focus:ring-2 focus:ring-copam-blue disabled:opacity-50 disabled:cursor-not-allowed">
                Salva
              </button>
              <button type="button" @click="closeEditModal"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Chiudi
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal Conferma Eliminazione -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-[70] overflow-y-auto">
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
                <h3 class="text-lg leading-6 font-medium text-gray-900">Conferma Eliminazione</h3>
                <div class="mt-2">
                  <p class="text-sm text-gray-500">Sei sicuro di voler eliminare questo elemento? Questa azione non può essere annullata.</p>
                </div>
              </div>
            </div>
            <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-2">
              <button type="button" @click="deleteItem"
                class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                Elimina
              </button>
              <button type="button" @click="closeDeleteModal"
                class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-copam-blue sm:mt-0 sm:w-auto sm:text-sm">
                Annulla
              </button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Modal Messaggio di Conferma/Errore -->
    <Teleport to="body">
      <div v-if="messageModal.show" class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
          <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75"></div>
          <div class="inline-block align-bottom bg-white rounded-lg px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full sm:p-6">
            <div class="sm:flex sm:items-start">
              <div :class="[
                'mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full sm:mx-0 sm:h-10 sm:w-10',
                messageModal.type === 'success' ? 'bg-green-100' : 'bg-red-100'
              ]">
                <svg v-if="messageModal.type === 'success'" class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <svg v-else class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
              </div>
              <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                <h3 class="text-lg leading-6 font-medium text-gray-900">{{ messageModal.title }}</h3>
                <div class="mt-2">
                  <p class="text-xs text-gray-500">{{ messageModal.message }}</p>
                </div>
              </div>
            </div>
            <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse">
              <button type="button" @click="closeMessageModal"
                :class="[
                  'w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 text-base font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 sm:ml-3 sm:w-auto sm:text-xs',
                  messageModal.type === 'success'
                    ? 'bg-green-600 hover:bg-green-700 focus:ring-green-500'
                    : 'bg-red-600 hover:bg-red-700 focus:ring-red-500'
                ]"
              >OK</button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

  </div>
</template>
