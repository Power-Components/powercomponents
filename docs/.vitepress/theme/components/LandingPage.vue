<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import TablePreview from './TablePreview.vue'

const activeTab = ref('powergrid')
const copied = ref(false)
const root = ref(null)
const bench = ref(null)
// SSR and reduced motion show the final value; the count-up only runs once JS opts in
const payloadDrop = ref(77)

let observer
onMounted(() => {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return
  root.value.classList.add('pc-animate')
  payloadDrop.value = 0
  observer = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue
      entry.target.classList.add('is-in')
      observer.unobserve(entry.target)
      if (entry.target === bench.value) countUp(77)
    }
  }, { threshold: 0.2 })
  root.value.querySelectorAll('[data-reveal]').forEach((el) => observer.observe(el))
})
onUnmounted(() => observer?.disconnect())

function countUp(target) {
  const start = performance.now()
  const tick = (now) => {
    const t = Math.min(1, (now - start) / 900)
    payloadDrop.value = Math.round(target * (1 - (1 - t) ** 3)) // ease-out cubic
    if (t < 1) requestAnimationFrame(tick)
  }
  requestAnimationFrame(tick)
}
const packages = {
  powergrid: {
    id: 'powergrid',
    label: 'PowerGrid',
    cmd: 'composer require power-components/livewire-powergrid',
    href: '/powergrid/',
  },
  turbine: {
    id: 'turbine',
    label: 'Turbine',
    cmd: 'composer require power-components/turbine',
    href: '/turbine/',
  },
  partials: {
    id: 'partials',
    label: 'Partials',
    cmd: 'composer require power-components/partials',
    href: '/partials/',
  },
}

const tabs = {
  powergrid: { id: 'powergrid', file: 'DishTable.php', badge: 'Livewire 4 UI' },
  turbine: { id: 'turbine', file: 'UserGridController.php', badge: 'Headless JSON' },
  partials: { id: 'partials', file: 'Partials', badge: 'DOM Circuit Breaker' },
}

async function copyInstall() {
  try {
    await navigator.clipboard.writeText(packages[activeTab.value].cmd)
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 1800)
  } catch {
    // clipboard unavailable
  }
}
</script>

