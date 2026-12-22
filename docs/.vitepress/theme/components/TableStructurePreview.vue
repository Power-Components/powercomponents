<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
  demo: {
    type: String,
    required: true,
    validator: (v) =>
      [
        'header-footer',
        'filters',
        'filter-builder',
        'tabs',
        'pagination',
        'conditional-rules',
        'row-buttons',
        'bulk-actions',
        'buttons',
        'selection',
        'responsive',
        'persist',
        'defer-loading',
        'auto-refresh',
        'row-url',
        'action-group',
        'row-grouping',
      ].includes(v),
  },
})

/* ---------- 1. Header & Footer ---------- */
const hfAlign = ref('right')
const hfSearch = ref('')
const hfSoftDelete = ref('without')
const hfRecordMode = ref('full')
const hfPerPage = ref(3)

const hfDataset = [
  { id: 1, name: 'Moqueca Baiana', price: '$ 18.00', deleted: false },
  { id: 2, name: 'Feijoada Completa', price: '$ 14.90', deleted: false },
  { id: 3, name: 'Pastel de Nata', price: '$ 2.50', deleted: false },
  { id: 4, name: 'Old Seasonal Tart', price: '$ 6.00', deleted: true },
]

const hfRows = computed(() =>
  hfDataset
    .filter((r) => {
      if (hfSoftDelete.value === 'without' && r.deleted) return false
      if (hfSoftDelete.value === 'only' && !r.deleted) return false
      return r.name.toLowerCase().includes(hfSearch.value.toLowerCase())
    })
    .slice(0, hfPerPage.value || 10),
)

const hfRecordText = computed(() => {
  const n = hfRows.value.length
  const total = 24
  if (hfRecordMode.value === 'short') return `1 - ${n} | ${total}`
  if (hfRecordMode.value === 'min') return `1 - ${n}`
  return `Showing 1 to ${n} of ${total} Results`
})

/* ---------- 2. Filters ---------- */
const filterPos = ref('inline')
const filterPanelOpen = ref(false)
const filterDraft = ref({ nameOp: 'contains', name: '', stock: 'all', category: 'all' })
const filterApplied = ref({ nameOp: 'contains', name: '', stock: 'all', category: 'all' })

const activeFilterState = computed(() =>
  filterPos.value === 'inline' ? filterDraft.value : filterApplied.value,
)

const filterDataset = [
  { id: 1, name: 'Moqueca Baiana', category: 'Main dish', inStock: true, price: '$ 18.00' },
  { id: 2, name: 'Feijoada Completa', category: 'Main dish', inStock: true, price: '$ 14.90' },
  { id: 3, name: 'Pao de Queijo', category: 'Snack', inStock: false, price: '$ 3.20' },
  { id: 4, name: 'Pastel de Nata', category: 'Dessert', inStock: true, price: '$ 2.50' },
]

const filteredRows = computed(() => {
  const f = activeFilterState.value
  return filterDataset.filter((row) => {
    if (f.name) {
      const q = f.name.toLowerCase()
      const val = row.name.toLowerCase()
      if (f.nameOp === 'contains' && !val.includes(q)) return false
      if (f.nameOp === 'is' && val !== q) return false
      if (f.nameOp === 'starts_with' && !val.startsWith(q)) return false
    }
    if (f.stock === 'true' && !row.inStock) return false
    if (f.stock === 'false' && row.inStock) return false
    if (f.category !== 'all' && row.category !== f.category) return false
    return true
  })
})

const filterPills = computed(() => {
  const f = activeFilterState.value
  const list = []
  if (f.name) list.push({ key: 'name', label: `Name (${f.nameOp}): ${f.name}` })
  if (f.stock !== 'all') list.push({ key: 'stock', label: `Stock: ${f.stock === 'true' ? 'In stock' : 'Out'}` })
  if (f.category !== 'all') list.push({ key: 'category', label: `Category: ${f.category}` })
  return list
})

function applyFilterDraft() {
  filterApplied.value = { ...filterDraft.value }
  filterPanelOpen.value = false
}

function resetFilterDraft() {
  filterDraft.value = { nameOp: 'contains', name: '', stock: 'all', category: 'all' }
  filterApplied.value = { ...filterDraft.value }
}

function clearFilterPill(key) {
  if (key === 'name') {
    filterDraft.value.name = ''
    filterApplied.value.name = ''
  } else if (key === 'stock') {
    filterDraft.value.stock = 'all'
    filterApplied.value.stock = 'all'
  } else if (key === 'category') {
    filterDraft.value.category = 'all'
    filterApplied.value.category = 'all'
  }
}

/* ---------- 3. Filter Builder ---------- */
const fbMatch = ref('and')
const fbConditions = ref([
  { id: 1, column: 'category', operator: 'is', value: 'Main dish' },
  { id: 2, column: 'price', operator: '<', value: '16' },
])
let fbNextId = 3

const fbDataset = [
  { id: 1, name: 'Moqueca Baiana', category: 'Main dish', price: 18.0 },
  { id: 2, name: 'Feijoada Completa', category: 'Main dish', price: 14.9 },
  { id: 3, name: 'Bobo de Camarao', category: 'Main dish', price: 16.4 },
  { id: 4, name: 'Pastel de Nata', category: 'Dessert', price: 2.5 },
]

function evalFbCondition(row, c) {
  if (!c.value) return true
  if (c.column === 'name') {
    const a = row.name.toLowerCase()
    const b = String(c.value).toLowerCase()
    return c.operator === 'is' ? a === b : a.includes(b)
  }
  if (c.column === 'category') {
    return c.operator === 'is' ? row.category === c.value : row.category !== c.value
  }
  if (c.column === 'price') {
    const num = Number(c.value)
    if (Number.isNaN(num)) return true
    return c.operator === '<' ? row.price < num : row.price > num
  }
  return true
}

const fbRows = computed(() => {
  if (!fbConditions.value.length) return fbDataset
  return fbDataset.filter((row) =>
    fbMatch.value === 'and'
      ? fbConditions.value.every((c) => evalFbCondition(row, c))
      : fbConditions.value.some((c) => evalFbCondition(row, c)),
  )
})

function addFbCondition() {
  if (fbConditions.value.length >= 4) return
  fbConditions.value.push({ id: fbNextId++, column: 'name', operator: 'contains', value: 'Fei' })
}

function removeFbCondition(id) {
  fbConditions.value = fbConditions.value.filter((c) => c.id !== id)
}

/* ---------- 4. Tabs ---------- */
const activeTabKey = ref('all')
const tabAlign = ref('left')
const tabsDataset = [
  { id: 1, name: 'Moqueca Baiana', inStock: true, price: '$ 18.00' },
  { id: 2, name: 'Feijoada Completa', inStock: true, price: '$ 14.90' },
  { id: 3, name: 'Pao de Queijo', inStock: false, price: '$ 3.20' },
  { id: 4, name: 'Pastel de Nata', inStock: true, price: '$ 2.50' },
]
const tabsList = computed(() => [
  { key: 'all', label: 'All', badge: tabsDataset.length },
  { key: 'in_stock', label: 'In stock', badge: tabsDataset.filter((r) => r.inStock).length },
  { key: 'out', label: 'Out of stock', badge: tabsDataset.filter((r) => !r.inStock).length },
])
const tabRows = computed(() => {
  if (activeTabKey.value === 'in_stock') return tabsDataset.filter((r) => r.inStock)
  if (activeTabKey.value === 'out') return tabsDataset.filter((r) => !r.inStock)
  return tabsDataset
})

/* ---------- 5. Pagination ---------- */
const pagMode = ref('offset')
const pagPage = ref(1)
const pagPerPage = ref(3)
const pagAllRows = Array.from({ length: 9 }, (_, i) => ({
  id: i + 1,
  name: ['Moqueca', 'Feijoada', 'Pastel', 'Coxinha', 'Acaraje', 'Brigadeiro', 'Quindim', 'Bobo', 'Cocada'][i],
  price: `$ ${(i * 1.9 + 2.5).toFixed(2)}`,
}))
const pagTotalPages = computed(() => Math.max(1, Math.ceil(pagAllRows.length / pagPerPage.value)))
const pagRows = computed(() => {
  const start = (pagPage.value - 1) * pagPerPage.value
  return pagAllRows.slice(start, start + pagPerPage.value)
})
function setPagPerPage(val) {
  pagPerPage.value = val
  pagPage.value = 1
}

