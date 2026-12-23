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

/* ---------- Preview: the playground app renders a real PowerGrid from this spec ---------- */
// Set VITE_PLAYGROUND_URL (e.g. http://localhost:8000) to enable it; without it the Preview tab says "Coming soon".
const playgroundUrl = (import.meta.env.VITE_PLAYGROUND_URL || '').replace(/\/+$/, '')
const { isDark } = useData()
const tab = ref(playgroundUrl ? 'preview' : 'code')
const liveSrc = ref('')
const liveHeight = ref(420)
const liveLoading = ref(false)
let liveTimer = null

const tabs = computed(() => [
  ['preview', 'Preview'],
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
  if (tab.value !== 'preview') return
  clearTimeout(liveTimer)
  liveTimer = setTimeout(refreshLive, liveSrc.value ? 500 : 0)
}, { deep: true })

function onLiveMessage(event) {
  if (!playgroundUrl || event.origin !== new URL(playgroundUrl).origin) return
  if (event.data?.type === 'pg-playground:height' && Number.isFinite(event.data.height)) {
    liveHeight.value = Math.min(Math.max(event.data.height, 120), 2400)
  }
}

onMounted(() => {
  window.addEventListener('message', onLiveMessage)
  refreshLive()
})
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
          <label class="tb-flag"><input v-model="c.sortable" type="checkbox" aria-label="Sortable" /><span>Sort</span></label>
          <label class="tb-flag"><input v-model="c.searchable" type="checkbox" aria-label="Searchable" :disabled="c.type === 'boolean'" /><span>Search</span></label>
          <label class="tb-flag"><input v-model="c.filter" type="checkbox" aria-label="Filter" /><span>Filter</span></label>
          <label class="tb-flag"><input v-model="c.editable" type="checkbox" aria-label="Editable" :disabled="c.type === 'date'" /><span>Edit</span></label>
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
        <span v-if="t[0] === 'preview' && !playgroundUrl" class="tb-soon">Coming soon</span>
      </button>
    </div>

    <!-- PREVIEW -->
    <section v-if="!playgroundUrl" v-show="tab === 'preview'" class="tb-card tb-soon-card">
      <strong>Coming soon</strong>
      <p class="tb-muted tb-sm">
        A live PowerGrid table built from your options. Until then, copy the generated class and run it in your app.
      </p>
    </section>
    <section v-if="playgroundUrl" v-show="tab === 'preview'">
      <iframe
        v-if="liveSrc"
        :src="liveSrc"
        :style="{ height: `${liveHeight}px` }"
        class="tb-live-frame"
        :class="{ loading: liveLoading }"
        title="PowerGrid preview"
        loading="lazy"
        referrerpolicy="no-referrer"
        sandbox="allow-scripts allow-same-origin allow-forms allow-modals allow-downloads"
        @load="liveLoading = false"
      ></iframe>
      <p class="tb-muted tb-sm tb-preview-note">
        Real PowerGrid 7 with sample data. Edits and deletes are not saved.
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
.tb-flag {
  justify-self: center;
}

.tb-flag {
  display: inline-flex;
  align-items: center;
}

/* The column header names the flags; on small screens it is hidden and these show instead. */
.tb-flag span {
  display: none;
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
.tb-preview-note {
  margin: 8px 0 0 !important;
}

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

.tb-soon {
  margin-left: 4px;
  padding: 1px 7px;
  border-radius: 999px;
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-size: 11px;
  font-weight: 600;
}

.tb-soon-card {
  padding: 48px 24px;
  text-align: center;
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
    grid-template-columns: repeat(4, minmax(0, 1fr));
    padding: 8px;
    border-radius: 8px;
    border: 1px solid var(--vp-c-divider);
  }

  .tb-col > :not(.tb-flag) {
    grid-column: span 2;
  }

  .tb-flag {
    order: 1;
    justify-self: start;
    gap: 4px;
    font-size: 12px;
    color: var(--vp-c-text-2);
  }

  .tb-flag span {
    display: inline;
  }
}
</style>
