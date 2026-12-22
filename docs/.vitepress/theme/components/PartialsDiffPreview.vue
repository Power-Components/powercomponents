<script setup>
import { computed, onUnmounted, ref } from 'vue'

const dishes = [
  'Acaraje', 'Brigadeiro', 'Coxinha', 'Feijoada', 'Moqueca', 'Pastel', 'Quindim', 'Tapioca',
].map((name, i) => ({ id: i + 1, name, price: (i * 1.7 + 2.5).toFixed(2), inStock: i % 3 !== 1 }))

const perPage = 4
const sortDir = ref('asc')
const page = ref(1)
const rows = ref(dishes.map((d) => ({ ...d })))

const visibleRows = computed(() => {
  const sorted = [...rows.value].sort((a, b) =>
    sortDir.value === 'asc' ? a.name.localeCompare(b.name) : b.name.localeCompare(a.name),
  )
  return sorted.slice((page.value - 1) * perPage, page.value * perPage)
})

// Which fragment each interaction re-renders with Partials.
const actions = {
  sort: { label: 'Sort by name', zones: ['table-thead', 'table-tbody'] },
  page: { label: 'Next page', zones: ['table-tbody', 'table-pagination'] },
  stock: { label: 'Toggle stock (row 2)', zones: ['table-tbody'] },
}

const lastAction = ref(null)
const flashZones = ref([])
const flashFull = ref(false)
const totals = ref({ full: 0, partial: 0 })
let flashTimer = null

// Reference benchmark from the table below (100 rows): ~18.5 KB full vs ~4.2 KB partial.
const fullBytes = 18.5
const partialBytes = 4.2

function run(key) {
  if (key === 'sort') sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  if (key === 'page') page.value = page.value === 1 ? 2 : 1
  if (key === 'stock') {
    const target = visibleRows.value[1]
    const row = rows.value.find((r) => r.id === target.id)
    row.inStock = !row.inStock
  }

  lastAction.value = key
  totals.value = {
    full: +(totals.value.full + fullBytes).toFixed(1),
    partial: +(totals.value.partial + partialBytes).toFixed(1),
  }

  // Re-trigger the CSS flash even when the same zones repeat.
  clearTimeout(flashTimer)
  flashZones.value = []
  flashFull.value = false
  requestAnimationFrame(() => {
    flashZones.value = actions[key].zones
    flashFull.value = true
    flashTimer = setTimeout(() => {
      flashZones.value = []
      flashFull.value = false
    }, 1000)
  })
}

function zoneOn(zone) {
  return flashZones.value.includes(zone)
}

const saved = computed(() =>
  totals.value.full ? Math.round((1 - totals.value.partial / totals.value.full) * 100) : 0,
)

onUnmounted(() => clearTimeout(flashTimer))
</script>

<template>
  <figure class="pd">
    <div class="pd-bar">
      <span class="pd-title">Same click, two render strategies</span>
      <div class="pd-actions">
        <button v-for="(a, key) in actions" :key="key" type="button" class="pd-btn" @click="run(key)">
          {{ a.label }}
        </button>
      </div>
    </div>

    <div class="pd-panes">
      <section v-for="mode in ['full', 'partial']" :key="mode" class="pd-pane">
        <header class="pd-pane-head">
          <strong>{{ mode === 'full' ? 'Standard Livewire' : 'With Partials' }}</strong>
          <span class="pd-muted">
            {{ mode === 'full' ? 'morphs the whole component' : 'swaps only the changed fragment' }}
          </span>
        </header>

        <div class="pd-component" :class="{ 'pd-hit': mode === 'full' && flashFull }">
          <div class="pd-zone pd-thead" :class="{ 'pd-hit': mode === 'partial' && zoneOn('table-thead') }">
            <span>Name {{ sortDir === 'asc' ? '↑' : '↓' }}</span>
            <span>Stock</span>
            <span class="pd-end">Price</span>
            <code v-if="mode === 'partial'" class="pd-tag">table-thead</code>
          </div>

          <div class="pd-zone" :class="{ 'pd-hit': mode === 'partial' && zoneOn('table-tbody') }">
            <div
              v-for="row in visibleRows"
              :key="row.id"
              class="pd-row"
            >
              <span class="pd-strong">{{ row.name }}</span>
              <span :class="row.inStock ? 'pd-ok' : 'pd-bad'">{{ row.inStock ? 'In stock' : 'Out' }}</span>
              <span class="pd-end pd-mono">$ {{ row.price }}</span>
            </div>
            <code v-if="mode === 'partial'" class="pd-tag">table-tbody</code>
          </div>

          <div class="pd-zone pd-foot" :class="{ 'pd-hit': mode === 'partial' && zoneOn('table-pagination') }">
            <span class="pd-muted">Page {{ page }} of 2</span>
            <code v-if="mode === 'partial'" class="pd-tag">table-pagination</code>
          </div>
        </div>

        <div class="pd-meter">
          <span class="pd-muted">Last response</span>
          <strong class="pd-mono">
            {{ lastAction ? `${mode === 'full' ? fullBytes : partialBytes} KB` : '—' }}
          </strong>
          <span class="pd-muted">Total</span>
          <strong class="pd-mono">{{ mode === 'full' ? totals.full : totals.partial }} KB</strong>
        </div>
      </section>
    </div>

    <p class="pd-note">
      <template v-if="lastAction">
        Partials sent <strong>{{ saved }}% less</strong> so far.
      </template>
      <template v-else>Click an action above.</template>
      Sizes follow the 100-row reference benchmark below, not a live measurement.
    </p>
  </figure>