/* ---------- 6. Conditional Rules ---------- */
const ruleItems = ref([
  { id: 1, name: 'Moqueca Baiana', price: 180, inStock: true },
  { id: 2, name: 'Pastel de Nata', price: 45, inStock: true },
  { id: 3, name: 'Pao de Queijo', price: 32, inStock: false },
])

/* ---------- 7. Row Buttons ---------- */
const rbFeedback = ref('')
const rbRows = [
  { id: 1, name: 'Moqueca Baiana', inStock: true },
  { id: 2, name: 'Pao de Queijo', inStock: false },
]

/* ---------- 8. Bulk Actions ---------- */
// "blocked" mirrors Rule::checkbox()->disable()
const defaultBulkRows = () => [
  { id: 1, name: 'Moqueca Baiana', category: 'Main dish' },
  { id: 2, name: 'Feijoada Completa', category: 'Main dish' },
  { id: 3, name: 'Pastel de Nata', category: 'Dessert' },
  { id: 4, name: 'Coxinha', category: 'Snack', blocked: true },
  { id: 5, name: 'Pao de Queijo', category: 'Snack' },
  { id: 6, name: 'Brigadeiro', category: 'Dessert' },
]
const BULK_PER_PAGE = 3
const bulkPage = ref(1)
const bulkAll = ref(false)
const bulkRows = ref(defaultBulkRows())
const bulkSelected = ref([1, 3])

const bulkSelectable = computed(() => bulkRows.value.filter((r) => !r.blocked))
const bulkPageCount = computed(() => Math.max(1, Math.ceil(bulkRows.value.length / BULK_PER_PAGE)))
const bulkPageRows = computed(() =>
  bulkRows.value.slice((bulkPage.value - 1) * BULK_PER_PAGE, bulkPage.value * BULK_PER_PAGE),
)
const allBulkSelected = computed(() => {
  const rows = bulkPageRows.value.filter((r) => !r.blocked)
  return rows.length > 0 && rows.every((r) => bulkSelected.value.includes(r.id))
})
const bulkCount = computed(() => (bulkAll.value ? bulkSelectable.value.length : bulkSelected.value.length))

function tickBulkPage() {
  const ids = bulkPageRows.value.filter((r) => !r.blocked).map((r) => r.id)
  bulkSelected.value = [...new Set([...bulkSelected.value, ...ids])]
}

function clearBulk() {
  bulkAll.value = false
  bulkSelected.value = []
}

function toggleBulkAll() {
  allBulkSelected.value ? clearBulk() : tickBulkPage()
}

function goBulkPage(page) {
  bulkPage.value = page
  if (bulkAll.value) tickBulkPage()
}

function toggleBulkRow(id) {
  bulkAll.value = false
  if (bulkSelected.value.includes(id)) {
    bulkSelected.value = bulkSelected.value.filter((x) => x !== id)
  } else {
    bulkSelected.value = [...bulkSelected.value, id]
  }
}

function bulkDelete() {
  bulkRows.value = bulkRows.value.filter((r) => (bulkAll.value ? r.blocked : !bulkSelected.value.includes(r.id)))
  bulkPage.value = 1
  clearBulk()
}

function resetBulk() {
  bulkRows.value = defaultBulkRows()
  bulkPage.value = 1
  clearBulk()
  bulkSelected.value = [1, 3]
}

/* ---------- 9. Buttons ---------- */
const defaultBtnRows = () => [
  { id: 1, name: 'Moqueca Baiana', locked: false, deletable: true, detail: 'Fish stew with coconut milk, dende oil and peppers.' },
  { id: 2, name: 'Feijoada Completa', locked: true, deletable: true, detail: 'Black bean stew served with rice, farofa and orange.' },
  { id: 3, name: 'Pastel de Nata', locked: false, deletable: false, detail: 'Custard tart baked in crisp puff pastry.' },
]
const btnRows = ref(defaultBtnRows())
const btnConfirmMode = ref('confirm')
const btnDetailId = ref(null)
const btnPending = ref(null)
const btnPromptValue = ref('')
const btnLog = ref('Click a row button to see what it triggers.')

function askBtnDelete(row) {
  btnPending.value = row
  btnPromptValue.value = ''
}

function confirmBtnDelete() {
  const row = btnPending.value
  if (btnConfirmMode.value === 'confirmPrompt' && btnPromptValue.value !== 'DELETE') return
  btnRows.value = btnRows.value.filter((r) => r.id !== row.id)
  btnLog.value = `wire:confirm${btnConfirmMode.value === 'confirmPrompt' ? '.prompt' : ''} accepted · delete(${row.id}) ran`
  btnPending.value = null
}

function cancelBtnDelete() {
  btnLog.value = `wire:confirm cancelled · delete(${btnPending.value.id}) did not run`
  btnPending.value = null
}

function resetBtnRows() {
  btnRows.value = defaultBtnRows()
  btnLog.value = 'Click a row button to see what it triggers.'
}

/* ---------- 10. Checkbox / Radio selection ---------- */
const selMode = ref('checkbox')
const selRows = [
  { id: 1, name: 'Moqueca Baiana', category: 'Main dish' },
  { id: 2, name: 'Feijoada Completa', category: 'Main dish' },
  { id: 3, name: 'Pastel de Nata', category: 'Dessert' },
  { id: 4, name: 'Coxinha', category: 'Snack' },
]
const selChecked = ref([2])
const selRadio = ref(null)

const selAll = computed(() => selRows.every((r) => selChecked.value.includes(r.id)))

function toggleSelAll() {
  selChecked.value = selAll.value ? [] : selRows.map((r) => r.id)
}

const selOutput = computed(() =>
  selMode.value === 'checkbox'
    ? `$this->checkboxValues = [${selChecked.value.slice().sort((a, b) => a - b).join(', ')}]`
    : `$this->selectedRow = ${selRadio.value ?? 'null'}`,
)

/* ---------- 11. Responsive ---------- */
const respViewport = ref('desktop')
const respExpanded = ref([])
// Mirrors fixedColumns('checkbox', 'name', 'actions')->sortOrder('calories', 'price', 'name'):
// columns without a sort order hide first, then the highest number.
const respColumns = [
  { key: 'name', label: 'Name', fixed: true },
  { key: 'category', label: 'Category', order: 999 },
  { key: 'price', label: 'Price', order: 2 },
  { key: 'calories', label: 'Calories', order: 1 },
]
const respHiddenByViewport = { desktop: [], tablet: ['category'], phone: ['category', 'price'] }
const respRows = [
  { id: 1, name: 'Moqueca Baiana', category: 'Main dish', price: '$ 18.00', calories: 520 },
  { id: 2, name: 'Pao de Queijo', category: 'Snack', price: '$ 3.20', calories: 180 },
  { id: 3, name: 'Pastel de Nata', category: 'Dessert', price: '$ 2.50', calories: 290 },
]
const respVisible = computed(() =>
  respColumns.filter((c) => !respHiddenByViewport[respViewport.value].includes(c.key)),
)
const respHidden = computed(() =>
  respColumns.filter((c) => respHiddenByViewport[respViewport.value].includes(c.key)),
)

function toggleRespRow(id) {
  respExpanded.value = respExpanded.value.includes(id)
    ? respExpanded.value.filter((x) => x !== id)
    : [...respExpanded.value, id]
}

/* ---------- 12. Persist state ---------- */
const persistItems = ref(['columns', 'filters', 'sorting'])
const persistDefaults = () => ({ sortDir: 'none', hidePrice: false, category: 'all' })
const persistState = ref(persistDefaults())
const persistStorage = ref({})
const persistNotice = ref('')
const persistRowsData = [
  { id: 1, name: 'Moqueca Baiana', category: 'Main dish', price: 18.0 },
  { id: 2, name: 'Pastel de Nata', category: 'Dessert', price: 2.5 },
  { id: 3, name: 'Feijoada Completa', category: 'Main dish', price: 14.9 },
  { id: 4, name: 'Coxinha', category: 'Snack', price: 1.8 },
]
const persistItemKeys = { columns: 'hidePrice', filters: 'category', sorting: 'sortDir' }

const persistRows = computed(() => {
  const s = persistState.value
  const rows = persistRowsData.filter((r) => s.category === 'all' || r.category === s.category)
  if (s.sortDir === 'none') return rows
  return [...rows].sort((a, b) => (s.sortDir === 'asc' ? a.name.localeCompare(b.name) : b.name.localeCompare(a.name)))
})

