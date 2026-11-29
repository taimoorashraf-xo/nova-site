<?php
// Single place that owns the database connection.
// The schema is created on first run; no default administrator or customer
// accounts are seeded. Create the first admin at admin/setup.php.

function get_db() {
    static $db;
    if ($db) return $db;

    $customPath = getenv('NOVA_DB_PATH');
    $defaultDir = __DIR__ . '/../data';
    $path = ($customPath !== false && $customPath !== '')
        ? $customPath
        : $defaultDir . '/shop.sqlite';

    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        error_log('[NOVA] Database directory is missing or not writable: ' . $dir);
        throw new RuntimeException('The store database is not available.');
    }

    $fresh = !file_exists($path);

    try {
        $conn = new PDO('sqlite:' . $path);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $conn->exec('PRAGMA foreign_keys = ON');
        $conn->exec('PRAGMA busy_timeout = 5000');
        $conn->exec('PRAGMA journal_mode = WAL');
        $conn->exec('PRAGMA synchronous = NORMAL');

        $conn->exec("CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL
        )");

        $conn->exec("CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
            name TEXT NOT NULL,
            description TEXT,
            price REAL NOT NULL CHECK (price >= 0),
            letter TEXT NOT NULL DEFAULT 'N',
            tone INTEGER NOT NULL DEFAULT 1,
            stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
            image TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");

        $conn->exec("CREATE TABLE IF NOT EXISTS customers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            phone TEXT,
            address TEXT,
            city TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");

        $conn->exec("CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL
        )");

        $conn->exec("CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER REFERENCES customers(id) ON DELETE CASCADE,
            status TEXT NOT NULL DEFAULT 'pending',
            total REAL NOT NULL CHECK (total >= 0),
            shipping_name TEXT,
            shipping_address TEXT,
            shipping_city TEXT,
            shipping_phone TEXT,
            payment_method TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");

        $conn->exec("CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER REFERENCES orders(id) ON DELETE CASCADE,
            product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
            product_name TEXT NOT NULL,
            price REAL NOT NULL CHECK (price >= 0),
            quantity INTEGER NOT NULL CHECK (quantity > 0)
        )");

        // Indexes for the lookups the app performs most often.
        $conn->exec("CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id)");
        $conn->exec("CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders(customer_id)");
        $conn->exec("CREATE INDEX IF NOT EXISTS idx_order_items_order ON order_items(order_id)");

        // Additive schema changes for databases created by older releases.
        migrate_schema($conn);

        if ($fresh) {
            seed_db($conn);
        }

        $db = $conn;
    } catch (Throwable $e) {
        error_log('[NOVA] Database initialisation failed: ' . $e->getMessage());
        throw new RuntimeException('The store database is not available.');
    }

    return $db;
}

function seed_db(PDO $db) {
    $db->exec('BEGIN IMMEDIATE');
    try {
        // Guard against two first requests seeding at the same time.
        $existing = (int) $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        if ($existing > 0) {
            $db->exec('COMMIT');
            return;
        }

        $cats = ['Hoodies' => 'hoodies', 'T-Shirts' => 'tshirts', 'Outerwear' => 'outerwear', 'Accessories' => 'accessories'];
        $catIds = [];
        $stmt = $db->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        foreach ($cats as $name => $slug) {
            $stmt->execute([$name, $slug]);
            $catIds[$name] = $db->lastInsertId();
        }

        $products = [
            ['Orbit Hoodie', 'Hoodies', 'A heavyweight everyday hoodie with a relaxed silhouette and minimal NOVA branding.', 6500, 'O', 1, 12],
            ['Signal Tee', 'T-Shirts', 'A structured heavyweight tee made for clean everyday outfits.', 3200, 'S', 2, 20],
            ['Frame Jacket', 'Outerwear', 'A versatile utility jacket with a clean profile and functional storage.', 9800, 'F', 3, 5],
            ['NOVA Cap', 'Accessories', 'An understated six-panel cap with embroidered NOVA lettering.', 2200, 'N', 4, 25],
            ['Afterdark Hoodie', 'Hoodies', 'A deep-tone heavyweight hoodie with dropped shoulders.', 6900, 'A', 5, 0],
            ['Mono Tee', 'T-Shirts', 'A minimal everyday tee with a boxy shape and tonal branding.', 3000, 'M', 6, 18],
            ['Transit Overshirt', 'Outerwear', 'A lightweight overshirt for transitional weather and layered styling.', 7600, 'T', 7, 8],
            ['Utility Tote', 'Accessories', 'A durable carry-all tote finished with a graphic NOVA mark.', 2800, 'U', 8, 15],
        ];
        $stmt = $db->prepare("INSERT INTO products (category_id, name, description, price, letter, tone, stock) VALUES (?,?,?,?,?,?,?)");
        foreach ($products as $p) {
            $stmt->execute([$catIds[$p[1]], $p[0], $p[2], $p[3], $p[4], $p[5], $p[6]]);
        }

        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}

/**
 * Incremental, additive schema migrations.
 *
 * Every version runs at most once and is recorded in schema_migrations.
 * Migrations must be safe on a database that already holds production rows:
 * they only add nullable columns, never rewrite or drop data, and each runs
 * in its own transaction so a failure leaves the schema untouched.
 */
function migrate_schema(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        version INTEGER PRIMARY KEY,
        applied_at TEXT NOT NULL
    )");

    $applied = array_map('intval', $db->query("SELECT version FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN));

    $migrations = [
        1 => 'migrate_products_image',
    ];

    foreach ($migrations as $version => $function) {
        if (in_array($version, $applied, true)) {
            continue;
        }
        try {
            $db->beginTransaction();
            $function($db);
            $db->prepare("INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)")
                ->execute([$version, gmdate('Y-m-d H:i:s')]);
            $db->commit();
        } catch (Throwable $ex) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('[NOVA] Migration ' . $version . ' failed: ' . $ex->getMessage());
            throw $ex;
        }
    }
}

/** Version 1: optional product image path, relative to the project root. */
function migrate_products_image(PDO $db): void {
    foreach ($db->query("PRAGMA table_info(products)")->fetchAll() as $column) {
        if (($column['name'] ?? '') === 'image') {
            return;
        }
    }

    try {
        $db->exec("ALTER TABLE products ADD COLUMN image TEXT");
    } catch (PDOException $ex) {
        // A concurrent request may have added it between the check and here.
        foreach ($db->query("PRAGMA table_info(products)")->fetchAll() as $column) {
            if (($column['name'] ?? '') === 'image') {
                return;
            }
        }
        throw $ex;
    }
}
