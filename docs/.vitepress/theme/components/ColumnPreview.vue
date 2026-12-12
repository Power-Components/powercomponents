<script setup>
import { computed, onUnmounted, ref } from 'vue'

const props = defineProps({
  demo: {
    type: String,
    required: true,
    validator: (v) => ['layout', 'visibility', 'sticky', 'resize'].includes(v),
  },
})

/* ---------- Demo 1: Layout, Align, Truncate + Tooltip, Content Classes ---------- */
const hoveredTip = ref(null)
const layoutRows = [
  {
    name: 'Moqueca Baiana',
    desc: 'Slow-simmered fish stew with coconut milk, dende oil, peppers and cilantro',
    price: '$ 18.00',
    status: 'In stock',
  },
  {
    name: 'Feijoada Completa',
    desc: 'Traditional black bean stew served with rice, farofa, collard greens and orange',
    price: '$ 14.90',
    status: 'In stock',
  },
  {
    name: 'Pao de Queijo',
    desc: 'Warm artisanal cassava cheese bread baked fresh every morning',
    price: '$ 3.20',
    status: 'Sold out',
  },
]
const truncate = (text, max = 24) => (text.length > max ? text.slice(0, max) + '...' : text)

/* ---------- Demo 2: Column Visibility & Reorder (matches toggle-columns.blade.php) ---------- */
const defaultVisCols = () => [
  { key: 'name', label: 'Name', visible: true },
  { key: 'category', label: 'Category', visible: true },
  { key: 'cost', label: 'Unit Cost', visible: false },
]
const visDraft = ref(defaultVisCols())
const visApplied = ref(defaultVisCols())
const visOpen = ref(true)
const visDragging = ref(null)

const visHiddenCount = computed(() => visApplied.value.filter((c) => !c.visible).length)
const visActiveColumns = computed(() => visApplied.value.filter((c) => c.visible))

const visRows = [
  { name: 'Pastel de Nata', category: 'Dessert', cost: '$ 0.85' },
  { name: 'Feijoada', category: 'Main dish', cost: '$ 4.40' },
  { name: 'Coxinha', category: 'Snack', cost: '$ 0.70' },
]

function onVisDragStart(index, e) {
  visDragging.value = index
  if (e.dataTransfer) {
    e.dataTransfer.effectAllowed = 'move'
    e.dataTransfer.setData('text/plain', String(index))
  }
}

function onVisDragOver(index, e) {
  e.preventDefault()
  if (visDragging.value === null || visDragging.value === index) return
  const list = [...visDraft.value]
  const [moved] = list.splice(visDragging.value, 1)
  list.splice(index, 0, moved)
  visDraft.value = list
  visDragging.value = index
}

function onVisDragEnd() {
  visDragging.value = null
}

function moveVis(index, dir) {
  const target = index + dir
  if (target < 0 || target >= visDraft.value.length) return
  const list = [...visDraft.value]
  ;[list[index], list[target]] = [list[target], list[index]]
  visDraft.value = list
}

function applyVis() {
  visApplied.value = visDraft.value.map((c) => ({ ...c }))
  visOpen.value = false
}

function resetVis() {
  visDraft.value = defaultVisCols()
  visApplied.value = defaultVisCols()
}

/* ---------- Demo 3: Sticky Columns ---------- */
const stickyScroller = ref(null)
const stickyRows = [
  { id: 101, name: 'Moqueca', category: 'Main dish', kitchen: 'Salvador #1', chef: 'Ana Silva', price: '$ 18.00' },
  { id: 102, name: 'Feijoada', category: 'Main dish', kitchen: 'Rio #2', chef: 'Carlos Lima', price: '$ 14.90' },
  { id: 103, name: 'Pastel de Nata', category: 'Dessert', kitchen: 'Lisboa #1', chef: 'Maria Joao', price: '$ 2.50' },
]
function scrollSticky(dx) {
  stickyScroller.value?.scrollBy({ left: dx, behavior: 'smooth' })
}

/* ---------- Demo 4: Resizable Columns ---------- */
const defaultWidths = { name: 150, category: 110, desc: 190, price: 90 }
const colWidths = ref({ ...defaultWidths })
const resizeLineX = ref(null)
const resizeWrap = ref(null)
let dragState = null

