<script setup>
import { computed, ref, watch } from 'vue'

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
      L.push("            Button::add('edit')", "                ->slot('Edit')", "                ->dispatch('edit', ['rowId' => $row->id]),")
    }
    if (o.delete) {
      L.push("            Button::add('delete')", "                ->slot('Delete')", '                ->confirm()', "                ->dispatch('delete', ['rowId' => $row->id]),")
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
  Array.from({ length: 24 }, (_, i) => {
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

watch([cols, () => opts.value.perPage], () => {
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
    rows = rows.filter((r) => {
      const cell = value(r, c)
      if (c.type === 'number') return cell >= Number(v)
      if (c.type === 'boolean') return String(cell) === v
      return String(cell).toLowerCase().includes(String(v).toLowerCase())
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

const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / opts.value.perPage)))
const pageRows = computed(() => filtered.value.slice((page.value - 1) * opts.value.perPage, page.value * opts.value.perPage))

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
            <option :value="5">5</option>
            <option :value="10">10</option>
            <option :value="25">25</option>
          </select>
        </label>
      </div>
    </section>

    <!-- OUTPUT -->
    <div class="tb-tabs" role="tablist">
      <button
        v-for="t in [['preview', 'Preview'], ['code', `${cls}.php`], ['use', 'Use it']]"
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

    <!-- PREVIEW -->
    <section v-show="tab === 'preview'" class="tb-card">
      <div v-if="opts.search || opts.toggleColumns || opts.export || (opts.checkbox && selected.length)" class="tb-toolbar">
        <input v-if="opts.search" v-model="search" type="search" class="tb-input tb-search" placeholder="Search..." @input="page = 1" />
        <span class="tb-spacer"></span>
        <span v-if="opts.checkbox && selected.length" class="tb-muted tb-sm">{{ selected.length }} selected</span>
        <button v-if="opts.export" type="button" class="tb-btn" @click="toast = `Exported ${filtered.length} rows to ${tag}.xlsx`">Export</button>
        <div v-if="opts.toggleColumns" class="tb-dd-wrap">
          <button type="button" class="tb-btn" :aria-expanded="colsOpen" @click="colsOpen = !colsOpen">
            Columns<span v-if="hidden.length" class="tb-badge">{{ hidden.length }}</span>
          </button>
          <div v-if="colsOpen" class="tb-dd">
            <label v-for="c in cols" :key="c.field" class="tb-check">
              <input type="checkbox" :checked="!hidden.includes(c.field)" @change="toggleHidden(c.field)" />
              {{ c.title }}
            </label>
          </div>
        </div>
      </div>

      <div class="tb-scroll">
        <table class="tb-table">
          <thead>
            <tr>
              <th v-if="opts.checkbox" class="tb-chk">
                <input type="checkbox" :checked="allSelected" aria-label="Select all" @change="toggleAll" />
              </th>
              <th v-for="c in visibleCols" :key="c.field" :class="{ 'tb-end': c.type === 'number' }">
                <button v-if="c.sortable" type="button" class="tb-sort" @click="toggleSort(c)">
                  {{ c.title }}
                  <i>{{ sort.field === c.field ? (sort.dir === 'asc' ? '↑' : '↓') : '⇅' }}</i>
                </button>
                <template v-else>{{ c.title }}</template>
              </th>
              <th v-if="hasActions" class="tb-end">Action</th>
            </tr>
            <tr v-if="visibleCols.some((c) => c.filter)" class="tb-filters">
              <th v-if="opts.checkbox"></th>
              <th v-for="c in visibleCols" :key="c.field">
                <template v-if="c.filter">
                  <select v-if="c.type === 'boolean'" v-model="filterVals[c.field]" class="tb-input tb-input-sm" :aria-label="`Filter ${c.title}`" @change="page = 1">
                    <option value="all">All</option>
                    <option value="true">Yes</option>
                    <option value="false">No</option>
                  </select>
                  <input
                    v-else
                    v-model="filterVals[c.field]"
                    class="tb-input tb-input-sm"
                    :type="c.type === 'number' ? 'number' : 'text'"
                    :placeholder="c.type === 'number' ? 'min' : c.type === 'date' ? 'dd/mm/yyyy' : 'contains'"
                    :aria-label="`Filter ${c.title}`"
                    @input="page = 1"
                  />
                </template>
              </th>
              <th v-if="hasActions"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in pageRows" :key="row._id">
              <td v-if="opts.checkbox">
                <input v-model="selected" type="checkbox" :value="row._id" aria-label="Select row" />
              </td>
              <td v-for="c in visibleCols" :key="c.field" :class="{ 'tb-end tb-mono': c.type === 'number' }">
                <template v-if="c.type === 'boolean'">
                  <button
                    v-if="c.editable"
                    type="button"
                    class="tb-switch"
                    :class="{ on: value(row, c) }"
                    :aria-pressed="value(row, c)"
                    :aria-label="c.title"
                    @click="toggleBool(row, c)"
                  ><span></span></button>
                  <span v-else>{{ value(row, c) ? 'Yes' : 'No' }}</span>
                </template>
                <input
                  v-else-if="editing && editing.key === `${row._id}.${c.field}`"
                  v-model="editing.draft"
                  class="tb-input tb-input-sm"
                  :type="c.type === 'number' ? 'number' : 'text'"
                  autofocus
                  @keydown.enter="saveEdit"
                  @keydown.esc="editing = null"
                  @blur="saveEdit"
                />
                <button v-else-if="c.editable" type="button" class="tb-editable" @click="startEdit(row, c)">
                  {{ value(row, c) }}
                </button>
                <template v-else>{{ value(row, c) }}</template>
              </td>
              <td v-if="hasActions" class="tb-end">
                <span class="tb-actions">
                  <button v-if="opts.edit" type="button" class="tb-btn tb-btn-sm" @click="toast = `edit dispatched for row ${row._id}`">Edit</button>
                  <button v-if="opts.delete" type="button" class="tb-btn tb-btn-sm tb-danger" @click="toast = `delete asks for confirmation (wire:confirm) for row ${row._id}`">Delete</button>
                </span>
              </td>
            </tr>
            <tr v-if="!pageRows.length">
              <td :colspan="visibleCols.length + 2" class="tb-empty">No records found.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="tb-footer">
        <span class="tb-muted tb-sm">
          {{ opts.perPage }} per page
          <template v-if="opts.recordCount && filtered.length">
            · Showing {{ (page - 1) * opts.perPage + 1 }} to {{ Math.min(page * opts.perPage, filtered.length) }} of {{ filtered.length }}
          </template>
        </span>
        <span class="tb-pages">
          <button type="button" :disabled="page <= 1" aria-label="Previous page" @click="page--">‹</button>
          <button v-for="n in pages" :key="n" type="button" :class="{ on: page === n }" @click="page = n">{{ n }}</button>
          <button type="button" :disabled="page >= pages" aria-label="Next page" @click="page++">›</button>
        </span>
      </div>
      <div v-if="toast" class="tb-toast">{{ toast }}</div>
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

/* Preview */
.tb-card {
  overflow: hidden;
}

.tb-toolbar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
}

.tb-search {
  max-width: 220px;
}

.tb-spacer {
  flex: 1;
}

.tb-btn {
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

.tb-btn-sm {
  padding: 2px 8px;
  font-size: 11.5px;
}

.tb-danger {
  color: #b91c1c;
}
.dark .tb-danger {
  color: #f87171;
}

.tb-badge {
  min-width: 16px;
  padding: 0 4px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
  color: #14171d;
  font-size: 10px;
}

.tb-dd-wrap {
  position: relative;
}

.tb-dd {
  position: absolute;
  right: 0;
  top: calc(100% + 4px);
  z-index: 10;
  display: grid;
  gap: 6px;
  min-width: 160px;
  padding: 10px;
  border-radius: 8px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring), 0 10px 24px -8px rgba(0, 0, 0, 0.25);
}

.tb-scroll {
  overflow-x: auto;
}

.tb-table {
  width: 100%;
  margin: 0 !important;
  border-collapse: collapse;
  font-size: 12.5px;
  display: table !important;
}

.tb-table th,
.tb-table td {
  padding: 7px 10px;
  text-align: left;
  border: 0;
  border-bottom: 1px solid var(--vp-c-divider);
  white-space: nowrap;
}

.tb-table th {
  background: var(--vp-c-bg-alt);
  color: var(--vp-c-text-2);
  font-size: 12px;
  font-weight: 600;
}

.tb-table tr {
  background: transparent !important;
  border: 0;
}

.tb-filters th {
  padding: 5px 6px;
  background: var(--vp-c-bg);
}

.tb-chk {
  width: 32px;
}

.tb-end {
  text-align: right !important;
}

.tb-sort {
  padding: 0;
  border: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  cursor: pointer;
}

.tb-sort i {
  font-style: normal;
  color: var(--vp-c-text-3);
}

.tb-editable {
  padding: 0;
  border: 0;
  border-bottom: 1px dashed var(--vp-c-text-3);
  background: transparent;
  color: inherit;
  font: inherit;
  cursor: text;
}

.tb-switch {
  position: relative;
  width: 30px;
  height: 17px;
  padding: 0;
  border: 0;
  border-radius: 999px;
  background: var(--vp-c-divider);
  cursor: pointer;
}

.tb-switch span {
  position: absolute;
  top: 2px;
  left: 2px;
  width: 13px;
  height: 13px;
  border-radius: 999px;
  background: #fff;
  transition: transform 0.15s ease;
}

.tb-switch.on {
  background: var(--vp-c-brand-3);
}

.tb-switch.on span {
  transform: translateX(13px);
}

.tb-actions {
  display: inline-flex;
  gap: 4px;
}

.tb-empty {
  padding: 18px !important;
  text-align: center !important;
  color: var(--vp-c-text-3);
}

.tb-footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 8px 12px;
  background: var(--vp-c-bg-alt);
}

.tb-pages {
  display: inline-flex;
  gap: 3px;
}

.tb-pages button {
  min-width: 26px;
  height: 26px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  color: var(--vp-c-text-2);
  font-size: 12px;
  cursor: pointer;
}

.tb-pages button.on {
  border-color: var(--vp-c-brand-3);
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.tb-pages button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.tb-toast {
  padding: 7px 12px;
  border-top: 1px solid var(--vp-c-divider);
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
  color: var(--vp-c-text-2);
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