<template>
  <div ref="root" class="pc-landing">
    <!-- 1. HERO -->
    <header class="pc-hero">
      <a class="pc-release-pill" href="/powergrid/">
        <span class="pc-pill-dot" aria-hidden="true"></span>
        <span>PowerGrid · Turbine · Partials</span>
        <span class="pc-pill-arrow" aria-hidden="true">→</span>
      </a>

      <h1 class="pc-h1">
        <span class="pc-word" style="--i: 0">Laravel</span> <span class="pc-word" style="--i: 1">data</span> <span class="pc-word" style="--i: 2">grids,</span><br />
        <span class="pc-h1-accent"><span class="pc-word" style="--i: 3">one</span> <span class="pc-word" style="--i: 4">engine,</span> <span class="pc-word" style="--i: 5">any</span> <span class="pc-word" style="--i: 6">frontend.</span></span>
      </h1>

      <p class="pc-sub">
        <strong>Turbine</strong> runs search, filters, sorting and exports in PHP.
        <strong>PowerGrid</strong> renders full Livewire tables with Tailwind, DaisyUI or Flux.
        <strong>Partials</strong> updates only the DOM fragments that changed.
      </p>

      <div class="pc-hero-actions">
        <a class="pc-btn pc-btn-primary" href="/how-it-fits">Explore the stack</a>
        <a class="pc-btn pc-btn-ghost" :href="packages[activeTab].href">Get started with {{ packages[activeTab].label }}</a>
      </div>

      <div class="pc-install-wrap">
        <div class="pc-install-pkgs" role="group" aria-label="Select package install command">
          <button
            v-for="pkg in Object.values(packages)"
            :key="pkg.id"
            type="button"
            class="pc-install-pkg"
            :class="{ active: activeTab === pkg.id }"
            @click="activeTab = pkg.id"
          >
            {{ pkg.label }}
          </button>
        </div>
        <div class="pc-install-bar">
          <span class="pc-prompt" aria-hidden="true">$</span>
          <code>{{ packages[activeTab].cmd }}</code>
          <button type="button" class="pc-copy-btn" @click="copyInstall" :aria-label="copied ? 'Copied' : 'Copy composer command'">
            <span v-if="copied">Copied</span>
            <span v-else>Copy</span>
          </button>
        </div>
      </div>
    </header>

    <!-- 2. WORKBENCH WINDOW (IDE + Live Output) -->
    <section class="pc-workbench-wrap" aria-label="Interactive code and output preview">
      <div class="pc-workbench">
        <div class="pc-wb-chrome">
          <div class="pc-wb-dots" aria-hidden="true">
            <span></span><span></span><span></span>
          </div>

          <div class="pc-wb-context" aria-live="polite">
            <span class="pc-wb-file">{{ tabs[activeTab].file }}</span>
            <span class="pc-wb-badge">{{ tabs[activeTab].badge }}</span>
          </div>

          <a class="pc-wb-doclink" :href="`/${activeTab}/`">Docs ↗</a>
        </div>

        <!-- Tab 1: PowerGrid -->
        <div
          id="wb-panel-powergrid"
          role="tabpanel"
          aria-labelledby="wb-tab-powergrid"
          :hidden="activeTab !== 'powergrid'"
          class="pc-wb-body"
        >
          <div class="pc-wb-code vp-doc">
            <slot name="code-powergrid" />
          </div>
          <div class="pc-wb-stage">
            <TablePreview />
          </div>
        </div>

        <!-- Tab 2: Turbine -->
        <div
          id="wb-panel-turbine"
          role="tabpanel"
          aria-labelledby="wb-tab-turbine"
          :hidden="activeTab !== 'turbine'"
          class="pc-wb-body"
        >
          <div class="pc-wb-code vp-doc">
            <slot name="code-turbine" />
          </div>
          <div class="pc-wb-code pc-wb-code-right vp-doc">
            <slot name="code-turbine-json" />
          </div>
        </div>

        <!-- Tab 3: Partials -->
        <div
          id="wb-panel-partials"
          role="tabpanel"
          aria-labelledby="wb-tab-partials"
          :hidden="activeTab !== 'partials'"
          class="pc-wb-body"
        >
          <div class="pc-wb-code vp-doc">
            <slot name="code-partials" />
          </div>
          <div class="pc-wb-stage pc-wb-stage-bench">
            <div ref="bench" class="pc-bench-card" data-reveal>
              <div class="pc-bench-top">
                <span class="pc-mono-kicker">Livewire 4 · 100-row table</span>
                <strong>Payload per interaction</strong>
              </div>

              <div class="pc-meter">
                <div class="pc-meter-row">
                  <span>Full component morph</span>
                  <code>18.5 KB</code>
                </div>
                <div class="pc-meter-bar"><span style="width: 100%" class="full"></span></div>
              </div>

              <div class="pc-meter">
                <div class="pc-meter-row">
                  <span><code>wire:partial="table-tbody"</code></span>
                  <code class="hi">4.2 KB</code>
                </div>
                <div class="pc-meter-bar"><span style="width: 23%" class="partial"></span></div>
              </div>

              <dl class="pc-kpis">
                <div>
                  <dt>Payload</dt>
                  <dd>-{{ payloadDrop }}%</dd>
                </div>
                <div>
                  <dt>Response</dt>
                  <dd>~40% faster</dd>
                </div>
                <div>
                  <dt>1,000 rows</dt>
                  <dd>180 KB → 8 KB</dd>
                </div>
              </dl>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. BENTO MATRIX (Each package in its own square) -->
    <section class="pc-section" aria-labelledby="stack-heading">
      <div class="pc-section-head">
        <span class="pc-mono-kicker">Modular architecture</span>
        <h2 id="stack-heading">Use one package, or run the whole plant.</h2>
      </div>

      <div class="pc-bento">
        <!-- PowerGrid (full width top row) -->
        <article class="pc-cell pc-cell-wide" data-reveal>
          <div class="pc-cell-main">
            <div class="pc-cell-top">
              <span class="pc-pkg-tag">power-components/livewire-powergrid</span>
              <span class="pc-pkg-role">UI Adapter · Livewire 4</span>
            </div>
            <h3>PowerGrid</h3>
            <p>
              Full-featured Livewire tables without wiring boilerplate. Define columns, status tabs,
              inline editing, bulk actions, summaries and queued XLSX/CSV exports in one PHP class —
              styled for Tailwind 4, DaisyUI or Flux.
            </p>
            <div class="pc-cell-foot">
              <a class="pc-link-arrow" href="/powergrid/">PowerGrid documentation →</a>
              <span class="pc-inline-specs">Includes Turbine + Partials</span>
            </div>
          </div>

          <div class="pc-cell-visual pc-pg-visual" aria-hidden="true">
            <div class="pc-theme-pills">
              <span class="on">Tailwind 4</span>
              <span>DaisyUI</span>
              <span>Flux UI</span>
            </div>
            <div class="pc-mini-matrix">
              <span>Tabs</span>
              <span>Filters</span>
              <span>Inline Edit</span>
              <span>Bulk Actions</span>
              <span>Detail Row</span>
              <span>OpenSpout Export</span>
            </div>
          </div>
        </article>

        <!-- Turbine (bottom left) -->
        <article class="pc-cell" data-reveal style="--d: 1">
          <div class="pc-cell-top">
            <span class="pc-pkg-tag">power-components/turbine</span>
            <span class="pc-pkg-role">Headless Engine · PHP 8.3+</span>
          </div>
          <h3>Turbine</h3>
          <p>
            Framework-agnostic query and grid engine for Laravel 12/13. Runs search, filters, sorting,
            pagination, conditional rules and exports over Eloquent, Query Builder, Collections or Scout —
            returning a typed <code>GridResponse</code> JSON envelope.
          </p>
          <div class="pc-pipe" aria-hidden="true">
            <span class="pc-pipe-step" style="--s: 0">Datasource</span>
            <i class="pc-pipe-arrow" style="--s: 0">→</i>
            <span class="pc-pipe-step" style="--s: 1">Pipeline</span>
            <i class="pc-pipe-arrow" style="--s: 1">→</i>
            <span class="pc-pipe-step hi" style="--s: 2">JSON Envelope</span>
          </div>
          <div class="pc-cell-foot">
            <a class="pc-link-arrow" href="/turbine/">Turbine documentation →</a>
            <span class="pc-inline-specs">Inertia · React · Vue · REST</span>
          </div>
        </article>

        <!-- Partials (bottom right) -->
        <article class="pc-cell" data-reveal style="--d: 2">
          <div class="pc-cell-top">
            <span class="pc-pkg-tag">power-components/partials</span>
            <span class="pc-pkg-role">Circuit Breakers · Livewire 4</span>
          </div>
          <h3>Partials</h3>
          <p>
            Explicit DOM isolation for any Livewire 4 component. Mark fragments with <code>wire:partial</code>,
            preserve active inputs with <code>wire:partial.ignore</code>, and re-render only the rows or
            badges that changed.
          </p>
          <div class="pc-dom-diff" aria-hidden="true">
            <span class="dim">&lt;input wire:partial.ignore /&gt;</span>
            <span class="dim">&lt;thead wire:partial="thead" /&gt;</span>
            <span class="lit">&lt;tbody wire:partial="tbody"&gt; morphed &lt;/tbody&gt;</span>
          </div>
          <div class="pc-cell-foot">
            <a class="pc-link-arrow" href="/partials/">Partials documentation →</a>
            <span class="pc-inline-specs">Standalone or via PowerGrid</span>
          </div>
        </article>
      </div>
    </section>

    <!-- 4. PORTABLE ARCHITECTURE -->
    <section class="pc-section" aria-labelledby="portable-heading">
      <div class="pc-portable-grid" data-reveal>
        <div class="pc-portable-copy">
          <span class="pc-mono-kicker">One definition, any frontend</span>
          <h2 id="portable-heading">Share the same grid across Livewire and Inertia.</h2>
          <p>
            Write your datasource, columns, fields, filters and setup once in a
            <code>GridDefinition</code> class. Extend <code>TurbineTable</code> to render it in
            Livewire, or call <code>$grid->envelope($request)</code> from an Inertia or API controller.
          </p>
          <div class="pc-flow-list">
            <div>
              <strong>Livewire adapter</strong>
              <span><code>class ProductTable extends TurbineTable</code></span>
            </div>
            <div>
              <strong>Inertia / REST adapter</strong>
              <span><code>return Inertia::render('products', ['grid' => $grid->envelope($request)])</code></span>
            </div>
          </div>
          <a class="pc-link-arrow" href="/how-it-fits">Read the architecture guide →</a>
        </div>

        <div class="pc-portable-code vp-doc">
          <slot name="code-portable" />
        </div>
      </div>
    </section>

    <!-- 5. SPONSORS -->
    <section class="pc-section pc-section-center" aria-labelledby="sponsors-heading" data-reveal>
      <span class="pc-mono-kicker">Sponsors</span>
      <h2 id="sponsors-heading">Thanks to our sponsors</h2>
      <p>Power Components is free and MIT licensed. Sponsors keep the packages maintained and moving.</p>

      <div class="pc-sponsor-grid">
        <a class="pc-sponsor pc-sponsor-main" href="https://devsquad.com" target="_blank" rel="noopener" title="Main sponsor: DevSquad">
          <img src="/sponsors/devsquad.png" alt="DevSquad" />
        </a>
        <a class="pc-sponsor" href="https://www.jetbrains.com/phpstorm/" target="_blank" rel="noopener" title="Supported by PhpStorm">
          <img src="/sponsors/phpstorm.png" alt="" />
          <span>PhpStorm</span>
        </a>
        <a class="pc-sponsor" href="https://www.araxis.com/merge/" target="_blank" rel="noopener" title="Supported by Araxis Merge">
          <img src="/sponsors/araxis.png" alt="" />
          <span>Araxis Merge</span>
        </a>
        <a class="pc-sponsor pc-sponsor-cta" href="https://github.com/sponsors/luanfreitasdev" target="_blank" rel="noopener">
          <span class="pc-sponsor-plus" aria-hidden="true">+</span>
          <span>Your logo here</span>
          <small>Become a sponsor on GitHub</small>
        </a>
      </div>
    </section>

    <!-- 6. COMPATIBILITY & COMMUNITY FOOTER CARD -->
    <section class="pc-section" aria-label="Compatibility and open source">
      <div class="pc-bottom-card" data-reveal>
        <div class="pc-bottom-info">
          <div class="pc-bottom-pills">
            <span>PHP <strong>8.3+</strong></span>
            <span>Laravel <strong>12 &amp; 13</strong></span>
            <span>Livewire <strong>4.0+</strong></span>
            <span>Inertia <strong>React / Vue</strong></span>
            <span>License <strong>MIT</strong></span>
          </div>
          <p class="pc-bottom-maintainers">
            Open source &amp; maintained by
            <a href="https://github.com/luanfreitasdev" target="_blank" rel="noopener">Luan Freitas</a>,
            <a href="https://github.com/dansysanalyst" target="_blank" rel="noopener">@DanSysAnalyst</a>
            and <a href="https://github.com/Power-Components/livewire-powergrid/graphs/contributors" target="_blank" rel="noopener">100+ contributors</a>.
          </p>
        </div>

        <div class="pc-bottom-actions">
          <a class="pc-btn pc-btn-primary" href="/how-it-fits">Read architecture</a>
          <a class="pc-btn pc-btn-ghost" href="https://github.com/Power-Components" target="_blank" rel="noopener">GitHub ↗</a>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.pc-landing {
  position: relative;
  max-width: 1180px;
  margin: 0 auto;
  padding: 56px 24px 80px;
  overflow-x: clip;
}

