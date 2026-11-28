<template>
  <div class="container">
    <div class="tasks-header">
      <div>
        <h1 id="main-content" tabindex="-1" class="page-title">Task Workspace</h1>
        <p class="page-subtitle">Track progress and keep your daily deliverables organized.</p>
      </div>
      <button type="button" class="btn btn-primary" @click="openCreateModal">
        New task
      </button>
    </div>

    <div v-if="successMessage" class="alert alert-success" role="status" aria-live="polite">
      {{ successMessage }}
    </div>
    <div v-if="errorMessage" class="alert alert-error" role="alert">
      {{ errorMessage }}
    </div>

    <div class="workspace-toolbar">
      <div class="filter-tabs" role="group" aria-label="Filter tasks by status">
        <button
          v-for="tab in statusTabs"
          :key="tab.value"
          type="button"
          class="filter-tab"
          :aria-pressed="activeFilter === tab.value ? 'true' : 'false'"
          @click="activeFilter = tab.value"
        >
          <span>{{ tab.label }}</span>
          <span class="filter-count">{{ getCountByStatus(tab.value) }}</span>
        </button>
      </div>

      <search class="search-box">
        <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="11" cy="11" r="8" />
          <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <label for="task-search" class="visually-hidden">Search tasks</label>
        <input
          id="task-search"
          v-model="searchQuery"
          type="search"
          class="form-input search-input"
          placeholder="Filter by title..."
          enterkeyhint="search"
        />
      </search>
    </div>

    <div v-if="loading" class="empty-state">
      <p class="page-subtitle">Loading tasks...</p>
    </div>

    <div v-else-if="tasks.length === 0" class="empty-state">
      <h2 class="empty-state-title">No tasks yet</h2>
      <p class="empty-state-desc">Create your first task to start organizing your work.</p>
      <button type="button" class="btn btn-primary" @click="openCreateModal">
        Create task
      </button>
    </div>

    <div v-else-if="filteredTasks.length === 0" class="empty-state">
      <h2 class="empty-state-title">No matching tasks</h2>
      <p class="empty-state-desc">Try another status filter or clear your search term.</p>
      <button type="button" class="btn btn-secondary" @click="resetFilters">
        Reset filters
      </button>
    </div>

    <div v-else class="task-list">
      <article
        v-for="task in filteredTasks"
        :key="task.id"
        :class="['task-card', { 'task-card-completed': task.status === 'completed' }]"
      >
        <div class="task-info">
          <div class="task-heading-row">
            <h2 :class="['task-title', { 'task-title-done': task.status === 'completed' }]">
              {{ task.title }}
            </h2>
            <span :class="['badge', `badge-${task.status}`]">
              <span class="badge-dot" aria-hidden="true"></span>
              {{ formatStatus(task.status) }}
            </span>
          </div>
          <p class="task-desc">
            {{ task.description || 'No description provided.' }}
          </p>
          <div class="task-meta">
            Created {{ formatDate(task.created_at) }}
          </div>
        </div>

        <div class="task-actions">
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            @click="toggleStatus(task)"
          >
            {{ task.status === 'completed' ? 'Reopen' : 'Mark done' }}
          </button>
          <button type="button" class="btn btn-ghost btn-sm" @click="openEditModal(task)">
            Edit
          </button>
          <button type="button" class="btn btn-danger-outline btn-sm" @click="openDeleteDialog(task)">
            Delete
          </button>
        </div>
      </article>
    </div>

    <!-- Native Modal Dialog for Create / Edit Task -->
    <dialog
      ref="taskDialogRef"
      class="modal-dialog"
      closedby="any"
      aria-labelledby="task-modal-title"
      @close="handleTaskDialogClose"
    >
      <div class="modal-header">
        <h1 id="task-modal-title" class="modal-title">
          {{ isEditing ? 'Edit task' : 'Create new task' }}
        </h1>
        <button
          type="button"
          class="modal-close-btn"
          aria-label="Close dialog"
          @click="closeModal"
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <form @submit.prevent="handleSubmit">
        <div v-if="modalError" class="alert alert-error" role="alert">
          {{ modalError }}
        </div>

        <div class="form-group">
          <label class="form-label" for="task-title">Title</label>
          <input
            id="task-title"
            ref="titleInputRef"
            v-model="modalForm.title"
            type="text"
            name="title"
            class="form-input"
            placeholder="e.g. Finalize API contract"
            autofocus
            required
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="task-desc">Description</label>
          <textarea
            id="task-desc"
            v-model="modalForm.description"
            name="description"
            rows="3"
            class="form-textarea"
            placeholder="Optional context or deliverables"
          ></textarea>
        </div>

        <div class="form-group">
          <label class="form-label" for="task-status">Status</label>
          <select id="task-status" v-model="modalForm.status" name="status" class="form-select">
            <option value="pending">Pending</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
          </select>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn btn-secondary" @click="closeModal">
            Cancel
          </button>
          <button type="submit" class="btn btn-primary" :disabled="submitting">
            {{ submitting ? 'Saving...' : 'Save task' }}
          </button>
        </div>
      </form>
    </dialog>

    <!-- Native Modal Dialog for Delete Confirmation -->
    <dialog
      ref="deleteDialogRef"
      class="modal-dialog"
      closedby="any"
      aria-labelledby="delete-modal-title"
      @close="handleDeleteDialogClose"
    >
      <div class="modal-header">
        <h1 id="delete-modal-title" class="modal-title">Delete task?</h1>
        <button
          type="button"
          class="modal-close-btn"
          aria-label="Close dialog"
          @click="closeDeleteDialog"
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18" />
            <line x1="6" y1="6" x2="18" y2="18" />
          </svg>
        </button>
      </div>

      <p class="page-subtitle" style="margin-block-end: 8px;">
        Are you sure you want to delete "{{ taskToDelete?.title }}"? This action cannot be undone.
      </p>

      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" autofocus @click="closeDeleteDialog">
          Keep task
        </button>
        <button type="button" class="btn btn-danger" :disabled="deleting" @click="confirmDelete">
          {{ deleting ? 'Deleting...' : 'Delete task' }}
        </button>
      </div>
    </dialog>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue';
