<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

// Request lifecycle: 0 request travels, 1-4 engine stages, 5 response travels, 6 table renders.
const STEP_MS = [1500, 650, 650, 650, 650, 1500, 2600]

const clients = [
  { key: 'react', label: 'React', via: 'Inertia visit' },
  { key: 'vue', label: 'Vue', via: 'Inertia visit' },
  { key: 'livewire', label: 'Livewire', via: 'PowerGrid round-trip' },
  { key: 'ajax', label: 'AJAX', via: 'fetch() / REST' },
]
const client = ref(clients[0])

const stages = [
  { key: 'search', label: 'search', detail: '"ada" · 128 rows' },
  { key: 'filter', label: 'filter', detail: 'active = true · 42 rows' },
  { key: 'sort', label: 'sort', detail: 'name asc' },
  { key: 'paginate', label: 'paginate', detail: 'page 1 · 15 / page' },
]

const rows = [
  { id: 1, name: 'Ada Lovelace' },
  { id: 7, name: 'Adam Smith' },
  { id: 12, name: 'Adaeze Okafor' },
]

const step = ref(6)
const loop = ref(0)
const playing = ref(true)
const reducedMotion = ref(false)
let timer = null

const rendered = computed(() => step.value === 6)

function stageState(i) {
  if (step.value === i + 1) return 'running'
  if (step.value > i + 1) return 'done'
  return 'idle'
}

function tick() {
  timer = setTimeout(() => {
    if (step.value === 6) {
      step.value = 0
      loop.value++
    } else {
      step.value++
    }
    tick()
  }, STEP_MS[step.value])
}

function togglePlay() {
  playing.value = !playing.value
  clearTimeout(timer)
  if (playing.value) tick()
}

onMounted(() => {
  reducedMotion.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  if (reducedMotion.value) {
    playing.value = false
    return
  }
  step.value = 0
  tick()
})

onUnmounted(() => clearTimeout(timer))
</script>

<template>
  <figure class="tf" :class="{ 'tf-static': reducedMotion }">
    <div class="tf-bar">
      <span class="tf-title">Request lifecycle</span>
      <div class="tf-seg" role="group" aria-label="Front-end">
        <button
          v-for="c in clients"
          :key="c.key"
          type="button"
          :class="{ on: client.key === c.key }"
          @click="client = c"
        >
          {{ c.label }}
        </button>
      </div>
      <button
        v-if="!reducedMotion"
        type="button"
        class="tf-play"
        :aria-label="playing ? 'Pause animation' : 'Play animation'"
        @click="togglePlay"
      >
        {{ playing ? '❚❚' : '▶' }}
      </button>
    </div>

    <div class="tf-stage">
      <!-- FRONT-END -->
      <div class="tf-node" :class="{ active: step === 0 || step === 6 }">
        <div class="tf-node-head">
          <span class="tf-kicker">Front-end</span>
          <strong>{{ client.label }}</strong>
          <span class="tf-sub">{{ client.via }}</span>
        </div>
        <div class="tf-mini">
          <div class="tf-mini-head">
            <span>ID</span>
            <span>Name</span>
          </div>
          <div v-for="(row, i) in rows" :key="row.id" class="tf-mini-row">
            <template v-if="rendered">
              <span class="tf-in tf-muted" :style="{ animationDelay: `${i * 90}ms` }">{{ row.id }}</span>
              <span class="tf-in" :style="{ animationDelay: `${i * 90}ms` }">{{ row.name }}</span>
            </template>
            <template v-else>
              <span class="tf-skel tf-skel-id"></span>
              <span class="tf-skel tf-skel-wide"></span>
            </template>
          </div>
        </div>
        <span class="tf-owns">owns rendering &amp; interaction</span>
      </div>

      <!-- WIRES -->
      <div class="tf-wires">
        <div class="tf-wire" :class="{ on: step === 0 }">
          <span class="tf-wire-label">query params (state)</span>
          <div class="tf-track">
            <span class="tf-line"></span>
            <span class="tf-arrow tf-arrow-right"></span>
            <code :key="`req-${loop}`" class="tf-packet tf-packet-req" :class="{ go: step === 0 }">
              ?search=ada&amp;page=1
            </code>
          </div>
        </div>
        <div class="tf-wire" :class="{ on: step === 5 }">
          <div class="tf-track">
            <span class="tf-line"></span>
            <span class="tf-arrow tf-arrow-left"></span>
            <code :key="`res-${loop}`" class="tf-packet tf-packet-res" :class="{ go: step === 5 }">
              GridResponse
            </code>
          </div>
          <span class="tf-wire-label">data · meta · columns · filters · actions</span>
        </div>
      </div>

      <!-- TURBINE -->
      <div class="tf-node tf-engine" :class="{ active: step >= 1 && step <= 4 }">
        <div class="tf-node-head">
          <span class="tf-kicker">Turbine</span>
          <strong>PHP definition</strong>
          <span class="tf-sub">Eloquent · Query Builder · Collection · Scout</span>
        </div>
        <ol class="tf-pipeline">
          <li v-for="(s, i) in stages" :key="s.key" :class="`tf-${stageState(i)}`">
            <span class="tf-step-dot" aria-hidden="true">
              <template v-if="stageState(i) === 'done'">✓</template>
              <template v-else>{{ i + 1 }}</template>
            </span>
            <span class="tf-step-label">{{ s.label }}</span>
            <span class="tf-step-detail">{{ s.detail }}</span>
          </li>
        </ol>
        <span class="tf-owns">owns data &amp; rules</span>
      </div>
    </div>
  </figure>