function savePersist() {
  const saved = {}
  persistItems.value.forEach((item) => {
    const value = persistState.value[persistItemKeys[item]]
    // columns are saved as the hidden list, so the JSON reads like real state
    saved[item] = item === 'columns' ? { hidden: value ? ['price'] : [] } : value
  })
  persistStorage.value = saved
}
savePersist()

function cyclePersistSort() {
  const next = { none: 'asc', asc: 'desc', desc: 'none' }
  persistState.value.sortDir = next[persistState.value.sortDir]
  savePersist()
}

function reloadPersist() {
  const restored = persistDefaults()
  Object.entries(persistStorage.value).forEach(([item, value]) => {
    if (persistItems.value.includes(item)) {
      restored[persistItemKeys[item]] = item === 'columns' ? value.hidden.includes('price') : value
    }
  })
  persistState.value = restored
  persistNotice.value = persistItems.value.length
    ? `Reloaded · restored ${persistItems.value.join(', ')} from pg:ProductTable`
    : 'Reloaded · withoutPersist(): table back to defaults'
}

const persistStorageText = computed(() =>
  persistItems.value.length ? JSON.stringify(persistStorage.value) : '(nothing saved)',
)

/* ---------- 13. Defer loading ---------- */
const deferOn = ref(true)
const deferLoading = ref(false)
const deferLog = ref('')
let deferTimer = null
const deferRowsData = [
  { id: 1, name: 'Moqueca Baiana', price: '$ 18.00' },
  { id: 2, name: 'Feijoada Completa', price: '$ 14.90' },
  { id: 3, name: 'Pastel de Nata', price: '$ 2.50' },
]

function mountDefer() {
  clearTimeout(deferTimer)
  if (!deferOn.value) {
    deferLoading.value = false
    deferLog.value = 'First render: rows came with the initial response.'
    return
  }
  deferLoading.value = true
  deferLog.value = 'First render: empty table, wire:init calls fetchDatasource()...'
  deferTimer = setTimeout(() => {
    deferLoading.value = false
    deferLog.value = 'fetchDatasource() finished: rows loaded after mount.'
  }, 1200)
}

/* ---------- 14. Auto-refresh ---------- */
const arInterval = ref(5)
const arPaused = ref(false)
const arCountdown = ref(5)
const arRefreshes = ref(0)
const arFlash = ref([])
const arRows = ref([
  { id: 1, name: 'Moqueca Baiana', stock: 12 },
  { id: 2, name: 'Feijoada Completa', stock: 7 },
  { id: 3, name: 'Pastel de Nata', stock: 31 },
])
let arTimer = null

function refreshAr() {
  const changed = []
  arRows.value = arRows.value.map((r) => {
    const delta = Math.floor(Math.random() * 5) - 2
    if (delta !== 0) changed.push(r.id)
    return { ...r, stock: Math.max(0, r.stock + delta) }
  })
  arFlash.value = changed
  arRefreshes.value++
  arCountdown.value = arInterval.value
  setTimeout(() => (arFlash.value = []), 700)
}

function setArInterval(s) {
  arInterval.value = s
  arCountdown.value = s
}

/* ---------- 15. Clickable rows ---------- */
const ruRows = [
  { id: 1, name: 'Moqueca Baiana', archived: false },
  { id: 2, name: 'Feijoada Completa', archived: false },
  { id: 3, name: 'Old Seasonal Tart', archived: true },
]
const ruChecked = ref([])
const ruLog = ref('Click a row, its checkbox or its button.')

function openRow(row, event) {
  if (row.archived) {
    ruLog.value = 'rowUrl() returned null: nothing opens'
    return
  }
  if (event.target.closest('a, button, input')) return
  const tab = event.metaKey || event.ctrlKey ? ' in a new tab' : ''
  ruLog.value = `Opens /products/${row.id}/edit${tab}`
}

/* ---------- 16. Button groups ---------- */
const agOpen = ref(null)
const agLog = ref('Open the menu of a row.')
const agRows = [
  { id: 1, name: 'Moqueca Baiana', items: ['Duplicate', 'Archive', 'Delete'] },
  { id: 2, name: 'Feijoada Completa', items: ['Duplicate'] },
  { id: 3, name: 'Pastel de Nata', items: [] },
]

function runAg(row, action) {
  agLog.value = `$dispatch('${action.toLowerCase()}', { id: ${row.id} })`
  agOpen.value = null
}

/* ---------- 17. Row grouping ---------- */
const rgDirection = ref('asc')
const rgSort = ref('asc')
const rgCollapsed = ref([])
const rgRows = [
  { id: 1, name: 'Moqueca Baiana', category: 'Main dish' },
  { id: 2, name: 'Pastel de Nata', category: 'Dessert' },
  { id: 3, name: 'Coxinha', category: 'Snack' },
  { id: 4, name: 'Brigadeiro', category: 'Dessert' },
  { id: 5, name: 'Feijoada Completa', category: 'Main dish' },
  { id: 6, name: 'Pao de Queijo', category: 'Snack' },
]
const rgGroups = computed(() => {
  const by = (dir) => (a, b) => (dir === 'asc' ? a.localeCompare(b) : b.localeCompare(a))
  return [...new Set(rgRows.map((r) => r.category))].sort(by(rgDirection.value)).map((label) => ({
    label,
    rows: rgRows.filter((r) => r.category === label).sort((a, b) => by(rgSort.value)(a.name, b.name)),
  }))
})

function toggleGroup(label) {
  rgCollapsed.value = rgCollapsed.value.includes(label)
    ? rgCollapsed.value.filter((l) => l !== label)
    : [...rgCollapsed.value, label]
}

onMounted(() => {
  if (props.demo === 'defer-loading') mountDefer()
  if (props.demo === 'auto-refresh') {
    arTimer = setInterval(() => {
      if (arPaused.value) return
      arCountdown.value--
      if (arCountdown.value <= 0) refreshAr()
    }, 1000)
  }
})

onUnmounted(() => {
  clearTimeout(deferTimer)
  clearInterval(arTimer)
})
</script>

