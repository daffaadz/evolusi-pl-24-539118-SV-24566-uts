<template>
  <div class="auth-wrapper">
    <section class="auth-container" aria-labelledby="main-content">
      <div class="auth-header">
        <h1 id="main-content" tabindex="-1" class="auth-title">Create your account</h1>
        <p class="auth-subtitle">Start organizing your tasks in one focused workspace.</p>
      </div>

      <div v-if="errorMessage" class="alert alert-error" role="alert">
        {{ errorMessage }}
      </div>

      <form @submit.prevent="handleRegister">
        <div class="form-group">
          <label class="form-label" for="name">Full name</label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            name="name"
            class="form-input"
            placeholder="Your full name"
            autocomplete="name"
            enterkeyhint="next"
            required
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="email">Email address</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            name="email"
            class="form-input"
            placeholder="name@example.com"
            autocomplete="username"
            spellcheck="false"
            autocapitalize="none"
            enterkeyhint="next"
            required
          />
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <span id="password-hint" class="form-hint">Minimum 8 characters.</span>
          <div class="input-password-wrap">
            <input
              id="password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              name="password"
              class="form-input"
              placeholder="Create a password"
              autocomplete="new-password"
              aria-describedby="password-hint"
              enterkeyhint="next"
              minlength="8"
              required
            />
            <button
              type="button"
              class="password-toggle"
              :aria-pressed="showPassword ? 'true' : 'false'"
              :aria-label="showPassword ? 'Hide password' : 'Show password'"
              @click="showPassword = !showPassword"
            >
              <svg v-if="!showPassword" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
              <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                <line x1="1" y1="1" x2="23" y2="23" />
              </svg>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="password_confirmation">Confirm password</label>
          <input
            id="password_confirmation"
            v-model="form.password_confirmation"
            :type="showPassword ? 'text' : 'password'"
            name="password_confirmation"
            class="form-input"
            placeholder="Repeat your password"
            autocomplete="new-password"
            enterkeyhint="done"
            minlength="8"
            required
          />
        </div>

        <button type="submit" class="btn btn-primary btn-full" :disabled="loading">
          {{ loading ? 'Creating account...' : 'Create account' }}
        </button>
      </form>

      <div class="auth-footer">
        Already have an account?
        <router-link to="/login">Sign in</router-link>
      </div>
    </section>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/services/api';

const router = useRouter();
const loading = ref(false);
const showPassword = ref(false);
const errorMessage = ref('');

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
});

async function handleRegister() {
  loading.value = true;
  errorMessage.value = '';

  try {
    const response = await api.post('/register', form);
    localStorage.setItem('auth_token', response.data.access_token);
    localStorage.setItem('auth_user', JSON.stringify(response.data.user));
    router.push('/tasks');
  } catch (error) {
    if (error.response && error.response.data) {
      if (error.response.data.errors) {
        const errorList = Object.values(error.response.data.errors).flat();
        errorMessage.value = errorList.join(', ');
      } else if (error.response.data.message) {
        errorMessage.value = error.response.data.message;
      }
    } else {
      errorMessage.value = 'Unable to create account. Please try again.';
    }
  } finally {
    loading.value = false;
  }
}
</script>
