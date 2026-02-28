<template>
  <v-app theme="light">
    <div class="auth-page">
      <v-container style="max-width:480px">
        <div class="text-center mb-8">
          <div class="d-inline-flex align-center justify-center mb-4"
               style="width:72px;height:72px;background:rgba(255,255,255,0.2);border-radius:20px;backdrop-filter:blur(10px)">
            <v-icon color="white" size="36">mdi-book-open-variant</v-icon>
          </div>
          <div class="text-h4 font-weight-bold text-white">Hishabi</div>
          <div class="text-body-2 mt-1" style="color:rgba(255,255,255,0.75)">Personal Finance Manager</div>
        </div>

        <v-card class="auth-card pa-8" elevation="0">
          <div class="text-h6 font-weight-bold mb-1 text-grey-darken-3">Create account</div>
          <div class="text-body-2 text-grey mb-6">Start managing your finances</div>

          <v-form @submit.prevent="submit">
            <v-row>
              <v-col cols="12" md="6">
                <v-text-field
                  v-model="form.username"
                  label="Username"
                  prepend-inner-icon="mdi-account-outline"
                  :error-messages="form.errors.username"
                />
              </v-col>
              <v-col cols="12" md="6">
                <v-text-field
                  v-model="form.nickname"
                  label="Display Name"
                  prepend-inner-icon="mdi-badge-account-outline"
                  :error-messages="form.errors.nickname"
                />
              </v-col>
            </v-row>

            <v-text-field
              v-model="form.email"
              label="Email (optional)"
              prepend-inner-icon="mdi-email-outline"
              :error-messages="form.errors.email"
              type="email"
              class="mb-3"
            />

            <v-select
              v-model="form.default_currency"
              label="Default Currency"
              prepend-inner-icon="mdi-currency-usd"
              :items="currencies"
              item-title="label"
              item-value="code"
              :error-messages="form.errors.default_currency"
              class="mb-3"
            />

            <v-text-field
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              label="Password"
              prepend-inner-icon="mdi-lock-outline"
              :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
              @click:append-inner="showPassword = !showPassword"
              :error-messages="form.errors.password"
              class="mb-3"
            />

            <v-text-field
              v-model="form.password_confirmation"
              type="password"
              label="Confirm Password"
              prepend-inner-icon="mdi-lock-check-outline"
              class="mb-6"
            />

            <v-btn
              type="submit"
              color="primary"
              size="large"
              block
              :loading="form.processing"
            >
              Create Account
            </v-btn>
          </v-form>

          <v-divider class="my-6" />
          <div class="text-center text-body-2">
            Already have an account?
            <a href="/login" class="text-primary font-weight-medium text-decoration-none">Sign in</a>
          </div>
        </v-card>
      </v-container>
    </div>
  </v-app>
</template>

<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const showPassword = ref(false)
const form = useForm({
  username: '',
  nickname: '',
  email: '',
  default_currency: 'USD',
  password: '',
  password_confirmation: '',
})

const currencies = [
  { code: 'USD', label: 'USD - US Dollar' },
  { code: 'EUR', label: 'EUR - Euro' },
  { code: 'GBP', label: 'GBP - British Pound' },
  { code: 'JPY', label: 'JPY - Japanese Yen' },
  { code: 'BDT', label: 'BDT - Bangladeshi Taka' },
  { code: 'INR', label: 'INR - Indian Rupee' },
  { code: 'CAD', label: 'CAD - Canadian Dollar' },
  { code: 'AUD', label: 'AUD - Australian Dollar' },
  { code: 'CNY', label: 'CNY - Chinese Yuan' },
  { code: 'SGD', label: 'SGD - Singapore Dollar' },
]

function submit() {
  form.post('/register')
}
</script>
