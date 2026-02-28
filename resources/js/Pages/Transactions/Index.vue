<template>
  <AppLayout>
    <div class="pa-6">
      <!-- Filters Bar -->
      <v-card rounded="lg" class="mb-4">
        <v-card-text class="pa-3">
          <v-row dense align="center">
            <v-col cols="12" sm="6" md="3">
              <v-select
                v-model="filters.type"
                :items="[{value:'',title:'All Types'},{value:'expense',title:'Expense'},{value:'income',title:'Income'},{value:'transfer',title:'Transfer'}]"
                item-title="title"
                item-value="value"
                label="Type"
                density="compact"
                hide-details
                clearable
                @update:model-value="applyFilters"
              />
            </v-col>
            <v-col cols="12" sm="6" md="3">
              <v-select
                v-model="filters.account_id"
                :items="accounts"
                item-title="name"
                item-value="id"
                label="Account"
                density="compact"
                hide-details
                clearable
                @update:model-value="applyFilters"
              />
            </v-col>
            <v-col cols="12" sm="6" md="2">
              <v-text-field v-model="filters.date_from" type="date" label="From" density="compact" hide-details @change="applyFilters" />
            </v-col>
            <v-col cols="12" sm="6" md="2">
              <v-text-field v-model="filters.date_to" type="date" label="To" density="compact" hide-details @change="applyFilters" />
            </v-col>
            <v-col cols="12" md="2">
              <v-text-field v-model="filters.keyword" label="Search" prepend-inner-icon="mdi-magnify" density="compact" hide-details clearable @keyup.enter="applyFilters" @click:clear="clearSearch" />
            </v-col>
          </v-row>
        </v-card-text>
      </v-card>

      <!-- Transaction List -->
      <v-card rounded="lg">
        <div v-if="transactions.data.length === 0" class="text-center py-16">
          <v-icon size="64" color="grey-lighten-2" class="mb-4">mdi-swap-horizontal</v-icon>
          <div class="text-h6 text-grey-lighten-1 mb-2">No transactions found</div>
          <v-btn color="primary" prepend-icon="mdi-plus" @click="showAddDialog = true">Add Transaction</v-btn>
        </div>

        <!-- Group by date -->
        <div v-for="(group, date) in groupedTransactions" :key="date">
          <!-- Date header -->
          <div class="px-5 py-2 d-flex align-center justify-space-between" style="background:rgba(0,0,0,0.02);border-bottom:1px solid rgba(0,0,0,0.06)">
            <span class="text-caption font-weight-semibold text-grey-darken-2">{{ formatGroupDate(date) }}</span>
            <div class="d-flex gap-4">
              <span v-if="group.expense > 0" class="text-caption amount-expense font-weight-medium">-{{ formatAmount(group.expense) }}</span>
              <span v-if="group.income > 0" class="text-caption amount-income font-weight-medium">+{{ formatAmount(group.income) }}</span>
            </div>
          </div>

          <!-- Transactions for this date -->
          <v-list density="compact" class="py-0">
            <v-list-item
              v-for="tx in group.items"
              :key="tx.id"
              class="transaction-item px-5"
            >
              <template #prepend>
                <div class="category-icon mr-3" :style="{ background: tx.category?.color || '#9e9e9e' }">
                  <v-icon color="white" size="16">{{ tx.category?.icon || 'mdi-tag-outline' }}</v-icon>
                </div>
              </template>

              <v-list-item-title class="text-body-2">
                {{ tx.category?.name || (tx.type === 'transfer' ? 'Transfer' : 'Uncategorized') }}
              </v-list-item-title>
              <v-list-item-subtitle class="text-caption text-grey">
                <span>{{ tx.account?.name }}</span>
                <span v-if="tx.to_account"> → {{ tx.to_account?.name }}</span>
                <span v-if="tx.comment"> · {{ tx.comment }}</span>
                <span v-for="tag in tx.tags" :key="tag.id">
                  <v-chip size="x-small" class="ml-1" color="grey-lighten-3">{{ tag.name }}</v-chip>
                </span>
              </v-list-item-subtitle>

              <template #append>
                <div class="d-flex align-center gap-3">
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
                  <v-btn icon size="x-small" variant="text" @click="editTx(tx)">
                    <v-icon size="15">mdi-pencil-outline</v-icon>
                  </v-btn>
                  <v-btn icon size="x-small" variant="text" color="error" @click="deleteTx(tx)">
                    <v-icon size="15">mdi-delete-outline</v-icon>
                  </v-btn>
                </div>
              </template>
            </v-list-item>
          </v-list>
        </div>

        <!-- Pagination -->
        <div v-if="transactions.last_page > 1" class="d-flex justify-center pa-4">
          <v-pagination
            :model-value="transactions.current_page"
            :length="transactions.last_page"
            @update:model-value="goToPage"
            rounded="circle"
            density="compact"
          />
        </div>
      </v-card>
    </div>

    <!-- FAB -->
    <v-btn class="fab-add" color="primary" icon size="large" elevation="4" @click="showAddDialog = true">
      <v-icon>mdi-plus</v-icon>
    </v-btn>

    <!-- Add/Edit Transaction Dialog -->
    <TransactionDialog
      v-model="showAddDialog"
      :accounts="accounts"
      :categories="categories"
      :tags="tags"
      :transaction="editingTx"
      @saved="() => { editingTx = null; router.reload() }"
    />

    <!-- Delete Confirm -->
    <v-dialog v-model="showDeleteDialog" max-width="400">
      <v-card rounded="xl">
        <v-card-title class="pa-5">Delete Transaction?</v-card-title>
        <v-card-text class="px-5">This will permanently delete the transaction and reverse the account balance change.</v-card-text>
        <v-card-actions class="px-5 pb-5">
          <v-spacer />
          <v-btn variant="outlined" @click="showDeleteDialog = false">Cancel</v-btn>
          <v-btn color="error" @click="confirmDelete">Delete</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </AppLayout>
</template>

<script setup>
import { ref, computed, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import TransactionDialog from '@/Components/TransactionDialog.vue'

const props = defineProps({
  transactions: Object,
  accounts: Array,
  categories: Array,
  tags: Array,
  filters: Object,
})

const showAddDialog = ref(false)
const showDeleteDialog = ref(false)
const editingTx = ref(null)
const deletingTx = ref(null)
const filters = reactive({ ...props.filters })

const groupedTransactions = computed(() => {
  const groups = {}
  props.transactions.data.forEach(tx => {
    const date = tx.transaction_date.slice(0, 10)
    if (!groups[date]) groups[date] = { items: [], expense: 0, income: 0 }
    groups[date].items.push(tx)
    if (tx.type === 'expense') groups[date].expense += Number(tx.amount)
    if (tx.type === 'income') groups[date].income += Number(tx.amount)
  })
  return groups
})

function formatAmount(amount) {
  return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Math.abs(parseFloat(amount) || 0))
}

function formatGroupDate(date) {
  return new Date(date + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })
}

function applyFilters() {
  router.get('/transactions', { ...filters }, { preserveState: true, replace: true })
}

function clearSearch() {
  filters.keyword = ''
  applyFilters()
}

function goToPage(page) {
  router.get('/transactions', { ...filters, page }, { preserveState: true })
}

function editTx(tx) {
  editingTx.value = tx
  showAddDialog.value = true
}

function deleteTx(tx) {
  deletingTx.value = tx
  showDeleteDialog.value = true
}

function confirmDelete() {
  router.delete(`/transactions/${deletingTx.value.id}`, {
    onSuccess: () => { showDeleteDialog.value = false; deletingTx.value = null }
  })
}
</script>