<template>
  <figure class="ts-frame">
    <!-- 1. HEADER & FOOTER -->
    <template v-if="demo === 'header-footer'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Test header alignment, search, soft deletes &amp; record count</span>
        <div class="ts-seg">
          <button
            v-for="a in ['left', 'center', 'right']"
            :key="a"
            type="button"
            :class="{ on: hfAlign === a }"
            @click="hfAlign = a"
          >
            {{ a }}()
          </button>
        </div>
      </div>
      <div class="ts-card">
        <div class="ts-toolbar" :class="`ts-align-${hfAlign}`">
          <div class="ts-toolbar-group">
            <select v-model="hfSoftDelete" class="ts-select" aria-label="Soft deletes">
              <option value="without">Without deleted</option>
              <option value="with">With deleted</option>
              <option value="only">Only deleted</option>
            </select>
            <input v-model="hfSearch" type="search" class="ts-input" placeholder="Search products..." />
          </div>
        </div>
        <table class="ts-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th class="ts-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in hfRows" :key="row.id">
              <td class="ts-mono ts-muted">{{ row.id }}</td>
              <td class="ts-strong">
                {{ row.name }}
                <span v-if="row.deleted" class="ts-badge ts-badge-red">trashed</span>
              </td>
              <td class="ts-end ts-mono">{{ row.price }}</td>
            </tr>
          </tbody>
        </table>
        <div class="ts-footer">
          <div class="ts-footer-left">
            <select v-model.number="hfPerPage" class="ts-select" aria-label="Per page">
              <option :value="2">2</option>
              <option :value="3">3</option>
              <option :value="0">All</option>
            </select>
            <div class="ts-seg">
              <button
                v-for="m in ['full', 'short', 'min']"
                :key="m"
                type="button"
                :class="{ on: hfRecordMode === m }"
                @click="hfRecordMode = m"
              >
                {{ m }}
              </button>
            </div>
          </div>
          <span class="ts-muted ts-sm">{{ hfRecordText }}</span>
        </div>
      </div>
    </template>

    <!-- 2. FILTERS -->
    <template v-else-if="demo === 'filters'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Switch between <code>inline</code>, <code>dropdown</code>, and <code>flyout</code></span>
        <div class="ts-seg">
          <button
            v-for="p in ['inline', 'dropdown', 'flyout']"
            :key="p"
            type="button"
            :class="{ on: filterPos === p }"
            @click="filterPos = p; filterPanelOpen = p !== 'inline'"
          >
            {{ p }}
          </button>
        </div>
      </div>
      <div class="ts-card ts-rel" :class="{ 'ts-rel-dropdown': filterPos === 'dropdown', 'ts-rel-flyout': filterPos === 'flyout' }">
        <div v-if="filterPos !== 'inline'" class="ts-toolbar ts-align-right">
          <button type="button" class="ts-btn" @click="filterPanelOpen = !filterPanelOpen">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z" />
            </svg>
            Filters
            <span v-if="filterPills.length" class="ts-btn-badge">{{ filterPills.length }}</span>
          </button>
        </div>

        <div v-if="filterPills.length" class="ts-pills">
          <button
            v-for="pill in filterPills"
            :key="pill.key"
            type="button"
            class="ts-pill"
            @click="clearFilterPill(pill.key)"
          >
            <span>{{ pill.label }}</span>
            <b>×</b>
          </button>
        </div>

        <!-- Dropdown / Flyout Draft Panel -->
        <div
          v-if="filterPos !== 'inline' && filterPanelOpen"
          class="ts-panel"
          :class="{ 'ts-panel-flyout': filterPos === 'flyout' }"
        >
          <div class="ts-panel-head">
            <strong>{{ filterPos === 'flyout' ? 'Flyout Filters' : 'Filters' }}</strong>
            <span class="ts-muted ts-xs">Draft until Apply</span>
          </div>
          <div class="ts-panel-body">
            <label class="ts-field">
              <span>Name</span>
              <div class="ts-row-2">
                <select v-model="filterDraft.nameOp" class="ts-select">
                  <option value="contains">contains</option>
                  <option value="starts_with">starts_with</option>
                  <option value="is">is</option>
                </select>
                <input v-model="filterDraft.name" class="ts-input" placeholder="Product name" />
              </div>
            </label>
            <label class="ts-field">
              <span>Stock</span>
              <select v-model="filterDraft.stock" class="ts-select">
                <option value="all">All</option>
                <option value="true">In Stock</option>
                <option value="false">Out of Stock</option>
              </select>
            </label>
            <label class="ts-field">
              <span>Category</span>
              <select v-model="filterDraft.category" class="ts-select">
                <option value="all">All</option>
                <option value="Main dish">Main dish</option>
                <option value="Dessert">Dessert</option>
                <option value="Snack">Snack</option>
              </select>
            </label>
          </div>
          <div class="ts-panel-foot">
            <button type="button" class="ts-link-btn" @click="resetFilterDraft">Reset</button>
            <button type="button" class="ts-brand-btn" @click="applyFilterDraft">Apply</button>
          </div>
        </div>

        <table class="ts-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Category</th>
              <th>Stock</th>
              <th class="ts-end">Price</th>
            </tr>
            <tr v-if="filterPos === 'inline'" class="ts-filter-row">
              <th>
                <input v-model="filterDraft.name" class="ts-input ts-input-sm" placeholder="Filter name..." />
              </th>
              <th>
                <select v-model="filterDraft.category" class="ts-select ts-select-sm">
                  <option value="all">All</option>
                  <option value="Main dish">Main dish</option>
                  <option value="Dessert">Dessert</option>
                  <option value="Snack">Snack</option>
                </select>
              </th>
              <th>
                <select v-model="filterDraft.stock" class="ts-select ts-select-sm">
                  <option value="all">All</option>
                  <option value="true">In Stock</option>
                  <option value="false">Out of Stock</option>
                </select>
              </th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in filteredRows" :key="row.id">
              <td class="ts-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
              <td>
                <span class="ts-badge" :class="row.inStock ? 'ts-badge-green' : 'ts-badge-red'">
                  {{ row.inStock ? 'In Stock' : 'Out' }}
                </span>
              </td>
              <td class="ts-end ts-mono">{{ row.price }}</td>
            </tr>
            <tr v-if="!filteredRows.length">
              <td colspan="4" class="ts-empty">No matching products.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 3. FILTER BUILDER -->
    <template v-else-if="demo === 'filter-builder'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Compose AND / OR conditions from your <code>filters()</code> allowlist</span>
      </div>
      <div class="ts-card">
        <div class="ts-fb-box">
          <div class="ts-fb-head">
            <div class="ts-fb-match">
              <span>Match</span>
              <div class="ts-seg">
                <button type="button" :class="{ on: fbMatch === 'and' }" @click="fbMatch = 'and'">AND</button>
                <button type="button" :class="{ on: fbMatch === 'or' }" @click="fbMatch = 'or'">OR</button>
              </div>
            </div>
            <button type="button" class="ts-btn" @click="addFbCondition">+ Add condition</button>
          </div>
          <div class="ts-fb-rows">
            <div v-for="cond in fbConditions" :key="cond.id" class="ts-fb-row">
              <select v-model="cond.column" class="ts-select">
                <option value="category">category</option>
                <option value="price">price</option>
                <option value="name">name</option>
              </select>
              <select v-model="cond.operator" class="ts-select">
                <option v-if="cond.column === 'price'" value="<">&lt;</option>
                <option v-if="cond.column === 'price'" value=">">&gt;</option>
                <option v-if="cond.column !== 'price'" value="is">is</option>
                <option v-if="cond.column !== 'price'" value="contains">contains</option>
              </select>
              <input v-model="cond.value" class="ts-input" placeholder="Value..." />
              <button type="button" class="ts-icon-del" aria-label="Remove condition" @click="removeFbCondition(cond.id)">×</button>
            </div>
          </div>
        </div>
        <table class="ts-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Category</th>
              <th class="ts-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in fbRows" :key="row.id">
              <td class="ts-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
              <td class="ts-end ts-mono">$ {{ row.price.toFixed(2) }}</td>
            </tr>
            <tr v-if="!fbRows.length">
              <td colspan="3" class="ts-empty">No rows match these conditions.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 4. TABS -->
    <template v-else-if="demo === 'tabs'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Click tabs to scope rows &amp; switch alignment</span>
        <div class="ts-seg">
          <button
            v-for="a in ['left', 'center', 'right']"
            :key="a"
            type="button"
            :class="{ on: tabAlign === a }"
            @click="tabAlign = a"
          >
            {{ a }}()
          </button>
        </div>
      </div>
      <div class="ts-tabs-wrap" :class="`ts-align-${tabAlign}`">
        <div class="ts-tabs-strip">
          <button
            v-for="t in tabsList"
            :key="t.key"
            type="button"
            class="ts-tab"
            :class="{ on: activeTabKey === t.key }"
            @click="activeTabKey = t.key"
          >
            <span>{{ t.label }}</span>
            <small>{{ t.badge }}</small>
          </button>
        </div>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Stock</th>
              <th class="ts-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in tabRows" :key="row.id">
              <td class="ts-strong">{{ row.name }}</td>
              <td>
                <span class="ts-badge" :class="row.inStock ? 'ts-badge-green' : 'ts-badge-red'">
                  {{ row.inStock ? 'In stock' : 'Out of stock' }}
                </span>
              </td>
              <td class="ts-end ts-mono">{{ row.price }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 5. PAGINATION -->
    <template v-else-if="demo === 'pagination'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Compare standard offset pagination vs <code>cursorPagination()</code></span>
        <div class="ts-seg">
          <button type="button" :class="{ on: pagMode === 'offset' }" @click="pagMode = 'offset'">Offset</button>
          <button type="button" :class="{ on: pagMode === 'cursor' }" @click="pagMode = 'cursor'">Cursor</button>
        </div>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th class="ts-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in pagRows" :key="row.id">
              <td class="ts-mono ts-muted">{{ row.id }}</td>
              <td class="ts-strong">{{ row.name }}</td>
              <td class="ts-end ts-mono">{{ row.price }}</td>
            </tr>
          </tbody>
        </table>
        <div class="ts-footer">
          <div class="ts-footer-left">
            <select
              :value="pagPerPage"
              class="ts-select"
              aria-label="Per page"
              @change="setPagPerPage(Number($event.target.value))"
            >
              <option :value="2">2</option>
              <option :value="3">3</option>
              <option :value="5">5</option>
            </select>
            <span v-if="pagMode === 'offset'" class="ts-muted ts-sm">
              Showing {{ (pagPage - 1) * pagPerPage + 1 }} to {{ Math.min(pagPage * pagPerPage, pagAllRows.length) }} of {{ pagAllRows.length }}
            </span>
            <span v-else class="ts-muted ts-sm">Cursor mode (no count query)</span>
          </div>

          <div v-if="pagMode === 'offset'" class="ts-pages">
            <button type="button" :disabled="pagPage <= 1" @click="pagPage--">‹</button>
            <button
              v-for="n in pagTotalPages"
              :key="n"
              type="button"
              :class="{ on: pagPage === n }"
              @click="pagPage = n"
            >
              {{ n }}
            </button>
            <button type="button" :disabled="pagPage >= pagTotalPages" @click="pagPage++">›</button>
          </div>
          <div v-else class="ts-pages">
            <button type="button" :disabled="pagPage <= 1" @click="pagPage--">Previous</button>
            <button type="button" :disabled="pagPage >= pagTotalPages" @click="pagPage++">Next</button>
          </div>
        </div>
      </div>
    </template>

    <!-- 6. CONDITIONAL RULES -->
    <template v-else-if="demo === 'conditional-rules'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Edit stock or price to trigger <code>Rule::rows()</code>, <code>button()</code> &amp; <code>checkbox()</code></span>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th class="ts-w-chk"></th>
              <th>Product</th>
              <th>Price</th>
              <th>In Stock</th>
              <th class="ts-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in ruleItems" :key="item.id" :class="{ 'ts-row-danger': !item.inStock }">
              <td>
                <input v-if="item.inStock" type="checkbox" aria-label="Select row" />
                <span v-else class="ts-muted ts-xs" title="Hidden by Rule::checkbox()->hide()">—</span>
              </td>
              <td class="ts-strong">{{ item.name }}</td>
              <td>
                <input v-model.number="item.price" type="number" class="ts-input ts-input-num" />
              </td>
              <td>
                <input v-model="item.inStock" type="checkbox" aria-label="Toggle stock" />
              </td>
              <td class="ts-end">
                <span v-if="!item.inStock" class="ts-muted ts-xs">hidden</span>
                <button
                  v-else
                  type="button"
                  class="ts-act-btn"
                  :class="{ 'ts-act-hot': item.price < 100 }"
                >
                  {{ item.price < 100 ? 'Order NOW!' : 'Order' }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 7. ROW BUTTONS -->
    <template v-else-if="demo === 'row-buttons'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Click row actions (<code>Order</code> is hidden via <code>can()</code> when out of stock)</span>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th>Dish</th>
              <th>Stock</th>
              <th class="ts-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rbRows" :key="row.id">
              <td class="ts-strong">{{ row.name }}</td>
              <td>
                <span class="ts-badge" :class="row.inStock ? 'ts-badge-green' : 'ts-badge-red'">
                  {{ row.inStock ? 'In stock' : 'Out of stock' }}
                </span>
              </td>
              <td class="ts-end">
                <div class="ts-actions-cell">
                  <button
                    type="button"
                    class="ts-act-btn"
                    @click="rbFeedback = `Dispatched clickToEdit for #${row.id} (${row.name})`"
                  >
                    Edit <strong>{{ row.name.split(' ')[0] }}</strong>
                  </button>
                  <button
                    v-if="row.inStock"
                    type="button"
                    class="ts-act-btn ts-act-hot"
                    @click="rbFeedback = `Dispatched orderProduct for #${row.id} (${row.name})`"
                  >
                    Order
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-if="rbFeedback" class="ts-toast">{{ rbFeedback }}</div>
      </div>
    </template>

    <!-- 15. CLICKABLE ROWS -->
    <template v-else-if="demo === 'row-url'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Rows follow <code>rowUrl()</code>; the archived row returns <code>null</code></span>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th class="ts-w-chk"></th>
              <th>Dish</th>
              <th class="ts-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in ruRows"
              :key="row.id"
              :class="{ 'ts-row-link': !row.archived }"
              :tabindex="row.archived ? undefined : 0"
              @click="openRow(row, $event)"
              @keydown.enter.self="openRow(row, $event)"
            >
              <td><input v-model="ruChecked" type="checkbox" :value="row.id" aria-label="Select row" @change="ruLog = 'The checkbox keeps its own click'" /></td>
              <td class="ts-strong">
                {{ row.name }}
                <span v-if="row.archived" class="ts-badge ts-badge-red">archived</span>
              </td>
              <td class="ts-end">
                <button type="button" class="ts-act-btn" @click.stop="ruLog = 'The button keeps its own click'">Publish</button>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="ts-toast">{{ ruLog }}</div>
      </div>
    </template>

    <!-- 16. BUTTON GROUPS -->
    <template v-else-if="demo === 'action-group'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · The last row hides every grouped button, so it has no menu</span>
      </div>
      <div class="ts-card ts-menu-card" @keydown.escape="agOpen = null">
        <table class="ts-table">
          <thead>
            <tr>
              <th>Dish</th>
              <th class="ts-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in agRows" :key="row.id">
              <td class="ts-strong">{{ row.name }}</td>
              <td class="ts-end">
                <div class="ts-actions-cell">
                  <button type="button" class="ts-act-btn" @click="agLog = `Opens /products/${row.id}/edit`">Edit</button>
                  <div v-if="row.items.length" class="ts-menu-wrap">
                    <button
                      type="button"
                      class="ts-act-btn"
                      aria-haspopup="menu"
                      :aria-expanded="agOpen === row.id"
                      aria-label="Actions"
                      @click="agOpen = agOpen === row.id ? null : row.id"
                    >
                      ⋮
                    </button>
                    <div v-if="agOpen === row.id" class="ts-menu" role="menu">
                      <button
                        v-for="item in row.items"
                        :key="item"
                        type="button"
                        role="menuitem"
                        :class="{ 'ts-act-danger': item === 'Delete' }"
                        @click="runAg(row, item)"
                      >
                        {{ item }}
                      </button>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="ts-toast">{{ agLog }}</div>
      </div>
    </template>

    <!-- 17. ROW GROUPING -->
    <template v-else-if="demo === 'row-grouping'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Collapse a group or sort by name; <code>$groupDirection</code>:</span>
        <div class="ts-seg">
          <button
            v-for="d in ['asc', 'desc']"
            :key="d"
            type="button"
            :class="{ on: rgDirection === d }"
            @click="rgDirection = d"
          >
            {{ d }}
          </button>
        </div>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>
                <button type="button" class="ts-sort-btn" @click="rgSort = rgSort === 'asc' ? 'desc' : 'asc'">
                  Name {{ rgSort === 'asc' ? '↑' : '↓' }}
                </button>
              </th>
              <th>Category</th>
            </tr>
          </thead>
          <tbody v-for="group in rgGroups" :key="group.label">
            <tr class="ts-group-row">
              <td colspan="3">
                <button
                  type="button"
                  :aria-expanded="!rgCollapsed.includes(group.label)"
                  @click="toggleGroup(group.label)"
                >
                  <svg viewBox="0 0 20 20" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m5 7.5 5 5 5-5" />
                  </svg>
                  <span class="ts-muted">Category:</span>
                  <strong>{{ group.label }}</strong>
                </button>
              </td>
            </tr>
            <tr v-for="row in group.rows" v-show="!rgCollapsed.includes(group.label)" :key="row.id">
              <td class="ts-mono ts-muted">{{ row.id }}</td>
              <td class="ts-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 8. BULK ACTIONS -->
    <template v-else-if="demo === 'bulk-actions'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Tick the header checkbox, then select every page (row 4 is blocked by <code>Rule::checkbox()</code>)</span>
        <button v-if="bulkRows.length < 6" type="button" class="ts-mini-btn" @click="resetBulk">Reset</button>
      </div>
      <div class="ts-card">
        <div class="ts-toolbar ts-align-left">
          <button
            type="button"
            class="ts-danger-btn"
            :disabled="bulkCount === 0"
            @click="bulkDelete"
          >
            Delete Selected ({{ bulkCount }})
          </button>
        </div>
        <table class="ts-table">
          <thead>
            <tr>
              <th class="ts-w-chk">
                <input type="checkbox" :checked="allBulkSelected" aria-label="Select all" @change="toggleBulkAll" />
              </th>
              <th>ID</th>
              <th>Name</th>
              <th>Category</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="bulkPageCount > 1 && (bulkAll || allBulkSelected)" class="ts-select-all">
              <td colspan="4" role="status">
                <template v-if="bulkAll">
                  All {{ bulkSelectable.length }} records are selected.
                  <button type="button" class="ts-text-btn" @click="clearBulk">Clear selection</button>
                </template>
                <template v-else>
                  All records on this page are selected.
                  <button type="button" class="ts-text-btn" @click="bulkAll = true">Select all {{ bulkRows.length }} records</button>
                </template>
              </td>
            </tr>
            <tr v-for="row in bulkPageRows" :key="row.id">
              <td>
                <input
                  type="checkbox"
                  :checked="bulkSelected.includes(row.id)"
                  :disabled="row.blocked"
                  aria-label="Select row"
                  @change="toggleBulkRow(row.id)"
                />
              </td>
              <td class="ts-mono ts-muted">{{ row.id }}</td>
              <td class="ts-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
            </tr>
            <tr v-if="!bulkRows.length">
              <td colspan="4" class="ts-empty">All selected rows deleted — click Reset above to restore.</td>
            </tr>
          </tbody>
        </table>
        <div class="ts-footer">
          <span class="ts-muted ts-sm">{{ bulkRows.length }} records</span>
          <div class="ts-pages">
            <button
              v-for="n in bulkPageCount"
              :key="n"
              type="button"
              :class="{ on: bulkPage === n }"
              :aria-label="`Page ${n}`"
              @click="goBulkPage(n)"
            >
              {{ n }}
            </button>
          </div>
        </div>
      </div>
    </template>

    <!-- 9. BUTTONS -->
    <template v-else-if="demo === 'buttons'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · <code>icon()</code>, <code>tooltip()</code>, <code>disable()</code>, <code>toggleDetail()</code>, <code>can()</code> &amp; confirm</span>
        <div class="ts-seg">
          <button
            v-for="m in ['confirm', 'confirmPrompt']"
            :key="m"
            type="button"
            :class="{ on: btnConfirmMode === m }"
            @click="btnConfirmMode = m"
          >
            {{ m }}()
          </button>
        </div>
      </div>
      <div class="ts-card ts-rel">
        <table class="ts-table">
          <thead>
            <tr>
              <th>Dish</th>
              <th class="ts-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <template v-for="row in btnRows" :key="row.id">
              <tr>
                <td class="ts-strong">
                  {{ row.name }}
                  <span v-if="row.locked" class="ts-badge ts-badge-red">locked</span>
                </td>
                <td class="ts-end">
                  <div class="ts-actions-cell">
                    <button
                      type="button"
                      class="ts-act-btn ts-icon-btn"
                      title="Edit Record"
                      aria-label="Edit Record"
                      @click="btnLog = `$dispatch('edit', { id: ${row.id} })`"
                    >
                      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9" />
                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                      </svg>
                    </button>
                    <button
                      type="button"
                      class="ts-act-btn"
                      :disabled="row.locked"
                      @click="btnLog = `publish(${row.id}) called`"
                    >
                      Publish
                    </button>
                    <button
                      type="button"
                      class="ts-act-btn"
                      :aria-expanded="btnDetailId === row.id"
                      @click="btnDetailId = btnDetailId === row.id ? null : row.id; btnLog = `toggleDetail('${row.id}')`"
                    >
                      Details
                    </button>
                    <button
                      v-if="row.deletable"
                      type="button"
                      class="ts-act-btn ts-act-danger"
                      @click="askBtnDelete(row)"
                    >
                      Delete
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="btnDetailId === row.id" class="ts-detail-row">
                <td colspan="2">{{ row.detail }}</td>
              </tr>
            </template>
            <tr v-if="!btnRows.length">
              <td colspan="2" class="ts-empty">
                All rows deleted.
                <button type="button" class="ts-link-btn" @click="resetBtnRows">Reset</button>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="ts-toast">{{ btnLog }}</div>
        <div v-if="btnPending" class="ts-modal-backdrop">
          <div class="ts-modal" role="dialog" aria-label="Confirm">
            <p>Are you sure you want to delete <strong>{{ btnPending.name }}</strong>?</p>
            <label v-if="btnConfirmMode === 'confirmPrompt'" class="ts-field">
              <span>Type <code>DELETE</code> to confirm</span>
              <input v-model="btnPromptValue" class="ts-input" placeholder="DELETE" />
            </label>
            <div class="ts-panel-foot">
              <button type="button" class="ts-link-btn" @click="cancelBtnDelete">Cancel</button>
              <button
                type="button"
                class="ts-danger-btn"
                :disabled="btnConfirmMode === 'confirmPrompt' && btnPromptValue !== 'DELETE'"
                @click="confirmBtnDelete"
              >
                Confirm
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- 10. CHECKBOX / RADIO SELECTION -->
    <template v-else-if="demo === 'selection'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Compare <code>showCheckBox()</code> and <code>showRadioButton()</code></span>
        <div class="ts-seg">
          <button type="button" :class="{ on: selMode === 'checkbox' }" @click="selMode = 'checkbox'">checkbox</button>
          <button type="button" :class="{ on: selMode === 'radio' }" @click="selMode = 'radio'">radio</button>
        </div>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th class="ts-w-chk">
                <input
                  v-if="selMode === 'checkbox'"
                  type="checkbox"
                  :checked="selAll"
                  aria-label="Select all"
                  @change="toggleSelAll"
                />
              </th>
              <th>ID</th>
              <th>Name</th>
              <th>Category</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in selRows" :key="row.id">
              <td>
                <input v-if="selMode === 'checkbox'" v-model="selChecked" type="checkbox" :value="row.id" aria-label="Select row" />
                <input v-else v-model="selRadio" type="radio" name="ts-sel-radio" :value="row.id" aria-label="Select row" />
              </td>
              <td class="ts-mono ts-muted">{{ row.id }}</td>
              <td class="ts-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
            </tr>
          </tbody>
        </table>
        <div class="ts-toast">{{ selOutput }}</div>
      </div>
    </template>

    <!-- 11. RESPONSIVE -->
    <template v-else-if="demo === 'responsive'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Shrink the viewport, then expand a row to see hidden columns</span>
        <div class="ts-seg">
          <button
            v-for="v in ['desktop', 'tablet', 'phone']"
            :key="v"
            type="button"
            :class="{ on: respViewport === v }"
            @click="respViewport = v"
          >
            {{ v }}
          </button>
        </div>
      </div>
      <div class="ts-card ts-resp" :class="`ts-resp-${respViewport}`">
        <table class="ts-table">
          <thead>
            <tr>
              <th class="ts-w-chk"><input type="checkbox" aria-label="Select all" /></th>
              <th v-for="col in respVisible" :key="col.key" :class="{ 'ts-end': col.key === 'price' || col.key === 'calories' }">
                {{ col.label }}
              </th>
              <th class="ts-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <template v-for="row in respRows" :key="row.id">
              <tr>
                <td><input type="checkbox" aria-label="Select row" /></td>
                <td v-for="col in respVisible" :key="col.key" :class="{ 'ts-strong': col.key === 'name', 'ts-end ts-mono': col.key === 'price' || col.key === 'calories' }">
                  <button
                    v-if="col.key === 'name' && respHidden.length"
                    type="button"
                    class="ts-expand-btn"
                    :aria-expanded="respExpanded.includes(row.id)"
                    aria-label="Show hidden columns"
                    @click="toggleRespRow(row.id)"
                  >
                    {{ respExpanded.includes(row.id) ? '−' : '+' }}
                  </button>
                  {{ row[col.key] }}
                </td>
                <td class="ts-end"><span class="ts-act-btn">Edit</span></td>
              </tr>
              <tr v-if="respHidden.length && respExpanded.includes(row.id)" class="ts-detail-row">
                <td :colspan="respVisible.length + 2">
                  <div v-for="col in respHidden" :key="col.key" class="ts-resp-item">
                    <span class="ts-muted">{{ col.label }}</span>
                    <span class="ts-strong">{{ row[col.key] }}</span>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <p class="ts-note">
        Fixed: <code>checkbox</code>, <code>name</code>, <code>actions</code>.
        Hidden now: <code>{{ respHidden.map((c) => c.key).join(', ') || 'none' }}</code>
      </p>
    </template>

    <!-- 12. PERSIST STATE -->
    <template v-else-if="demo === 'persist'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <span>Interactive · Sort, filter or hide a column, then reload</span>
        <button type="button" class="ts-mini-btn" @click="reloadPersist">↻ Reload page</button>
      </div>
      <div class="ts-card">
        <div class="ts-toolbar ts-align-left ts-wrap">
          <span class="ts-muted ts-xs">persist(tableItems:</span>
          <label v-for="item in ['columns', 'filters', 'sorting']" :key="item" class="ts-check">
            <input v-model="persistItems" type="checkbox" :value="item" @change="savePersist" />
            <code>{{ item }}</code>
          </label>
          <span class="ts-muted ts-xs">)</span>
        </div>
        <div class="ts-toolbar ts-align-left ts-wrap">
          <select v-model="persistState.category" class="ts-select" aria-label="Category filter" @change="savePersist">
            <option value="all">All categories</option>
            <option value="Main dish">Main dish</option>
            <option value="Dessert">Dessert</option>
            <option value="Snack">Snack</option>
          </select>
          <label class="ts-check">
            <input v-model="persistState.hidePrice" type="checkbox" @change="savePersist" />
            Hide Price column
          </label>
        </div>
        <table class="ts-table">
          <thead>
            <tr>
              <th>
                <button type="button" class="ts-sort-btn" @click="cyclePersistSort">
                  Name {{ persistState.sortDir === 'asc' ? '↑' : persistState.sortDir === 'desc' ? '↓' : '⇅' }}
                </button>
              </th>
              <th>Category</th>
              <th v-if="!persistState.hidePrice" class="ts-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in persistRows" :key="row.id">
              <td class="ts-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
              <td v-if="!persistState.hidePrice" class="ts-end ts-mono">$ {{ row.price.toFixed(2) }}</td>
            </tr>
          </tbody>
        </table>
        <div class="ts-toast">
          pg:ProductTable = {{ persistStorageText }}
          <template v-if="persistNotice"><br />{{ persistNotice }}</template>
        </div>
      </div>
    </template>

    <!-- 13. DEFER LOADING -->
    <template v-else-if="demo === 'defer-loading'">
      <div class="ts-bar">
        <span class="ts-dot"></span>
        <label class="ts-check">
          <input v-model="deferOn" type="checkbox" />
          <code>$deferLoading = {{ deferOn ? 'true' : 'false' }}</code>
        </label>
        <button type="button" class="ts-mini-btn" @click="mountDefer">↻ Reload page</button>
      </div>
      <div class="ts-card">
        <table class="ts-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th class="ts-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="deferLoading">
              <td colspan="3" class="ts-empty">
                <span class="ts-spinner" aria-hidden="true"></span>
                Loading
              </td>
            </tr>
            <template v-else>
              <tr v-for="row in deferRowsData" :key="row.id">
                <td class="ts-mono ts-muted">{{ row.id }}</td>
                <td class="ts-strong">{{ row.name }}</td>
                <td class="ts-end ts-mono">{{ row.price }}</td>
              </tr>
            </template>
          </tbody>
        </table>
        <div class="ts-toast">{{ deferLog }}</div>
      </div>
    </template>

    <!-- 14. AUTO-REFRESH -->
    <template v-else-if="demo === 'auto-refresh'">
      <div class="ts-bar">
        <span class="ts-dot" :class="{ 'ts-dot-live': !arPaused }"></span>
        <span>Interactive · <code>wire:poll.{{ arInterval }}s</code> dispatches <code>pg:eventRefresh-ProductTable</code></span>
        <div class="ts-seg">
          <button
            v-for="s in [5, 10]"
            :key="s"
            type="button"
            :class="{ on: arInterval === s }"
            @click="setArInterval(s)"
          >
            {{ s }}s
          </button>
        </div>
      </div>
      <div class="ts-card">
        <div class="ts-toolbar ts-align-left">
          <button type="button" class="ts-btn" @click="arPaused = !arPaused">{{ arPaused ? '▶ Resume' : '❚❚ Pause' }}</button>
          <button type="button" class="ts-btn" @click="refreshAr">Refresh now</button>
          <span class="ts-muted ts-sm">{{ arPaused ? 'Polling paused' : `Next refresh in ${arCountdown}s` }}</span>
        </div>
        <table class="ts-table">
          <thead>
            <tr>
              <th>Dish</th>
              <th class="ts-end">Stock</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in arRows" :key="row.id">
              <td class="ts-strong">{{ row.name }}</td>
              <td class="ts-end ts-mono" :class="{ 'ts-flash': arFlash.includes(row.id) }">{{ row.stock }}</td>
            </tr>
          </tbody>
        </table>
        <div class="ts-toast">Refreshed {{ arRefreshes }} time{{ arRefreshes === 1 ? '' : 's' }}</div>
      </div>
    </template>
  </figure>
</template>

<style scoped>
.ts-frame {
  margin: 16px 0 24px;
  padding: 12px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.ts-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

.ts-bar code {
  font-size: 11.5px;
}

.ts-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
  flex: none;
}

.ts-seg {
  margin-left: auto;
  display: inline-flex;
  padding: 2px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  gap: 2px;
}

.ts-seg button {
  padding: 2px 8px;
  border-radius: 5px;
  border: 0;
  background: transparent;
  color: var(--vp-c-text-2);
  font-size: 11.5px;
  font-weight: 500;
  cursor: pointer;
}

.ts-seg button.on {
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.ts-card {
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  overflow: hidden;
}

.ts-rel {
  position: relative;
}

.ts-rel-dropdown {
  overflow: visible;
  min-height: 310px;
}

.ts-rel-flyout {
  overflow: hidden;
  min-height: 320px;
}

.ts-toolbar {
  display: flex;
  align-items: center;
  padding: 10px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  gap: 8px;
}

.ts-toolbar-group {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.ts-align-left {
  justify-content: flex-start;
}
.ts-align-center {
  justify-content: center;
}
.ts-align-right {
  justify-content: flex-end;
}

.ts-input,
.ts-select {
  min-width: 0;
  height: 30px;
  padding: 0 9px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
  color: var(--vp-c-text-1);
  font-size: 12.5px;
}

.ts-panel .ts-input,
.ts-panel .ts-select,
.ts-fb-row .ts-input,
.ts-fb-row .ts-select {
  width: 100%;
}

.ts-input-sm,
.ts-select-sm {
  height: 26px;
  width: 100%;
  font-size: 12px;
}

.ts-input-num {
  width: 72px;
  height: 26px;
  font-family: var(--vp-font-family-mono);
}

.ts-btn,
.ts-mini-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-1);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.ts-mini-btn {
  margin-left: auto;
  padding: 2px 8px;
}

.ts-btn-badge {
  display: inline-grid;
  place-items: center;
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
  color: #14171d;
  font-size: 10px;
  font-weight: 700;
}

.ts-table {
  width: 100%;
  margin: 0 !important;
  border-collapse: collapse;
  font-size: 13px;
  box-shadow: none !important;
  border-radius: 0 !important;
  background: transparent !important;
  overflow: visible !important;
}

.ts-table th,
.ts-table td {
  padding: 8px 12px;
  text-align: left;
  border-bottom: 1px solid var(--vp-c-divider);
}

.ts-table th {
  font-size: 12px;
  font-weight: 600;
  color: var(--vp-c-text-2);
  background: var(--vp-c-bg-alt);
}

.ts-filter-row th {
  padding: 6px 8px;
  background: var(--vp-c-bg);
}

.ts-table tbody tr:last-child td {
  border-bottom: 0;
}

.ts-w-chk {
  width: 34px;
}

.ts-end {
  text-align: right !important;
}

.ts-strong {
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.ts-muted {
  color: var(--vp-c-text-3);
}

.ts-sm {
  font-size: 12px;
}

.ts-xs {
  font-size: 11px;
}

.ts-mono {
  font-family: var(--vp-font-family-mono);
  font-size: 12.5px;
}

.ts-empty {
  padding: 20px 12px !important;
  text-align: center !important;
  color: var(--vp-c-text-3);
  font-size: 12.5px;
}

.ts-badge {
  display: inline-flex;
  margin-left: 4px;
  padding: 1px 7px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
}

.ts-badge-green {
  background: rgba(16, 185, 129, 0.14);
  color: #047857;
}
.dark .ts-badge-green {
  color: #34d399;
}

.ts-badge-red {
  background: rgba(239, 68, 68, 0.14);
  color: #b91c1c;
}
.dark .ts-badge-red {
  color: #f87171;
}

.ts-footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 9px 12px;
  border-top: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
}

.ts-footer-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

.ts-pages {
  display: inline-flex;
  gap: 4px;
}

.ts-pages button {
  min-width: 28px;
  height: 28px;
  padding: 0 8px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  color: var(--vp-c-text-2);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.ts-pages button.on {
  border-color: var(--vp-c-brand-3);
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
}

.ts-pages button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

/* Filter Pills & Panels */
.ts-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  padding: 8px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
}

.ts-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid color-mix(in srgb, var(--vp-c-brand-3) 40%, transparent);
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-size: 11.5px;
  font-weight: 500;
  cursor: pointer;
}

.ts-panel {
  position: absolute;
  right: 12px;
  top: 46px;
  z-index: 15;
  width: 280px;
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring), 0 14px 32px -8px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}

.ts-panel-flyout {
  top: 0;
  right: 0;
  bottom: 0;
  border-radius: 0;
  display: flex;
  flex-direction: column;
}

.ts-panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 9px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  font-size: 12.5px;
}

