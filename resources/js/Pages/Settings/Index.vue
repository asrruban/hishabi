<template>
  <AppLayout>
    <div class="pa-6">
      <v-row>
        <!-- Settings Navigation -->
        <v-col cols="12" md="3">
          <v-card rounded="lg">
            <v-list density="compact" nav class="pa-2">
              <v-list-item
                v-for="tab in tabs"
                :key="tab.value"
                :prepend-icon="tab.icon"
                :title="tab.label"
                :active="activeTab === tab.value"
                @click="activeTab = tab.value"
                active-color="primary"
                rounded="lg"
                class="mb-1"
              />
            </v-list>
          </v-card>
        </v-col>

        <!-- Settings Content -->
        <v-col cols="12" md="9">
          <!-- Profile -->
          <v-card v-if="activeTab === 'profile'" rounded="lg">
            <v-card-title class="px-5 pt-5 pb-1 text-body-1 font-weight-semibold">Profile Settings</v-card-title>
            <v-card-text class="pa-5">
              <!-- Avatar preview -->
              <div class="d-flex align-center mb-6">
                <v-avatar :color="profileForm.avatar_color" size="56" class="mr-4">
                  <span class="text-white text-h6 font-weight-bold">{{ initials }}</span>
                </v-avatar>
                <div>
                  <div class="text-body-2 font-weight-medium">{{ user.username }}</div>
                  <div class="text-caption text-grey">Member since {{ formatDate(user.created_at) }}</div>
                </div>
              </div>

              <v-form @submit.prevent="saveProfile">
                <v-row dense>
                  <v-col cols="12" md="6">
                    <v-text-field v-model="profileForm.nickname" label="Display Name" :error-messages="profileForm.errors.nickname" />
                  </v-col>
                  <v-col cols="12" md="6">
                    <v-text-field v-model="profileForm.email" label="Email" type="email" :error-messages="profileForm.errors.email" />
                  </v-col>
                  <v-col cols="12" md="6">
                    <v-select v-model="profileForm.default_currency" :items="currencies" item-title="label" item-value="code" label="Default Currency" />
                  </v-col>
                  <v-col cols="12" md="6">
                    <v-select v-model="profileForm.timezone" :items="timezones" label="Timezone" />
                  </v-col>
                  <v-col cols="12" md="6">
                    <v-select v-model="profileForm.language" :items="languages" item-title="label" item-value="code" label="Language" />
                  </v-col>
                  <v-col cols="12" md="6">
                    <v-select v-model="profileForm.first_day_of_week" :items="weekDays" item-title="label" item-value="value" label="First Day of Week" />
                  </v-col>
                  <v-col cols="12" md="6">
                    <v-select v-model="profileForm.avatar_color" :items="avatarColors" item-title="label" item-value="value" label="Avatar Color">
                      <template #item="{ item, props: p }">
                        <v-list-item v-bind="p">
                          <template #prepend><v-avatar :color="item.raw.value" size="20" class="mr-2" /></template>
                        </v-list-item>
                      </template>
                    </v-select>
                  </v-col>
                </v-row>
                <v-btn type="submit" color="primary" :loading="profileForm.processing" class="mt-2">Save Changes</v-btn>
              </v-form>
            </v-card-text>
          </v-card>

          <!-- Password -->
          <v-card v-if="activeTab === 'password'" rounded="lg">
            <v-card-title class="px-5 pt-5 pb-1 text-body-1 font-weight-semibold">Change Password</v-card-title>
            <v-card-text class="pa-5">
              <v-form @submit.prevent="savePassword" style="max-width:400px">
                <v-text-field
                  v-model="pwForm.current_password" type="password" label="Current Password"
                  :error-messages="pwForm.errors.current_password" class="mb-3"
                />
                <v-text-field
                  v-model="pwForm.password" type="password" label="New Password"
                  :error-messages="pwForm.errors.password" class="mb-3"
                />
                <v-text-field
                  v-model="pwForm.password_confirmation" type="password" label="Confirm New Password" class="mb-4"
                />
                <v-btn type="submit" color="primary" :loading="pwForm.processing">Update Password</v-btn>
              </v-form>
            </v-card-text>
          </v-card>
        </v-col>
      </v-row>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ user: Object })

const activeTab = ref('profile')

const tabs = [
  { value: 'profile', label: 'Profile', icon: 'mdi-account-outline' },
  { value: 'password', label: 'Password', icon: 'mdi-lock-outline' },
]

const profileForm = useForm({
  nickname: props.user.nickname,
  email: props.user.email || '',
  default_currency: props.user.default_currency,
  timezone: props.user.timezone,
  language: props.user.language,
  first_day_of_week: props.user.first_day_of_week,
  avatar_color: props.user.avatar_color,
})

const pwForm = useForm({ current_password: '', password: '', password_confirmation: '' })

const initials = computed(() => {
  return (profileForm.nickname || props.user.username || 'U').split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
})

const currencies = [
  { code: 'USD', label: 'USD - US Dollar' }, { code: 'EUR', label: 'EUR - Euro' },
  { code: 'GBP', label: 'GBP - British Pound' }, { code: 'BDT', label: 'BDT - Bangladeshi Taka' },
  { code: 'INR', label: 'INR - Indian Rupee' }, { code: 'JPY', label: 'JPY - Japanese Yen' },
  { code: 'CAD', label: 'CAD - Canadian Dollar' }, { code: 'AUD', label: 'AUD - Australian Dollar' },
]

const timezones = [
  'UTC', 'America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles',
  'Europe/London', 'Europe/Paris', 'Europe/Berlin', 'Asia/Tokyo', 'Asia/Shanghai',
  'Asia/Kolkata', 'Asia/Dhaka', 'Asia/Singapore', 'Australia/Sydney', 'Pacific/Auckland',
]

const languages = [
  { code: 'en', label: 'English' }, { code: 'zh', label: 'Chinese' },
  { code: 'ja', label: 'Japanese' }, { code: 'ko', label: 'Korean' },
  { code: 'de', label: 'German' }, { code: 'fr', label: 'French' },
  { code: 'es', label: 'Spanish' }, { code: 'ar', label: 'Arabic' },
]

const weekDays = [
  { value: 'sunday', label: 'Sunday' }, { value: 'monday', label: 'Monday' },
]

const avatarColors = [
  { value: '#009688', label: 'Teal' }, { value: '#2196f3', label: 'Blue' },
  { value: '#4caf50', label: 'Green' }, { value: '#9c27b0', label: 'Purple' },
  { value: '#f44336', label: 'Red' }, { value: '#ff9800', label: 'Orange' },
  { value: '#e91e63', label: 'Pink' }, { value: '#607d8b', label: 'Blue Grey' },
]

function formatDate(date) {
  return date ? new Date(date).toLocaleDateString('en-US', { month: 'long', year: 'numeric' }) : ''
}

function saveProfile() {
  profileForm.put('/settings')
}

function savePassword() {
  pwForm.put('/settings/password', { onSuccess: () => pwForm.reset() })
}
</script>
