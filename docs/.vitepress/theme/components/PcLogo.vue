<template>
  <!-- inline (not <img>) so the ring can turn; same art as /pc-mark.svg, bolt follows text color -->
  <svg class="pc-logo" viewBox="0 0 64 64" width="26" height="26" aria-hidden="true">
    <g class="ring" fill="none" stroke-width="8">
      <circle cx="32" cy="32" r="24" stroke="#fbbf24" stroke-dasharray="44.3 106.5" />
      <circle cx="32" cy="32" r="24" stroke="#f59e0b" stroke-dasharray="44.3 106.5" stroke-dashoffset="-50.27" />
      <circle cx="32" cy="32" r="24" stroke="#d97706" stroke-dasharray="44.3 106.5" stroke-dashoffset="-100.53" />
    </g>
    <polygon points="35,17 23,35 31,35 28,47 41,28 33,28" fill="currentColor" />
  </svg>
</template>

<style scoped>
.pc-logo {
  flex: none;
  margin-right: 8px;
  color: var(--vp-c-text-1);
}

/* -90deg puts the first gap at the top, like the static mark */
.ring {
  transform-origin: 32px 32px;
  transform: rotate(-90deg);
  transition: transform 0.9s cubic-bezier(0.2, 0.8, 0.2, 1);
  animation: pc-spin-in 1s 0.15s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}

.VPNavBarTitle .title:hover .ring {
  transform: rotate(150deg);
}

@keyframes pc-spin-in {
  from {
    transform: rotate(-330deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .ring {
    animation: none;
    transition: none;
  }
}
</style>