.ts-panel-body {
  padding: 10px 12px;
  display: grid;
  gap: 8px;
  flex: 1;
}

.ts-field {
  display: grid;
  gap: 4px;
  font-size: 11.5px;
  color: var(--vp-c-text-2);
}

.ts-row-2 {
  display: grid;
  grid-template-columns: 100px minmax(0, 1fr);
  gap: 6px;
}

.ts-panel-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 12px;
  border-top: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
}

.ts-link-btn {
  border: 0;
  background: transparent;
  color: var(--vp-c-text-2);
  font-size: 12px;
  cursor: pointer;
}

.ts-brand-btn {
  padding: 4px 10px;
  border: 0;
  border-radius: 6px;
  background: var(--vp-button-brand-bg);
  color: var(--vp-button-brand-text);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

/* Filter Builder */
.ts-fb-box {
  padding: 10px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
  display: grid;
  gap: 8px;
}

.ts-fb-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.ts-fb-match {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  font-weight: 600;
}

.ts-fb-rows {
  display: grid;
  gap: 6px;
}

.ts-fb-row {
  display: grid;
  grid-template-columns: 110px 95px 1fr 26px;
  gap: 6px;
  align-items: center;
}

.ts-icon-del {
  width: 26px;
  height: 26px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  color: var(--vp-c-text-3);
  cursor: pointer;
}

/* Tabs */
.ts-tabs-wrap {
  display: flex;
  margin-bottom: 10px;
}

.ts-tabs-strip {
  display: inline-flex;
  gap: 4px;
  padding: 4px;
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
}

.ts-tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 7px;
  border: 0;
  background: transparent;
  font-size: 12.5px;
  font-weight: 500;
  color: var(--vp-c-text-2);
  cursor: pointer;
}

