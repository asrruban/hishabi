<template>
  <AppLayout>
    <div class="pa-6">
      <!-- Summary Cards Row -->
      <v-row class="mb-4">
        <v-col cols="12" sm="6" lg="3">
          <v-card class="stat-card" rounded="lg">
            <v-card-text class="pa-5">
              <div class="d-flex align-center justify-space-between mb-3">
                <div class="stat-label">Monthly Expenses</div>
                <v-avatar color="red-lighten-4" size="36" rounded="lg">
                  <v-icon color="red" size="18">mdi-arrow-top-right</v-icon>
                </v-avatar>
              </div>
              <div class="stat-value expense">{{ formatAmount(monthly_expenses) }}</div>
              <div class="text-caption text-grey mt-1">{{ currentMonth }}</div>
            </v-card-text>
          </v-card>
        </v-col>

        <v-col cols="12" sm="6" lg="3">
          <v-card class="stat-card" rounded="lg">
            <v-card-text class="pa-5">
              <div class="d-flex align-center justify-space-between mb-3">
                <div class="stat-label">Monthly Income</div>
                <v-avatar color="green-lighten-4" size="36" rounded="lg">
                  <v-icon color="green" size="18">mdi-arrow-bottom-left</v-icon>
                </v-avatar>
              </div>
              <div class="stat-value income">{{ formatAmount(monthly_income) }}</div>
              <div class="text-caption text-grey mt-1">{{ currentMonth }}</div>
            </v-card-text>
          </v-card>
        </v-col>

        <v-col cols="12" sm="6" lg="3">
          <v-card class="stat-card" rounded="lg">
            <v-card-text class="pa-5">
              <div class="d-flex align-center justify-space-between mb-3">
                <div class="stat-label">Net Income</div>
                <v-avatar color="blue-lighten-4" size="36" rounded="lg">
                  <v-icon color="blue" size="18">mdi-trending-up</v-icon>
                </v-avatar>
              </div>
              <div class="stat-value" :class="net_income >= 0 ? 'income' : 'expense'">
                {{ formatAmount(net_income) }}
              </div>
              <div class="text-caption text-grey mt-1">{{ currentMonth }}</div>
            </v-card-text>
          </v-card>
        </v-col>

        <v-col cols="12" sm="6" lg="3">
          <v-card class="stat-card" rounded="lg">
            <v-card-text class="pa-5">
              <div class="d-flex align-center justify-space-between mb-3">
                <div class="stat-label">Net Worth</div>
                <v-avatar color="purple-lighten-4" size="36" rounded="lg">
                  <v-icon color="purple" size="18">mdi-bank-outline</v-icon>
                </v-avatar>
              </div>
              <div class="stat-value" :class="net_worth >= 0 ? 'income' : 'expense'">
                {{ formatAmount(net_worth) }}
              </div>
              <div class="text-caption text-grey mt-1">Assets - Liabilities</div>
            </v-card-text>
          </v-card>
        </v-col>
      </v-row>

      <v-row>
        <!-- Accounts Overview -->
        <v-col cols="12" lg="5">
          <v-card rounded="lg">
            <v-card-title class="px-5 pt-5 pb-2 d-flex align-center justify-space-between">
              <span class="text-body-1 font-weight-semibold">Accounts</span>
              <v-btn variant="text" color="primary" size="small" href="/accounts">View all</v-btn>
            </v-card-title>
            <v-list density="compact" class="px-2 pb-2">
              <v-list-item
                v-for="account in accounts"
                :key="account.id"
                rounded="lg"
                class="mb-1"
              >
                <template #prepend>
                  <v-avatar
                    :color="account.color || '#009688'"
                    size="36"
                    rounded="lg"
                    class="mr-3"
                  >
                    <v-icon color="white" size="18">{{ accountIcon(account.type) }}</v-icon>
                  </v-avatar>
                </template>
                <v-list-item-title class="text-body-2 font-weight-medium">{{ account.name }}</v-list-item-title>
                <v-list-item-subtitle class="text-caption text-capitalize">{{ account.type.replace('_', ' ') }}</v-list-item-subtitle>
                <template #append>
                  <span
                    class="text-body-2 font-weight-semibold"
                    :class="Number(account.balance) >= 0 ? 'text-success' : 'text-error'"
                  >
                    {{ formatAmount(account.balance, account.currency) }}
                  </span>
                </template>
              </v-list-item>
              <v-list-item v-if="accounts.length === 0" class="text-center">
                <v-list-item-title class="text-caption text-grey">No accounts yet. <a href="/accounts" class="text-primary">Add one</a></v-list-item-title>
              </v-list-item>
            </v-list>

            <!-- Totals -->
            <v-divider class="mx-4" />
            <div class="px-5 py-3 d-flex justify-space-between">
              <div>
                <div class="text-caption text-grey">Total Assets</div>
                <div class="text-body-2 font-weight-semibold text-success">{{ formatAmount(total_assets) }}</div>
              </div>
              <div class="text-right">
                <div class="text-caption text-grey">Total Liabilities</div>
                <div class="text-body-2 font-weight-semibold text-error">{{ formatAmount(total_liabilities) }}</div>
              </div>
            </div>
          </v-card>
        </v-col>

        <!-- Recent Transactions -->
        <v-col cols="12" lg="7">
          <v-card rounded="lg">
            <v-card-title class="px-5 pt-5 pb-2 d-flex align-center justify-space-between">
              <span class="text-body-1 font-weight-semibold">Recent Transactions</span>
              <v-btn variant="text" color="primary" size="small" href="/transactions">View all</v-btn>
            </v-card-title>

            <div v-if="recent_transactions.length === 0" class="text-center pa-8 text-grey">
              <v-icon size="48" color="grey-lighten-1" class="mb-3">mdi-swap-horizontal</v-icon>
              <div class="text-body-2">No transactions yet</div>
            </div>

            <v-list density="compact" class="px-2 pb-2" v-else>
              <v-list-item
                v-for="tx in recent_transactions"
                :key="tx.id"
                rounded="lg"
                class="mb-1 transaction-item"
              >
                <template #prepend>
                  <div
                    class="category-icon mr-3"
                    :style="{ background: tx.category?.color || '#9e9e9e' }"
                  >
                    <v-icon color="white" size="16">{{ categoryIcon(tx.category) }}</v-icon>
                  </div>
                </template>
                <v-list-item-title class="text-body-2 font-weight-medium">
                  {{ tx.category?.name || (tx.type === 'transfer' ? 'Transfer' : 'Uncategorized') }}
                </v-list-item-title>
                <v-list-item-subtitle class="text-caption text-grey">
                  {{ tx.account?.name }} · {{ formatDate(tx.transaction_date) }}
                  <span v-if="tx.comment"> · {{ tx.comment }}</span>
                </v-list-item-subtitle>
                <template #append>
                  <span
                    class="text-body-2 font-weight-semibold"
                    :class="{
                      'amount-expense': tx.type === 'expense',
                      'amount-income': tx.type === 'income',
                      'amount-transfer': tx.type === 'transfer'
                    }"
                  >
                    {{ tx.type === 'expense' ? '-' : tx.type === 'income' ? '+' : '' }}{{ formatAmount(tx.amount) }}
                  </span>
                </template>
              </v-list-item>
            </v-list>
          </v-card>
        </v-col>
      </v-row>
    </div>

    <!-- FAB: Add Transaction -->
    <v-btn
      class="fab-add"
      color="primary"
      icon
      size="large"
      elevation="4"
      @click="showAddTransaction = true"
    >
      <v-icon>mdi-plus</v-icon>
    </v-btn>

    <!-- Add Transaction Dialog -->
    <TransactionDialog
      v-model="showAddTransaction"
      :accounts="accounts"
      :categories="[]"
      :tags="[]"
      @saved="router.reload()"
    />
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import TransactionDialog from '@/Components/TransactionDialog.vue'

