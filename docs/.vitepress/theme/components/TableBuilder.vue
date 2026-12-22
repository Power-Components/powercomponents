<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useData } from 'vitepress'

/* ---------- Builder state ---------- */
const TYPES = ['string', 'number', 'boolean', 'date']

const componentName = ref('ProductTable')
const modelName = ref('Product')

let nextId = 7
const columns = ref([
  { id: 1, title: 'ID', field: 'id', type: 'number', sortable: true, searchable: false, filter: false, editable: false },
  { id: 2, title: 'Name', field: 'name', type: 'string', sortable: true, searchable: true, filter: true, editable: true },
  { id: 3, title: 'Category', field: 'category', type: 'string', sortable: true, searchable: true, filter: false, editable: false },
  { id: 4, title: 'Price', field: 'price', type: 'number', sortable: true, searchable: false, filter: true, editable: false },
  { id: 5, title: 'In stock', field: 'in_stock', type: 'boolean', sortable: false, searchable: false, filter: true, editable: true },
  { id: 6, title: 'Created at', field: 'created_at', type: 'date', sortable: true, searchable: false, filter: false, editable: false },
])

const opts = ref({
  search: true,
  toggleColumns: true,
  recordCount: true,
  perPage: 10,
  checkbox: false,
  export: false,
  edit: true,
  delete: false,
})

const tab = ref('preview')

/* ---------- Live tab: the playground app renders a real PowerGrid from this spec ---------- */
// Set VITE_PLAYGROUND_URL (e.g. http://localhost:8000) to enable it; without it only the mock preview shows.
const playgroundUrl = (import.meta.env.VITE_PLAYGROUND_URL || '').replace(/\/+$/, '')
const { isDark } = useData()
const liveSrc = ref('')
const liveHeight = ref(420)
const liveLoading = ref(false)
let liveTimer = null

const tabs = computed(() => [
  ['preview', 'Preview'],
  ...(playgroundUrl ? [['live', 'Live (real PowerGrid)']] : []),
  ['code', `${cls.value}.php`],
  ['use', 'Use it'],
])

function encodeSpec(spec) {
  const bytes = new TextEncoder().encode(JSON.stringify(spec))
  let bin = ''
  bytes.forEach((b) => (bin += String.fromCharCode(b)))
  return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
}
const copied = ref('')

function addColumn() {
  const n = nextId++
  columns.value.push({
    id: n,
    title: `Column ${n}`,
    field: `column_${n}`,
    type: 'string',
    sortable: true,
    searchable: true,
    filter: false,
    editable: false,
  })
}

function removeColumn(id) {
  columns.value = columns.value.filter((c) => c.id !== id)
}

function moveColumn(i, dir) {
  const j = i + dir
  if (j < 0 || j >= columns.value.length) return
  const list = [...columns.value]
  ;[list[i], list[j]] = [list[j], list[i]]
  columns.value = list
}

// Editing a date through its formatted field is not supported by the builder.
watch(
  columns,
  (list) => list.forEach((c) => {
    if (c.type === 'date') c.editable = false
    if (c.type === 'boolean') c.searchable = false
  }),
  { deep: true },
)

/* ---------- Naming helpers ---------- */
const studly = (s) => (s || '').replace(/[^A-Za-z0-9]+/g, ' ').trim().split(' ').filter(Boolean)
  .map((w) => w[0].toUpperCase() + w.slice(1)).join('')
const kebab = (s) => s.replace(/([a-z0-9])([A-Z])/g, '$1-$2').toLowerCase()
const snake = (s) => (s || '').trim().replace(/[^A-Za-z0-9_]+/g, '_').replace(/^_+|_+$/g, '').toLowerCase() || 'field'
const phpStr = (s) => `'${String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`

const cls = computed(() => studly(componentName.value) || 'ProductTable')
const model = computed(() => studly(modelName.value) || 'Product')
const tag = computed(() => kebab(cls.value))
const cols = computed(() => columns.value.map((c) => ({ ...c, field: snake(c.field) })))
const hasActions = computed(() => opts.value.edit || opts.value.delete)
// shortcut: naive plural for the sample route name; the user is told to replace it.
const routeBase = computed(() => `${kebab(model.value)}s`)

const liveSpec = computed(() => ({
  columns: cols.value.map(({ title, field, type, sortable, searchable, filter, editable }) => ({ title, field, type, sortable, searchable, filter, editable })),
  opts: { ...opts.value },
}))

function refreshLive() {
  if (!playgroundUrl) return
  const next = `${playgroundUrl}/embed?spec=${encodeSpec(liveSpec.value)}&theme=${isDark.value ? 'dark' : 'light'}`
  if (next !== liveSrc.value) {
    liveLoading.value = true
    liveSrc.value = next
  }
}

watch([liveSpec, isDark, tab], () => {
  if (tab.value !== 'live') return
  clearTimeout(liveTimer)
  liveTimer = setTimeout(refreshLive, liveSrc.value ? 500 : 0)
}, { deep: true })

function onLiveMessage(event) {
  if (!playgroundUrl || event.origin !== new URL(playgroundUrl).origin) return
  if (event.data?.type === 'pg-playground:height' && Number.isFinite(event.data.height)) {
    liveHeight.value = Math.min(Math.max(event.data.height, 120), 2400)
  }
}

onMounted(() => window.addEventListener('message', onLiveMessage))
onUnmounted(() => {
  window.removeEventListener('message', onLiveMessage)
  clearTimeout(liveTimer)
})

