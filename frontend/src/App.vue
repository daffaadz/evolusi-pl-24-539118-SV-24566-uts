<template>
  <div id="app-shell">
    <a href="#main-content" class="skip-link visually-hidden">Skip to main content</a>

    <header class="navbar">
      <div class="navbar-inner">
        <router-link to="/" class="navbar-brand">
          <span class="navbar-brand-mark" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 11l3 3L22 4" />
              <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
            </svg>
          </span>
          <span>Task Manager</span>
        </router-link>

        <nav aria-label="Account navigation">
          <div v-if="isAuthenticated" class="navbar-user">
            <span class="navbar-email">{{ userEmail }}</span>
            <button type="button" class="btn btn-secondary btn-sm" @click="handleLogout">
              Sign out
            </button>
          </div>

          <div v-else class="navbar-user">
            <router-link to="/login" class="btn btn-ghost btn-sm">
              Sign in
            </router-link>
            <router-link to="/register" class="btn btn-primary btn-sm">
              Create account
            </router-link>
          </div>
        </nav>
      </div>
    </header>

    <main class="main-content">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/services/api';

const route = useRoute();
const router = useRouter();

const isAuthenticated = computed(() => {
  void route.fullPath;
  return !!localStorage.getItem('auth_token');
});

const userEmail = computed(() => {
  void route.fullPath;
  const user = localStorage.getItem('auth_user');
  if (user) {
    try {
      return JSON.parse(user).email;
    } catch {
      return '';
    }
  }
  return '';
});

async function handleLogout() {
  try {
    await api.post('/logout');
  } catch {
    // Ignore error if token is already expired
  } finally {
    localStorage.removeItem('auth_token');
    localStorage.removeItem('auth_user');
    router.push('/login');
  }
}
</script>
