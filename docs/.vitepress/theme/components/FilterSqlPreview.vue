<script setup>
import { computed, ref, watch } from 'vue'

const users = [
  { id: 1, name: 'Ada Lovelace', role_id: 1, is_active: true, logins: 128 },
  { id: 2, name: 'Adam Smith', role_id: 2, is_active: false, logins: 12 },
  { id: 3, name: 'Grace Hopper', role_id: 1, is_active: true, logins: 96 },
  { id: 4, name: 'Alan Turing', role_id: 3, is_active: true, logins: 40 },
  { id: 5, name: 'Katherine Johnson', role_id: 2, is_active: true, logins: 7 },
  { id: 6, name: 'Linus Adams', role_id: 3, is_active: false, logins: 63 },
]
const roles = { 1: 'Admin', 2: 'Editor', 3: 'Viewer' }

const operators = ['contains', 'starts_with', 'ends_with', 'is', 'is_not']

const driver = ref('mysql')
const f = ref({ op: 'contains', name: 'ada', active: 'all', min: '', max: '', role: 'all' })
const changed = ref('')

// Mirrors Turbine's builders: InputText, Boolean, Number (between / >= / <=) and Select.
const clauses = computed(() => {
  const list = []
  const q = (col) => (driver.value === 'pgsql' ? `"${col}"` : `\`${col}\``)
  const like = driver.value === 'pgsql' ? 'ILIKE' : 'LIKE'
  const v = f.value

  if (v.name) {
    const value = {
      contains: `'%${v.name}%'`,
      starts_with: `'${v.name}%'`,
      ends_with: `'%${v.name}'`,
      is: `'${v.name}'`,
      is_not: `'${v.name}'`,
    }[v.op]
    const op = v.op === 'is' ? '=' : v.op === 'is_not' ? '!=' : like
    list.push({ key: 'name', sql: `${q('name')} ${op} ${value}` })
  }
  if (v.active !== 'all') {
    const bool = v.active === 'true'
    list.push({ key: 'active', sql: `${q('is_active')} = ${driver.value === 'pgsql' ? bool : Number(bool)}` })
  }
  if (v.min !== '' && v.max !== '') {
    list.push({ key: 'logins', sql: `${q('logins')} between ${Number(v.min)} and ${Number(v.max)}` })
  } else if (v.min !== '') {
    list.push({ key: 'logins', sql: `${q('logins')} >= ${Number(v.min)}` })
  } else if (v.max !== '') {
    list.push({ key: 'logins', sql: `${q('logins')} <= ${Number(v.max)}` })
  }
  if (v.role !== 'all') list.push({ key: 'role', sql: `${q('role_id')} = ${v.role}` })
  return list
})

const tableName = computed(() => (driver.value === 'pgsql' ? '"users"' : '`users`'))

const rows = computed(() => {
  const v = f.value
  return users.filter((u) => {
    if (v.name) {
      const a = u.name.toLowerCase()
      const b = v.name.toLowerCase()
      const ok = {
        contains: a.includes(b),
        starts_with: a.startsWith(b),
        ends_with: a.endsWith(b),
        is: a === b,
        is_not: a !== b,
      }[v.op]
      if (!ok) return false
    }
    if (v.active !== 'all' && String(u.is_active) !== v.active) return false
    if (v.min !== '' && u.logins < Number(v.min)) return false
    if (v.max !== '' && u.logins > Number(v.max)) return false
    if (v.role !== 'all' && u.role_id !== Number(v.role)) return false
    return true
  })
})

// Highlight the clause the user just touched.
let lastSnapshot = { ...f.value }
watch(
  f,
  (now) => {
    const map = { op: 'name', name: 'name', active: 'active', min: 'logins', max: 'logins', role: 'role' }
    const key = Object.keys(now).find((k) => now[k] !== lastSnapshot[k])
    lastSnapshot = { ...now }
    changed.value = ''
    requestAnimationFrame(() => (changed.value = key ? map[key] : ''))
  },
  { deep: true },
)
</script>