/* ---------- Code generation (mirrors the powergrid:create stub) ---------- */
const code = computed(() => {
  const m = model.value
  const c = cols.value
  const filters = c.filter((x) => x.filter)
  const dates = c.filter((x) => x.type === 'date')
  const o = opts.value
  const L = []

  L.push('<?php', '', 'namespace App\\Livewire;', '')
  const uses = [`App\\Models\\${m}`, 'Illuminate\\Database\\Eloquent\\Builder']
  if (dates.length) uses.push('Illuminate\\Support\\Carbon')
  if (hasActions.value) uses.push('Livewire\\Attributes\\On', 'PowerComponents\\LivewirePowerGrid\\Button')
  uses.push('PowerComponents\\LivewirePowerGrid\\Column')
  if (o.export) uses.push('PowerComponents\\LivewirePowerGrid\\Components\\SetUp\\Exportable')
  if (filters.length) uses.push('PowerComponents\\LivewirePowerGrid\\Facades\\Filter')
  uses.push(
    'PowerComponents\\LivewirePowerGrid\\Facades\\PowerGrid',
    'PowerComponents\\LivewirePowerGrid\\PowerGridComponent',
    'PowerComponents\\LivewirePowerGrid\\PowerGridFields',
  )
  uses.sort().forEach((u) => L.push(`use ${u};`))

  L.push('', `final class ${cls.value} extends PowerGridComponent`, '{')
  L.push(`    public string $tableName = '${tag.value}';`, '')

  // setUp()
  L.push('    public function setUp(): array', '    {')
  if (o.checkbox) L.push('        $this->showCheckBox();', '')
  L.push('        return [')
  if (o.export) {
    L.push(`            PowerGrid::exportable(fileName: '${tag.value}')`)
    L.push('                ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV),')
  }
  const header = []
  if (o.search) header.push('->showSearchInput()')
  if (o.toggleColumns) header.push('->showToggleColumns()')
  if (header.length) {
    L.push('            PowerGrid::header()')
    header.forEach((h, i) => L.push(`                ${h}${i === header.length - 1 ? ',' : ''}`))
  }
  L.push('            PowerGrid::footer()')
  L.push(`                ->showPerPage(perPage: ${o.perPage})${o.recordCount ? '' : ','}`)
  if (o.recordCount) L.push('                ->showRecordCount(),')
  L.push('        ];', '    }', '')

  // datasource()
  L.push('    public function datasource(): Builder', '    {', `        return ${m}::query();`, '    }', '')

  // fields()
  L.push('    public function fields(): PowerGridFields', '    {', '        return PowerGrid::fields()')
  const fieldLines = []
  c.forEach((x) => {
    fieldLines.push(`->add('${x.field}')`)
    if (x.type === 'date') {
      fieldLines.push(
        `->add('${x.field}_formatted', fn (${m} $model) => Carbon::parse($model->${x.field})->format('d/m/Y'))`,
      )
    }
  })
  if (!fieldLines.length) fieldLines.push("->add('id')")
  fieldLines.forEach((f, i) => L.push(`            ${f}${i === fieldLines.length - 1 ? ';' : ''}`))
  L.push('    }', '')

  // columns()
  L.push('    public function columns(): array', '    {', '        return [')
  c.forEach((x) => {
    const make = x.type === 'date'
      ? `Column::make(${phpStr(x.title)}, '${x.field}_formatted', '${x.field}')`
      : `Column::make(${phpStr(x.title)}, '${x.field}')`
    const chain = []
    if (x.sortable) chain.push('->sortable()')
    if (x.searchable) chain.push('->searchable()')
    if (x.editable) {
      chain.push({ string: '->editable()', number: '->editableAsNumber()', boolean: '->editableAsToggle()' }[x.type])
    }
    L.push(`            ${make}${chain.length ? '' : ','}`)
    chain.forEach((ch, i) => L.push(`                ${ch}${i === chain.length - 1 ? ',' : ''}`))
    L.push('')
  })
  if (hasActions.value) L.push("            Column::action('Action'),")
  else if (L[L.length - 1] === '') L.pop()
  L.push('        ];', '    }')

  // filters()
  if (filters.length) {
    L.push('', '    public function filters(): array', '    {', '        return [')
    filters.forEach((x) => {
      const f = {
        string: `Filter::inputText('${x.field}')`,
        number: `Filter::number('${x.field}')`,
        boolean: `Filter::boolean('${x.field}')`,
        date: `Filter::datepicker('${x.field}_formatted', '${x.field}')`,
      }[x.type]
      L.push(`            ${f},`)
    })
    L.push('        ];', '    }')
  }

  // actions()
  if (hasActions.value) {
    const handlers = []
    if (o.edit) handlers.push('edit')
    if (o.delete) handlers.push('delete')
    handlers.forEach((h) => {
      L.push('', `    #[On('${h}')]`, `    public function ${h}($rowId): void`, '    {')
      if (h === 'delete') {
        L.push('        // Authorize before deleting, e.g. with a policy.', `        ${m}::query()->whereKey($rowId)->delete();`)
      } else {
        L.push(`        $this->redirect(route('${routeBase.value}.edit', $rowId));`)
      }
      L.push('    }')
    })
    L.push('', `    public function actions(${m} $row): array`, '    {', '        return [')
    if (o.edit) {
      L.push("            Button::add('edit')", "                ->slot('Edit')", "                ->class('pg-btn-white dark:ring-zinc-600 dark:border-zinc-600 dark:hover:bg-zinc-700 dark:ring-offset-zinc-800 dark:text-zinc-300 dark:bg-zinc-700')", "                ->dispatch('edit', ['rowId' => $row->id]),")
    }
    if (o.delete) {
      L.push("            Button::add('delete')", "                ->slot('Delete')", "                ->class('pg-btn-white dark:ring-zinc-600 dark:border-zinc-600 dark:hover:bg-zinc-700 dark:ring-offset-zinc-800 dark:text-zinc-300 dark:bg-zinc-700')", '                ->confirm()', "                ->dispatch('delete', ['rowId' => $row->id]),")
    }
    L.push('        ];', '    }')
  }

  L.push('}', '')
  return L.join('\n')
})

// Tiny PHP highlighter: strings, variables, keywords. Escapes HTML first.
// One pass so inserted markup is never re-tokenized.
const TOKENS = /(\$[A-Za-z_]+)|\b(?:namespace|use|final|class|extends|public|function|return|string|array|fn|void|new)\b/g
const highlighted = computed(() =>
  code.value
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .split(/('(?:[^'\\]|\\.)*')/g)
    .map((part, i) => {
      if (i % 2 === 1) return `<span class="tb-s">${part}</span>`
      return part.replace(TOKENS, (m, v) => `<span class="${v ? 'tb-v' : 'tb-k'}">${m}</span>`)
    })
    .join(''),
)

