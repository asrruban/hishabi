<template>
  <v-app :theme="theme">
    <!-- Navigation Drawer (Sidebar) -->
    <v-navigation-drawer
      v-model="drawer"
      :rail="rail"
      class="app-sidebar"
      permanent
    >
      <!-- Logo / App Title -->
      <v-list-item
        :prepend-avatar="null"
        class="py-4 px-3"
        :nav="true"
      >
        <template #prepend>
          <div class="d-flex align-center justify-center" style="width:40px;height:40px;background:rgba(255,255,255,0.2);border-radius:10px;">
            <v-icon color="white" size="22">mdi-book-open-variant</v-icon>
          </div>
        </template>
        <v-list-item-title class="text-white font-weight-bold text-h6">Hishabi</v-list-item-title>
        <template #append>
          <v-btn
            :icon="rail ? 'mdi-chevron-right' : 'mdi-chevron-left'"
            variant="text"
            color="white"
            @click="rail = !rail"
          />
        </template>
      </v-list-item>

      <v-divider style="border-color:rgba(255,255,255,0.15)" class="mb-2" />

      <!-- User avatar -->
      <v-list-item class="mb-2" v-if="!rail">
        <template #prepend>
          <v-avatar :color="auth.user?.avatar_color || '#009688'" size="36">
            <span class="text-white text-body-2 font-weight-bold">
              {{ userInitials }}
            </span>
          </v-avatar>
        </template>
        <v-list-item-title class="text-white font-weight-medium">{{ auth.user?.nickname }}</v-list-item-title>
        <v-list-item-subtitle style="color:rgba(255,255,255,0.6);font-size:0.75rem">{{ auth.user?.username }}</v-list-item-subtitle>
      </v-list-item>

      <v-divider style="border-color:rgba(255,255,255,0.15)" class="mb-2" v-if="!rail" />

      <!-- Navigation items -->
      <v-list density="compact" nav class="px-2">
        <v-list-item
          v-for="item in navItems"
          :key="item.href"
          :prepend-icon="item.icon"
          :title="item.title"
          :href="item.href"
          :active="isActive(item.href)"
          active-color="white"
          color="white"
          rounded="lg"
          class="mb-1"
        />
      </v-list>

      <template #append>
        <v-divider style="border-color:rgba(255,255,255,0.15)" />
        <v-list density="compact" nav class="px-2 py-2">
          <v-list-item
            prepend-icon="mdi-cog-outline"
            title="Settings"
            href="/settings"
            :active="isActive('/settings')"
            active-color="white"
            color="white"
            rounded="lg"
            class="mb-1"
          />
          <v-list-item
            prepend-icon="mdi-logout"
            title="Logout"
            color="white"
            rounded="lg"
            @click="logout"
          />
        </v-list>
      </template>
    </v-navigation-drawer>

    <!-- App Bar (top) -->
    <v-app-bar class="app-topbar" flat elevation="0">
      <v-app-bar-title class="text-white font-weight-medium">{{ pageTitle }}</v-app-bar-title>
      <template #append>
        <v-btn icon variant="text" color="white" @click="toggleTheme">
          <v-icon>{{ theme === 'light' ? 'mdi-weather-night' : 'mdi-weather-sunny' }}</v-icon>
        </v-btn>
      </template>
    </v-app-bar>

    <!-- Main content -->
    <v-main>
      <slot />
    </v-main>

    <!-- Snackbar for flash messages -->
    <v-snackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      :timeout="3000"
      location="bottom right"
    >
      {{ snackbar.message }}
      <template #actions>
        <v-btn variant="text" @click="snackbar.show = false">Close</v-btn>
      </template>
    </v-snackbar>
  </v-app>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { usePage, router } from '@inertiajs/vue3'

const page = usePage()
const auth = computed(() => page.props.auth)
const flash = computed(() => page.props.flash)

const drawer = ref(true)
const rail = ref(false)
const theme = ref(localStorage.getItem('theme') || 'light')
const snackbar = ref({ show: false, message: '', color: 'success' })

const pageTitle = computed(() => {
  const path = page.url
  if (path === '/') return 'Dashboard'
  if (path.startsWith('/accounts')) return 'Accounts'
  if (path.startsWith('/transactions')) return 'Transactions'
  if (path.startsWith('/categories')) return 'Categories'
  if (path.startsWith('/tags')) return 'Tags'
  if (path.startsWith('/statistics')) return 'Statistics'
  if (path.startsWith('/settings')) return 'Settings'
  return 'Hishabi'
})

const userInitials = computed(() => {
  const name = auth.value?.user?.nickname || auth.value?.user?.username || '?'
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
})

const navItems = [
  { title: 'Overview', icon: 'mdi-view-dashboard-outline', href: '/' },
  { title: 'Transactions', icon: 'mdi-swap-horizontal', href: '/transactions' },
  { title: 'Accounts', icon: 'mdi-wallet-outline', href: '/accounts' },
  { title: 'Categories', icon: 'mdi-tag-multiple-outline', href: '/categories' },
  { title: 'Tags', icon: 'mdi-label-outline', href: '/tags' },
  { title: 'Statistics', icon: 'mdi-chart-bar', href: '/statistics' },
]

function isActive(href) {
  if (href === '/') return page.url === '/'
  return page.url.startsWith(href)
}

function toggleTheme() {
  theme.value = theme.value === 'light' ? 'dark' : 'light'
  localStorage.setItem('theme', theme.value)
}

function logout() {
  router.post('/logout')
}

watch(flash, (val) => {
  if (val?.success) {
    snackbar.value = { show: true, message: val.success, color: 'success' }
  } else if (val?.error) {
    snackbar.value = { show: true, message: val.error, color: 'error' }
  }
}, { immediate: true })
</script>