</template>

<style scoped>
.tf {
  margin: 20px 0 28px;
  padding: 14px;
  border-radius: var(--pc-radius);
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
}

.tf-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-bottom: 14px;
  font-size: 12px;
  color: var(--vp-c-text-3);
}

.tf-title {
  font-weight: 600;
  color: var(--vp-c-text-2);
}

.tf-seg {
  margin-left: auto;
  display: inline-flex;
  gap: 2px;
  padding: 2px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
}

.tf-seg button,
.tf-play {
  padding: 2px 8px;
  border: 0;
  border-radius: 5px;
  background: transparent;
  color: var(--vp-c-text-2);
  font-size: 11.5px;
  font-weight: 500;
  cursor: pointer;
}

.tf-seg button.on {
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.tf-play {
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-card-bg);
  font-size: 10px;
  padding: 4px 8px;
}

.tf-stage {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(120px, 0.7fr) minmax(0, 1.35fr);
  align-items: stretch;
  gap: 12px;
}

/* Nodes */
.tf-node {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 12px;
  border-radius: 10px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  transition: box-shadow 0.2s ease;
}

.tf-node.active {
  box-shadow: 0 0 0 1px var(--vp-c-brand-3);
}

.tf-node-head {
  display: grid;
  gap: 1px;
}

.tf-kicker {
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--vp-c-brand-1);
}

.tf-node-head strong {
  font-size: 14px;
  color: var(--vp-c-text-1);
}

.tf-sub {
  font-size: 11.5px;
  color: var(--vp-c-text-3);
}

.tf-owns {
  margin-top: auto;
  font-size: 11px;
  color: var(--vp-c-text-3);
}

/* Mini table */
.tf-mini {
  border-radius: 8px;
  border: 1px solid var(--vp-c-divider);
  overflow: hidden;
  font-size: 11.5px;
}

.tf-mini-head,
.tf-mini-row {
  display: grid;
  grid-template-columns: 24px 1fr;
  gap: 8px;
  align-items: center;
  min-height: 26px;
  padding: 0 8px;
}

.tf-mini-head {
  background: var(--vp-c-bg-alt);
  color: var(--vp-c-text-2);
  font-weight: 600;
}

.tf-mini-row {
  border-top: 1px solid var(--vp-c-divider);
  color: var(--vp-c-text-1);
}

