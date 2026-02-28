<template>
  <AppLayout>
    <div class="pa-6">
      <!-- Account type groups -->
      <div v-for="group in accountGroups" :key="group.label" class="mb-6">
        <div class="d-flex align-center mb-3">
          <span class="text-body-2 font-weight-semibold text-grey-darken-2 text-uppercase" style="letter-spacing:1px">{{ group.label }}</span>
          <v-chip class="ml-2" size="x-small" color="grey-lighten-2">{{ group.accounts.length }}</v-chip>
          <v-spacer />
          <span class="text-body-2 font-weight-semibold" :class="group.total >= 0 ? 'text-success' : 'text-error'">
            {{ formatAmount(group.total) }}
          </span>
        </div>

        <v-row dense>
          <v-col
            v-for="account in group.accounts"
            :key="account.id"
            cols="12" sm="6" lg="4"
          >
            <v-card rounded="lg" class="h-100">
              <v-card-text class="pa-4">
                <div class="d-flex align-center mb-3">
                  <v-avatar :color="account.color || '#009688'" size="40" rounded="lg" class="mr-3">
                    <v-icon color="white" size="20">{{ accountIcon(account.type) }}</v-icon>
                  </v-avatar>
                  <div class="flex-grow-1 min-width-0">
                    <div class="text-body-2 font-weight-semibold text-truncate">{{ account.name }}</div>
                    <div class="text-caption text-grey text-capitalize">{{ account.type.replace('_', ' ') }}</div>
                  </div>
                  <div class="d-flex gap-1">
                    <v-btn icon size="x-small" variant="text" @click="editAccount(account)">
                      <v-icon size="16">mdi-pencil-outline</v-icon>
                    </v-btn>
                    <v-btn icon size="x-small" variant="text" color="error" @click="confirmDelete(account)">
                      <v-icon size="16">mdi-delete-outline</v-icon>
                    </v-btn>
                  </div>
                </div>
                <div class="text-right">
                  <div
                    class="text-h6 font-weight-bold"
                    :class="Number(account.balance) >= 0 ? 'text-success' : 'text-error'"
                  >
                    {{ formatAmount(account.balance, account.currency) }}
                  </div>
                  <div v-if="account.comment" class="text-caption text-grey mt-1 text-truncate">{{ account.comment }}</div>
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>
      </div>

      <div v-if="accounts.length === 0" class="text-center py-16">
        <v-icon size="64" color="grey-lighten-2" class="mb-4">mdi-wallet-outline</v-icon>
        <div class="text-h6 text-grey-lighten-1 mb-2">No accounts yet</div>
        <div class="text-body-2 text-grey mb-4">Add your first account to get started</div>
        <v-btn color="primary" prepend-icon="mdi-plus" @click="showDialog = true">Add Account</v-btn>
      </div>
    </div>

    <!-- FAB -->
    <v-btn class="fab-add" color="primary" icon size="large" elevation="4" @click="showDialog = true">
      <v-icon>mdi-plus</v-icon>
    </v-btn>

    <!-- Account Dialog -->
    <v-dialog v-model="showDialog" max-width="520" persistent>
      <v-card rounded="xl">
        <v-card-title class="pa-5 pb-3">
          <div class="d-flex align-center justify-space-between w-100">
            <span class="text-h6 font-weight-semibold">{{ editingAccount ? 'Edit Account' : 'Add Account' }}</span>
            <v-btn icon variant="text" @click="closeDialog"><v-icon>mdi-close</v-icon></v-btn>
          </div>
        </v-card-title>
        <v-card-text class="pa-5 pt-0">
          <v-form @submit.prevent="saveAccount">
            <v-row dense>
              <v-col cols="12">
                <v-text-field v-model="form.name" label="Account Name" :rules="[v => !!v || 'Required']" :error-messages="form.errors.name" />
              </v-col>
              <v-col cols="12" md="6">
                <v-select v-model="form.type" :items="accountTypes" item-title="label" item-value="value" label="Account Type" :rules="[v => !!v || 'Required']" />
              </v-col>
              <v-col cols="12" md="6">
                <v-select v-model="form.currency" :items="currencies" item-title="label" item-value="code" label="Currency" />
              </v-col>
              <v-col cols="12" md="6">
                <v-text-field v-model="form.opening_balance" label="Opening Balance" type="number" step="0.01" :error-messages="form.errors.opening_balance" />
              </v-col>
              <v-col cols="12" md="6">
                <v-select v-model="form.color" :items="colors" item-title="label" item-value="value" label="Color">
                  <template #item="{ item, props: itemProps }">
                    <v-list-item v-bind="itemProps">
                      <template #prepend>
                        <v-avatar :color="item.raw.value" size="20" class="mr-2" />
                      </template>
                    </v-list-item>
                  </template>
                </v-select>
              </v-col>
              <v-col cols="12">
                <v-text-field v-model="form.comment" label="Notes (optional)" />
              </v-col>
              <v-col cols="12">
                <v-checkbox v-model="form.include_in_net_worth" label="Include in Net Worth" color="primary" hide-details />
              </v-col>
            </v-row>
          </v-form>
        </v-card-text>
        <v-card-actions class="px-5 pb-5">
          <v-spacer />
          <v-btn variant="outlined" @click="closeDialog">Cancel</v-btn>
          <v-btn color="primary" :loading="form.processing" @click="saveAccount">
            {{ editingAccount ? 'Update' : 'Add Account' }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Delete Confirm -->
    <v-dialog v-model="showDeleteDialog" max-width="400">
      <v-card rounded="xl">
        <v-card-title class="pa-5">Delete Account?</v-card-title>
        <v-card-text class="px-5">This will permanently delete "{{ deletingAccount?.name }}". All associated transactions will also be deleted.</v-card-text>
        <v-card-actions class="px-5 pb-5">
          <v-spacer />
          <v-btn variant="outlined" @click="showDeleteDialog = false">Cancel</v-btn>
          <v-btn color="error" @click="deleteAccount">Delete</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ accounts: Array })