const props = defineProps({
  accounts: Array,
  monthly_expenses: [Number, String],
  monthly_income: [Number, String],
  net_income: [Number, String],
  total_assets: [Number, String],
  total_liabilities: [Number, String],
  net_worth: [Number, String],
  recent_transactions: Array,
})

const showAddTransaction = ref(false)

const currentMonth = computed(() => {
  return new Date().toLocaleDateString('en-US', { month: 'long', year: 'numeric' })
})

function formatAmount(amount, currency = null) {
  const num = parseFloat(amount) || 0
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: currency || 'USD',
    minimumFractionDigits: 2,
  }).format(Math.abs(num))
}

function formatDate(date) {
  return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

function accountIcon(type) {
  const icons = {
    cash: 'mdi-cash',
    checking: 'mdi-bank-outline',
    savings: 'mdi-piggy-bank-outline',
    credit_card: 'mdi-credit-card-outline',
    investment: 'mdi-trending-up',
    debt: 'mdi-credit-card-minus-outline',
    virtual: 'mdi-wallet-outline',
    receivable: 'mdi-hand-coin-outline',
    certificate: 'mdi-certificate-outline',
  }
  return icons[type] || 'mdi-wallet-outline'
}

function categoryIcon(category) {
  if (!category) return 'mdi-help-circle-outline'
  return category.icon || 'mdi-tag-outline'
}
</script>