.ts-tab.on {
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.ts-tab small {
  padding: 0 6px;
  border-radius: 999px;
  font-size: 11px;
  background: var(--vp-c-bg-soft);
}

.ts-tab.on small {
  background: var(--vp-c-brand-soft);
}

/* Rules & Actions */
.ts-row-danger td {
  background: rgba(239, 68, 68, 0.08);
}

.ts-actions-cell {
  display: inline-flex;
  gap: 6px;
}

.ts-act-btn {
  padding: 4px 10px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-1);
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
}

.ts-act-hot {
  border-color: transparent;
  background: var(--vp-button-brand-bg);
  color: var(--vp-button-brand-text);
  font-weight: 600;
}

.ts-danger-btn {
  padding: 5px 12px;
  border: 0;
  border-radius: 7px;
  background: #dc2626;
  color: #ffffff;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.ts-danger-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.ts-toast {
  padding: 8px 12px;
  border-top: 1px solid var(--vp-c-divider);
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
}

/* Buttons */
.ts-icon-btn {
  display: inline-grid;
  place-items: center;
  padding: 4px 7px;
}

.ts-act-btn:disabled,
.ts-brand-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.ts-act-danger {
  color: #b91c1c;
}
.dark .ts-act-danger {
  color: #f87171;
}

.ts-detail-row td {
  background: var(--vp-c-bg-alt);
  color: var(--vp-c-text-2);
  font-size: 12.5px;
}