const needs = computed(() => {
  const list = []
  if (opts.value.export) list.push({ text: 'Export needs OpenSpout:', cmd: 'composer require openspout/openspout:^5.0', link: '/powergrid/data-management/exporting-data' })
  if (cols.value.some((c) => c.filter && c.type === 'date')) list.push({ text: 'Date filters need Flatpickr:', cmd: 'npm i flatpickr --save', link: '/powergrid/configuration-options#flatpickr' })
  if (opts.value.edit) list.push({ text: `Replace route('${routeBase.value}.edit') with your own edit route.`, link: '/powergrid/performance-and-look/buttons' })
  return list
})

const renderSnippet = computed(() => `<livewire:${tag.value} />`)

async function copy(text, key) {
  try {
    await navigator.clipboard.writeText(text)
    copied.value = key
    setTimeout(() => (copied.value = ''), 1500)
  } catch {
    copied.value = ''
  }
}

/* ---------- Preview (client-side mock data) ---------- */
const SAMPLE = {
  name: ['Moqueca Baiana', 'Feijoada', 'Pastel de Nata', 'Coxinha', 'Brigadeiro', 'Acaraje', 'Quindim', 'Tapioca', 'Cocada', 'Bobo de Camarao', 'Pao de Queijo', 'Empada'],
  category: ['Main dish', 'Dessert', 'Snack'],
}

const mockRows = computed(() =>
  Array.from({ length: 60 }, (_, i) => {
    const row = { _id: i + 1 }
    cols.value.forEach((c) => {
      if (c.field === 'id') row[c.field] = i + 1
      else if (SAMPLE[c.field]) row[c.field] = SAMPLE[c.field][i % SAMPLE[c.field].length]
      else if (c.type === 'number') row[c.field] = +((i * 7.3) % 40 + 2).toFixed(2)
      else if (c.type === 'boolean') row[c.field] = i % 3 !== 1
      else if (c.type === 'date') row[c.field] = `${String((i % 27) + 1).padStart(2, '0')}/0${(i % 9) + 1}/2026`
      else row[c.field] = `${c.title} ${i + 1}`
    })
    return row
  }),
)

const search = ref('')
const sort = ref({ field: '', dir: 'asc' })
const page = ref(1)
const filterVals = ref({})
const hidden = ref([])
const colsOpen = ref(false)
const selected = ref([])
const edits = ref({})
const editing = ref(null)
const toast = ref('')
const perPage = ref(opts.value.perPage)
const PER_PAGE_VALUES = [10, 25, 50, 100, 0]
// Same order and labels as PowerGrid's inputText operator select.
const TEXT_OPERATORS = [
  ['contains', 'Contains'], ['contains_not', 'Does not contain'], ['is', 'Is'], ['is_not', 'Is not'],
  ['starts_with', 'Starts with'], ['ends_with', 'Ends with'], ['is_empty', 'Is empty'], ['is_not_empty', 'Is not empty'],
  ['is_null', 'Is null'], ['is_not_null', 'Is not null'], ['is_blank', 'Is blank'], ['is_not_blank', 'Is not blank'],
]
const exportOpen = ref(false)

watch(() => opts.value.perPage, (v) => (perPage.value = v))

watch([cols, perPage], () => {
  page.value = 1
  hidden.value = hidden.value.filter((f) => cols.value.some((c) => c.field === f))
})

const visibleCols = computed(() => cols.value.filter((c) => !hidden.value.includes(c.field)))

const value = (row, c) => (edits.value[`${row._id}.${c.field}`] ?? row[c.field])

const filtered = computed(() => {
  let rows = mockRows.value
  const q = search.value.trim().toLowerCase()
  if (opts.value.search && q) {
    const searchable = cols.value.filter((c) => c.searchable)
    rows = rows.filter((r) => searchable.some((c) => String(value(r, c)).toLowerCase().includes(q)))
  }
  cols.value.filter((c) => c.filter).forEach((c) => {
    const v = filterVals.value[c.field]
    if (v === undefined || v === '' || v === 'all') return
    if (c.type === 'number' && !v.min && !v.max && v.min !== 0 && v.max !== 0) return
    rows = rows.filter((r) => {
      const cell = value(r, c)
      if (c.type === 'number') {
        const { min, max } = v
        return (min === undefined || min === '' || cell >= Number(min)) && (max === undefined || max === '' || cell <= Number(max))
      }
      if (c.type === 'boolean') return String(cell) === v
      const a = String(cell).toLowerCase()
      const b = String(v.value ?? '').toLowerCase()
      const empty = cell === null || cell === undefined || a.trim() === ''
      if (['is_empty', 'is_null', 'is_blank'].includes(v.op)) return empty
      if (['is_not_empty', 'is_not_null', 'is_not_blank'].includes(v.op)) return !empty
      if (!b) return true
      return { contains: a.includes(b), contains_not: !a.includes(b), starts_with: a.startsWith(b), ends_with: a.endsWith(b), is: a === b, is_not: a !== b }[v.op || 'contains']
    })
  })
  if (sort.value.field) {
    const f = cols.value.find((c) => c.field === sort.value.field)
    if (f) {
      rows = [...rows].sort((a, b) => {
        const x = value(a, f)
        const y = value(b, f)
        const r = typeof x === 'number' ? x - y : String(x).localeCompare(String(y))
        return sort.value.dir === 'asc' ? r : -r
      })
    }
  }
  return rows
})

const size = computed(() => perPage.value || filtered.value.length || 1)
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / size.value)))
const pageRows = computed(() => filtered.value.slice((page.value - 1) * size.value, page.value * size.value))
// Same window as the Tailwind pagination view: current page +/- 2.
const pageWindow = computed(() => {
  const list = []
  for (let n = Math.max(1, page.value - 2); n <= Math.min(pages.value, page.value + 2); n++) list.push(n)
  return list
})

// Seed each filter's state outside render, reset when a column changes type.
watch(
  cols,
  (list) => list.forEach((c) => {
    const v = filterVals.value[c.field]
    const want = c.type === 'number' ? 'range' : c.type === 'boolean' ? 'bool' : 'text'
    const has = v === undefined ? '' : typeof v === 'string' ? 'bool' : 'min' in v ? 'range' : 'text'
    if (has !== want) {
      filterVals.value[c.field] = want === 'range' ? { min: '', max: '' } : want === 'bool' ? 'all' : { op: 'contains', value: '' }
    }
  }),
  { immediate: true },
)


