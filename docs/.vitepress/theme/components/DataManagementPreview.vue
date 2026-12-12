<script setup>
import { computed, onUnmounted, ref } from 'vue'

const props = defineProps({
  demo: {
    type: String,
    required: true,
    validator: (v) =>
      [
        'formatting',
        'searching',
        'sorting',
        'editing',
        'inline-editing',
        'validating',
        'summarizing',
        'exporting',
        'empty-state',
      ].includes(v),
  },
})

/* ---------- 1. Formatting Data ---------- */
const fmtView = ref('formatted')
const fmtRows = [
  {
    id: 1,
    rawName: 'Moqueca Baiana',
    rawPrice: 18.0,
    rawStock: 1,
    rawDate: '2026-12-01 10:05:44',
    dateFmt: '01/12/2026 10:05',
    priceFmt: '€ 18,00',
    status: 'in_stock',
    rating: 5,
  },
  {
    id: 2,
    rawName: 'Pao de Queijo',
    rawPrice: 3.2,
    rawStock: 0,
    rawDate: '2026-12-08 14:20:00',
    dateFmt: '08/12/2026 14:20',
    priceFmt: '€ 3,20',
    status: 'sold_out',
    rating: 4,
  },
]

/* ---------- 2. Searching Data + Power Search ---------- */
const searchInput = ref('price:>10 -stock:false')
const searchHelpOpen = ref(true)
const searchExamples = ['price:>10', '-stock:false', 'name:Moqueca', 'price:3..15']
const searchDataset = [
  { id: 1, name: 'Moqueca Baiana', price: 18.0, stock: true },
  { id: 2, name: 'Feijoada Completa', price: 14.9, stock: true },
  { id: 3, name: 'Pao de Queijo', price: 3.2, stock: false },
  { id: 4, name: 'Pastel de Nata', price: 2.5, stock: true },
]

const searchResults = computed(() => {
  const tokens = searchInput.value.trim().split(/\s+/).filter(Boolean)
  let freeText = []
  const filters = []

  for (const t of tokens) {
    const neg = t.startsWith('-')
    const raw = neg ? t.slice(1) : t
    const idx = raw.indexOf(':')
    if (idx > 0) {
      const k = raw.slice(0, idx).toLowerCase()
      const v = raw.slice(idx + 1).replace(/^"|"$/g, '')
      if (['price', 'stock', 'name'].includes(k)) {
        filters.push({ k, v, neg })
        continue
      }
    }
    freeText.push(t.toLowerCase())
  }

  return searchDataset.filter((row) => {
    for (const f of filters) {
      let ok = true
      if (f.k === 'stock') ok = String(row.stock) === f.v.toLowerCase()
      if (f.k === 'name') ok = row.name.toLowerCase().includes(f.v.toLowerCase())
      if (f.k === 'price') {
        if (f.v.includes('..')) {
          const [a, b] = f.v.split('..').map(Number)
          ok = (!Number.isNaN(a) ? row.price >= a : true) && (!Number.isNaN(b) ? row.price <= b : true)
        } else if (f.v.startsWith('>')) ok = row.price > Number(f.v.slice(1))
        else if (f.v.startsWith('<')) ok = row.price < Number(f.v.slice(1))
        else ok = row.price === Number(f.v)
      }
      if (f.neg ? ok : !ok) return false
    }
    if (freeText.length) {
      const q = freeText.join(' ')
      if (!row.name.toLowerCase().includes(q)) return false
    }
    return true
  })
})

function appendToken(tok) {
  searchInput.value = searchInput.value ? `${searchInput.value} ${tok}` : tok
}

/* ---------- 3. Sorting Data ---------- */
const sortNatural = ref(true)
const sortState = ref([{ field: 'image', dir: 'asc' }])
const sortDataset = [
  { id: 1, category: 'Dessert', image: 'img1.png', price: 2.5 },
  { id: 2, category: 'Main', image: 'img10.png', price: 18.0 },
  { id: 3, category: 'Main', image: 'img2.png', price: 14.9 },
  { id: 4, category: 'Dessert', image: 'img12.png', price: 1.8 },
]