function startResize(key, e) {
  e.preventDefault()
  e.stopPropagation()
  const startX = e.clientX
  const startWidth = colWidths.value[key]
  const wrapRect = resizeWrap.value?.getBoundingClientRect()

  const updateLine = (clientX) => {
    if (!wrapRect) return
    resizeLineX.value = Math.max(0, Math.min(wrapRect.width, clientX - wrapRect.left))
  }

  dragState = { key, startX, startWidth }
  updateLine(e.clientX)

  const onMove = (ev) => {
    if (!dragState) return
    const next = Math.max(56, Math.min(360, dragState.startWidth + (ev.clientX - dragState.startX)))
    colWidths.value[dragState.key] = next
    updateLine(ev.clientX)
  }

  const onUp = () => {
    dragState = null
    resizeLineX.value = null
    window.removeEventListener('pointermove', onMove)
    window.removeEventListener('pointerup', onUp)
    window.removeEventListener('keydown', onEsc)
  }

  const onEsc = (ev) => {
    if (ev.key === 'Escape' && dragState) {
      colWidths.value[dragState.key] = dragState.startWidth
      onUp()
    }
  }

  window.addEventListener('pointermove', onMove)
  window.addEventListener('pointerup', onUp)
  window.addEventListener('keydown', onEsc)
}

function onHandleKeydown(key, e) {
  const step = e.shiftKey ? 50 : 10
  if (e.key === 'ArrowRight') {
    e.preventDefault()
    colWidths.value[key] = Math.min(360, colWidths.value[key] + step)
  } else if (e.key === 'ArrowLeft') {
    e.preventDefault()
    colWidths.value[key] = Math.max(56, colWidths.value[key] - step)
  } else if (e.key === 'Enter') {
    e.preventDefault()
    colWidths.value[key] = defaultWidths[key]
  }
}

function resetWidth(key) {
  colWidths.value[key] = defaultWidths[key]
}

function resetAllWidths() {
  colWidths.value = { ...defaultWidths }
}

const isResized = computed(() =>
  Object.keys(defaultWidths).some((k) => colWidths.value[k] !== defaultWidths[k]),
)

onUnmounted(() => {
  dragState = null
})
</script>