/* ---------- Hero ---------- */
.pc-hero {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  max-width: 780px;
  margin: 0 auto;
}

.pc-release-pill {
  display: inline-flex;
  max-width: 100%;
  white-space: nowrap;
  align-items: center;
  gap: 8px;
  padding: 5px 12px;
  border-radius: 999px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  font-family: var(--vp-font-family-mono);
  font-size: 12px;
  color: var(--vp-c-text-2);
  text-decoration: none;
  transition: border-color 0.15s, color 0.15s;
}

.pc-release-pill:hover {
  border-color: var(--vp-c-brand-3);
  color: var(--vp-c-text-1);
}

.pc-pill-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: var(--vp-c-brand-3);
}

.pc-pill-arrow {
  color: var(--vp-c-brand-1);
}

.pc-h1 {
  margin: 22px 0 0;
  font-size: clamp(36px, 5.4vw, 60px);
  font-weight: 700;
  line-height: 1.08;
  letter-spacing: -0.03em;
  color: var(--vp-c-text-1);
}

/* amber-600: 3.2:1, enough for large text (AA large) and brighter than the body-text brand */
.pc-h1-accent {
  color: #d97706;
}

.dark .pc-h1-accent {
  color: var(--vp-c-brand-1);
}

.pc-sub {
  margin: 20px 0 0;
  max-width: 630px;
  font-size: 17px;
  line-height: 1.6;
  color: var(--vp-c-text-2);
}

