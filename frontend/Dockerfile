# ==============================================================================
# STAGE 1: BUILDER
# Build production Vue 3 assets using pinned Alpine Node.js image
# ==============================================================================
FROM node:22.14.0-alpine AS builder

WORKDIR /app

# Copy dependency definition files first for optimal layer caching
COPY package.json package-lock.json ./

RUN npm ci

# Copy frontend source files (filtered by .dockerignore)
COPY . .

# Pass build argument for API base URL (defaults to /api for reverse proxy)
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL

# Build Vite production bundle into /app/dist
RUN npm run build


# ==============================================================================
# STAGE 2: RUNTIME
# Pinned lightweight unprivileged Nginx running strictly as non-root user nginx
# ==============================================================================
FROM nginxinc/nginx-unprivileged:1.27.4-alpine AS runtime

# Patch Alpine OS packages as root before switching permanently to non-root nginx user
USER root
RUN apk upgrade --no-cache && rm -rf /var/cache/apk/*

# Copy custom Nginx configuration and reusable security headers with non-root ownership
COPY --chown=nginx:nginx security-headers.conf /etc/nginx/security-headers.conf
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

# Copy compiled static assets from builder stage with non-root ownership
COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html

# Run container process as non-root user
USER nginx

EXPOSE 8080

HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -q --spider http://127.0.0.1:8080/ || exit 1

CMD ["nginx", "-g", "daemon off;"]
