<template>
  <AppLayout>
    <div class="pa-6">
      <v-card rounded="lg">
        <div v-if="tags.length === 0" class="text-center py-16">
          <v-icon size="64" color="grey-lighten-2" class="mb-4">mdi-label-outline</v-icon>
          <div class="text-h6 text-grey-lighten-1 mb-2">No tags yet</div>
          <v-btn color="primary" prepend-icon="mdi-plus" @click="showDialog = true">Add Tag</v-btn>
        </div>

        <v-list v-else class="pa-2">
          <v-list-item
            v-for="tag in tags"
            :key="tag.id"
            rounded="lg"
            class="mb-1"
          >
            <template #prepend>
              <v-avatar color="primary" size="32" rounded="lg">
                <v-icon color="white" size="16">mdi-label</v-icon>
              </v-avatar>
            </template>
            <v-list-item-title class="text-body-2 font-weight-medium">{{ tag.name }}</v-list-item-title>
            <template #append>
              <v-btn icon size="x-small" variant="text" class="mr-1" @click="editTag(tag)">
                <v-icon size="16">mdi-pencil-outline</v-icon>
              </v-btn>
              <v-btn icon size="x-small" variant="text" color="error" @click="confirmDelete(tag)">
                <v-icon size="16">mdi-delete-outline</v-icon>
              </v-btn>
            </template>
          </v-list-item>
        </v-list>
      </v-card>
    </div>

    <v-btn class="fab-add" color="primary" icon size="large" elevation="4" @click="showDialog = true">
      <v-icon>mdi-plus</v-icon>
    </v-btn>

    <v-dialog v-model="showDialog" max-width="400" persistent>
      <v-card rounded="xl">
        <v-card-title class="pa-5 pb-3">
          <div class="d-flex align-center justify-space-between w-100">
            <span class="text-h6 font-weight-semibold">{{ editingTag ? 'Edit Tag' : 'Add Tag' }}</span>
            <v-btn icon variant="text" @click="closeDialog"><v-icon>mdi-close</v-icon></v-btn>
          </div>
        </v-card-title>
        <v-card-text class="pa-5 pt-0">
          <v-text-field v-model="form.name" label="Tag Name" :rules="[v => !!v || 'Required']" :error-messages="form.errors.name" @keyup.enter="saveTag" />
        </v-card-text>
        <v-card-actions class="px-5 pb-5">
          <v-spacer />
          <v-btn variant="outlined" @click="closeDialog">Cancel</v-btn>
          <v-btn color="primary" :loading="form.processing" @click="saveTag">{{ editingTag ? 'Update' : 'Add' }}</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <v-dialog v-model="showDeleteDialog" max-width="400">
      <v-card rounded="xl">
        <v-card-title class="pa-5">Delete Tag?</v-card-title>
        <v-card-text class="px-5">Delete "{{ deletingTag?.name }}"?</v-card-text>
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
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ tags: Array })
const showDialog = ref(false)
const showDeleteDialog = ref(false)
const editingTag = ref(null)
const deletingTag = ref(null)
const form = useForm({ name: '' })

function editTag(tag) {
  editingTag.value = tag
  form.name = tag.name
  showDialog.value = true
}

function closeDialog() {
  showDialog.value = false
  editingTag.value = null
  form.reset()
}

function saveTag() {
  if (editingTag.value) {
    form.put(`/tags/${editingTag.value.id}`, { onSuccess: () => closeDialog() })
  } else {
    form.post('/tags', { onSuccess: () => closeDialog() })
  }
}

function confirmDelete(tag) {
  deletingTag.value = tag
  showDeleteDialog.value = true
}

function doDelete() {
  router.delete(`/tags/${deletingTag.value.id}`, {
    onSuccess: () => { showDeleteDialog.value = false }
  })
}
</script>