function toggleHidden(field) {
  hidden.value = hidden.value.includes(field) ? hidden.value.filter((f) => f !== field) : [...hidden.value, field]
}

function toggleSort(c) {
  if (!c.sortable) return
  sort.value = sort.value.field === c.field
    ? { field: c.field, dir: sort.value.dir === 'asc' ? 'desc' : 'asc' }
    : { field: c.field, dir: 'asc' }
}

function startEdit(row, c) {
  if (!c.editable || c.type === 'boolean') return
  editing.value = { key: `${row._id}.${c.field}`, draft: value(row, c), type: c.type }
}

function saveEdit() {
  if (!editing.value) return
  const { key, draft, type } = editing.value
  edits.value[key] = type === 'number' ? Number(draft) : draft
  toast.value = `Saved ${key.split('.')[1]} on row ${key.split('.')[0]}`
  editing.value = null
}

function toggleBool(row, c) {
  if (!c.editable) return
  edits.value[`${row._id}.${c.field}`] = !value(row, c)
}

const allSelected = computed(() => pageRows.value.length > 0 && pageRows.value.every((r) => selected.value.includes(r._id)))
function toggleAll() {
  const ids = pageRows.value.map((r) => r._id)
  selected.value = allSelected.value ? selected.value.filter((id) => !ids.includes(id)) : [...new Set([...selected.value, ...ids])]
}
</script>

