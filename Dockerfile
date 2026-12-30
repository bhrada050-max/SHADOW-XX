FROM php:8.3-cli
RUN docker-php-ext-install mysqli pdo_mysql
WORKDIR /app
COPY . .
EXPOSE 3000
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-3000} -t public"]
