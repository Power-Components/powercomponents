<script setup>
import DefaultTheme from 'vitepress/theme'
import AnnouncementBar from './components/AnnouncementBar.vue'
import PackageSwitcher from './components/PackageSwitcher.vue'
import PcLogo from './components/PcLogo.vue'
</script>

<template>
  <DefaultTheme.Layout>
    <template #layout-top>
      <AnnouncementBar />
    </template>
    <template #nav-bar-title-before>
      <PcLogo />
    </template>
    <template #nav-bar-content-after>
      <a class="pc-nav-cta" href="/how-it-fits">Get started</a>
    </template>
    <template #sidebar-nav-before>
      <PackageSwitcher />
    </template>
  </DefaultTheme.Layout>
</template>
