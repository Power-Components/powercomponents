<script setup>
import { computed, ref } from 'vue'

const regions = {
  search: { label: 'meta.search', hint: 'Search box value' },
  activeFilters: { label: 'meta.filters', hint: 'Active filter pills' },
  columns: { label: 'columns', hint: 'Header cells, sortable / searchable flags' },
  sort: { label: 'meta.sort', hint: 'Sort arrow on the header' },
  data: { label: 'data', hint: 'One object per row' },
  actions: { label: 'actions', hint: 'Row buttons keyed by row id' },
  pagination: { label: 'meta.pagination', hint: 'Footer counts and pages' },
  filterDefs: { label: 'filters', hint: 'Which filter inputs to draw' },
}

const active = ref('data')
const pinned = ref(false)

function hover(key) {
  if (!pinned.value) active.value = key
}

function pick(key) {
  pinned.value = !(pinned.value && active.value === key)
  active.value = key
}

// JSON lines tagged with the region they feed. Trimmed copy of the envelope below.
const lines = [
  ['{', null],
  ['  "data": [', 'data'],
  ['    { "id": 1, "name": "Ada Lovelace", "role": "Admin" },', 'data'],
  ['    { "id": 7, "name": "Adam Smith", "role": "Editor" },', 'data'],
  ['    { "id": 12, "name": "Adah Lee", "role": "Viewer" }', 'data'],
  ['  ],', 'data'],
  ['  "meta": {', null],
  ['    "pagination": {', 'pagination'],
  ['      "current_page": 1, "per_page": 3,', 'pagination'],
  ['      "from": 1, "to": 3,', 'pagination'],
  ['      "total": 42, "last_page": 14', 'pagination'],
  ['    },', 'pagination'],
  ['    "sort": { "field": "name", "direction": "asc" },', 'sort'],
  ['    "search": "ada",', 'search'],
  ['    "filters": {', 'activeFilters'],
  ['      "is_active": { "type": "boolean", "value": "true" }', 'activeFilters'],
  ['    }', 'activeFilters'],
  ['  },', null],
  ['  "columns": [', 'columns'],
  ['    { "field": "id", "title": "ID", "sortable": true },', 'columns'],
  ['    { "field": "name", "title": "Name", "sortable": true },', 'columns'],
  ['    { "field": "role", "title": "Role", "sortable": false }', 'columns'],
  ['  ],', 'columns'],
  ['  "filters": [', 'filterDefs'],
  ['    { "key": "boolean", "field": "is_active" }', 'filterDefs'],
  ['  ],', 'filterDefs'],
  ['  "actions": {', 'actions'],
  ['    "1": [{ "id": "edit", "label": "Edit" }],', 'actions'],
  ['    "7": [{ "id": "edit", "label": "Edit" }],', 'actions'],
  ['    "12": [{ "id": "edit", "label": "Edit" }]', 'actions'],
  ['  }', 'actions'],
  ['}', null],
]

const rows = [
  { id: 1, name: 'Ada Lovelace', role: 'Admin' },
  { id: 7, name: 'Adam Smith', role: 'Editor' },
  { id: 12, name: 'Adah Lee', role: 'Viewer' },
]

const info = computed(() => regions[active.value])
</script>

<template>
  <figure class="ee">
    <div class="ee-bar">
      <span class="ee-title">Hover the table or the JSON: each part of the UI comes from one key</span>
      <span class="ee-key"><code>{{ info.label }}</code> · {{ info.hint }}</span>
    </div>

    <div class="ee-grid">
      <!-- Rendered grid -->
      <div class="ee-card">
        <div class="ee-toolbar">
          <span
            class="ee-region ee-search"
            :class="{ on: active === 'search' }"
            tabindex="0"
            @mouseenter="hover('search')"
            @focus="hover('search')"
            @click="pick('search')"
          >
            ⌕ ada
          </span>
          <span
            class="ee-region ee-filter-input"
            :class="{ on: active === 'filterDefs' }"
            tabindex="0"
            @mouseenter="hover('filterDefs')"
            @focus="hover('filterDefs')"
            @click="pick('filterDefs')"
          >
            Active ▾
          </span>
        </div>
        <div
          class="ee-region ee-pills"
          :class="{ on: active === 'activeFilters' }"
          tabindex="0"
          @mouseenter="hover('activeFilters')"
          @focus="hover('activeFilters')"
          @click="pick('activeFilters')"
        >
          <span class="ee-pill">Active: yes ×</span>
        </div>

        <div
          class="ee-region ee-head"
          :class="{ on: active === 'columns' }"
          tabindex="0"
          @mouseenter="hover('columns')"
          @focus="hover('columns')"
          @click="pick('columns')"
        >
          <span>ID</span>
          <span>
            Name
            <b
              class="ee-region ee-sort"
              :class="{ on: active === 'sort' }"
              tabindex="0"
              @mouseenter.stop="hover('sort')"
              @mouseleave="hover('columns')"
              @focus.stop="hover('sort')"
              @click.stop="pick('sort')"
            >↑</b>
          </span>
          <span>Role</span>
          <span></span>
        </div>

        <div class="ee-body">
          <div v-for="row in rows" :key="row.id" class="ee-row">
            <span
              class="ee-region ee-cells"
              :class="{ on: active === 'data' }"
              tabindex="0"
              @mouseenter="hover('data')"
              @focus="hover('data')"
              @click="pick('data')"
            >
              <span class="ee-muted ee-mono">{{ row.id }}</span>
              <span class="ee-strong">{{ row.name }}</span>
              <span>{{ row.role }}</span>
            </span>
            <span
              class="ee-region ee-action"
              :class="{ on: active === 'actions' }"
              tabindex="0"
              @mouseenter="hover('actions')"
              @focus="hover('actions')"
              @click="pick('actions')"
            >
              Edit
            </span>
          </div>
        </div>

        <div
          class="ee-region ee-foot"
          :class="{ on: active === 'pagination' }"
          tabindex="0"
          @mouseenter="hover('pagination')"
          @focus="hover('pagination')"
          @click="pick('pagination')"
        >
          <span class="ee-muted">1 – 3 of 42</span>
          <span class="ee-pages"><b>1</b> 2 3 … 14</span>
        </div>
      </div>

      <!-- JSON -->
      <pre class="ee-json" aria-label="GridResponse JSON"><span
        v-for="([text, region], i) in lines"
        :key="i"
        class="ee-line"
        :class="{ on: region && region === active, dim: region !== active }"
        @mouseenter="region && hover(region)"
        @click="region && pick(region)"
      >{{ text }}
