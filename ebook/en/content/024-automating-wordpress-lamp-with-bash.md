# Installing WordPress on a LAMP Stack

Setting up a web server by hand means running dozens of commands in the right order. A script does the same work in a few minutes, the same way every time. In this chapter you will write a script that installs WordPress on a LAMP stack (Linux, Apache, MariaDB and PHP) on a fresh Ubuntu 26.04 server.

The script uses many ideas from earlier chapters: functions, `set -euo pipefail`, input validation, parameter expansion and here-documents.

## Prerequisites

* A fresh Ubuntu 26.04 server and a user with `sudo` rights.
* A domain name, for example `example.com`, with a DNS record that points to the server's IP address. You can test without DNS by sending a `Host` header with `curl`, as shown at the end of this chapter.

## What the script does

1. Installs Apache, MariaDB, PHP and the PHP extensions WordPress needs.
2. Creates a database and a database user with a random password.
3. Downloads the latest WordPress release.
4. Writes `wp-config.php` with the database details and fresh secret keys.
5. Sets the file ownership and permissions.
6. Creates and enables an Apache virtual host for the domain.

## The script

Save this as `wp-install.sh`:

```bash
#!/bin/bash
# Install Apache, MariaDB, PHP and WordPress on Ubuntu.
# Usage: sudo ./wp-install.sh example.com

set -euo pipefail

if [[ $# -ne 1 ]]; then
    echo "Usage: $0 domain" >&2
    exit 1
fi

if [[ ! "$1" =~ ^[a-z0-9.-]+$ ]]; then
    echo "Error: '$1' is not a valid domain name" >&2
    exit 1
fi

if [[ "$EUID" -ne 0 ]]; then
    echo "Error: run this script as root or with sudo" >&2
    exit 1
fi

domain="$1"
web_root="/var/www/${domain}"
db_name="wp_${domain//[.-]/_}"
db_user="$db_name"
db_pass="$(openssl rand -hex 20)"

install_packages() {
    export DEBIAN_FRONTEND=noninteractive
    apt-get update
    apt-get install -y apache2 mariadb-server php libapache2-mod-php php-mysql \
        php-curl php-gd php-intl php-mbstring php-xml php-zip curl
    systemctl enable --now apache2 mariadb
}

create_database() {
    mysql <<EOF
CREATE DATABASE IF NOT EXISTS ${db_name} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE OR REPLACE USER '${db_user}'@'localhost' IDENTIFIED BY '${db_pass}';
GRANT ALL PRIVILEGES ON ${db_name}.* TO '${db_user}'@'localhost';
EOF
}

download_wordpress() {
    local tmp_dir
    tmp_dir="$(mktemp -d)"
    curl -fsSL https://wordpress.org/latest.tar.gz -o "${tmp_dir}/wordpress.tar.gz"
    tar -xzf "${tmp_dir}/wordpress.tar.gz" -C "$tmp_dir"
    mkdir -p "$web_root"
    cp -a "${tmp_dir}/wordpress/." "$web_root/"
    rm -rf "$tmp_dir"
}

write_wp_config() {
    local salts
    salts="$(curl -fsSL https://api.wordpress.org/secret-key/1.1/salt/)"

    cat > "${web_root}/wp-config.php" <<EOF
<?php
define( 'DB_NAME', '${db_name}' );
define( 'DB_USER', '${db_user}' );
define( 'DB_PASSWORD', '${db_pass}' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

${salts}

\$table_prefix = 'wp_';

define( 'WP_DEBUG', false );
define( 'FS_METHOD', 'direct' );

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
EOF
}

set_permissions() {
    chown -R www-data:www-data "$web_root"
    find "$web_root" -type d -exec chmod 755 {} +
    find "$web_root" -type f -exec chmod 644 {} +
    chmod 640 "${web_root}/wp-config.php"
}

create_virtual_host() {
    cat > "/etc/apache2/sites-available/${domain}.conf" <<EOF
<VirtualHost *:80>
    ServerName ${domain}
    ServerAlias www.${domain}
    DocumentRoot ${web_root}

    <Directory ${web_root}>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/${domain}-error.log
    CustomLog \${APACHE_LOG_DIR}/${domain}-access.log combined
</VirtualHost>
EOF

    a2enmod rewrite
    a2ensite "$domain"
    a2dissite 000-default
    apache2ctl configtest
    systemctl restart apache2
}

main() {
    install_packages
    create_database
    download_wordpress
    write_wp_config
    set_permissions
    create_virtual_host
    echo "WordPress is ready. Open http://${domain} to finish the setup."
}

main
```