function clickSort(field, e) {
  const existingIdx = sortState.value.findIndex((s) => s.field === field)
  const nextDir = existingIdx === -1 ? 'asc' : sortState.value[existingIdx].dir === 'asc' ? 'desc' : null

  if (e.shiftKey) {
    const copy = [...sortState.value]
    if (existingIdx === -1) copy.push({ field, dir: 'asc' })
    else if (nextDir) copy[existingIdx] = { field, dir: nextDir }
    else copy.splice(existingIdx, 1)
    sortState.value = copy
  } else {
    sortState.value = nextDir ? [{ field, dir: nextDir }] : []
  }
}

const sortedRows = computed(() => {
  const list = [...sortDataset]
  if (!sortState.value.length) return list
  return list.sort((a, b) => {
    for (const { field, dir } of sortState.value) {
      let cmp = 0
      if (field === 'price') cmp = a.price - b.price
      else if (field === 'image' && sortNatural.value) {
        cmp = String(a[field]).localeCompare(String(b[field]), undefined, { numeric: true })
      } else {
        cmp = String(a[field]).localeCompare(String(b[field]))
      }
      if (cmp !== 0) return dir === 'asc' ? cmp : -cmp
    }
    return 0
  })
})

function sortDirFor(field) {
  return sortState.value.find((s) => s.field === field)?.dir ?? null
}

/* ---------- 4. Editing Data (editOnClick + toggleable) ---------- */
const editRows = ref([
  { id: 1, name: 'Moqueca Baiana', inStock: true },
  { id: 2, name: 'Feijoada Completa', inStock: false },
])
const editingCellId = ref(null)
const editingDraft = ref('')
const editEventLog = ref('Click a product name or toggle a switch to fire onPluginUpdated()')

function startEditCell(row) {
  editingCellId.value = row.id
  editingDraft.value = row.name
}

function commitEditCell(row) {
  if (editingCellId.value !== row.id) return
  const val = editingDraft.value.trim() || '- empty -'
  row.name = val
  editingCellId.value = null
  editEventLog.value = `onPluginUpdated('editable', 'updated', ['id' => '${row.id}', 'field' => 'name', 'value' => '${val}'])`
}

function toggleStock(row) {
  row.inStock = !row.inStock
  editEventLog.value = `onPluginUpdated('toggleable', 'updated', ['id' => '${row.id}', 'field' => 'in_stock', 'value' => '${row.inStock ? 1 : 0}'])`
}

/* ---------- 5. Inline Editing (editable() popover) ---------- */
const ieRows = ref([
  { id: 1, name: 'Moqueca Baiana', price: 18.0, status: 'published' },
  { id: 2, name: 'Pastel de Nata', price: 2.5, status: 'draft' },
])
const ieOpen = ref({ id: 1, field: 'name' })
const ieDraft = ref('Moqueca Baiana')
const ieError = ref('')
const ieSavedKey = ref('')

function openInlinePopover(row, field) {
  ieOpen.value = { id: row.id, field }
  ieDraft.value = row[field]
  ieError.value = ''
}

function saveInlinePopover(row) {
  const { field } = ieOpen.value
  if (field === 'name' && (!String(ieDraft.value).trim() || String(ieDraft.value).trim().length < 2)) {
    ieError.value = 'The Name field is required.'
    return
  }
  if (field === 'price' && (Number(ieDraft.value) < 0 || ieDraft.value === '')) {
    ieError.value = 'The Price must be at least 0.'
    return
  }
  row[field] = field === 'price' ? Number(ieDraft.value) : ieDraft.value
  ieError.value = ''
  ieOpen.value = null
  ieSavedKey.value = `${row.id}-${field}`
  setTimeout(() => {
    ieSavedKey.value = ''
  }, 1100)
}

/* ---------- 6. Validating Data ---------- */
const valRows = ref([
  { id: 1, name: 'Moqueca Baiana', error: '' },
  { id: 2, name: 'Feijoada', error: 'The name.2 field must be at least 3 characters.' },
])
const valDrafts = ref({ 1: 'Moqueca Baiana', 2: 'Fe' })

function submitValidation(row) {
  const v = String(valDrafts.value[row.id] ?? '').trim()
  if (!v) {
    row.error = `The name.${row.id} field is required.`
  } else if (v.length < 3) {
    row.error = `The name.${row.id} field must be at least 3 characters.`
  } else {
    row.name = v
    row.error = ''
  }
}