<template>
  <div class="tb">
    <!-- EDITOR -->
    <section class="tb-panel">
      <div class="tb-row tb-names">
        <label class="tb-field">
          <span>Component</span>
          <input v-model="componentName" class="tb-input" spellcheck="false" />
        </label>
        <label class="tb-field">
          <span>Model</span>
          <input v-model="modelName" class="tb-input" spellcheck="false" />
        </label>
      </div>

      <div class="tb-cols">
        <div class="tb-cols-head">
          <span>Title</span>
          <span>Field</span>
          <span>Type</span>
          <span title="sortable()">Sort</span>
          <span title="searchable()">Search</span>
          <span title="filters()">Filter</span>
          <span title="editable()">Edit</span>
          <span></span>
        </div>
        <div v-for="(c, i) in columns" :key="c.id" class="tb-col">
          <input v-model="c.title" class="tb-input" aria-label="Column title" />
          <input v-model="c.field" class="tb-input tb-mono" aria-label="Field" spellcheck="false" />
          <select v-model="c.type" class="tb-input" aria-label="Type">
            <option v-for="t in TYPES" :key="t" :value="t">{{ t }}</option>
          </select>
          <input v-model="c.sortable" type="checkbox" aria-label="Sortable" />
          <input v-model="c.searchable" type="checkbox" aria-label="Searchable" :disabled="c.type === 'boolean'" />
          <input v-model="c.filter" type="checkbox" aria-label="Filter" />
          <input v-model="c.editable" type="checkbox" aria-label="Editable" :disabled="c.type === 'date'" />
          <span class="tb-col-tools">
            <button type="button" aria-label="Move up" :disabled="i === 0" @click="moveColumn(i, -1)">↑</button>
            <button type="button" aria-label="Move down" :disabled="i === columns.length - 1" @click="moveColumn(i, 1)">↓</button>
            <button type="button" aria-label="Remove column" @click="removeColumn(c.id)">×</button>
          </span>
        </div>
        <button type="button" class="tb-add" @click="addColumn">+ Add column</button>
      </div>

      <div class="tb-options">
        <label class="tb-check"><input v-model="opts.search" type="checkbox" /> Search</label>
        <label class="tb-check"><input v-model="opts.toggleColumns" type="checkbox" /> Toggle columns</label>
        <label class="tb-check"><input v-model="opts.recordCount" type="checkbox" /> Record count</label>
        <label class="tb-check"><input v-model="opts.checkbox" type="checkbox" /> Checkboxes</label>
        <label class="tb-check"><input v-model="opts.export" type="checkbox" /> Export</label>
        <label class="tb-check"><input v-model="opts.edit" type="checkbox" /> Edit button</label>
        <label class="tb-check"><input v-model="opts.delete" type="checkbox" /> Delete button</label>
        <label class="tb-check">
          Per page
          <select v-model.number="opts.perPage" class="tb-input tb-input-sm">
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
          </select>
        </label>
      </div>
    </section>

    <!-- OUTPUT -->
    <div class="tb-tabs" role="tablist">
      <button
        v-for="t in tabs"
        :key="t[0]"
        type="button"
        role="tab"
        :aria-selected="tab === t[0]"
        :class="{ on: tab === t[0] }"
        @click="tab = t[0]"
      >
        {{ t[1] }}
      </button>
    </div>

    <!-- PREVIEW: mirrors the Tailwind theme views (header, cols, inline filters, footer, pagination) -->
    <section v-show="tab === 'preview'" class="pg-preview">
      <div class="pg-card">
        <div v-if="opts.search || opts.toggleColumns || opts.export" class="pg-header">
          <div></div>
          <div class="pg-controls">
            <div v-if="opts.toggleColumns" class="pg-rel">
              <button type="button" class="pg-hbtn" title="Columns" aria-label="Columns" :aria-expanded="colsOpen" @click="colsOpen = !colsOpen; exportOpen = false">
                <svg class="pg-hicon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                <span v-if="hidden.length" class="pg-hbadge">{{ hidden.length }}</span>
              </button>
              <div v-if="colsOpen" class="pg-menu">
                <label v-for="c in cols" :key="c.field" class="pg-menu-item">
                  <span>{{ c.title }}</span>
                  <input type="checkbox" class="pg-checkbox" :checked="!hidden.includes(c.field)" @change="toggleHidden(c.field)" />
                </label>
              </div>
            </div>
            <div v-if="opts.export" class="pg-rel">
              <button type="button" class="pg-hbtn" title="Export" aria-label="Export" :aria-expanded="exportOpen" @click="exportOpen = !exportOpen; colsOpen = false">
                <svg class="pg-hicon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
              </button>
              <div v-if="exportOpen" class="pg-menu pg-menu-export">
                <div v-for="t in ['XLSX', 'Csv']" :key="t" class="pg-export-row">
                  <span>{{ t }}</span>
                  <button type="button" @click="toast = `exportTo${t === 'XLSX' ? 'XLS' : 'Csv'}(): ${filtered.length} rows`; exportOpen = false">({{ filtered.length }}) All</button>
                  <button type="button" :disabled="!selected.length" @click="toast = `exportTo${t === 'XLSX' ? 'XLS' : 'Csv'}(selected): ${selected.length} rows`; exportOpen = false">({{ selected.length }}) Selected</button>
                </div>
              </div>
            </div>
            <div v-if="opts.search" class="pg-search">
              <svg class="pg-search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
              <input v-model="search" type="text" class="pg-input pg-search-input" placeholder="Search..." aria-label="Search" @input="page = 1" />
            </div>
          </div>
        </div>

        <div class="pg-table-wrap">
          <table class="pg-table">
            <thead>
              <tr>
                <th v-if="opts.checkbox" class="pg-th-check">
                  <input type="checkbox" class="pg-checkbox" :checked="allSelected" aria-label="Select all" @change="toggleAll" />
                </th>
                <th
                  v-for="c in visibleCols"
                  :key="c.field"
                  class="pg-th"
                  :class="{ 'pg-sortable': c.sortable }"
                  @click="toggleSort(c)"
                >
                  <div class="pg-th-inner">
                    <span>{{ c.title }}</span>
                    <svg v-if="c.sortable" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                      <path v-if="sort.field !== c.field" stroke-linecap="round" stroke-linejoin="round" d="M8.25 15 12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" />
                      <path v-else-if="sort.dir === 'asc'" stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                      <path v-else stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                  </div>
                </th>
                <th v-if="hasActions" class="pg-th pg-th-actions">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="visibleCols.some((c) => c.filter)" class="pg-tr">
                <td v-if="opts.checkbox" class="pg-td"></td>
                <td v-for="c in visibleCols" :key="c.field" class="pg-td">
                  <template v-if="c.filter">
                    <select v-if="c.type === 'boolean'" v-model="filterVals[c.field]" class="pg-input pg-select" :aria-label="`Filter ${c.title}`" @change="page = 1">
                      <option value="all">All</option>
                      <option value="true">Yes</option>
                      <option value="false">No</option>
                    </select>
                    <div v-else-if="c.type === 'number'" class="pg-filter-stack">
                      <input v-model="filterVals[c.field].min" type="number" class="pg-input" placeholder="Min" :aria-label="`${c.title} min`" @input="page = 1" />
                      <input v-model="filterVals[c.field].max" type="number" class="pg-input" placeholder="Max" :aria-label="`${c.title} max`" @input="page = 1" />
                    </div>
                    <input v-else-if="c.type === 'date'" class="pg-input" placeholder="Select a period" :aria-label="`Filter ${c.title}`" readonly />
                    <div v-else class="pg-filter-stack pg-filter-text">
                      <select v-model="filterVals[c.field].op" class="pg-input pg-select" :aria-label="`${c.title} operator`" @change="page = 1">
                        <option v-for="[op, label] in TEXT_OPERATORS" :key="op" :value="op">{{ label }}</option>
                      </select>
                      <input v-model="filterVals[c.field].value" class="pg-input" :aria-label="`Filter ${c.title}`" @input="page = 1" />
                    </div>
                  </template>
                </td>
                <td v-if="hasActions" class="pg-td"></td>
              </tr>
              <tr v-for="row in pageRows" :key="row._id" class="pg-tr">
                <td v-if="opts.checkbox" class="pg-td pg-td-check">
                  <input v-model="selected" type="checkbox" class="pg-checkbox" :value="row._id" aria-label="Select row" />
                </td>
                <td v-for="c in visibleCols" :key="c.field" class="pg-td">
                  <template v-if="c.type === 'boolean'">
                    <button
                      v-if="c.editable"
                      type="button"
                      class="pg-switch"
                      :class="{ on: value(row, c) }"
                      role="switch"
                      :aria-checked="value(row, c)"
                      :aria-label="c.title"
                      @click="toggleBool(row, c)"
                    ><span></span></button>
                    <template v-else>{{ value(row, c) ? 1 : 0 }}</template>
                  </template>
                  <input
                    v-else-if="editing && editing.key === `${row._id}.${c.field}`"
                    v-model="editing.draft"
                    class="pg-input"
                    :type="c.type === 'number' ? 'number' : 'text'"
                    autofocus
                    @keydown.enter="saveEdit"
                    @keydown.esc="editing = null"
                    @blur="saveEdit"
                  />
                  <span v-else-if="c.editable" class="pg-editable" tabindex="0" @click="startEdit(row, c)" @keydown.enter="startEdit(row, c)">{{ value(row, c) }}</span>
                  <template v-else>{{ value(row, c) }}</template>
                </td>
                <td v-if="hasActions" class="pg-td pg-td-actions">
                  <span class="pg-actions">
                    <button v-if="opts.edit" type="button" class="pg-btn-white" @click="toast = `$dispatch('edit', { rowId: ${row._id} })`">Edit</button>
                    <button v-if="opts.delete" type="button" class="pg-btn-white" @click="toast = `wire:confirm, then $dispatch('delete', { rowId: ${row._id} })`">Delete</button>
                  </span>
                </td>
              </tr>
              <tr v-if="!pageRows.length" class="pg-tr">
                <td :colspan="visibleCols.length + 2" class="pg-empty">No records found</td>
              </tr>
            </tbody>
          </table>
        </div>

        <footer class="pg-footer">
          <select v-model.number="perPage" class="pg-input pg-select pg-perpage" aria-label="Per page">
            <option v-for="v in PER_PAGE_VALUES" :key="v" :value="v">{{ v === 0 ? 'All' : v }}</option>
          </select>
          <div v-if="filtered.length" class="pg-pagination">
            <div v-if="opts.recordCount" class="pg-records">
              Showing <b>{{ (page - 1) * size + 1 }}</b> to <b>{{ Math.min(page * size, filtered.length) }}</b> of <b>{{ filtered.length }}</b> Results
            </div>
            <nav v-if="pages > 1" class="pg-nav" aria-label="Pagination Navigation">
              <template v-if="page > 1">
                <button type="button" class="pg-page pg-page-first" aria-label="First page" @click="page = 1">
                  <svg class="pg-hicon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m18.75 4.5-7.5 7.5 7.5 7.5m-6-15L5.25 12l7.5 7.5" /></svg>
                </button>
                <button type="button" class="pg-page pg-page-icon" aria-label="Previous page" @click="page--">
                  <svg class="pg-hicon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                </button>
              </template>
              <template v-for="n in pageWindow" :key="n">
                <span v-if="n === page" class="pg-page pg-page-active" :class="{ 'pg-page-first': page === 1 && n === 1 }">{{ n }}</span>
                <button v-else type="button" class="pg-page" @click="page = n">{{ n }}</button>
              </template>
              <template v-if="page < pages">
                <button v-if="pages - page >= 2" type="button" class="pg-page pg-page-icon" aria-label="Next page" @click="page++">
                  <svg class="pg-hicon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </button>
                <button type="button" class="pg-page pg-page-last" aria-label="Last page" @click="page = pages">
                  <svg class="pg-hicon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m5.25 4.5 7.5 7.5-7.5 7.5m6-15 7.5 7.5-7.5 7.5" /></svg>
                </button>
              </template>
            </nav>
          </div>
        </footer>
      </div>
      <p class="tb-muted tb-sm tb-preview-note">
        <span v-if="toast" class="tb-mono">{{ toast }} · </span>Tailwind theme, default green accent. Mock data in the browser; no backend.
      </p>
    </section>

    <!-- LIVE -->
    <section v-if="tab === 'live'" class="tb-live">
      <iframe
        :src="liveSrc"
        :style="{ height: `${liveHeight}px` }"
        class="tb-live-frame"
        :class="{ loading: liveLoading }"
        title="Live PowerGrid preview"
        loading="lazy"
        referrerpolicy="no-referrer"
        sandbox="allow-scripts allow-same-origin allow-forms allow-modals allow-downloads"
        @load="liveLoading = false"
      ></iframe>
      <p class="tb-muted tb-sm tb-preview-note">
        Real PowerGrid {{ '7' }} running in the playground app, with sample data generated on the server. Edits and deletes are not saved.
      </p>
    </section>

    <!-- CODE -->
    <section v-show="tab === 'code'" class="tb-code-wrap">
      <div class="tb-code-head">
        <span class="tb-mono tb-sm">app/Livewire/{{ cls }}.php</span>
        <button type="button" class="tb-btn tb-btn-sm" @click="copy(code, 'code')">{{ copied === 'code' ? 'Copied' : 'Copy' }}</button>
      </div>
      <!-- eslint-disable-next-line vue/no-v-html -->
      <pre class="tb-code"><code v-html="highlighted"></code></pre>
    </section>

    <!-- USE IT -->
    <section v-show="tab === 'use'" class="tb-card tb-use">
      <ol>
        <li>
          Save the code as <code>app/Livewire/{{ cls }}.php</code>
          (or run <code>php artisan powergrid:create</code> and paste it over the generated class).
        </li>
        <li>
          Render it in any Blade view:
          <div class="tb-snippet">
            <code>{{ renderSnippet }}</code>
            <button type="button" class="tb-btn tb-btn-sm" @click="copy(renderSnippet, 'tag')">{{ copied === 'tag' ? 'Copied' : 'Copy' }}</button>
          </div>
        </li>
        <li v-for="n in needs" :key="n.text">
          {{ n.text }}
          <div v-if="n.cmd" class="tb-snippet">
            <code>{{ n.cmd }}</code>
            <button type="button" class="tb-btn tb-btn-sm" @click="copy(n.cmd, n.cmd)">{{ copied === n.cmd ? 'Copied' : 'Copy' }}</button>
          </div>
          <a :href="n.link">Read more</a>
        </li>
      </ol>
      <p class="tb-muted tb-sm">
        Make sure the <code>{{ model }}</code> model and the fields above exist in your database.
        PowerGrid must be installed and configured first: see <a href="/powergrid/get-started/install">Install</a>.
      </p>
    </section>
  </div>