</span></pre>
    </div>
    <p class="ee-note">{{ pinned ? 'Pinned. Click it again to unpin.' : 'Click any part to pin it.' }}</p>
  </figure>
</template>

<style scoped>
.ee {
  margin: 16px 0 24px;
  padding: 12px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.ee-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 12px;
  font-size: 12px;
}

.ee-title {
  font-weight: 600;
  color: var(--vp-c-text-2);
}

.ee-key {
  color: var(--vp-c-text-3);
}

.ee-key code {
  color: var(--vp-c-brand-1);
}

.ee-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.72fr) minmax(0, 1.28fr);
  gap: 12px;
  align-items: start;
}

.ee-card {
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  overflow: hidden;
  font-size: 12px;
}

/* Every hoverable part of the grid */
.ee-region {
  border-radius: 6px;
  outline: 1px dashed transparent;
  outline-offset: -1px;
  cursor: pointer;
  transition: background 0.15s ease, outline-color 0.15s ease;
}

.ee-region:hover,
.ee-region:focus-visible {
  outline-color: var(--vp-c-divider);
}

.ee-region.on {
  outline: 1px solid var(--vp-c-brand-3);
  background: var(--vp-c-brand-soft);
}

.ee-toolbar {
  display: flex;
  gap: 6px;
  padding: 8px 10px;
  border-bottom: 1px solid var(--vp-c-divider);
}

.ee-search,
.ee-filter-input {
  padding: 3px 8px;
  border: 1px solid var(--vp-c-divider);
  color: var(--vp-c-text-2);
}

.ee-search {
  flex: 1;
}

.ee-pills {
  display: block;
  margin: 6px 10px;
  padding: 2px;
}

.ee-pill {
  display: inline-block;
  padding: 1px 8px;
  border-radius: 999px;
  border: 1px solid var(--vp-c-divider);
  font-size: 11px;
  color: var(--vp-c-text-2);
}

.ee-head,
.ee-cells {
  display: grid;
  grid-template-columns: 22px minmax(0, 1fr) 46px;
  gap: 6px;
  align-items: center;
  white-space: nowrap;
}

.ee-head {
  grid-template-columns: 22px minmax(0, 1fr) 46px 44px;
  padding: 6px 10px;
  border-radius: 0;
  background: var(--vp-c-bg-alt);
  color: var(--vp-c-text-2);
  font-weight: 600;
}

.ee-sort {
  display: inline-block;
  padding: 0 4px;
}

.ee-row {
  display: grid;
  grid-template-columns: 1fr 44px;
  gap: 8px;
  align-items: center;
  padding: 3px 6px 3px 4px;
  border-top: 1px solid var(--vp-c-divider);
}

.ee-cells {
  padding: 3px 6px;
}

.ee-action {
  padding: 2px 6px;
  border: 1px solid var(--vp-c-divider);
  text-align: center;
  font-weight: 500;
}

.ee-foot {
  display: flex;
  justify-content: space-between;
  padding: 7px 10px;
  border-radius: 0;
  border-top: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
}

.ee-pages b {
  color: var(--vp-c-brand-1);
}

.ee-json {
  margin: 0 !important;
  padding: 10px 0 !important;
  border-radius: 10px;
  background: var(--vp-code-block-bg) !important;
  font-family: var(--vp-font-family-mono);
  font-size: 11px;
  line-height: 1.6;
  overflow-x: auto;
}

.ee-line {
  display: block;
  padding: 0 8px;
  white-space: pre;
  color: var(--vp-c-text-2);
  border-left: 2px solid transparent;
  transition: background 0.15s ease, color 0.15s ease, opacity 0.15s ease;
}

.ee-line.dim {
  opacity: 0.55;
}

.ee-line.on {
  background: var(--vp-c-brand-soft);
  border-left-color: var(--vp-c-brand-3);
  color: var(--vp-c-text-1);
  cursor: pointer;
}

.ee-strong {
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.ee-muted {
  color: var(--vp-c-text-3);
}

.ee-mono {
  font-family: var(--vp-font-family-mono);
}

.ee-note {
  margin: 8px 0 0 !important;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

@media (max-width: 760px) {
  .ee-grid {
    grid-template-columns: 1fr;
  }
}
</style>
