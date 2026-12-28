<script setup>
import { CContainer } from '@coreui/vue'
import AppFooter from '@/components/AppFooter.vue'
import AppHeader from '@/components/AppHeader.vue'
import AppSidebar from '@/components/AppSidebar.vue'
import AppToast from '@/components/AppToast.vue'
import { useCartStore } from '@/stores/cart'

const cart = useCartStore()
cart.fetchCart()
</script>

<template>
  <div>
    <AppSidebar />
    <div class="wrapper d-flex flex-column min-vh-100">
      <AppHeader />
      <main class="body flex-grow-1">
        <CContainer class="px-3 px-md-4 px-xxl-5 sahl-main-container" fluid>
          <router-view />
        </CContainer>
      </main>
      <AppFooter />
    </div>
    <AppToast />
  </div>
</template>
