FROM php:8.3-cli-alpine

# Install system dependencies and PHP extensions required for SQLite, cURL, JSON
RUN apk add --no-cache \
    sqlite-dev \
    libcurl \
    curl-dev \
    git \
    unzip \
    && docker-php-ext-install pdo pdo_sqlite curl

# Copy Composer binary from official Composer image
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app

# Copy composer.json first to leverage Docker layer caching
COPY composer.json ./

# Install dependencies inside the container image during build
RUN composer install --no-interaction --optimize-autoloader

# Copy the rest of the application files
COPY . .

# Expose HTTP port
EXPOSE 8000

# Start PHP built-in server targeting public/
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
