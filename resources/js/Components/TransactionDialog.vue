<template>
  <v-dialog v-model="dialog" max-width="600" persistent>
    <v-card rounded="xl">
      <v-card-title class="pa-5 pb-3">
        <div class="d-flex align-center justify-space-between w-100">
          <span class="text-h6 font-weight-semibold">
            {{ isEdit ? 'Edit Transaction' : 'Add Transaction' }}
          </span>
          <v-btn icon variant="text" @click="close"><v-icon>mdi-close</v-icon></v-btn>
        </div>
      </v-card-title>

      <!-- Transaction type tabs -->
      <div class="px-5 pb-3">
        <v-btn-toggle v-model="form.type" mandatory density="compact" variant="outlined" class="w-100">
          <v-btn value="expense" class="flex-grow-1">
            <v-icon start size="16" color="red">mdi-arrow-top-right</v-icon>
            Expense
          </v-btn>
          <v-btn value="income" class="flex-grow-1">
            <v-icon start size="16" color="green">mdi-arrow-bottom-left</v-icon>
            Income
          </v-btn>
          <v-btn value="transfer" class="flex-grow-1">
            <v-icon start size="16" color="blue">mdi-swap-horizontal</v-icon>
            Transfer
          </v-btn>
        </v-btn-toggle>
      </div>

      <v-card-text class="pa-5 pt-2">
        <v-form ref="formRef" @submit.prevent="submit">
          <v-row dense>
            <!-- Amount -->
            <v-col cols="12">
              <v-text-field
                v-model="form.amount"
                label="Amount"
                type="number"
                step="0.01"
                min="0"
                prepend-inner-icon="mdi-currency-usd"
                :rules="[v => !!v && v > 0 || 'Required']"
                :error-messages="form.errors.amount"
              />
            </v-col>

            <!-- Account -->
            <v-col cols="12" :md="form.type === 'transfer' ? 6 : 12">
              <v-select
                v-model="form.account_id"
                :items="accounts"
                :item-title="a => a.name + ' (' + formatBalance(a.balance, a.currency) + ')'"
                item-value="id"
                :label="form.type === 'transfer' ? 'From Account' : 'Account'"
                prepend-inner-icon="mdi-wallet-outline"
                :rules="[v => !!v || 'Required']"
                :error-messages="form.errors.account_id"
              />
            </v-col>

            <!-- To Account (transfer only) -->
            <v-col cols="12" md="6" v-if="form.type === 'transfer'">
              <v-select
                v-model="form.to_account_id"
                :items="accounts.filter(a => a.id !== form.account_id)"
                :item-title="a => a.name + ' (' + formatBalance(a.balance, a.currency) + ')'"
                item-value="id"
                label="To Account"
                prepend-inner-icon="mdi-wallet-outline"
                :error-messages="form.errors.to_account_id"
              />
            </v-col>

            <!-- Category (expense/income only) -->
            <v-col cols="12" v-if="form.type !== 'transfer'">
              <v-select
                v-model="form.category_id"
                :items="flatCategories"
                item-title="label"
                item-value="id"
                label="Category (optional)"
                prepend-inner-icon="mdi-tag-outline"
                clearable
              />
            </v-col>

            <!-- Date -->
            <v-col cols="12" md="6">
              <v-text-field
                v-model="form.transaction_date"
                label="Date & Time"
                type="datetime-local"
                prepend-inner-icon="mdi-calendar"
                :rules="[v => !!v || 'Required']"
                :error-messages="form.errors.transaction_date"
              />
            </v-col>

            <!-- Tags -->
            <v-col cols="12" md="6">
              <v-select
                v-model="form.tags"
                :items="tags"
                item-title="name"
                item-value="id"
                label="Tags (optional)"
                prepend-inner-icon="mdi-label-outline"
                multiple
                chips
                closable-chips
                clearable
              />
            </v-col>

            <!-- Comment -->
            <v-col cols="12">
              <v-text-field
                v-model="form.comment"
                label="Note (optional)"
                prepend-inner-icon="mdi-note-text-outline"
                :error-messages="form.errors.comment"
              />
            </v-col>
          </v-row>
        </v-form>
      </v-card-text>

      <v-card-actions class="px-5 pb-5">
        <v-spacer />
        <v-btn variant="outlined" @click="close">Cancel</v-btn>
        <v-btn
          color="primary"
          :loading="form.processing"
          @click="submit"
        >
          {{ isEdit ? 'Update' : 'Add Transaction' }}
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  modelValue: Boolean,
  accounts: { type: Array, default: () => [] },
  categories: { type: Array, default: () => [] },
  tags: { type: Array, default: () => [] },
  transaction: { type: Object, default: null },
})

const emit = defineEmits(['update:modelValue', 'saved'])

const dialog = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const isEdit = computed(() => !!props.transaction)

const now = new Date()
const localNow = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16)

const form = useForm({
  type: 'expense',
  account_id: null,
  to_account_id: null,
  category_id: null,
  amount: '',
  to_amount: null,
  transaction_date: localNow,
  comment: '',
  tags: [],
})

watch(() => props.transaction, (tx) => {
  if (tx) {
    form.type = tx.type
    form.account_id = tx.account_id
    form.to_account_id = tx.to_account_id
    form.category_id = tx.category_id
    form.amount = tx.amount
    form.transaction_date = tx.transaction_date?.slice(0, 16)
    form.comment = tx.comment || ''
    form.tags = tx.tags?.map(t => t.id) || []
  }
}, { immediate: true })

const flatCategories = computed(() => {
  const result = []
  props.categories.forEach(cat => {
    if (cat.type === form.type || form.type === 'transfer') {
      result.push({ id: cat.id, label: cat.name })
      if (cat.children) {
        cat.children.forEach(child => {
          result.push({ id: child.id, label: `  └ ${child.name}` })
        })
      }
    }
  })
  return result
})

function formatBalance(balance, currency = 'USD') {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(balance)
}

function submit() {
  if (isEdit.value) {
    form.put(`/transactions/${props.transaction.id}`, {
      onSuccess: () => { emit('saved'); close() }
    })
  } else {
    form.post('/transactions', {
      onSuccess: () => { emit('saved'); close(); form.reset() }
    })
  }
}

function close() {
  emit('update:modelValue', false)
}
</script>