</template>

<style scoped>
.tb {
  display: grid;
  gap: 12px;
  margin: 16px 0 24px;
}

/* Grid items default to min-width: auto; let wide tables scroll inside their card. */
.tb > * {
  min-width: 0;
}

.tb-panel,
.tb-card,
.tb-code-wrap {
  border-radius: var(--pc-radius);
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
}

.tb-panel {
  display: grid;
  gap: 14px;
  padding: 14px;
}

.tb-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.tb-field {
  display: grid;
  gap: 4px;
  font-size: 12px;
  color: var(--vp-c-text-2);
}

.tb-input {
  width: 100%;
  min-width: 0;
  height: 30px;
  padding: 0 8px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
  color: var(--vp-c-text-1);
  font-size: 12.5px;
}

.tb-input:focus {
  outline: none;
  border-color: var(--vp-c-brand-3);
}

.tb-input-sm {
  height: 26px;
  font-size: 12px;
}

.tb-mono {
  font-family: var(--vp-font-family-mono);
}

.tb-cols {
  display: grid;
  gap: 6px;
}

.tb-cols-head,
.tb-col {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(0, 1.2fr) 92px repeat(4, 46px) 76px;
  gap: 6px;
  align-items: center;
}

.tb-cols-head {
  font-size: 11px;
  font-weight: 600;
  color: var(--vp-c-text-3);
}

.tb-cols-head span:nth-child(n + 4):nth-child(-n + 7),
.tb-col input[type='checkbox'] {
  justify-self: center;
}

.tb-col-tools {
  display: inline-flex;
  gap: 2px;
  justify-content: flex-end;
}

.tb-col-tools button {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: transparent;
  color: var(--vp-c-text-2);
  cursor: pointer;
}