import api from '@/services/api';

const tasks = ref([]);
const loading = ref(true);
const submitting = ref(false);
const deleting = ref(false);
const errorMessage = ref('');
const modalError = ref('');
const successMessage = ref('');

const activeFilter = ref('all');
const searchQuery = ref('');

const taskDialogRef = ref(null);
const deleteDialogRef = ref(null);
const titleInputRef = ref(null);

const isEditing = ref(false);
const editingTaskId = ref(null);
const taskToDelete = ref(null);

const statusTabs = [
  { value: 'all', label: 'All' },
  { value: 'pending', label: 'Pending' },
  { value: 'in_progress', label: 'In Progress' },
  { value: 'completed', label: 'Completed' },
];

const modalForm = reactive({
  title: '',
  description: '',
  status: 'pending',
});

const filteredTasks = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();
  return tasks.value.filter((task) => {
    const matchesStatus = activeFilter.value === 'all' || task.status === activeFilter.value;
    const matchesQuery =
      !query ||
      task.title.toLowerCase().includes(query) ||
      (task.description && task.description.toLowerCase().includes(query));
    return matchesStatus && matchesQuery;
  });
});

function getCountByStatus(status) {
  if (status === 'all') return tasks.value.length;
  return tasks.value.filter((t) => t.status === status).length;
}

function resetFilters() {
  activeFilter.value = 'all';
  searchQuery.value = '';
}

function formatStatus(status) {
  if (status === 'in_progress') return 'In Progress';
  if (status === 'completed') return 'Completed';
  return 'Pending';
}

function formatDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function showSuccess(msg) {
  successMessage.value = msg;
  setTimeout(() => {
    if (successMessage.value === msg) {
      successMessage.value = '';
    }
  }, 4000);
}

async function fetchTasks() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const response = await api.get('/tasks');
    tasks.value = response.data.data;
  } catch {
    errorMessage.value = 'Failed to load tasks. Please try again.';
  } finally {
    loading.value = false;
  }
}