/* ---------- 7. Summarizing Data ---------- */
const sumLocation = ref('both')
const sumPrices = ref([
  { id: 1, name: 'Moqueca Baiana', price: 18.0 },
  { id: 2, name: 'Feijoada Completa', price: 14.9 },
  { id: 3, name: 'Pastel de Nata', price: 2.5 },
])
const sumTotal = computed(() => sumPrices.value.reduce((acc, r) => acc + (Number(r.price) || 0), 0))
const sumAvg = computed(() => sumTotal.value / sumPrices.value.length)
const sumCount = computed(() => sumPrices.value.length)

/* ---------- 8. Exporting Data ---------- */
const exportMenuOpen = ref(true)
const exportProgress = ref(null)
const exportDoneFile = ref('')
let exportTimer = null

function startExport(type) {
  exportMenuOpen.value = false
  exportDoneFile.value = ''
  exportProgress.value = 12
  clearInterval(exportTimer)
  exportTimer = setInterval(() => {
    if (exportProgress.value >= 100) {
      clearInterval(exportTimer)
      exportProgress.value = null
      exportDoneFile.value = `my-export-file.${type}`
    } else {
      exportProgress.value = Math.min(100, exportProgress.value + 22)
    }
  }, 180)
}

onUnmounted(() => clearInterval(exportTimer))

/* ---------- 9. Empty Data State ---------- */
const emptyMode = ref('custom')
</script>