<template>
  <figure class="cp-frame">
    <!-- 1. LAYOUT: index(), limit()+tooltip(), align('end'), contentClasses() -->
    <template v-if="demo === 'layout'">
      <div class="cp-bar">
        <span class="cp-dot"></span>
        <span>Preview · Hover a description to see <code>tooltip()</code></span>
      </div>
      <div class="cp-card">
        <table class="cp-table">
          <thead>
            <tr>
              <th class="cp-w-idx">#</th>
              <th>Name</th>
              <th>Description</th>
              <th class="cp-end">Price</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, i) in layoutRows" :key="row.name">
              <td class="cp-muted">{{ i + 1 }}</td>
              <td class="cp-strong">{{ row.name }}</td>
              <td
                class="cp-tip-cell"
                @mouseenter="hoveredTip = i"
                @mouseleave="hoveredTip = null"
              >
                <span class="cp-dotted">{{ truncate(row.desc) }}</span>
                <span v-if="hoveredTip === i" class="cp-tooltip" role="tooltip">
                  {{ row.desc }}
                </span>
              </td>
              <td class="cp-end cp-mono">{{ row.price }}</td>
              <td>
                <span
                  class="cp-pill"
                  :class="row.status === 'In stock' ? 'cp-pill-ok' : 'cp-pill-bad'"
                >
                  {{ row.status }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 2. VISIBILITY & REORDER: matches toggle-columns.blade.php -->
    <template v-else-if="demo === 'visibility'">
      <div class="cp-bar">
        <span class="cp-dot"></span>
        <span>Interactive · Drag ⋮⋮ (or ↑/↓) to reorder, toggle checkboxes, then <strong>Apply</strong> (<code>internal_id</code> is force-hidden)</span>
      </div>
      <div class="cp-card cp-vis-card">
        <div class="cp-toolbar">
          <span class="cp-muted cp-mono-sm">ProductTable</span>
          <div class="cp-dropdown-wrap">
            <button type="button" class="cp-btn" @click="visOpen = !visOpen">
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M13.875 18.825A10.05 10.05 0 0 1 12 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 0 1 1.563-3.029m5.858.908a3 3 0 1 1 4.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532 3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0 1 12 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 0 1-4.132 5.411m0 0L21 21" />
              </svg>
              <span>Columns</span>
              <span v-if="visHiddenCount" class="cp-btn-badge">{{ visHiddenCount }}</span>
            </button>
            <div v-if="visOpen" class="cp-dropdown" role="dialog" aria-label="Columns">
              <div class="cp-dropdown-header">
                <span>Columns</span>
              </div>
              <div class="cp-dropdown-body">
                <div
                  v-for="(col, idx) in visDraft"
                  :key="col.key"
                  class="cp-toggle-item"
                  :class="{ dragging: visDragging === idx }"
                  draggable="true"
                  @dragstart="onVisDragStart(idx, $event)"
                  @dragover="onVisDragOver(idx, $event)"
                  @dragend="onVisDragEnd"
                >
                  <button
                    type="button"
                    class="cp-drag-handle"
                    title="Reorder column"
                    aria-label="Reorder column"
                    @keydown.up.prevent="moveVis(idx, -1)"
                    @keydown.down.prevent="moveVis(idx, 1)"
                  >
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                      <circle cx="5.5" cy="3.5" r="1.5" /><circle cx="10.5" cy="3.5" r="1.5" />
                      <circle cx="5.5" cy="8" r="1.5" /><circle cx="10.5" cy="8" r="1.5" />
                      <circle cx="5.5" cy="12.5" r="1.5" /><circle cx="10.5" cy="12.5" r="1.5" />
                    </svg>
                  </button>
                  <label class="cp-check-item">
                    <input v-model="col.visible" type="checkbox" />
                    <span>{{ col.label }}</span>
                  </label>
                </div>
              </div>
              <div class="cp-dropdown-footer">
                <button type="button" class="cp-dd-reset" @click="resetVis">Reset</button>
                <button type="button" class="cp-dd-apply" @click="applyVis">Apply</button>
              </div>
            </div>
          </div>
        </div>
        <table class="cp-table">
          <thead v-if="visActiveColumns.length">
            <tr>
              <th v-for="col in visActiveColumns" :key="col.key">{{ col.label }}</th>
            </tr>
          </thead>
          <tbody>
            <template v-if="visActiveColumns.length">
              <tr v-for="row in visRows" :key="row.name">
                <td
                  v-for="col in visActiveColumns"
                  :key="col.key"
                  :class="{ 'cp-strong': col.key === 'name', 'cp-mono': col.key === 'cost' }"
                >
                  {{ row[col.key] }}
                </td>
              </tr>
            </template>
            <tr v-else>
              <td class="cp-empty-cols">
                All columns hidden — open <strong>Columns</strong> or click <strong>Reset</strong> to restore.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 3. STICKY COLUMNS -->
    <template v-else-if="demo === 'sticky'">
      <div class="cp-bar">
        <span class="cp-dot"></span>
        <span>Interactive · Scroll horizontally to see pinned columns</span>
        <div class="cp-bar-actions">
          <button type="button" class="cp-mini-btn" @click="scrollSticky(-160)">←</button>
          <button type="button" class="cp-mini-btn" @click="scrollSticky(160)">→</button>
        </div>
      </div>
      <div ref="stickyScroller" class="cp-card cp-scroll">
        <table class="cp-table cp-sticky-table">
          <thead>
            <tr>
              <th class="cp-sticky-l1">ID</th>
              <th class="cp-sticky-l2">Name</th>
              <th>Category</th>
              <th>Kitchen</th>
              <th>Head Chef</th>
              <th class="cp-end">Price</th>
              <th class="cp-sticky-r">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in stickyRows" :key="row.id">
              <td class="cp-sticky-l1 cp-mono">{{ row.id }}</td>
              <td class="cp-sticky-l2 cp-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
              <td>{{ row.kitchen }}</td>
              <td>{{ row.chef }}</td>
              <td class="cp-end cp-mono">{{ row.price }}</td>
              <td class="cp-sticky-r">
                <span class="cp-action-link">Edit</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- 4. RESIZE COLUMNS -->
    <template v-else-if="demo === 'resize'">
      <div class="cp-bar">
        <span class="cp-dot"></span>
        <span>Interactive · Drag column edges or double-click to reset</span>
        <button
          v-if="isResized"
          type="button"
          class="cp-mini-btn cp-reset-btn"
          @click="resetAllWidths"
        >
          Reset
        </button>
      </div>
      <div ref="resizeWrap" class="cp-card cp-resize-wrap">
        <div
          v-if="resizeLineX !== null"
          class="cp-resize-line"
          :style="{ left: `${resizeLineX}px` }"
        ></div>
        <table class="cp-table cp-resize-table">
          <colgroup>
            <col :style="{ width: `${colWidths.name}px` }" />
            <col :style="{ width: `${colWidths.category}px` }" />
            <col :style="{ width: `${colWidths.desc}px` }" />
            <col :style="{ width: `${colWidths.price}px` }" />
          </colgroup>
          <thead>
            <tr>
              <th>
                <span>Name</span>
                <button
                  type="button"
                  class="cp-handle"
                  aria-label="Resize Name column"
                  @pointerdown="startResize('name', $event)"
                  @dblclick="resetWidth('name')"
                  @keydown="onHandleKeydown('name', $event)"
                ></button>
              </th>
              <th>
                <span>Category</span>
                <button
                  type="button"
                  class="cp-handle"
                  aria-label="Resize Category column"
                  @pointerdown="startResize('category', $event)"
                  @dblclick="resetWidth('category')"
                  @keydown="onHandleKeydown('category', $event)"
                ></button>
              </th>
              <th>
                <span>Description</span>
                <button
                  type="button"
                  class="cp-handle"
                  aria-label="Resize Description column"
                  @pointerdown="startResize('desc', $event)"
                  @dblclick="resetWidth('desc')"
                  @keydown="onHandleKeydown('desc', $event)"
                ></button>
              </th>
              <th class="cp-end">
                <span>Price</span>
                <button
                  type="button"
                  class="cp-handle"
                  aria-label="Resize Price column"
                  @pointerdown="startResize('price', $event)"
                  @dblclick="resetWidth('price')"
                  @keydown="onHandleKeydown('price', $event)"
                ></button>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in layoutRows" :key="row.name">
              <td class="cp-strong">{{ row.name }}</td>
              <td>Main dish</td>
              <td>{{ row.desc }}</td>
              <td class="cp-end cp-mono">{{ row.price }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </figure>
</template>

<style scoped>
.cp-frame {
  margin: 16px 0 24px;
  padding: 12px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.cp-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

.cp-bar code {
  font-size: 11.5px;
}

.cp-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
  flex: none;
}

.cp-bar-actions {
  margin-left: auto;
  display: inline-flex;
  gap: 4px;
}

.cp-mini-btn {
  padding: 2px 8px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  color: var(--vp-c-text-2);
  font-size: 11.5px;
  font-weight: 600;
  cursor: pointer;
}

.cp-mini-btn:hover {
  border-color: var(--vp-c-brand-3);
  color: var(--vp-c-text-1);
}

.cp-reset-btn {
  margin-left: auto;
}

.cp-card {
  position: relative;
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  overflow: visible;
}

.cp-table {
  width: 100%;
  margin: 0 !important;
  border-collapse: collapse;
  font-size: 13px;
  box-shadow: none !important;
  border-radius: 10px !important;
  background: transparent !important;
  overflow: visible !important;
}

.cp-table th,
.cp-table td {
  padding: 9px 12px;
  text-align: left;
  border-bottom: 1px solid var(--vp-c-divider);
  white-space: nowrap;
}

.cp-table th {
  font-size: 12px;
  font-weight: 600;
  color: var(--vp-c-text-2);
  background: var(--vp-c-bg-alt);
}

.cp-table thead tr:first-child th:first-child {
  border-top-left-radius: 10px;
}

.cp-table thead tr:first-child th:last-child {
  border-top-right-radius: 10px;
}

.cp-table tbody tr:last-child td {
  border-bottom: 0;
}

.cp-w-idx {
  width: 36px;
}

.cp-end {
  text-align: right !important;
}

.cp-strong {
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.cp-muted {
  color: var(--vp-c-text-3);
}

.cp-mono {
  font-family: var(--vp-font-family-mono);
  font-size: 12.5px;
}

.cp-mono-sm {
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
}

/* Tooltip */
.cp-tip-cell {
  position: relative;
  cursor: help;
}

.cp-dotted {
  border-bottom: 1px dashed var(--vp-c-text-3);
}

.cp-tooltip {
  position: absolute;
  bottom: calc(100% + 6px);
  left: 12px;
  z-index: 20;
  width: 240px;
  white-space: normal;
  padding: 7px 10px;
  border-radius: 8px;
  background: #18181b;
  color: #fafafa;
  font-size: 11.5px;
  line-height: 1.45;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
  pointer-events: none;
}

.dark .cp-tooltip {
  background: #27272a;
  border: 1px solid rgba(255, 255, 255, 0.12);
}

/* Content classes pills */
.cp-pill {
  display: inline-flex;
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;
}

.cp-pill-ok {
  background: rgba(16, 185, 129, 0.14);
  color: #047857;
}

.dark .cp-pill-ok {
  color: #34d399;
}

.cp-pill-bad {
  background: rgba(239, 68, 68, 0.14);
  color: #b91c1c;
}

.dark .cp-pill-bad {
  color: #f87171;
}

/* Visibility dropdown */
.cp-vis-card {
  min-height: 235px;
}

.cp-empty-cols {
  padding: 28px 14px !important;
  text-align: center !important;
  color: var(--vp-c-text-3);
  font-size: 12.5px;
  white-space: normal !important;
}

.cp-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
}

.cp-dropdown-wrap {
  position: relative;
}

.cp-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-1);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.cp-btn-badge {
  display: inline-grid;
  place-items: center;
  min-width: 17px;
  height: 17px;
  padding: 0 5px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
  color: #14171d;
  font-size: 10.5px;
  font-weight: 700;
  line-height: 1;
}

.cp-dropdown {
  position: absolute;
  right: 0;
  top: calc(100% + 6px);
  z-index: 15;
  min-width: 224px;
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring), 0 12px 28px -8px rgba(0, 0, 0, 0.22);
  overflow: hidden;
}

