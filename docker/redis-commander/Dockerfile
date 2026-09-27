FROM node:24.8.0-bookworm-slim

ENV HOME=/home/node

RUN npm install --global redis-commander@0.9.0

WORKDIR /home/node
USER node

EXPOSE 8081

CMD ["redis-commander", "--address", "0.0.0.0", "--port", "8081"]