.pc-sub strong {
  color: var(--vp-c-text-1);
  font-weight: 600;
}

.pc-hero-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 10px;
  margin-top: 28px;
}

.pc-btn {
  display: inline-flex;
  align-items: center;
  height: 40px;
  padding: 0 18px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  transition: background-color 0.15s, border-color 0.15s, transform 0.15s;
}

.pc-btn-primary {
  background: var(--vp-button-brand-bg);
  color: var(--vp-button-brand-text);
}

.pc-btn-primary:hover {
  background: var(--vp-button-brand-hover-bg);
}

.pc-btn-ghost {
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-1);
}

.pc-btn-ghost:hover {
  border-color: var(--vp-c-brand-3);
}

.pc-install-wrap {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  max-width: 100%;
  margin-top: 18px;
}

.pc-install-pkgs {
  display: inline-flex;
  gap: 4px;
  padding: 3px;
  border-radius: 9px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
}

.pc-install-pkg {
  padding: 3px 10px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 500;
  color: var(--vp-c-text-2);
  cursor: pointer;
  transition: background-color 0.15s, color 0.15s;
}

.pc-install-pkg:hover {
  color: var(--vp-c-text-1);
}

.pc-install-pkg.active {
  background: var(--vp-c-bg);
  color: var(--vp-c-text-1);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
}