const showDialog = ref(false)
const showDeleteDialog = ref(false)
const editingAccount = ref(null)
const deletingAccount = ref(null)

const form = useForm({
  name: '', type: 'cash', currency: 'USD',
  opening_balance: 0, color: '#009688',
  include_in_net_worth: true, comment: '',
})

const accountTypes = [
  { value: 'cash', label: 'Cash' },
  { value: 'checking', label: 'Checking Account' },
  { value: 'savings', label: 'Savings Account' },
  { value: 'credit_card', label: 'Credit Card' },
  { value: 'investment', label: 'Investment' },
  { value: 'debt', label: 'Debt' },
  { value: 'virtual', label: 'Virtual' },
  { value: 'receivable', label: 'Receivable' },
  { value: 'certificate', label: 'Certificate of Deposit' },
]

const currencies = [
  { code: 'USD', label: 'USD' }, { code: 'EUR', label: 'EUR' },
  { code: 'GBP', label: 'GBP' }, { code: 'JPY', label: 'JPY' },
  { code: 'BDT', label: 'BDT' }, { code: 'INR', label: 'INR' },
  { code: 'CAD', label: 'CAD' }, { code: 'AUD', label: 'AUD' },
  { code: 'CNY', label: 'CNY' }, { code: 'SGD', label: 'SGD' },
]

const colors = [
  { value: '#009688', label: 'Teal' }, { value: '#2196f3', label: 'Blue' },
  { value: '#4caf50', label: 'Green' }, { value: '#f44336', label: 'Red' },
  { value: '#ff9800', label: 'Orange' }, { value: '#9c27b0', label: 'Purple' },
  { value: '#607d8b', label: 'Blue Grey' }, { value: '#795548', label: 'Brown' },
]

const assetTypes = ['cash', 'checking', 'savings', 'investment', 'virtual', 'receivable', 'certificate']
const liabilityTypes = ['credit_card', 'debt']

const accountGroups = computed(() => {
  const assets = props.accounts.filter(a => assetTypes.includes(a.type))
  const liabilities = props.accounts.filter(a => liabilityTypes.includes(a.type))
  const groups = []
  if (assets.length) groups.push({
    label: 'Assets',
    accounts: assets,
    total: assets.reduce((s, a) => s + Number(a.balance), 0)
  })
  if (liabilities.length) groups.push({
    label: 'Liabilities',
    accounts: liabilities,
    total: liabilities.reduce((s, a) => s + Number(a.balance), 0)
  })
  return groups
})

function accountIcon(type) {
  const icons = { cash: 'mdi-cash', checking: 'mdi-bank-outline', savings: 'mdi-piggy-bank-outline', credit_card: 'mdi-credit-card-outline', investment: 'mdi-trending-up', debt: 'mdi-credit-card-minus-outline', virtual: 'mdi-wallet-outline', receivable: 'mdi-hand-coin-outline', certificate: 'mdi-certificate-outline' }
  return icons[type] || 'mdi-wallet-outline'
}

function formatAmount(amount, currency = 'USD') {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency, minimumFractionDigits: 2 }).format(Math.abs(parseFloat(amount) || 0))
}

function editAccount(account) {
  editingAccount.value = account
  form.name = account.name
  form.type = account.type
  form.currency = account.currency
  form.opening_balance = account.opening_balance
  form.color = account.color
  form.include_in_net_worth = account.include_in_net_worth
  form.comment = account.comment || ''
  showDialog.value = true
}

function closeDialog() {
  showDialog.value = false
  editingAccount.value = null
  form.reset()
}

function saveAccount() {
  if (editingAccount.value) {
    form.put(`/accounts/${editingAccount.value.id}`, { onSuccess: () => closeDialog() })
  } else {
    form.post('/accounts', { onSuccess: () => closeDialog() })
  }
}

function confirmDelete(account) {
  deletingAccount.value = account
  showDeleteDialog.value = true
}

function deleteAccount() {
  router.delete(`/accounts/${deletingAccount.value.id}`, {
    onSuccess: () => { showDeleteDialog.value = false; deletingAccount.value = null }
  })
}
</script>
