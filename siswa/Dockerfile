# Tahap Build
FROM node:18-alpine as build-stage
WORKDIR /app

# Copy file dependency
COPY package*.json ./
RUN npm install

# Copy seluruh source code
COPY . .

# Eksekusi build menggunakan Vue CLI (sesuai package.json)
RUN npm run build

# Tahap Produksi dengan Nginx
FROM nginx:stable-alpine
COPY nginx.conf /etc/nginx/conf.d/default.conf
# Vue CLI secara default menghasilkan output di folder /app/dist
COPY --from=build-stage /app/dist /usr/share/nginx/html

EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