.pc-install-bar {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  max-width: 100%;
  padding: 6px 8px 6px 14px;
  border-radius: 10px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
  font-family: var(--vp-font-family-mono);
  font-size: 12.5px;
}

.pc-prompt {
  color: var(--vp-c-brand-1);
  user-select: none;
}

.pc-install-bar code {
  min-width: 0;
  color: var(--vp-c-text-1);
  overflow-x: auto;
  white-space: nowrap;
}

.pc-copy-btn {
  padding: 4px 10px;
  border-radius: 6px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-2);
  font-family: var(--vp-font-family-base);
  font-size: 11.5px;
  font-weight: 600;
  cursor: pointer;
}

.pc-copy-btn:hover {
  color: var(--vp-c-text-1);
  border-color: var(--vp-c-brand-3);
}

/* ---------- Workbench Window ---------- */
.pc-workbench-wrap {
  margin-top: 44px;
}

.pc-workbench {
  border-radius: 14px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
  box-shadow: 0 32px 80px -28px rgba(0, 0, 0, 0.55);
  overflow: hidden;
}

.pc-wb-chrome {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-bottom: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
}

.pc-wb-dots {
  display: inline-flex;
  gap: 6px;
  margin-right: 4px;
}

.pc-wb-dots span {
  width: 10px;
  height: 10px;
  border-radius: 999px;
  background: var(--vp-c-divider);
}

.pc-wb-context {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  min-width: 0;
  font-size: 12.5px;
  color: var(--vp-c-text-1);
}

.pc-wb-file {
  font-family: var(--vp-font-family-mono);
  font-weight: 500;
}

.pc-wb-badge {
  padding: 1px 7px;
  border-radius: 999px;
  font-size: 10.5px;
  font-weight: 600;
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
}

.pc-wb-doclink {
  font-family: var(--vp-font-family-mono);
  font-size: 12px;
  font-weight: 600;
  color: var(--vp-c-brand-1);
  text-decoration: none;
}

.pc-wb-body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
}

/* display: grid beats the UA [hidden] rule, so restate it */
.pc-wb-body[hidden] {
  display: none;
}

@media (max-width: 900px) {
  .pc-wb-body {
    grid-template-columns: minmax(0, 1fr);
  }
}

.pc-wb-code {
  min-width: 0;
  border-right: 1px solid var(--vp-c-divider);
}

.pc-wb-code-right {
  border-right: 0;
}

@media (max-width: 900px) {
  .pc-wb-code {
    border-right: 0;
    border-bottom: 1px solid var(--vp-c-divider);
  }
}

.pc-wb-code :deep(div[class*='language-']) {
  margin: 0 !important;
  border-radius: 0 !important;
  height: 100%;
  background: var(--pc-card-bg) !important;
}

.pc-wb-stage {
  min-width: 0;
  padding: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--pc-inset-bg);
}

.pc-bench-card {
  width: 100%;
  max-width: 440px;
  padding: 20px;
  border-radius: 10px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
  display: grid;
  gap: 16px;
}

