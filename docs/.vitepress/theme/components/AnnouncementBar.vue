<script setup>
// Rendered in SSR; a <head> script adds .pc-no-banner before paint when it was dismissed (see config.mts).
function dismiss() {
  try {
    localStorage.setItem('pc-banner-dismissed', '1')
  } catch {
    // storage blocked: hide for this visit only
  }
  document.documentElement.classList.add('pc-no-banner')
}
</script>

<template>
  <div class="pc-banner" role="region" aria-label="Announcement">
    <a href="/how-it-fits">
      <span class="pc-banner-tag">New</span>
      PowerGrid now runs on Turbine and Partials
      <span aria-hidden="true">→</span>
    </a>
    <button type="button" aria-label="Dismiss announcement" @click="dismiss">
      <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true">
        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
      </svg>
    </button>
  </div>
</template>

<style scoped>
.pc-banner {
  position: fixed;
  inset: 0 0 auto;
  z-index: calc(var(--vp-z-index-nav) + 1);
  height: var(--vp-layout-top-height);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 44px;
  background: #18181b;
  color: #fafafa;
  font-size: 13px;
}

.dark .pc-banner {
  background: #f59e0b;
  color: #18181b;
}

.pc-no-banner .pc-banner {
  display: none;
}

a {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  overflow: hidden;
  color: inherit;
  font-weight: 500;
  text-decoration: none;
  white-space: nowrap;
  text-overflow: ellipsis;
}

a:hover {
  text-decoration: underline;
}

.pc-banner-tag {
  padding: 1px 7px;
  border-radius: 999px;
  background: #f59e0b;
  color: #18181b;
  font-size: 11px;
  font-weight: 700;
}

@media (max-width: 480px) {
  .pc-banner-tag {
    display: none;
  }
}

.dark .pc-banner-tag {
  background: #18181b;
  color: #fbbf24;
}

button {
  position: absolute;
  right: 6px;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 8px;
  color: inherit;
  opacity: 0.75;
}

button:hover {
  opacity: 1;
}
</style>
