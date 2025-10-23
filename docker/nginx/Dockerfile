FROM nginx:1.25-alpine

# Copy nginx config and application code into the image so nginx can serve static assets
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY . /var/www/html
RUN chown -R nginx:nginx /var/www/html || true

EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
