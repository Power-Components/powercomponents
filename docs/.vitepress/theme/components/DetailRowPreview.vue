<script setup>
import { ref } from 'vue'

const props = defineProps({
  singleExpand: {
    type: Boolean,
    default: false,
  },
})

const rows = [
  {
    id: 1,
    name: 'Moqueca Baiana',
    category: 'Main dish',
    price: '$ 18.00',
    kitchen: 'Salvador #1',
    prep: '35 min',
    notes: 'Coconut milk, dende oil, fresh sea bass',
  },
  {
    id: 2,
    name: 'Feijoada Completa',
    category: 'Main dish',
    price: '$ 14.90',
    kitchen: 'Rio #2',
    prep: '50 min',
    notes: 'Black beans, smoked pork, farofa & orange',
  },
  {
    id: 3,
    name: 'Pastel de Nata',
    category: 'Dessert',
    price: '$ 2.50',
    kitchen: 'Lisboa #1',
    prep: '18 min',
    notes: 'Flaky puff pastry with caramelized custard',
  },
]

const openIds = ref(new Set([1]))

function toggle(id) {
  const next = new Set(openIds.value)
  if (next.has(id)) {
    next.delete(id)
  } else {
    if (props.singleExpand) {
      next.clear()
    }
    next.add(id)
  }
  openIds.value = next
}
</script>

<template>
  <figure class="dp-frame">
    <div class="dp-bar">
      <span class="dp-dot"></span>
      <span v-if="singleExpand">
        Interactive · <code>singleExpand()</code> — expanding another row collapses the previous one
      </span>
      <span v-else>
        Interactive · Click the chevron to expand or collapse multiple rows inline
      </span>
    </div>

    <div class="dp-card">
      <table class="dp-table">
        <thead>
          <tr>
            <th class="dp-chev-col"></th>
            <th>ID</th>
            <th>Name</th>
            <th>Category</th>
            <th class="dp-end">Price</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="row in rows" :key="row.id">
            <tr :class="{ 'dp-row-open': openIds.has(row.id) }">
              <td class="dp-chev-col">
                <button
                  type="button"
                  class="dp-chev-btn"
                  :class="{ open: openIds.has(row.id) }"
                  :aria-expanded="openIds.has(row.id)"
                  :aria-label="`Toggle details for ${row.name}`"
                  @click="toggle(row.id)"
                >
                  <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                  </svg>
                </button>
              </td>
              <td class="dp-mono dp-muted">{{ row.id }}</td>
              <td class="dp-strong">{{ row.name }}</td>
              <td>{{ row.category }}</td>
              <td class="dp-end dp-mono">{{ row.price }}</td>
            </tr>
            <tr v-if="openIds.has(row.id)" class="dp-detail-row">
              <td colspan="5">
                <div class="dp-detail-box">
                  <div class="dp-detail-grid">
                    <div>
                      <span>ID</span>
                      <strong>#{{ row.id }}</strong>
                    </div>
                    <div>
                      <span>Kitchen</span>
                      <strong>{{ row.kitchen }}</strong>
                    </div>
                    <div>
                      <span>Prep time</span>
                      <strong>{{ row.prep }}</strong>
                    </div>
                    <div>
                      <span>$options</span>
                      <strong><code>['currency' => 'USD']</code></strong>
                    </div>
                  </div>
                  <p class="dp-detail-notes">{{ row.notes }}</p>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </figure>
</template>

<style scoped>
.dp-frame {
  margin: 16px 0 24px;
  padding: 12px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.dp-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

.dp-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
  flex: none;
}

.dp-card {
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  overflow: hidden;
}

.dp-table {
  width: 100%;
  margin: 0 !important;
  border-collapse: collapse;
  font-size: 13px;
  box-shadow: none !important;
  border-radius: 10px !important;
  background: transparent !important;
}

.dp-table th,
.dp-table td {
  padding: 9px 12px;
  text-align: left;
  border-bottom: 1px solid var(--vp-c-divider);
}

.dp-table th {
  font-size: 12px;
  font-weight: 600;
  color: var(--vp-c-text-2);
  background: var(--vp-c-bg-alt);
}

.dp-table tbody tr:last-child td {
  border-bottom: 0;
}

.dp-chev-col {
  width: 38px;
  padding-right: 4px !important;
}

.dp-chev-btn {
  display: grid;
  place-items: center;
  width: 26px;
  height: 26px;
  padding: 0;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--vp-c-text-2);
  cursor: pointer;
  transition: background-color 0.15s, color 0.15s, transform 0.2s;
}

.dp-chev-btn:hover {
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-1);
}

.dp-chev-btn.open {
  color: var(--vp-c-brand-1);
  transform: rotate(90deg);
}

.dp-row-open td {
  background: var(--vp-c-bg-alt);
  border-bottom: 0;
}

.dp-detail-row td {
  padding: 6px 12px 12px !important;
  background: var(--vp-c-bg-alt);
}

.dp-detail-box {
  padding: 12px 14px;
  border-radius: 8px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
}

.dp-detail-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
  gap: 10px;
}

.dp-detail-grid span {
  display: block;
  font-size: 11px;
  color: var(--vp-c-text-3);
}

.dp-detail-grid strong {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.dp-detail-grid code {
  font-size: 11.5px;
  white-space: nowrap;
}

.dp-detail-notes {
  margin: 8px 0 0 !important;
  padding-top: 8px;
  border-top: 1px solid var(--vp-c-divider);
  font-size: 12px;
  line-height: 1.5 !important;
  color: var(--vp-c-text-2);
}

.dp-end {
  text-align: right !important;
}

.dp-strong {
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.dp-muted {
  color: var(--vp-c-text-3);
}

.dp-mono {
  font-family: var(--vp-font-family-mono);
  font-size: 12.5px;
}
</style>
