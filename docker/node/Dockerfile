FROM node:24.8.0-bookworm-slim

ARG APP_UID=1000
ARG APP_GID=1000

RUN npm install --global pnpm@11.0.0 \
    && if [ "$(id -g node)" != "${APP_GID}" ]; then groupmod --gid "${APP_GID}" node; fi \
    && if [ "$(id -u node)" != "${APP_UID}" ]; then usermod --uid "${APP_UID}" --gid "${APP_GID}" node; fi \
    && mkdir -p /var/www/html \
    && chown -R node:node /var/www/html

WORKDIR /var/www/html
USER node

EXPOSE 5173