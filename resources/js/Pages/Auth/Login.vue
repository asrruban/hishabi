<template>
  <v-app theme="light">
    <div class="auth-page">
      <v-container style="max-width:440px">
        <!-- Logo -->
        <div class="text-center mb-8">
          <div class="d-inline-flex align-center justify-center mb-4"
               style="width:72px;height:72px;background:rgba(255,255,255,0.2);border-radius:20px;backdrop-filter:blur(10px)">
            <v-icon color="white" size="36">mdi-book-open-variant</v-icon>
          </div>
          <div class="text-h4 font-weight-bold text-white">Hishabi</div>
          <div class="text-body-2 mt-1" style="color:rgba(255,255,255,0.75)">Personal Finance Manager</div>
        </div>

        <v-card class="auth-card pa-8" elevation="0">
          <div class="text-h6 font-weight-bold mb-1 text-grey-darken-3">Welcome back</div>
          <div class="text-body-2 text-grey mb-6">Sign in to your account</div>

          <v-form @submit.prevent="submit">
            <v-text-field
              v-model="form.login"
              label="Username or Email"
              prepend-inner-icon="mdi-account-outline"
              :error-messages="form.errors.login"
              autocomplete="username"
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
              autocomplete="current-password"
              class="mb-2"
            />

            <div class="d-flex align-center justify-space-between mb-6">
              <v-checkbox
                v-model="form.remember"
                label="Remember me"
                color="primary"
                hide-details
                density="compact"
              />
            </div>

            <v-btn
              type="submit"
              color="primary"
              size="large"
              block
              :loading="form.processing"
            >
              Sign In
            </v-btn>
          </v-form>

          <v-divider class="my-6" />

          <div class="text-center text-body-2">
            Don't have an account?
            <a href="/register" class="text-primary font-weight-medium text-decoration-none">Create one</a>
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
  login: '',
  password: '',
  remember: false,
})

function submit() {
  form.post('/login')
}
</script>