.ts-modal-backdrop {
  position: absolute;
  inset: 0;
  z-index: 20;
  display: grid;
  place-items: center;
  background: rgba(0, 0, 0, 0.35);
}

.ts-modal {
  width: min(300px, 90%);
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring), 0 14px 32px -8px rgba(0, 0, 0, 0.35);
  overflow: hidden;
  font-size: 13px;
}

.ts-modal p {
  margin: 0;
  padding: 12px 12px 8px;
}

.ts-modal .ts-field {
  padding: 0 12px 10px;
}

/* Responsive */
.ts-resp {
  margin: 0 auto;
  transition: max-width 0.25s ease;
}
.ts-resp-desktop {
  max-width: 100%;
}
.ts-resp-tablet {
  max-width: 440px;
}
.ts-resp-phone {
  max-width: 320px;
}

.ts-expand-btn {
  width: 18px;
  height: 18px;
  margin-right: 4px;
  border-radius: 999px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-brand-1);
  font-size: 12px;
  line-height: 1;
  cursor: pointer;
}

.ts-resp-item {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 2px 0;
}

.ts-note {
  margin: 8px 0 0 !important;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

/* Persist, defer & refresh */
.ts-wrap {
  flex-wrap: wrap;
}

.ts-check {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  color: var(--vp-c-text-2);
  cursor: pointer;
}

.ts-sort-btn {
  padding: 0;
  border: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  cursor: pointer;
}

.ts-spinner {
  display: inline-block;
  width: 12px;
  height: 12px;
  margin-right: 6px;
  vertical-align: -1px;
  border-radius: 999px;
  border: 2px solid var(--vp-c-divider);
  border-top-color: var(--vp-c-brand-1);
  animation: ts-spin 0.8s linear infinite;
}

@keyframes ts-spin {
  to {
    transform: rotate(360deg);
  }
}

.ts-dot-live {
  animation: ts-pulse 1.4s ease-in-out infinite;
}

@keyframes ts-pulse {
  50% {
    opacity: 0.3;
  }
}

.ts-flash {
  background: var(--vp-c-brand-soft);
  transition: background 0.3s ease;
}

.ts-select-all td {
  background: var(--vp-c-brand-soft);
  font-size: 12.5px;
}
.ts-text-btn {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--vp-c-brand-1);
  font-size: inherit;
  font-weight: 600;
  text-decoration: underline;
  cursor: pointer;
}
.ts-row-link {
  cursor: pointer;
}
.ts-row-link:hover td {
  background: var(--vp-c-bg-alt);
}
.ts-row-link:focus-visible {
  outline: 2px solid var(--vp-c-brand-3);
  outline-offset: -2px;
}
.ts-menu-card {
  overflow: visible;
  min-height: 236px;
}
.ts-menu-wrap {
  position: relative;
}
.ts-menu {
  position: absolute;
  top: calc(100% + 4px);
  right: 0;
  z-index: 15;
  min-width: 130px;
  padding: 4px 0;
  border-radius: 8px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring), 0 10px 24px -8px rgba(0, 0, 0, 0.3);
}
.ts-menu button {
  display: block;
  width: 100%;
  padding: 5px 12px;
  border: 0;
  background: transparent;
  font-size: 12.5px;
  text-align: left;
  cursor: pointer;
}
.ts-menu button:hover {
  background: var(--vp-c-bg-soft);
}
.ts-group-row td {
  background: var(--vp-c-bg-alt);
}
.ts-table tbody .ts-group-row:last-child td {
  border-bottom: 1px solid var(--vp-c-divider);
}
.ts-group-row button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--vp-c-text-1);
  font-size: 13px;
  cursor: pointer;
}
.ts-group-row svg {
  transition: transform 0.15s;
}
.ts-group-row button[aria-expanded='false'] svg {
  transform: rotate(-90deg);
}

@media (prefers-reduced-motion: reduce) {
  .ts-spinner,
  .ts-dot-live {
    animation: none;
  }
}
</style>