<template>
  <figure class="dm-frame">
    <!-- 1. FORMATTING DATA -->
    <template v-if="demo === 'formatting'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Compare raw datasource attributes vs formatted <code>fields()</code></span>
        <div class="dm-seg">
          <button type="button" :class="{ on: fmtView === 'raw' }" @click="fmtView = 'raw'">Raw model</button>
          <button type="button" :class="{ on: fmtView === 'formatted' }" @click="fmtView = 'formatted'">Formatted fields()</button>
        </div>
      </div>
      <div class="dm-card">
        <table class="dm-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Created</th>
              <th>Status</th>
              <th class="dm-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in fmtRows" :key="row.id">
              <td class="dm-strong">
                <span v-if="fmtView === 'raw'">{{ row.rawName }}</span>
                <a v-else class="dm-link" href="#formatting-common-data-types" @click.prevent>{{ row.rawName }} ↗</a>
              </td>
              <td class="dm-mono">{{ fmtView === 'raw' ? row.rawDate : row.dateFmt }}</td>
              <td>
                <span v-if="fmtView === 'raw'" class="dm-mono">{{ row.rawStock }}</span>
                <span v-else class="dm-badge" :class="row.status === 'in_stock' ? 'dm-badge-green' : 'dm-badge-red'">
                  {{ row.status }}
                </span>
              </td>
              <td class="dm-end dm-mono">{{ fmtView === 'raw' ? row.rawPrice : row.priceFmt }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 2. SEARCHING DATA + POWER SEARCH -->
    <template v-else-if="demo === 'searching'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Try Power Search tokens (<code>price:&gt;10</code>, <code>-stock:false</code>)</span>
      </div>
      <div class="dm-card dm-rel">
        <div class="dm-toolbar">
          <div class="dm-search-wrap">
            <input v-model="searchInput" type="search" class="dm-input dm-search-input" placeholder="Search or type key:value..." />
            <button type="button" class="dm-help-btn" title="Power Search help" @click="searchHelpOpen = !searchHelpOpen">?</button>
          </div>
        </div>
        <div v-if="searchHelpOpen" class="dm-help-panel">
          <span class="dm-muted dm-xs">Click an example token to insert:</span>
          <div class="dm-token-list">
            <button v-for="tok in searchExamples" :key="tok" type="button" class="dm-token-btn" @click="appendToken(tok)">
              {{ tok }}
            </button>
          </div>
        </div>
        <table class="dm-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Stock</th>
              <th class="dm-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in searchResults" :key="row.id">
              <td class="dm-strong">{{ row.name }}</td>
              <td>
                <span class="dm-badge" :class="row.stock ? 'dm-badge-green' : 'dm-badge-red'">
                  {{ row.stock ? 'In stock' : 'Out' }}
                </span>
              </td>
              <td class="dm-end dm-mono">$ {{ row.price.toFixed(2) }}</td>
            </tr>
            <tr v-if="!searchResults.length">
              <td colspan="3" class="dm-empty">No matching rows.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 3. SORTING DATA -->
    <template v-else-if="demo === 'sorting'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Click headers to sort (hold <kbd>Shift</kbd> for multi-sort)</span>
        <label class="dm-check-inline">
          <input v-model="sortNatural" type="checkbox" />
          <span><code>naturalSort()</code></span>
        </label>
      </div>
      <div class="dm-card">
        <table class="dm-table">
          <thead>
            <tr>
              <th>
                <button type="button" class="dm-sort-btn" @click="clickSort('category', $event)">
                  Category <i>{{ sortDirFor('category') === 'asc' ? '↑' : sortDirFor('category') === 'desc' ? '↓' : '⇅' }}</i>
                </button>
              </th>
              <th>
                <button type="button" class="dm-sort-btn" @click="clickSort('image', $event)">
                  Image <i>{{ sortDirFor('image') === 'asc' ? '↑' : sortDirFor('image') === 'desc' ? '↓' : '⇅' }}</i>
                </button>
              </th>
              <th class="dm-end">
                <button type="button" class="dm-sort-btn dm-sort-end" @click="clickSort('price', $event)">
                  Price <i>{{ sortDirFor('price') === 'asc' ? '↑' : sortDirFor('price') === 'desc' ? '↓' : '⇅' }}</i>
                </button>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in sortedRows" :key="row.id">
              <td>{{ row.category }}</td>
              <td class="dm-mono dm-strong">{{ row.image }}</td>
              <td class="dm-end dm-mono">$ {{ row.price.toFixed(2) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 4. EDITING DATA (editOnClick + toggleable) -->
    <template v-else-if="demo === 'editing'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Click a name to edit (Enter saves) or toggle a switch</span>
      </div>
      <div class="dm-card">
        <table class="dm-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name (<code>editOnClick()</code>)</th>
              <th>In Stock (<code>toggleable()</code>)</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in editRows" :key="row.id">
              <td class="dm-mono dm-muted">{{ row.id }}</td>
              <td>
                <input
                  v-if="editingCellId === row.id"
                  v-model="editingDraft"
                  class="dm-input dm-input-sm"
                  autofocus
                  @keydown.enter="commitEditCell(row)"
                  @keydown.escape="editingCellId = null"
                  @blur="commitEditCell(row)"
                />
                <button v-else type="button" class="dm-cell-edit" @click="startEditCell(row)">
                  {{ row.name }}
                </button>
              </td>
              <td>
                <button
                  type="button"
                  class="dm-switch"
                  :class="{ on: row.inStock }"
                  :aria-pressed="row.inStock"
                  @click="toggleStock(row)"
                >
                  <span></span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="dm-toast">{{ editEventLog }}</div>
      </div>
    </template>

    <!-- 5. INLINE EDITING (editable() popover) -->
    <template v-else-if="demo === 'inline-editing'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Click any cell to open the inline editor popover with validation</span>
      </div>
      <div class="dm-card dm-ie-card">
        <table class="dm-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Status</th>
              <th class="dm-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in ieRows" :key="row.id">
              <td class="dm-ie-cell" :class="{ 'dm-flash': ieSavedKey === `${row.id}-name` }">
                <button type="button" class="dm-cell-edit" @click="openInlinePopover(row, 'name')">{{ row.name }}</button>
                <form
                  v-if="ieOpen && ieOpen.id === row.id && ieOpen.field === 'name'"
                  class="dm-popover"
                  @submit.prevent="saveInlinePopover(row)"
                >
                  <div class="dm-pop-field-wrap">
                    <input
                      v-model="ieDraft"
                      class="dm-pop-input"
                      aria-label="Name"
                      :aria-invalid="ieError ? 'true' : 'false'"
                      @keydown.escape.prevent="ieOpen = null"
                    />
                    <div class="dm-pop-actions">
                      <button type="button" class="dm-pop-icon" aria-label="Cancel" @click="ieOpen = null">
                        <svg viewBox="0 0 20 20" width="14" height="14" fill="currentColor" aria-hidden="true">
                          <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                      </button>
                      <button
                        type="submit"
                        class="dm-pop-confirm"
                        :class="{ 'dm-pop-error-icon': ieError }"
                        aria-label="Save"
                      >
                        <svg v-if="!ieError" viewBox="0 0 20 20" width="15" height="15" fill="currentColor" aria-hidden="true">
                          <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                        </svg>
                        <svg v-else viewBox="0 0 20 20" width="15" height="15" fill="currentColor" aria-hidden="true">
                          <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                        </svg>
                      </button>
                    </div>
                  </div>
                  <p v-if="ieError" class="dm-pop-err" role="alert">{{ ieError }}</p>
                </form>
              </td>
              <td class="dm-ie-cell" :class="{ 'dm-flash': ieSavedKey === `${row.id}-status` }">
                <button type="button" class="dm-cell-edit" @click="openInlinePopover(row, 'status')">
                  <span class="dm-badge" :class="row.status === 'published' ? 'dm-badge-green' : 'dm-badge-amber'">
                    {{ row.status }}
                  </span>
                </button>
                <div v-if="ieOpen && ieOpen.id === row.id && ieOpen.field === 'status'" class="dm-popover">
                  <select v-model="ieDraft" class="dm-pop-input" @change="saveInlinePopover(row)">
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                  </select>
                </div>
              </td>
              <td class="dm-end dm-ie-cell" :class="{ 'dm-flash': ieSavedKey === `${row.id}-price` }">
                <button type="button" class="dm-cell-edit dm-mono" @click="openInlinePopover(row, 'price')">
                  $ {{ row.price.toFixed(2) }}
                </button>
                <form
                  v-if="ieOpen && ieOpen.id === row.id && ieOpen.field === 'price'"
                  class="dm-popover dm-popover-r"
                  @submit.prevent="saveInlinePopover(row)"
                >
                  <div class="dm-pop-field-wrap">
                    <input
                      v-model="ieDraft"
                      type="number"
                      step="any"
                      class="dm-pop-input"
                      aria-label="Price"
                      @keydown.escape.prevent="ieOpen = null"
                    />
                    <div class="dm-pop-actions">
                      <button type="button" class="dm-pop-icon" aria-label="Cancel" @click="ieOpen = null">
                        <svg viewBox="0 0 20 20" width="14" height="14" fill="currentColor" aria-hidden="true">
                          <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                      </button>
                      <button
                        type="submit"
                        class="dm-pop-confirm"
                        :class="{ 'dm-pop-error-icon': ieError }"
                        aria-label="Save"
                      >
                        <svg v-if="!ieError" viewBox="0 0 20 20" width="15" height="15" fill="currentColor" aria-hidden="true">
                          <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                        </svg>
                        <svg v-else viewBox="0 0 20 20" width="15" height="15" fill="currentColor" aria-hidden="true">
                          <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                        </svg>
                      </button>
                    </div>
                  </div>
                  <p v-if="ieError" class="dm-pop-err" role="alert">{{ ieError }}</p>
                </form>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 6. VALIDATING DATA -->
    <template v-else-if="demo === 'validating'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Edit a cell with &lt; 3 characters to trigger <code>@error($field.'.'.$id)</code></span>
      </div>
      <div class="dm-card">
        <table class="dm-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name (<code>'name.*' =&gt; ['required', 'min:3']</code>)</th>
              <th class="dm-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in valRows" :key="row.id">
              <td class="dm-mono dm-muted">{{ row.id }}</td>
              <td>
                <input
                  v-model="valDrafts[row.id]"
                  class="dm-input"
                  :class="{ 'dm-input-err': row.error }"
                  @keydown.enter="submitValidation(row)"
                />
                <div v-if="row.error" class="dm-err">{{ row.error }}</div>
              </td>
              <td class="dm-end">
                <button type="button" class="dm-brand-btn" @click="submitValidation(row)">Validate</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 7. SUMMARIZING DATA -->
    <template v-else-if="demo === 'summarizing'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Edit prices to watch header &amp; footer summaries recalculate</span>
        <div class="dm-seg">
          <button type="button" :class="{ on: sumLocation === 'header' }" @click="sumLocation = 'header'">Header</button>
          <button type="button" :class="{ on: sumLocation === 'footer' }" @click="sumLocation = 'footer'">Footer</button>
          <button type="button" :class="{ on: sumLocation === 'both' }" @click="sumLocation = 'both'">Both</button>
        </div>
      </div>
      <div class="dm-card">
        <table class="dm-table">
          <thead>
            <tr>
              <th>Product</th>
              <th class="dm-end">Price</th>
            </tr>
            <tr v-if="sumLocation === 'header' || sumLocation === 'both'" class="dm-sum-row">
              <td>Summary (header)</td>
              <td class="dm-end dm-mono">
                Sum: <strong>$ {{ sumTotal.toFixed(2) }}</strong> · Avg: <strong>$ {{ sumAvg.toFixed(2) }}</strong>
              </td>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in sumPrices" :key="row.id">
              <td class="dm-strong">{{ row.name }}</td>
              <td class="dm-end">
                <input v-model.number="row.price" type="number" step="0.1" class="dm-input dm-input-num" />
              </td>
            </tr>
          </tbody>
          <tfoot v-if="sumLocation === 'footer' || sumLocation === 'both'">
            <tr class="dm-sum-row">
              <td>Summary (footer)</td>
              <td class="dm-end dm-mono">
                Count: <strong>{{ sumCount }}</strong> · Sum: <strong>$ {{ sumTotal.toFixed(2) }}</strong>
              </td>
            </tr>
          </tfoot>
        </table>
      </div>
    </template>

    <!-- 8. EXPORTING DATA -->
    <template v-else-if="demo === 'exporting'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Trigger a queued export to preview <code>progressView()</code></span>
      </div>
      <div class="dm-card dm-exp-card">
        <div class="dm-toolbar dm-toolbar-end">
          <div class="dm-dropdown-wrap">
            <button type="button" class="dm-btn" @click="exportMenuOpen = !exportMenuOpen">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <path d="m7 10 5 5 5-5" />
                <path d="M12 15V3" />
              </svg>
              Export
            </button>
            <div v-if="exportMenuOpen" class="dm-exp-menu">
              <button type="button" @click="startExport('xlsx')">Export XLSX (all)</button>
              <button type="button" @click="startExport('csv')">Export CSV (all)</button>
            </div>
          </div>
        </div>

        <div v-if="exportProgress !== null" class="dm-progress-box">
          <div class="dm-progress-head">
            <span>Exporting batch…</span>
            <span class="dm-mono">{{ exportProgress }}%</span>
          </div>
          <div class="dm-progress-track">
            <div class="dm-progress-fill" :style="{ width: `${exportProgress}%` }"></div>
          </div>
        </div>

        <div v-if="exportDoneFile" class="dm-progress-box dm-progress-done">
          <span>Export completed:</span>
          <strong class="dm-mono">{{ exportDoneFile }}</strong>
        </div>

        <table class="dm-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th class="dm-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td class="dm-mono dm-muted">1</td>
              <td class="dm-strong">Moqueca Baiana</td>
              <td class="dm-end dm-mono">$ 18.00</td>
            </tr>
            <tr>
              <td class="dm-mono dm-muted">2</td>
              <td class="dm-strong">Feijoada Completa</td>
              <td class="dm-end dm-mono">$ 14.90</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 9. EMPTY DATA STATE -->
    <template v-else-if="demo === 'empty-state'">
      <div class="dm-bar">
        <span class="dm-dot"></span>
        <span>Interactive · Compare default empty state vs custom <code>renderEmptyState()</code> View</span>
        <div class="dm-seg">
          <button type="button" :class="{ on: emptyMode === 'default' }" @click="emptyMode = 'default'">Default</button>
          <button type="button" :class="{ on: emptyMode === 'custom' }" @click="emptyMode = 'custom'">Custom View</button>
        </div>
      </div>
      <div class="dm-card">
        <table class="dm-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Product</th>
              <th class="dm-end">Price</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="emptyMode === 'default'">
              <td colspan="3" class="dm-empty">No records found</td>
            </tr>
            <tr v-else>
              <td colspan="3" class="dm-empty-custom">
                <div class="dm-empty-box">
                  <strong>No products yet</strong>
                  <span>Create your first product to populate this table.</span>
                  <button type="button" class="dm-brand-btn">+ New product</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </figure>
</template>

<style scoped>
.dm-frame {
  margin: 16px 0 24px;
  padding: 12px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.dm-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

.dm-bar code {
  font-size: 11.5px;
}

.dm-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
  flex: none;
}

.dm-seg {
  margin-left: auto;
  display: inline-flex;
  padding: 2px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  gap: 2px;
}

.dm-seg button {
  padding: 2px 8px;
  border-radius: 5px;
  border: 0;
  background: transparent;
  color: var(--vp-c-text-2);
  font-size: 11.5px;
  font-weight: 500;
  cursor: pointer;
}

.dm-seg button.on {
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.dm-check-inline {
  margin-left: auto;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--vp-c-text-2);
  cursor: pointer;
}

.dm-card {
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  overflow: hidden;
}

.dm-ie-card {
  overflow: visible;
  min-height: 175px;
}

.dm-exp-card {
  overflow: visible;
}

.dm-rel {
  position: relative;
}

.dm-toolbar {
  display: flex;
  align-items: center;
  padding: 10px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  gap: 8px;
}

.dm-toolbar-end {
  justify-content: flex-end;
}

.dm-search-wrap {
  display: flex;
  align-items: center;
  gap: 6px;
  width: 100%;
}

.dm-search-input {
  flex: 1;
}

.dm-help-btn {
  width: 28px;
  height: 28px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-2);
  font-weight: 700;
  cursor: pointer;
}

.dm-help-panel {
  padding: 8px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
  display: grid;
  gap: 6px;
}

.dm-token-list {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.dm-token-btn {
  padding: 2px 8px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
  color: var(--vp-c-brand-1);
  cursor: pointer;
}

.dm-input,
.dm-select {
  width: 100%;
  min-width: 0;
  height: 30px;
  padding: 0 9px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
  color: var(--vp-c-text-1);
  font-size: 12.5px;
}

.dm-input-sm {
  height: 26px;
  width: 100%;
}

.dm-input-num {
  width: 78px;
  height: 26px;
  text-align: right;
  font-family: var(--vp-font-family-mono);
}

.dm-input-err {
  border-color: #ef4444;
}

.dm-table {
  width: 100%;
  margin: 0 !important;
  border-collapse: collapse;
  font-size: 13px;
  box-shadow: none !important;
  border-radius: 0 !important;
  background: transparent !important;
  overflow: visible !important;
}

.dm-table th,
.dm-table td {
  padding: 8px 12px;
  text-align: left;
  border-bottom: 1px solid var(--vp-c-divider);
}

.dm-table th {
  font-size: 12px;
  font-weight: 600;
  color: var(--vp-c-text-2);
  background: var(--vp-c-bg-alt);
}

.dm-table tbody tr:last-child td {
  border-bottom: 0;
}

.dm-end {
  text-align: right !important;
}

.dm-strong {
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.dm-muted {
  color: var(--vp-c-text-3);
}

.dm-xs {
  font-size: 11px;
}

.dm-mono {
  font-family: var(--vp-font-family-mono);
  font-size: 12.5px;
}

.dm-link {
  color: var(--vp-c-brand-1);
  text-decoration: underline;
}

.dm-badge {
  display: inline-flex;
  padding: 1px 7px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
}

.dm-badge-green {
  background: rgba(16, 185, 129, 0.14);
  color: #047857;
}
.dark .dm-badge-green {
  color: #34d399;
}

.dm-badge-red {
  background: rgba(239, 68, 68, 0.14);
  color: #b91c1c;
}
.dark .dm-badge-red {
  color: #f87171;
}

.dm-badge-amber {
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
}

.dm-sort-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  border: 0;
  background: transparent;
  padding: 0;
  font: inherit;
  color: inherit;
  cursor: pointer;
}

.dm-sort-btn i {
  font-style: normal;
  color: var(--vp-c-brand-1);
}

.dm-cell-edit {
  border: 0;
  background: transparent;
  padding: 2px 4px;
  margin: -2px -4px;
  border-radius: 5px;
  color: var(--vp-c-text-1);
  font: inherit;
  cursor: pointer;
}

.dm-cell-edit:hover {
  background: var(--vp-c-bg-soft);
  text-decoration: underline dotted;
}

.dm-switch {
  position: relative;
  width: 34px;
  height: 20px;
  border: 0;
  border-radius: 999px;
  background: var(--vp-c-divider);
  cursor: pointer;
  transition: background-color 0.15s;
}

.dm-switch span {
  position: absolute;
  top: 2px;
  left: 2px;
  width: 16px;
  height: 16px;
  border-radius: 999px;
  background: #ffffff;
  transition: transform 0.15s;
}

.dm-switch.on {
  background: var(--vp-c-brand-3);
}

.dm-switch.on span {
  transform: translateX(14px);
}

.dm-toast {
  padding: 8px 12px;
  border-top: 1px solid var(--vp-c-divider);
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
}

.dm-ie-cell {
  position: relative;
  transition: background-color 0.35s;
}

.dm-flash {
  background: rgba(16, 185, 129, 0.16) !important;
}

.dm-popover {
  position: absolute;
  left: 8px;
  top: calc(100% - 4px);
  z-index: 20;
  min-width: 225px;
  border-radius: 8px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.18), 0 4px 10px -6px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.dm-popover:focus-within {
  box-shadow: 0 0 0 2px var(--vp-c-brand-3), 0 10px 25px -5px rgba(0, 0, 0, 0.18);
}

.dm-popover-r {
  left: auto;
  right: 8px;
}

.dm-pop-field-wrap {
  position: relative;
}

.dm-pop-input {
  display: block;
  width: 100%;
  min-width: 0;
  border: 0;
  background: transparent;
  padding: 7px 62px 7px 10px;
  font-size: 13px;
  color: var(--vp-c-text-1);
  outline: none;
}

.dm-pop-actions {
  position: absolute;
  inset: 0 4px 0 auto;
  display: flex;
  align-items: center;
  gap: 2px;
}

.dm-pop-icon,
.dm-pop-confirm {
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  padding: 0;
  border: 0;
  border-radius: 6px;
  background: transparent;
  cursor: pointer;
}

.dm-pop-icon {
  color: var(--vp-c-text-3);
}

.dm-pop-icon:hover {
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-1);
}

.dm-pop-confirm {
  color: var(--vp-c-brand-1);
}

.dm-pop-confirm:hover {
  background: var(--vp-c-brand-soft);
}

.dm-pop-error-icon {
  color: #ef4444;
}

.dm-pop-err {
  margin: 0 !important;
  padding: 2px 10px 8px;
  font-size: 12px;
  line-height: 1.4 !important;
  color: #dc2626;
}

.dark .dm-pop-err {
  color: #f87171;
}

.dm-brand-btn {
  padding: 4px 10px;
  border: 0;
  border-radius: 6px;
  background: var(--vp-button-brand-bg);
  color: var(--vp-button-brand-text);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.dm-err {
  margin-top: 3px;
  font-size: 11.5px;
  color: #dc2626;
}

.dark .dm-err {
  color: #f87171;
}

.dm-sum-row td {
  background: var(--vp-c-bg-alt);
  font-size: 12px;
  color: var(--vp-c-text-2);
}

.dm-btn {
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

.dm-dropdown-wrap {
  position: relative;
}

.dm-exp-menu {
  position: absolute;
  right: 0;
  top: calc(100% + 4px);
  z-index: 15;
  min-width: 155px;
  padding: 4px;
  border-radius: 8px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring), 0 10px 24px -8px rgba(0, 0, 0, 0.22);
  display: grid;
}

.dm-exp-menu button {
  text-align: left;
  padding: 6px 8px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  font-size: 12px;
  color: var(--vp-c-text-1);
  cursor: pointer;
}

.dm-exp-menu button:hover {
  background: var(--vp-c-bg-soft);
}

.dm-progress-box {
  padding: 10px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
  display: grid;
  gap: 6px;
  font-size: 12px;
}

.dm-progress-head {
  display: flex;
  justify-content: space-between;
}

.dm-progress-track {
  height: 6px;
  border-radius: 999px;
  background: var(--vp-c-divider);
  overflow: hidden;
}

.dm-progress-fill {
  height: 100%;
  background: #10b981;
  transition: width 0.2s;
}

.dm-progress-done {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #047857;
}

.dark .dm-progress-done {
  color: #34d399;
}

.dm-empty {
  padding: 24px 12px !important;
  text-align: center !important;
  color: var(--vp-c-text-3);
  font-size: 13px;
}

.dm-empty-custom {
  padding: 24px 12px !important;
}

.dm-empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  text-align: center;
  font-size: 12.5px;
  color: var(--vp-c-text-2);
}

.dm-empty-box strong {
  font-size: 14px;
  color: var(--vp-c-text-1);
}
</style>