.tb-col-tools button:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.tb-add {
  justify-self: start;
  padding: 4px 10px;
  border-radius: 7px;
  border: 1px dashed var(--vp-c-divider);
  background: transparent;
  color: var(--vp-c-text-2);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.tb-add:hover {
  border-color: var(--vp-c-brand-3);
  color: var(--vp-c-text-1);
}

.tb-options {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 16px;
  padding-top: 12px;
  border-top: 1px solid var(--vp-c-divider);
}

.tb-check {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12.5px;
  color: var(--vp-c-text-2);
  cursor: pointer;
}

.tb-check .tb-input {
  width: auto;
}

/* Tabs */
.tb-tabs {
  display: flex;
  gap: 2px;
  border-bottom: 1px solid var(--vp-c-divider);
}

.tb-tabs button {
  padding: 7px 12px;
  border: 0;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
  background: transparent;
  color: var(--vp-c-text-2);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
}

.tb-tabs button.on {
  border-bottom-color: var(--vp-c-brand-3);
  color: var(--vp-c-text-1);
  font-weight: 600;
}

/* Preview: PowerGrid Tailwind theme tokens (zinc + default green accent), light and dark */
.pg-preview {
  --pg-accent: #16a34a;
  --pg-accent-100: #dcfce7;
  --pg-accent-300: #86efac;
  --pg-accent-700: #15803d;
  font-family: ui-sans-serif, system-ui, sans-serif;
  color: #27272a;
}

.pg-card {
  border-radius: 12px;
  border: 1px solid #e4e4e7;
  background: #fff;
}

.pg-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 16px;
}

.pg-controls {
  display: flex;
  flex: 1;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  max-width: 36rem;
}

.pg-rel {
  position: relative;
}

.pg-hbtn {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 8px 12px;
  border: 0;
  border-radius: 6px;
  box-shadow: inset 0 0 0 1px #d4d4d8;
  background: #fff;
  color: #52525b;
  font-size: 14px;
  line-height: 24px;
  cursor: pointer;
}

.pg-hicon {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
  color: #71717a;
}

.pg-hbadge {
  position: absolute;
  top: -6px;
  right: -6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--pg-accent);
  color: #fff;
  font-size: 12px;
  font-weight: 600;
}

.pg-menu {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  z-index: 10;
  width: 224px;
  padding: 4px 0;
  border-radius: 6px;
  background: #fff;
  box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 0 0 1px rgb(0 0 0 / 0.05);
}

.pg-menu-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  font-size: 14px;
  color: #27272a;
  cursor: pointer;
}

.pg-menu-item:hover {
  background: #f4f4f5;
}

.pg-menu-export {
  width: auto;
  white-space: nowrap;
}

.pg-export-row {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 4px 16px;
  border-bottom: 1px solid #f4f4f5;
  color: #a1a1aa;
  font-size: 14px;
}

.pg-export-row span {
  width: 48px;
}

.pg-export-row button {
  padding: 4px 8px;
  border: 0;
  border-radius: 4px;
  background: transparent;
  color: #3f3f46;
  font-size: 14px;
  cursor: pointer;
}

.pg-export-row button:hover:not(:disabled) {
  background: #f4f4f5;
}

.pg-export-row button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.pg-search {
  position: relative;
  flex: 1;
  min-width: 160px;
}

.pg-search-icon {
  position: absolute;
  top: 50%;
  left: 8px;
  width: 20px;
  height: 20px;
  transform: translateY(-50%);
  color: #d4d4d8;
  pointer-events: none;
}

.pg-input {
  width: 100%;
  min-width: 0;
  padding: 6px 8px;
  border: 0;
  border-radius: 6px;
  box-shadow: inset 0 0 0 1px #d4d4d8;
  background: #fff;
  color: #52525b;
  font-size: 14px;
  line-height: 24px;
  transition: box-shadow 0.15s;
}

.pg-input::placeholder {
  color: #a1a1aa;
}

.pg-input:focus {
  outline: none;
  box-shadow: inset 0 0 0 2px var(--pg-accent);
}

.pg-search-input {
  padding-left: 32px;
}

.pg-select {
  padding-right: 32px;
  padding-left: 12px;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2371717a'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E");
  background-position: right 8px center;
  background-repeat: no-repeat;
  background-size: 16px;
}

.pg-table-wrap {
  margin: 0 16px;
  overflow-x: auto;
  border-top: 1px solid #e4e4e7;
}

.pg-table {
  display: table !important;
  min-width: 100%;
  margin: 0 !important;
  border-collapse: collapse;
  font-size: 14px;
}

.pg-table tr {
  background: transparent !important;
  border: 0;
}

.pg-table thead {
  background: #f4f4f5;
  box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
}

.pg-table th,
.pg-table td {
  border: 0;
}

.pg-th {
  padding: 12px !important;
  text-align: left;
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.05em;
  color: #3f3f46;
  white-space: nowrap;
}

.pg-sortable {
  cursor: pointer;
}

.pg-th-inner {
  display: flex;
  align-items: center;
  gap: 4px;
}

.pg-th-actions {
  text-align: end;
}

.pg-th-check {
  padding: 12px 24px !important;
  width: 1%;
}

.pg-table .pg-tr {
  border-bottom: 1px solid #f4f4f5;
}

.pg-table tbody .pg-tr:hover {
  background: #fafafa !important;
}

.pg-td {
  padding: 8px 12px !important;
  white-space: nowrap;
  color: #27272a;
}

.pg-td-check {
  padding-left: 24px !important;
}

.pg-td-actions {
  text-align: end;
}

.pg-actions {
  display: inline-flex;
  gap: 8px;
}

.pg-td > .pg-select {
  min-width: 5rem;
}

.pg-filter-stack {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 5rem;
}

.pg-filter-text {
  min-width: 9.5rem;
}

.pg-checkbox {
  width: 16px;
  height: 16px;
  accent-color: var(--pg-accent);
  cursor: pointer;
}

/* .pg-btn-white from resources/css/tailwind4.css */
.pg-btn-white {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 8px 12px;
  border: 1px solid #d4d4d8;
  border-radius: 8px;
  background: #fff;
  color: #71717a;
  font-size: 14px;
  line-height: 20px;
  cursor: pointer;
}

.pg-btn-white:hover {
  background: #f4f4f5;
  box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
}

/* Toggleable switch: w-8 h-4, knob 16px */
.pg-switch {
  position: relative;
  display: inline-block;
  width: 32px;
  height: 16px;
  padding: 0;
  border: 0;
  border-radius: 999px;
  background: #e4e4e7;
  vertical-align: middle;
  cursor: pointer;
  transition: background-color 0.2s linear;
}

