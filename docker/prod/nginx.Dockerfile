# Nginx de produção com a tela (SPA) já compilada dentro da imagem
FROM node:24-alpine AS frontend
WORKDIR /app/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
RUN npm run build

FROM nginx:1.27-alpine
COPY docker/prod/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=frontend /app/frontend/dist /var/www/frontend
COPY backend/public/favicon.ico backend/public/robots.txt /var/www/frontend/