.pc-bench-top {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.pc-bench-top strong {
  font-size: 16px;
  color: var(--vp-c-text-1);
}

.pc-meter {
  display: grid;
  gap: 6px;
}

.pc-meter-row {
  display: flex;
  justify-content: space-between;
  font-size: 12.5px;
  color: var(--vp-c-text-2);
}

.pc-meter-row code.hi {
  color: var(--vp-c-brand-1);
  font-weight: 700;
}

.pc-meter-bar {
  height: 8px;
  border-radius: 999px;
  background: var(--vp-c-bg-soft);
  overflow: hidden;
}

.pc-meter-bar span {
  display: block;
  height: 100%;
  border-radius: 999px;
}

.pc-meter-bar .full {
  background: var(--vp-c-text-3);
}

.pc-meter-bar .partial {
  background: var(--vp-c-brand-3);
}

.pc-kpis {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin: 0;
  padding-top: 12px;
  border-top: 1px solid var(--vp-c-divider);
}

.pc-kpis dt {
  font-size: 11px;
  color: var(--vp-c-text-3);
}

.pc-kpis dd {
  margin: 2px 0 0;
  font-family: var(--vp-font-family-mono);
  font-size: 14px;
  font-weight: 700;
  color: var(--vp-c-text-1);
}

/* ---------- Sections ---------- */
.pc-section {
  margin-top: 88px;
}

.pc-mono-kicker {
  display: inline-block;
  font-size: 13px;
  font-weight: 600;
  color: var(--vp-c-brand-1);
}

.pc-section-head h2,
.pc-portable-copy h2 {
  margin: 8px 0 0;
  font-size: clamp(26px, 3vw, 34px);
  font-weight: 700;
  line-height: 1.15;
  letter-spacing: -0.03em;
  color: var(--vp-c-text-1);
}

/* ---------- Bento Matrix ---------- */
.pc-bento {
  margin-top: 24px;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

@media (max-width: 820px) {
  .pc-bento {
    grid-template-columns: minmax(0, 1fr);
  }
}

.pc-cell {
  padding: 28px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 16px;
}

.pc-cell-wide {
  grid-column: 1 / -1;
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.95fr);
  gap: 28px;
  align-items: center;
  background: var(--pc-card-bg);
}

@media (max-width: 820px) {
  .pc-cell-wide {
    grid-template-columns: minmax(0, 1fr);
  }
}

.pc-cell-main {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.pc-cell-top {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 8px;
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
}

.pc-pkg-tag {
  color: var(--vp-c-text-3);
}

.pc-pkg-role {
  color: var(--vp-c-brand-1);
  font-weight: 600;
}

.pc-cell h3 {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.02em;
  color: var(--vp-c-text-1);
}

.pc-cell p {
  margin: 0;
  font-size: 14.5px;
  line-height: 1.6;
  color: var(--vp-c-text-2);
}

.pc-cell code {
  padding: 1px 5px;
  border-radius: 5px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  font-size: 12.5px;
}

.pc-cell-foot {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding-top: 6px;
}

.pc-link-arrow {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--vp-c-brand-1);
  text-decoration: none;
}

.pc-link-arrow:hover {
  text-decoration: underline;
}

.pc-inline-specs {
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
  color: var(--vp-c-text-3);
}

/* Bento mini visuals */
.pc-pg-visual {
  padding: 18px;
  border-radius: 10px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
  display: grid;
  gap: 14px;
}

.pc-theme-pills {
  display: flex;
  gap: 6px;
}

.pc-theme-pills span {
  padding: 4px 10px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  font-size: 12px;
  font-weight: 500;
  color: var(--vp-c-text-2);
}

.pc-theme-pills span.on {
  border-color: var(--vp-c-brand-3);
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
}

.pc-mini-matrix {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
}

.pc-mini-matrix span {
  padding: 8px 10px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
  color: var(--vp-c-text-1);
}

.pc-pipe {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding: 12px;
  border-radius: 9px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
  font-family: var(--vp-font-family-mono);
  font-size: 12px;
}

.pc-pipe i {
  font-style: normal;
  color: var(--vp-c-text-3);
}

.pc-pipe span {
  padding: 4px 9px;
  border-radius: 6px;
  border: 1px solid transparent;
  background: var(--vp-c-bg-soft);
  color: var(--vp-c-text-2);
}

.pc-pipe span.hi {
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
}

.pc-dom-diff {
  display: grid;
  gap: 6px;
  padding: 12px;
  border-radius: 9px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg);
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
}

.pc-dom-diff .dim {
  color: var(--vp-c-text-3);
}

