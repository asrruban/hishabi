<template>
  <AppLayout>
    <div class="pa-6">
      <!-- Type Tabs -->
      <v-tabs v-model="activeTab" color="primary" class="mb-4">
        <v-tab value="expense">
          <v-icon start>mdi-arrow-top-right</v-icon>Expense
        </v-tab>
        <v-tab value="income">
          <v-icon start>mdi-arrow-bottom-left</v-icon>Income
        </v-tab>
        <v-tab value="transfer">
          <v-icon start>mdi-swap-horizontal</v-icon>Transfer
        </v-tab>
      </v-tabs>

      <v-window v-model="activeTab">
        <v-window-item v-for="type in ['expense','income','transfer']" :key="type" :value="type">
          <div v-if="categoriesByType(type).length === 0" class="text-center py-10">
            <v-icon size="48" color="grey-lighten-2" class="mb-3">mdi-tag-outline</v-icon>
            <div class="text-body-2 text-grey">No {{ type }} categories yet</div>
          </div>

          <v-row dense>
            <v-col
              v-for="cat in categoriesByType(type)"
              :key="cat.id"
              cols="12" sm="6" md="4" lg="3"
            >
              <v-card rounded="lg">
                <v-card-text class="pa-3">
                  <!-- Parent category -->
                  <div class="d-flex align-center mb-2">
                    <div class="category-icon mr-2" :style="{ background: cat.color || '#009688' }">
                      <v-icon color="white" size="16">{{ cat.icon || 'mdi-tag-outline' }}</v-icon>
                    </div>
                    <div class="flex-grow-1 text-body-2 font-weight-semibold">{{ cat.name }}</div>
                    <v-btn icon size="x-small" variant="text" @click="editCat(cat)">
                      <v-icon size="14">mdi-pencil-outline</v-icon>
                    </v-btn>
                    <v-btn icon size="x-small" variant="text" color="error" @click="confirmDelete(cat)">
                      <v-icon size="14">mdi-delete-outline</v-icon>
                    </v-btn>
                  </div>

                  <!-- Subcategories -->
                  <div v-for="child in cat.children" :key="child.id" class="d-flex align-center ml-2 py-1" style="border-left:2px solid rgba(0,0,0,0.08);padding-left:8px">
                    <div class="category-icon mr-2" :style="{ background: child.color || '#bdbdbd', width:'24px', height:'24px' }">
                      <v-icon color="white" size="12">{{ child.icon || 'mdi-tag-outline' }}</v-icon>
                    </div>
                    <div class="flex-grow-1 text-caption">{{ child.name }}</div>
                    <v-btn icon size="x-small" variant="text" @click="editCat(child)">
                      <v-icon size="12">mdi-pencil-outline</v-icon>
                    </v-btn>
                    <v-btn icon size="x-small" variant="text" color="error" @click="confirmDelete(child)">
                      <v-icon size="12">mdi-delete-outline</v-icon>
                    </v-btn>
                  </div>

                  <!-- Add subcategory -->
                  <v-btn size="x-small" variant="text" color="primary" class="mt-1 ml-2" @click="addSubcategory(cat)">
                    <v-icon start size="12">mdi-plus</v-icon>Add sub
                  </v-btn>
                </v-card-text>
              </v-card>
            </v-col>
          </v-row>
        </v-window-item>
      </v-window>
    </div>

    <!-- FAB -->
    <v-btn class="fab-add" color="primary" icon size="large" elevation="4" @click="addCategory">
      <v-icon>mdi-plus</v-icon>
    </v-btn>

    <!-- Category Dialog -->
    <v-dialog v-model="showDialog" max-width="440" persistent>
      <v-card rounded="xl">
        <v-card-title class="pa-5 pb-3">
          <div class="d-flex align-center justify-space-between w-100">
            <span class="text-h6 font-weight-semibold">{{ editingCat ? 'Edit Category' : 'Add Category' }}</span>
            <v-btn icon variant="text" @click="closeDialog"><v-icon>mdi-close</v-icon></v-btn>
          </div>
        </v-card-title>
        <v-card-text class="pa-5 pt-0">
          <v-form @submit.prevent="saveCat">
            <v-text-field v-model="form.name" label="Category Name" :rules="[v => !!v || 'Required']" :error-messages="form.errors.name" class="mb-3" />
            <v-select v-if="!form.parent_id" v-model="form.type" :items="[{value:'expense',title:'Expense'},{value:'income',title:'Income'},{value:'transfer',title:'Transfer'}]" item-title="title" item-value="value" label="Type" class="mb-3" />
            <v-select v-model="form.color" :items="colorOptions" item-title="label" item-value="value" label="Color" class="mb-3">
              <template #item="{ item, props: p }">
                <v-list-item v-bind="p">
                  <template #prepend><v-avatar :color="item.raw.value" size="20" class="mr-2" /></template>
                </v-list-item>
              </template>
            </v-select>
          </v-form>
        </v-card-text>
        <v-card-actions class="px-5 pb-5">
          <v-spacer />
          <v-btn variant="outlined" @click="closeDialog">Cancel</v-btn>
          <v-btn color="primary" :loading="form.processing" @click="saveCat">{{ editingCat ? 'Update' : 'Add' }}</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Delete Confirm -->
    <v-dialog v-model="showDeleteDialog" max-width="400">
      <v-card rounded="xl">
        <v-card-title class="pa-5">Delete Category?</v-card-title>
        <v-card-text class="px-5">Are you sure you want to delete "{{ deletingCat?.name }}"?</v-card-text>
        <v-card-actions class="px-5 pb-5">
          <v-spacer />
          <v-btn variant="outlined" @click="showDeleteDialog = false">Cancel</v-btn>
          <v-btn color="error" @click="doDelete">Delete</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ categories: Array })