## How it works

**Safety settings and input.** `set -euo pipefail` stops the script at the first failed command, at the first use of an unset variable, and when any command in a pipeline fails. The domain comes from the first argument. The regular expression allows only lowercase letters, digits, dots and dashes. This blocks typos and also keeps unsafe characters out of the SQL and the Apache configuration, where the domain is used later.

**Database names.** `${domain//[.-]/_}` replaces every dot and dash with an underscore, so `example.com` becomes the database and user name `wp_example_com`. The password comes from `openssl rand -hex 20`, which gives 40 random hex characters. You never have to type or remember it, because it is stored in `wp-config.php`.

**Installing packages.** `DEBIAN_FRONTEND=noninteractive` stops `apt-get` from asking questions. `systemctl enable --now` starts Apache and MariaDB and makes them start again after a reboot. On Ubuntu, the MariaDB `root` user logs in through the system `root` account (socket authentication), so the script can run `mysql` without a password. Recent MariaDB versions no longer create the anonymous users and test database that `mysql_secure_installation` used to remove.

**Creating the database.** The SQL statements are passed to `mysql` with a here-document. `CREATE DATABASE IF NOT EXISTS` and `CREATE OR REPLACE USER` make the script safe to run more than once: a second run keeps the database and sets a new password for the user.

**Downloading WordPress.** The archive goes into a temporary directory made by `mktemp -d`. The `-f` flag makes `curl` fail on HTTP errors, so `set -e` stops the script instead of extracting an error page.

**Writing wp-config.php.** Instead of copying `wp-config-sample.php` and changing it with `sed`, the script writes the whole file with a here-document. The secret keys come from the WordPress API, which returns eight ready-made `define()` lines. Because the delimiter `EOF` is not quoted, Bash expands `${db_name}`, `${db_pass}` and `${salts}`. The PHP variable `$table_prefix` must stay as it is, so its `$` is escaped with a backslash. `FS_METHOD` set to `direct` lets WordPress install plugins and updates without asking for FTP details.

**Permissions.** The web server user `www-data` owns the files so WordPress can update itself. Directories get `755`, files `644`, and `wp-config.php` gets `640` because it contains the database password.

**Virtual host.** Another here-document writes the Apache configuration. `\${APACHE_LOG_DIR}` is escaped because Apache, not Bash, should read that variable. `AllowOverride All` lets WordPress use `.htaccess` for pretty permalinks, which also need the `rewrite` module. `apache2ctl configtest` checks the configuration before the restart, so a mistake stops the script and does not take the web server down.

## Running the script

```bash
chmod +x wp-install.sh
sudo ./wp-install.sh example.com
```

After the package installation output, the end looks like this:

```text
...
Enabling module rewrite.
...
Enabling site example.com.
...
Site 000-default disabled.
...
Syntax OK
WordPress is ready. Open http://example.com to finish the setup.
```

If DNS for the domain is not set up yet, you can still check the site from the server with `curl` and a `Host` header. WordPress redirects every page to its installer until the setup is done:

```bash
curl -sI -H "Host: example.com" http://localhost/ | grep -E "HTTP|Location"
curl -s -H "Host: example.com" http://localhost/wp-admin/install.php | grep -o "<title>.*</title>"
```

```text
HTTP/1.1 302 Found
Location: http://example.com/wp-admin/install.php
<title>WordPress &rsaquo; Installation</title>
```

Open `http://example.com` in your browser to choose the site title and create the admin account.

## Optional: firewall

If you use `ufw`, allow SSH before you enable it, so you do not lock yourself out:

```bash
sudo ufw allow ssh
sudo ufw allow "Apache Full"
sudo ufw --force enable
```

`Apache Full` opens ports 80 and 443.

## HTTPS with Let's Encrypt

Once DNS points to the server, get a free TLS certificate with [Certbot](https://certbot.eff.org/). The Apache plugin finds the virtual host by its `ServerName`, adds the HTTPS configuration and sets up automatic renewal:

```bash
sudo apt-get install -y certbot python3-certbot-apache
sudo certbot --apache -d example.com -d www.example.com
```

## Summary

* Functions split a long installation into steps that are easy to read and change.
* Here-documents write SQL, PHP and Apache files in one block, without long chains of `echo` or `sed`.
* `IF NOT EXISTS`, `CREATE OR REPLACE` and `mkdir -p` let you run the script again without errors.

For all `wp-config.php` settings, see the [WordPress documentation](https://developer.wordpress.org/advanced-administration/wordpress/wp-config/). The next chapter lists common Bash errors and how to fix them.