.tf-mini-row span {
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.tf-muted {
  color: var(--vp-c-text-3);
}

.tf-skel {
  height: 8px;
  width: 70%;
  border-radius: 4px;
  background: linear-gradient(90deg, var(--vp-c-bg-soft), var(--vp-c-divider), var(--vp-c-bg-soft));
  background-size: 200% 100%;
  animation: tf-shimmer 1.2s linear infinite;
}

.tf-skel-id {
  width: 14px;
}

.tf-skel-wide {
  width: 90%;
}

.tf-in {
  animation: tf-fade-in 0.35s ease both;
}

/* Wires */
.tf-wires {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 26px;
}

.tf-wire {
  display: grid;
  gap: 6px;
}

.tf-wire-label {
  text-align: center;
  font-family: var(--vp-font-family-mono);
  font-size: 10.5px;
  color: var(--vp-c-text-3);
  transition: color 0.3s ease;
}

.tf-wire.on .tf-wire-label {
  color: var(--vp-c-brand-1);
}

.tf-track {
  position: relative;
  height: 26px;
}

.tf-line {
  position: absolute;
  top: 50%;
  left: 0;
  right: 0;
  height: 2px;
  transform: translateY(-50%);
  background: repeating-linear-gradient(90deg, var(--vp-c-divider) 0 6px, transparent 6px 10px);
}

.tf-wire.on .tf-line {
  background: repeating-linear-gradient(90deg, var(--vp-c-brand-3) 0 6px, transparent 6px 10px);
  background-size: 20px 2px;
  animation: tf-dash 0.6s linear infinite;
}

.tf-wire:last-child.on .tf-line {
  animation-direction: reverse;
}

.tf-arrow {
  position: absolute;
  top: 50%;
  width: 0;
  height: 0;
  border-top: 5px solid transparent;
  border-bottom: 5px solid transparent;
  transform: translateY(-50%);
}

.tf-arrow-right {
  right: -2px;
  border-left: 7px solid var(--vp-c-divider);
}

.tf-arrow-left {
  left: -2px;
  border-right: 7px solid var(--vp-c-divider);
}

.tf-wire.on .tf-arrow-right {
  border-left-color: var(--vp-c-brand-3);
}

.tf-wire.on .tf-arrow-left {
  border-right-color: var(--vp-c-brand-3);
}

.tf-packet {
  position: absolute;
  top: 50%;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  padding: 3px 7px !important;
  border-radius: 5px !important;
  border: 1px solid var(--vp-c-brand-3);
  background: var(--pc-card-bg) !important;
  color: var(--vp-c-brand-1) !important;
  font-size: 10.5px !important;
  opacity: 0;
}

.tf-packet-req {
  left: 0;
  transform: translate(0, -50%);
}

.tf-packet-res {
  left: 100%;
  transform: translate(-100%, -50%);
}

.tf-packet-req.go {
  animation: tf-travel-right 1.5s cubic-bezier(0.45, 0, 0.25, 1) both;
}

.tf-packet-res.go {
  animation: tf-travel-left 1.5s cubic-bezier(0.45, 0, 0.25, 1) both;
}

/* Engine pipeline */
.tf-pipeline {
  display: grid;
  gap: 6px;
  margin: 0 !important;
  padding: 0 !important;
  list-style: none;
}

.tf-pipeline li {
  display: grid;
  grid-template-columns: 20px auto 1fr;
  align-items: center;
  gap: 8px;
  margin: 0 !important;
  padding: 6px 8px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  font-size: 12px;
  transition: background 0.25s ease, border-color 0.25s ease;
}

.tf-step-dot {
  display: grid;
  place-items: center;
  width: 20px;
  height: 20px;
  border-radius: 999px;
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-3);
  font-size: 10.5px;
  font-weight: 700;
  transition: background 0.25s ease, color 0.25s ease;
}

.tf-step-label {
  font-family: var(--vp-font-family-mono);
  font-weight: 600;
  color: var(--vp-c-text-1);
}

.tf-step-detail {
  justify-self: end;
  font-size: 11px;
  color: var(--vp-c-text-3);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 100%;
}

.tf-running {
  border-color: var(--vp-c-brand-3) !important;
  background: var(--vp-c-brand-soft);
}

.tf-running .tf-step-dot {
  background: var(--vp-c-brand-3);
  color: #14171d;
  animation: tf-pulse 0.65s ease-in-out infinite;
}

.tf-running .tf-step-detail {
  color: var(--vp-c-brand-1);
}

.tf-done .tf-step-dot {
  background: rgba(16, 185, 129, 0.16);
  color: #047857;
}

.dark .tf-done .tf-step-dot {
  color: #34d399;
}

/* Static (reduced motion): everything shown finished */
.tf-static .tf-packet {
  opacity: 1;
  position: static;
  display: inline-block;
  transform: none;
}

.tf-static .tf-track {
  display: flex;
  justify-content: center;
  height: auto;
}

.tf-static .tf-line,
.tf-static .tf-arrow {
  display: none;
}

@keyframes tf-travel-right {
  0% {
    left: 0;
    transform: translate(0, -50%);
    opacity: 0;
  }
  12%,
  88% {
    opacity: 1;
  }
  100% {
    left: 100%;
    transform: translate(-100%, -50%);
    opacity: 0;
  }
}

@keyframes tf-travel-left {
  0% {
    left: 100%;
    transform: translate(-100%, -50%);
    opacity: 0;
  }
  12%,
  88% {
    opacity: 1;
  }
  100% {
    left: 0;
    transform: translate(0, -50%);
    opacity: 0;
  }
}

@keyframes tf-dash {
  to {
    background-position: 20px 0;
  }
}

@keyframes tf-shimmer {
  to {
    background-position: -200% 0;
  }
}

@keyframes tf-fade-in {
  from {
    opacity: 0;
    transform: translateY(3px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes tf-pulse {
  50% {
    transform: scale(1.12);
  }
}

/* Narrow screens: stack front-end, wires and engine vertically */
@media (max-width: 720px) {
  .tf-stage {
    grid-template-columns: 1fr;
  }

  .tf-wires {
    gap: 10px;
  }

  .tf-seg {
    margin-left: 0;
  }
}
</style>