<template>
  <figure class="fs">
    <div class="fs-bar">
      <span class="fs-title">Change a filter, watch the query</span>
      <div class="fs-seg" role="group" aria-label="Database driver">
        <button type="button" :class="{ on: driver === 'mysql' }" @click="driver = 'mysql'">MySQL</button>
        <button type="button" :class="{ on: driver === 'pgsql' }" @click="driver = 'pgsql'">PostgreSQL</button>
      </div>
    </div>

    <div class="fs-grid">
      <div class="fs-card fs-filters">
        <label class="fs-field">
          <span><code>FilterInputText('name')</code></span>
          <div class="fs-row-2">
            <select v-model="f.op" class="fs-input" aria-label="Operator">
              <option v-for="o in operators" :key="o" :value="o">{{ o }}</option>
            </select>
            <input v-model.trim="f.name" class="fs-input" placeholder="Name" />
          </div>
        </label>
        <label class="fs-field">
          <span><code>FilterBoolean('is_active')</code></span>
          <select v-model="f.active" class="fs-input">
            <option value="all">All</option>
            <option value="true">Active</option>
            <option value="false">Inactive</option>
          </select>
        </label>
        <div class="fs-field">
          <span><code>FilterNumber('logins')</code></span>
          <div class="fs-row-2">
            <input v-model="f.min" type="number" class="fs-input" placeholder="min" aria-label="Minimum logins" />
            <input v-model="f.max" type="number" class="fs-input" placeholder="max" aria-label="Maximum logins" />
          </div>
        </div>
        <label class="fs-field">
          <span><code>FilterSelect('role_id')</code></span>
          <select v-model="f.role" class="fs-input">
            <option value="all">All</option>
            <option v-for="(label, id) in roles" :key="id" :value="id">{{ label }}</option>
          </select>
        </label>
      </div>

      <div class="fs-out">
        <pre class="fs-sql"><span class="fs-kw">select</span> * <span class="fs-kw">from</span> {{ tableName }}<template v-for="(c, i) in clauses" :key="c.key">
  <span class="fs-kw">{{ i === 0 ? 'where' : 'and' }}</span> <span class="fs-clause" :class="{ 'fs-new': changed === c.key }">{{ c.sql }}</span></template>
<span class="fs-kw">limit</span> 15 <span class="fs-kw">offset</span> 0</pre>

        <div class="fs-card">
          <div class="fs-result-head">
            <span>{{ rows.length }} of {{ users.length }} rows</span>
          </div>
          <div v-for="u in rows" :key="u.id" class="fs-result-row">
            <span class="fs-strong">{{ u.name }}</span>
            <span class="fs-muted">{{ roles[u.role_id] }}</span>
            <span :class="u.is_active ? 'fs-ok' : 'fs-muted'">{{ u.is_active ? 'active' : 'inactive' }}</span>
            <span class="fs-mono fs-end">{{ u.logins }}</span>
          </div>
          <div v-if="!rows.length" class="fs-empty">No rows match.</div>
        </div>
      </div>
    </div>
  </figure>
</template>

<style scoped>
.fs {
  margin: 16px 0 24px;
  padding: 12px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.fs-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 12px;
  font-size: 12px;
}

.fs-title {
  font-weight: 600;
  color: var(--vp-c-text-2);
}

.fs-seg {
  display: inline-flex;
  gap: 2px;
  padding: 2px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
}

.fs-seg button {
  padding: 2px 8px;
  border: 0;
  border-radius: 5px;
  background: transparent;
  color: var(--vp-c-text-2);
  font-size: 11.5px;
  font-weight: 500;
  cursor: pointer;
}

.fs-seg button.on {
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.fs-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.3fr);
  gap: 12px;
}

.fs-card {
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  overflow: hidden;
}

.fs-filters {
  display: grid;
  gap: 10px;
  padding: 12px;
  align-content: start;
}

.fs-field {
  display: grid;
  gap: 4px;
  font-size: 11.5px;
  color: var(--vp-c-text-2);
}

.fs-field code {
  font-size: 11px;
}

.fs-row-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
}

.fs-input {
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

.fs-out {
  display: grid;
  gap: 10px;
  align-content: start;
}

.fs-sql {
  margin: 0 !important;
  padding: 12px !important;
  min-height: 96px;
  border-radius: 10px;
  background: var(--vp-code-block-bg) !important;
  color: var(--vp-c-text-1);
  font-family: var(--vp-font-family-mono);
  font-size: 12.5px;
  line-height: 1.7;
  white-space: pre-wrap;
  word-break: break-word;
}

.fs-kw {
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.fs-clause {
  border-radius: 4px;
  padding: 0 2px;
}

.fs-new {
  animation: fs-flash 1.2s ease-out;
}

@keyframes fs-flash {
  0% {
    background: var(--vp-c-brand-soft);
    box-shadow: 0 0 0 1px var(--vp-c-brand-3);
  }
  100% {
    background: transparent;
    box-shadow: 0 0 0 1px transparent;
  }
}

.fs-result-head {
  padding: 7px 10px;
  background: var(--vp-c-bg-alt);
  border-bottom: 1px solid var(--vp-c-divider);
  font-size: 11.5px;
  font-weight: 600;
  color: var(--vp-c-text-2);
}

.fs-result-row {
  display: grid;
  grid-template-columns: 1.6fr 0.9fr 0.9fr 0.6fr;
  gap: 8px;
  padding: 6px 10px;
  font-size: 12px;
}

.fs-result-row + .fs-result-row {
  border-top: 1px solid var(--vp-c-divider);
}

.fs-empty {
  padding: 14px;
  text-align: center;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

.fs-strong {
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.fs-muted {
  color: var(--vp-c-text-3);
}

.fs-mono {
  font-family: var(--vp-font-family-mono);
}

.fs-end {
  text-align: right;
}

.fs-ok {
  color: #047857;
}
.dark .fs-ok {
  color: #34d399;
}

@media (max-width: 640px) {
  .fs-grid {
    grid-template-columns: 1fr;
  }
}
</style>
