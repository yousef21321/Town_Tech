<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

import { AppSidebarNav } from '@/components/AppSidebarNav.js'
import { useSidebarStore } from '@/stores/sidebar.js'
import { useThemeStore } from '@/stores/theme.js'

const sidebar = useSidebarStore()
const themeStore = useThemeStore()
const colorMode = computed(() => themeStore.theme)
const logoSrc = '/logo.png'
</script>

<template>
  <CSidebar
    class="modern-sidebar"
    :colorScheme="colorMode === 'dark' ? 'dark' : 'light'"
    position="fixed"
    :unfoldable="sidebar.unfoldable"
    :visible="sidebar.visible"
    @visible-change="(value) => sidebar.toggleVisible(value)"
  >
    <CSidebarHeader class="border-bottom sidebar-header-modern">
      <RouterLink custom to="/" v-slot="{ href, navigate }">
        <CSidebarBrand v-bind="$attrs" as="a" :href="href" @click="navigate" class="text-decoration-none">
          <span class="sidebar-brand-full d-flex align-items-center gap-2">
            <img :src="logoSrc" alt="Sahl Space" class="sidebar-logo" />
          </span>
          <span class="sidebar-brand-narrow">
            <img :src="logoSrc" alt="Sahl Space" class="sidebar-logo-narrow" />
          </span>
        </CSidebarBrand>
      </RouterLink>
      <CCloseButton class="d-lg-none" :dark="colorMode === 'dark'" @click="sidebar.toggleVisible()" />
    </CSidebarHeader>
    <AppSidebarNav />
    <CSidebarFooter class="border-top d-none d-lg-flex sidebar-footer-modern">
      <CSidebarToggler @click="sidebar.toggleUnfoldable()" class="sidebar-toggler-modern" aria-label="Toggle sidebar" />
    </CSidebarFooter>
  </CSidebar>
</template>
