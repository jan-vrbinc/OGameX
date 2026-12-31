FROM php:8.5.12-fpm

# Copy composer.lock and composer.json
COPY composer.lock composer.json /var/www/

# Set working directory
WORKDIR /var/www

# Install dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    libonig-dev \
    mariadb-client \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    locales \
    zip \
    jpegoptim optipng pngquant gifsicle \
    vim \
    libzip-dev \
    unzip \
    git \
    curl \
    dos2unix \
    pkg-config \
    libffi-dev \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install extensions
RUN docker-php-ext-install ffi pdo_mysql mbstring zip exif pcntl && \
    docker-php-ext-configure gd --with-freetype=/usr/include/ --with-jpeg=/usr/include/ && \
    docker-php-ext-install gd

# Install composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Setup Rust/Cargo before copying app code so PHP edits do not invalidate this layer
ENV PATH="/root/.cargo/bin:${PATH}"
RUN curl https://sh.rustup.rs -sSf | sh -s -- -y && \
    echo 'source $HOME/.cargo/env' >> ~/.bashrc

# Enable OPcache and FPM tuning for production builds (OPCACHE_ENABLE=1)
ARG OPCACHE_ENABLE=0
RUN if [ "$OPCACHE_ENABLE" = "1" ]; then \
    { \
        echo 'opcache.memory_consumption=256'; \
        echo 'opcache.interned_strings_buffer=32'; \
        echo 'opcache.max_accelerated_files=20000'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.enable_cli=1'; \
        echo 'opcache.enable=1'; \
    } > /usr/local/etc/php/conf.d/opcache-recommended.ini \
;fi

# Pre-install Composer vendor deps and compile Rust FFI libs for production builds
# (kept before COPY . so app code edits reuse cached dependency and Rust layers)
COPY rust /var/www/rust
RUN if [ "$OPCACHE_ENABLE" = "1" ]; then \
    composer install --no-dev --optimize-autoloader --no-scripts --no-interaction && \
    cargo build --manifest-path=rust/Cargo.toml --release && \
    mkdir -p /var/www/rust-libs-dist && \
    cp rust/target/release/libbattle_engine_ffi.so /var/www/rust-libs-dist/ && \
    if [ -f rust/target/release/libtest_ffi.so ]; then cp rust/target/release/libtest_ffi.so /var/www/rust-libs-dist/; fi \
;fi

# Copy application source
COPY . /var/www/

# Copy entry point, convert line endings and set permissions
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN dos2unix /usr/local/bin/entrypoint && \
    chmod +x /usr/local/bin/entrypoint

# Finalize baked production image (autoloader, FPM pool, dist snapshots, permissions)
RUN if [ "$OPCACHE_ENABLE" = "1" ]; then \
    cp /var/www/php/zz-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-fpm-pool.conf && \
    composer dump-autoload --no-dev --optimize --no-interaction && \
    rm -rf /var/www/public-dist /var/www/storage-dist && \
    cp -a /var/www/public /var/www/public-dist && \
    cp -a /var/www/storage /var/www/storage-dist && \
    mkdir -p /var/www/storage/framework/cache/data /var/www/storage/framework/sessions /var/www/storage/framework/views /var/www/storage/logs /var/www/storage/rust-libs /var/www/storage/app/public /var/www/bootstrap/cache && \
    chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache && \
    touch /var/www/.baked-prod \
;fi

# Run entrypoint
CMD ["/usr/local/bin/entrypoint"]
