<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vitepress'

const route = useRoute()
const menu = ref(null)

const packages = [
  { id: 'powergrid', label: 'PowerGrid', hint: 'Livewire 4 tables', href: '/powergrid/', mark: '/powergrid-mark.svg' },
  { id: 'turbine', label: 'Turbine', hint: 'Headless data engine', href: '/turbine/', mark: '/turbine-mark.svg' },
  { id: 'partials', label: 'Partials', hint: 'Surgical DOM updates', href: '/partials/', mark: '/partials-mark.svg' },
]

const current = computed(() => packages.find((pkg) => route.path.startsWith(pkg.href)) ?? null)

// <details> stays open across client-side navigation; close it when the page changes
watch(() => route.path, () => {
  if (menu.value) menu.value.open = false
})
</script>

<template>
  <details v-if="current" ref="menu" class="pkg-switcher">
    <summary aria-label="Switch package documentation">
      <img :src="current.mark" :class="{ spin: current.id === 'turbine' }" alt="" width="28" height="28" />
      <span class="pkg-current">
        <strong>{{ current.label }}</strong>
        <small>{{ current.hint }}</small>
      </span>
      <svg class="pkg-chevron" viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M10.53 3.47a.75.75 0 0 0-1.06 0L6.22 6.72a.75.75 0 0 0 1.06 1.06L10 5.06l2.72 2.72a.75.75 0 1 0 1.06-1.06l-3.25-3.25Zm-4.31 9.81 3.25 3.25a.75.75 0 0 0 1.06 0l3.25-3.25a.75.75 0 1 0-1.06-1.06L10 14.94l-2.72-2.72a.75.75 0 0 0-1.06 1.06Z" clip-rule="evenodd" />
      </svg>
    </summary>

    <ul class="pkg-menu">
      <li v-for="pkg in packages" :key="pkg.id">
        <a :href="pkg.href" :aria-current="pkg.id === current.id ? 'page' : undefined">
          <strong>{{ pkg.label }}</strong>
          <small>{{ pkg.hint }}</small>
        </a>
      </li>
    </ul>
  </details>
</template>

<style scoped>
.pkg-switcher {
  position: relative;
  /* the ring is a 1px outer box-shadow and the sidebar's scroll box clips it at the top;
     padding (not margin, which collapses into the parent) keeps 1px of room */
  padding-top: 1px;
  margin-bottom: 16px;
}

summary {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 52px;
  padding: 8px 10px;
  border-radius: 12px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring);
  cursor: pointer;
  list-style: none;
}

summary::-webkit-details-marker {
  display: none;
}

summary:hover {
  box-shadow: 0 0 0 1px var(--vp-c-brand-3);
}

summary img {
  flex: none;
  width: 28px;
  height: 28px;
  padding: 4px;
  border-radius: 8px;
  background: var(--vp-c-brand-soft);
}

/* Turbine rotor spins once on hover */
summary img.spin {
  transition: transform 0.9s cubic-bezier(0.2, 0.8, 0.2, 1);
}

summary:hover img.spin {
  transform: rotate(360deg);
}

@media (prefers-reduced-motion: reduce) {
  summary img.spin {
    transition: none;
  }
}

.pkg-current,
.pkg-menu a {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.3;
}

.pkg-current {
  flex: 1;
}

strong {
  font-size: 14px;
  font-weight: 600;
  color: var(--vp-c-text-1);
}

small {
  font-size: 12px;
  color: var(--vp-c-text-3);
}

.pkg-current small {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pkg-chevron {
  flex: none;
  color: var(--vp-c-text-3);
}

.pkg-menu {
  position: absolute;
  z-index: 10;
  top: calc(100% + 6px);
  left: 0;
  right: 0;
  margin: 0;
  padding: 4px;
  list-style: none;
  border-radius: 12px;
  background: var(--pc-card-bg);
  box-shadow: var(--pc-card-ring), 0 12px 24px -8px rgb(0 0 0 / 0.15);
}

.pkg-menu a {
  padding: 8px 10px;
  border-radius: 8px;
  text-decoration: none;
}

.pkg-menu a:hover {
  background: var(--vp-c-bg-soft);
}

.pkg-menu a[aria-current='page'] {
  background: var(--vp-c-brand-soft);
}

.pkg-menu a[aria-current='page'] strong {
  color: var(--vp-c-brand-1);
}
</style>