const activeTab = ref('expense')
const showDialog = ref(false)
const showDeleteDialog = ref(false)
const editingCat = ref(null)
const deletingCat = ref(null)

const form = useForm({ name: '', type: 'expense', parent_id: null, color: '#009688', icon: null })

const colorOptions = [
  { value: '#009688', label: 'Teal' }, { value: '#2196f3', label: 'Blue' },
  { value: '#4caf50', label: 'Green' }, { value: '#f44336', label: 'Red' },
  { value: '#ff9800', label: 'Orange' }, { value: '#9c27b0', label: 'Purple' },
  { value: '#e91e63', label: 'Pink' }, { value: '#607d8b', label: 'Blue Grey' },
]

function categoriesByType(type) {
  return props.categories.filter(c => c.type === type)
}

function addCategory() {
  form.reset()
  form.type = activeTab.value
  form.parent_id = null
  editingCat.value = null
  showDialog.value = true
}

function addSubcategory(parent) {
  form.reset()
  form.type = parent.type
  form.parent_id = parent.id
  editingCat.value = null
  showDialog.value = true
}

function editCat(cat) {
  editingCat.value = cat
  form.name = cat.name
  form.type = cat.type
  form.parent_id = cat.parent_id
  form.color = cat.color
  form.icon = cat.icon
  showDialog.value = true
}

function closeDialog() {
  showDialog.value = false
  editingCat.value = null
  form.reset()
}

function saveCat() {
  if (editingCat.value) {
    form.put(`/categories/${editingCat.value.id}`, { onSuccess: () => closeDialog() })
  } else {
    form.post('/categories', { onSuccess: () => closeDialog() })
  }
}

function confirmDelete(cat) {
  deletingCat.value = cat
  showDeleteDialog.value = true
}

function doDelete() {
  router.delete(`/categories/${deletingCat.value.id}`, {
    onSuccess: () => { showDeleteDialog.value = false }
  })
}
</script>