.pc-dom-diff .lit {
  padding: 4px 8px;
  border-radius: 6px;
  border: 1px solid color-mix(in srgb, var(--vp-c-brand-3) 45%, transparent);
  background: var(--vp-c-brand-soft);
  color: var(--vp-c-brand-1);
}

/* ---------- Portable Grid Split ---------- */
.pc-portable-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
  gap: 32px;
  align-items: center;
}

@media (max-width: 900px) {
  .pc-portable-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

.pc-portable-copy {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.pc-portable-copy p {
  margin: 0;
  font-size: 15px;
  line-height: 1.65;
  color: var(--vp-c-text-2);
}

.pc-portable-copy code {
  padding: 1px 5px;
  border-radius: 5px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-soft);
  font-size: 12.5px;
}

.pc-flow-list {
  display: grid;
  gap: 10px;
  margin: 4px 0;
}

.pc-flow-list > div {
  padding: 12px 14px;
  border-radius: 10px;
  border: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
  display: grid;
  gap: 4px;
}

.pc-flow-list strong {
  font-size: 13px;
  color: var(--vp-c-text-1);
}

.pc-flow-list span code {
  border: 0;
  background: transparent;
  padding: 0;
  font-size: 12px;
  color: var(--vp-c-text-2);
}

.pc-portable-code {
  min-width: 0;
}

.pc-portable-code :deep(div[class*='language-']) {
  margin: 0 !important;
  border-radius: var(--pc-radius);
  box-shadow: var(--pc-card-ring);
}

/* ---------- Bottom Compatibility & Open Source Card ---------- */
.pc-bottom-card {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  padding: 22px 24px;
  border-radius: var(--pc-radius);
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
}

.pc-bottom-info {
  display: grid;
  gap: 12px;
  min-width: 0;
}

.pc-bottom-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.pc-bottom-pills span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 7px;
  border: 1px solid var(--vp-c-divider);
  background: var(--pc-inset-bg);
  font-family: var(--vp-font-family-mono);
  font-size: 11.5px;
  color: var(--vp-c-text-3);
}

.pc-bottom-pills strong {
  color: var(--vp-c-text-1);
  font-weight: 600;
}

.pc-bottom-maintainers {
  margin: 0;
  font-size: 13.5px;
  line-height: 1.5;
  color: var(--vp-c-text-2);
}

.pc-bottom-maintainers a {
  color: var(--vp-c-text-1);
  font-weight: 500;
  text-decoration: underline;
  text-decoration-color: var(--vp-c-divider);
  text-underline-offset: 3px;
}

.pc-bottom-maintainers a:hover {
  text-decoration-color: var(--vp-c-brand-3);
}

.pc-bottom-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