.cp-dropdown-header {
  padding: 9px 12px;
  border-bottom: 1px solid var(--vp-c-divider);
  font-size: 12.5px;
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.cp-dropdown-body {
  padding: 8px;
  display: grid;
  gap: 4px;
}

.cp-toggle-item {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 4px 6px;
  border-radius: 6px;
}

.cp-toggle-item:hover {
  background: var(--vp-c-bg-soft);
}

.cp-toggle-item.dragging {
  opacity: 0.45;
}

.cp-drag-handle {
  display: grid;
  place-items: center;
  padding: 2px;
  border: 0;
  border-radius: 4px;
  background: transparent;
  color: var(--vp-c-text-3);
  cursor: grab;
}

.cp-drag-handle:hover {
  color: var(--vp-c-text-1);
}

.cp-check-item {
  display: flex;
  flex: 1;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  color: var(--vp-c-text-1);
  cursor: pointer;
}

.cp-dropdown-footer {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  border-top: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
}

.cp-dd-reset {
  margin-right: auto;
  border: 0;
  background: transparent;
  padding: 3px 4px;
  font-size: 12px;
  font-weight: 500;
  color: var(--vp-c-text-2);
  cursor: pointer;
}

.cp-dd-reset:hover {
  color: var(--vp-c-text-1);
}

.cp-dd-apply {
  padding: 4px 10px;
  border: 0;
  border-radius: 6px;
  background: var(--vp-button-brand-bg);
  color: var(--vp-button-brand-text);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.cp-dd-apply:hover {
  background: var(--vp-button-brand-hover-bg);
}

/* Sticky table */
.cp-scroll {
  overflow-x: auto;
  border-radius: 10px;
}

.cp-sticky-table {
  min-width: 720px;
  border-collapse: separate;
  border-spacing: 0;
}

.cp-sticky-table th,
.cp-sticky-table td {
  --pg-sticky-bg: var(--pc-card-bg);
}

.cp-sticky-table th {
  --pg-sticky-bg: var(--vp-c-bg-alt);
}

.cp-sticky-l1 {
  position: sticky;
  left: 0;
  z-index: 2;
  width: 56px;
  min-width: 56px;
  background: var(--pg-sticky-bg) !important;
}

.cp-sticky-l2 {
  position: sticky;
  left: 56px;
  z-index: 2;
  background: var(--pg-sticky-bg) !important;
  box-shadow: 4px 0 8px -6px rgba(0, 0, 0, 0.25);
}

.cp-sticky-r {
  position: sticky;
  right: 0;
  z-index: 2;
  background: var(--pg-sticky-bg) !important;
  box-shadow: -4px 0 8px -6px rgba(0, 0, 0, 0.25);
  text-align: right !important;
}

.cp-action-link {
  font-size: 12px;
  font-weight: 600;
  color: var(--vp-c-brand-1);
}

/* Resizable table */
.cp-resize-wrap {
  position: relative;
  overflow-x: auto;
  border-radius: 10px;
}

.cp-resize-line {
  position: absolute;
  top: 0;
  bottom: 0;
  z-index: 20;
  width: 2px;
  transform: translateX(-50%);
  background: var(--vp-c-brand-3);
  pointer-events: none;
}

.cp-resize-table {
  table-layout: fixed;
  width: max-content;
  min-width: 100%;
}

.cp-resize-table th {
  position: relative;
  overflow: hidden;
  text-overflow: ellipsis;
}

.cp-resize-table td {
  overflow: hidden;
  text-overflow: ellipsis;
}

.cp-handle {
  position: absolute;
  inset: 0 0 0 auto;
  width: 8px;
  cursor: col-resize;
  touch-action: none;
  background: transparent;
  border: 0;
  padding: 0;
}

.cp-handle::after {
  content: '';
  position: absolute;
  top: 25%;
  bottom: 25%;
  right: 3px;
  width: 1px;
  background: var(--vp-c-divider);
  transition: background-color 0.15s, width 0.15s;
}

.cp-handle:hover::after,
.cp-handle:focus-visible::after {
  width: 2px;
  background: var(--vp-c-brand-3);
}
</style>