async function openCreateModal() {
  isEditing.value = false;
  editingTaskId.value = null;
  modalError.value = '';
  modalForm.title = '';
  modalForm.description = '';
  modalForm.status = 'pending';
  taskDialogRef.value?.showModal();
  await nextTick();
  titleInputRef.value?.focus();
}

async function openEditModal(task) {
  isEditing.value = true;
  editingTaskId.value = task.id;
  modalError.value = '';
  modalForm.title = task.title;
  modalForm.description = task.description || '';
  modalForm.status = task.status;
  taskDialogRef.value?.showModal();
  await nextTick();
  titleInputRef.value?.focus();
}

function closeModal() {
  taskDialogRef.value?.close();
}

function handleTaskDialogClose() {
  if (taskDialogRef.value) {
    taskDialogRef.value.returnValue = '';
  }
}

function openDeleteDialog(task) {
  taskToDelete.value = task;
  deleteDialogRef.value?.showModal();
}

function closeDeleteDialog() {
  deleteDialogRef.value?.close();
}

function handleDeleteDialogClose() {
  if (deleteDialogRef.value) {
    deleteDialogRef.value.returnValue = '';
  }
  taskToDelete.value = null;
}

async function handleSubmit() {
  submitting.value = true;
  modalError.value = '';
  errorMessage.value = '';
  successMessage.value = '';

  try {
    if (isEditing.value) {
      const response = await api.put(`/tasks/${editingTaskId.value}`, modalForm);
      const index = tasks.value.findIndex((t) => t.id === editingTaskId.value);
      if (index !== -1) {
        tasks.value[index] = response.data.data;
      }
      showSuccess('Task updated.');
    } else {
      const response = await api.post('/tasks', modalForm);
      tasks.value.unshift(response.data.data);
      showSuccess('Task created.');
    }
    closeModal();
  } catch (error) {
    if (error.response && error.response.data && error.response.data.message) {
      modalError.value = error.response.data.message;
    } else {
      modalError.value = 'Failed to save task.';
    }
  } finally {
    submitting.value = false;
  }
}

async function toggleStatus(task) {
  const newStatus = task.status === 'completed' ? 'pending' : 'completed';
  errorMessage.value = '';
  try {
    const response = await api.put(`/tasks/${task.id}`, { status: newStatus });
    task.status = response.data.data.status;
  } catch {
    errorMessage.value = 'Failed to update task status.';
  }
}

async function confirmDelete() {
  if (!taskToDelete.value) return;
  deleting.value = true;
  errorMessage.value = '';

  try {
    const id = taskToDelete.value.id;
    await api.delete(`/tasks/${id}`);
    tasks.value = tasks.value.filter((t) => t.id !== id);
    closeDeleteDialog();
    showSuccess('Task deleted.');
  } catch {
    errorMessage.value = 'Failed to delete task.';
  } finally {
    deleting.value = false;
  }
}

// Fallback for browsers without native closedby="any" support (e.g. Safari)
function attachClosedByFallback(dialogEl) {
  if (!dialogEl || 'closedBy' in HTMLDialogElement.prototype) return () => {};

  let pressedOutside = false;
  const isOutside = (event) => {
    const rect = dialogEl.getBoundingClientRect();
    return (
      event.clientX < rect.left ||
      event.clientX > rect.right ||
      event.clientY < rect.top ||
      event.clientY > rect.bottom
    );
  };

  const onPointerDown = (event) => {
    pressedOutside = isOutside(event);
  };
  const onPointerUp = (event) => {
    if (pressedOutside && isOutside(event)) {
      dialogEl.close();
    }
  };

  dialogEl.addEventListener('pointerdown', onPointerDown);
  dialogEl.addEventListener('pointerup', onPointerUp);

  return () => {
    dialogEl.removeEventListener('pointerdown', onPointerDown);
    dialogEl.removeEventListener('pointerup', onPointerUp);
  };
}

let cleanupTaskFallback = () => {};
let cleanupDeleteFallback = () => {};

onMounted(() => {
  fetchTasks();
  cleanupTaskFallback = attachClosedByFallback(taskDialogRef.value);
  cleanupDeleteFallback = attachClosedByFallback(deleteDialogRef.value);
});

onUnmounted(() => {
  cleanupTaskFallback();
  cleanupDeleteFallback();
});
</script>