@media (max-width: 600px) {
  .pc-wb-tabs {
    min-width: 0;
    flex-wrap: nowrap;
    overflow-x: auto;
    scrollbar-width: none;
  }

  .pc-wb-tab {
    flex: none;
  }

  .pc-wb-badge {
    display: none;
  }

  /* hint that the install command scrolls */
  .pc-install-bar code {
    mask-image: linear-gradient(90deg, #000 85%, transparent);
  }
}

@media (pointer: coarse) {
  .pc-link-arrow,
  .pc-wb-doclink {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
  }

  .pc-wb-tab,
  .pc-copy-btn {
    min-height: 44px;
  }
}
/* ---------- Filament-style surfaces (tokens in custom.css) ---------- */
.pc-workbench,
.pc-cell,
.pc-bench-card,
.pc-flow-list > div,
.pc-install-bar,
.pc-btn-ghost,
.pc-release-pill {
  border: 0;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
}

.pc-workbench,
.pc-cell {
  border-radius: var(--pc-radius);
}

.pc-workbench {
  box-shadow: var(--pc-card-ring), 0 24px 48px -24px rgb(0 0 0 / 0.18);
}

.pc-wb-chrome {
  background: var(--pc-card-bg);
}

.pc-pg-visual,
.pc-pipe,
.pc-dom-diff {
  border: 0;
  background: var(--pc-inset-bg);
  box-shadow: inset 0 0 0 1px var(--vp-c-divider);
}

.pc-btn-ghost:hover,
.pc-release-pill:hover {
  box-shadow: 0 0 0 1px var(--vp-c-brand-3);
}
/* ---------- Sponsors (Filament-style logo wall) ---------- */
.pc-section-center {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.pc-section-center h2 {
  margin: 8px 0 0;
  font-size: clamp(26px, 3vw, 34px);
  font-weight: 700;
  line-height: 1.15;
  letter-spacing: -0.03em;
  color: var(--vp-c-text-1);
}

.pc-section-center > p {
  max-width: 520px;
  margin: 12px 0 0;
  font-size: 15px;
  line-height: 1.6;
  color: var(--vp-c-text-2);
}

.pc-sponsor-grid {
  width: 100%;
  margin-top: 28px;
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
}

.pc-sponsor {
  height: 104px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 0 16px;
  border-radius: var(--pc-radius);
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  color: var(--vp-c-text-1);
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  transition: box-shadow 0.15s, transform 0.15s;
}

.pc-sponsor:hover {
  box-shadow: 0 0 0 1px var(--vp-c-brand-3);
  transform: translateY(-2px);
}

.pc-sponsor img {
  height: 28px;
  width: auto;
}

.pc-sponsor-main {
  grid-column: span 2;
}

.pc-sponsor-main img {
  height: 44px;
}

/* DevSquad's grey tagline vanishes on dark backgrounds; render the wordmark white */
.dark .pc-sponsor-main img {
  filter: brightness(0) invert(1);
}

.pc-sponsor-cta {
  flex-direction: column;
  gap: 2px;
  background: transparent;
  box-shadow: none;
  border: 1.5px dashed var(--vp-c-divider);
  color: var(--vp-c-text-2);
}

.pc-sponsor-cta:hover {
  box-shadow: none;
  border-color: var(--vp-c-brand-3);
  color: var(--vp-c-brand-1);
}

.pc-sponsor-plus {
  font-size: 20px;
  line-height: 1;
}

.pc-sponsor-cta small {
  font-size: 12px;
  font-weight: 400;
  color: var(--vp-c-text-3);
}

@media (max-width: 720px) {
  .pc-sponsor-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .pc-sponsor-cta {
    grid-column: span 2;
  }
}

/* ---------- Motion ---------- */
.pc-word {
  display: inline-block;
}

/* scroll reveal: .pc-animate is set by JS only when motion is allowed, so no-JS keeps everything visible */
.pc-animate [data-reveal] {
  transition: opacity 0.6s ease-out, transform 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
  transition-delay: calc(var(--d, 0) * 80ms);
}

.pc-animate [data-reveal]:not(.is-in) {
  opacity: 0;
  transform: translateY(16px);
}

/* payload bar starts full width and shrinks to 23% once the card is in view */
.pc-meter-bar .partial {
  transform-origin: left;
  transition: transform 1s 0.2s cubic-bezier(0.2, 0.8, 0.2, 1);
}

.pc-animate .pc-bench-card:not(.is-in) .partial {
  transform: scaleX(4.35);
}

@media (prefers-reduced-motion: no-preference) {
  .pc-word {
    animation: pc-up 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) both;
    animation-delay: calc(var(--i) * 45ms);
  }

  .pc-wb-body:not([hidden]) {
    animation: pc-fade 0.2s ease-out;
  }

  .pc-pipe-step {
    animation: pc-pipe-step 3.6s ease-in-out infinite;
    animation-delay: calc(var(--s) * 1.2s);
  }

  .pc-pipe-arrow {
    animation: pc-pipe-arrow 3.6s ease-in-out infinite;
    animation-delay: calc(var(--s) * 1.2s + 0.45s);
  }

  .pc-dom-diff .lit {
    animation: pc-morph 3s ease-in-out infinite;
  }
}

@keyframes pc-up {
  from {
    opacity: 0;
    transform: translateY(14px);
  }
}

@keyframes pc-fade {
  from {
    opacity: 0;
  }
}

@keyframes pc-pipe-step {
  0%,
  35%,
  100% {
    border-color: transparent;
    box-shadow: none;
  }
  12%,
  24% {
    border-color: color-mix(in srgb, var(--vp-c-brand-3) 55%, transparent);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--vp-c-brand-3) 14%, transparent);
    color: var(--vp-c-text-1);
  }
}

@keyframes pc-pipe-arrow {
  0%,
  30%,
  100% {
    color: var(--vp-c-text-3);
    transform: translateX(0);
  }
  14% {
    color: var(--vp-c-brand-1);
    transform: translateX(2px);
  }
}

@keyframes pc-morph {
  0%,
  65%,
  100% {
    box-shadow: 0 0 0 0 rgb(245 158 11 / 0);
  }
  80% {
    box-shadow: 0 0 0 4px rgb(245 158 11 / 0.3);
  }
}
</style>