.pg-switch span {
  position: absolute;
  top: 0;
  left: 0;
  width: 16px;
  height: 16px;
  border-radius: 999px;
  background: #fff;
  box-shadow: 0 1px 2px rgb(0 0 0 / 0.25);
  transition: transform 0.2s linear;
}

.pg-switch.on {
  background: var(--pg-accent);
}

.pg-switch.on span {
  transform: translateX(16px);
}

.pg-editable {
  cursor: pointer;
  padding: 8px 0;
}

.pg-editable:hover {
  text-decoration: underline dotted;
}

.pg-empty {
  padding: 48px 24px !important;
  text-align: center;
  color: #71717a;
}

.pg-footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 8px 12px;
  border-top: 1px solid #e4e4e7;
  border-radius: 0 0 12px 12px;
}

.pg-perpage {
  width: auto;
}

.pg-pagination {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}

.pg-records {
  color: #3f3f46;
  font-size: 15px;
}

.pg-records b {
  font-weight: 600;
}

.pg-nav {
  display: flex;
}

.pg-page {
  display: inline-flex;
  align-items: center;
  margin-left: -1px;
  padding: 8px 12px;
  border: 1px solid #d4d4d8;
  background: #fff;
  color: #52525b;
  font-size: 14px;
  font-weight: 500;
  line-height: 20px;
  cursor: pointer;
}

.pg-page-icon,
.pg-page-first,
.pg-page-last {
  padding: 8px;
  color: #71717a;
}

.pg-page-first {
  border-radius: 6px 0 0 6px;
  margin-left: 0;
}

.pg-page-last {
  border-radius: 0 6px 6px 0;
}

.pg-page-active {
  position: relative;
  z-index: 1;
  border-color: var(--pg-accent-300);
  background: var(--pg-accent-100);
  color: var(--pg-accent-700);
  font-weight: 700;
  cursor: default;
}

.tb-preview-note {
  margin: 8px 0 0 !important;
}

/* Dark: the same tokens' dark: variants */
.dark .pg-preview {
  color: #e4e4e7;
}

.dark .pg-card {
  border-color: #3f3f46;
  background: #27272a;
}

.dark .pg-hbtn,
.dark .pg-input {
  box-shadow: inset 0 0 0 1px #52525b;
  background: #27272a;
  color: #d4d4d8;
}

.dark .pg-input:focus {
  box-shadow: inset 0 0 0 2px var(--pg-accent);
}

.dark .pg-hicon {
  color: #d4d4d8;
}

.dark .pg-search-icon {
  color: #e4e4e7;
}

.dark .pg-input::placeholder {
  color: #a1a1aa;
}

.dark .pg-menu {
  background: #3f3f46;
}

.dark .pg-menu-item,
.dark .pg-export-row button {
  color: #e4e4e7;
}

.dark .pg-menu-item:hover,
.dark .pg-export-row button:hover:not(:disabled) {
  background: #27272a;
}

.dark .pg-export-row {
  border-color: #52525b;
  color: #d4d4d8;
}

.dark .pg-table-wrap {
  border-color: #52525b;
  background: #3f3f46;
}

.dark .pg-table {
  background: #27272a !important;
}

.dark .pg-table thead {
  background: #18181b;
}

.dark .pg-th {
  color: #d4d4d8;
}

.dark .pg-table .pg-tr {
  border-color: #52525b;
  background: #27272a !important;
}

.dark .pg-table tbody .pg-tr:hover {
  background: #3f3f46 !important;
}

.dark .pg-td {
  color: #e4e4e7;
}

.dark .pg-btn-white {
  border-color: #52525b;
  background: #3f3f46;
  color: #d4d4d8;
}

.dark .pg-btn-white:hover {
  background: #3f3f46;
}

.dark .pg-switch {
  background: #52525b;
}

.dark .pg-footer {
  border-color: #52525b;
  background: #3f3f46;
}

.dark .pg-records {
  color: #d4d4d8;
}

.dark .pg-page {
  border-color: transparent;
  background: #52525b;
  color: #a1a1aa;
}

.dark .pg-page-active {
  background: #3f3f46;
  color: #d4d4d8;
}

/* Live */
.tb-live-frame {
  display: block;
  width: 100%;
  border: 0;
  background: transparent;
  transition: opacity 0.2s ease;
}

.tb-live-frame.loading {
  opacity: 0.5;
}

/* Code */
.tb-code-wrap {
  overflow: hidden;
}

.tb-code-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  color: var(--vp-c-text-2);
}

.tb-code {
  margin: 0 !important;
  max-height: 520px;
  overflow: auto;
  padding: 14px 16px !important;
  background: var(--vp-code-block-bg) !important;
  font-family: var(--vp-font-family-mono);
  font-size: 12.5px;
  line-height: 1.6;
  color: var(--vp-c-text-1);
}

.tb-code :deep(.tb-k) {
  color: var(--vp-c-brand-1);
}

.tb-code :deep(.tb-s) {
  color: #047857;
}

.dark .tb-code :deep(.tb-s) {
  color: #86efac;
}

.tb-code :deep(.tb-v) {
  color: #7c3aed;
}

.dark .tb-code :deep(.tb-v) {
  color: #c4b5fd;
}

/* Use it */
.tb-use {
  padding: 14px 16px;
  font-size: 13.5px;
}

.tb-use ol {
  margin: 0 0 10px !important;
  padding-left: 18px !important;
  display: grid;
  gap: 10px;
}

.tb-snippet {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-top: 6px;
  padding: 6px 8px;
  border-radius: 8px;
  background: var(--vp-c-bg-soft);
}

.tb-muted {
  color: var(--vp-c-text-3);
}

.tb-sm {
  font-size: 12px;
}

@media (max-width: 720px) {
  .tb-row {
    grid-template-columns: 1fr;
  }

  .tb-cols-head {
    display: none;
  }

  .tb-col {
    grid-template-columns: 1fr 1fr;
    padding: 8px;
    border-radius: 8px;
    border: 1px solid var(--vp-c-divider);
  }
}
</style>