</template>

<style scoped>
.pd {
  margin: 16px 0 24px;
  padding: 12px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.pd-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 12px;
  font-size: 12px;
}

.pd-title {
  font-weight: 600;
  color: var(--vp-c-text-2);
}

.pd-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.pd-btn {
  padding: 4px 10px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  color: var(--vp-c-text-1);
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.pd-btn:hover {
  border-color: var(--vp-c-brand-3);
}

.pd-panes {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.pd-pane {
  display: grid;
  gap: 8px;
  align-content: start;
}

.pd-pane-head {
  display: grid;
  gap: 1px;
  font-size: 12.5px;
}

.pd-pane-head strong {
  color: var(--vp-c-text-1);
}

.pd-component {
  position: relative;
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  overflow: hidden;
  font-size: 12px;
}

.pd-zone {
  position: relative;
}

.pd-thead,
.pd-row {
  display: grid;
  grid-template-columns: 1.3fr 1fr 0.9fr;
  gap: 8px;
  padding: 6px 10px;
}

.pd-thead {
  background: var(--vp-c-bg-alt);
  color: var(--vp-c-text-2);
  font-weight: 600;
  border-bottom: 1px solid var(--vp-c-divider);
}

.pd-row + .pd-row {
  border-top: 1px solid var(--vp-c-divider);
}

.pd-foot {
  padding: 6px 10px;
  border-top: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
}

.pd-tag {
  position: absolute;
  z-index: 1;
  top: 3px;
  right: 4px;
  padding: 0 5px !important;
  border-radius: 4px !important;
  background: var(--vp-c-brand-3) !important;
  color: #14171d !important;
  font-size: 10px !important;
  pointer-events: none;
  opacity: 0;
}

.pd-hit > .pd-tag {
  animation: pd-flash 1s ease-out forwards;
}

/* Flash: an outline that fades, so the eye sees what was re-rendered */
.pd-hit::after {
  content: '';
  position: absolute;
  inset: 0;
  pointer-events: none;
  border: 2px solid var(--vp-c-brand-3);
  background: var(--vp-c-brand-soft);
  border-radius: inherit;
  animation: pd-flash 1s ease-out forwards;
}

@keyframes pd-flash {
  0% {
    opacity: 1;
  }
  100% {
    opacity: 0;
  }
}

.pd-meter {
  display: grid;
  grid-template-columns: auto 1fr auto 1fr;
  align-items: baseline;
  gap: 6px;
  font-size: 11.5px;
}

.pd-meter strong {
  color: var(--vp-c-text-1);
}

.pd-end {
  text-align: right;
}

.pd-strong {
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.pd-muted {
  color: var(--vp-c-text-3);
}

.pd-mono {
  font-family: var(--vp-font-family-mono);
}

.pd-ok {
  color: #047857;
}
.dark .pd-ok {
  color: #34d399;
}
.pd-bad {
  color: #b91c1c;
}
.dark .pd-bad {
  color: #f87171;
}

.pd-note {
  margin: 10px 0 0 !important;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

@media (max-width: 640px) {
  .pd-panes {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .pd-hit::after {
    animation-duration: 2s;
  }
}
</style>
