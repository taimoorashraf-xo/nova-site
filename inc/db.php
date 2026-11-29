<?php
// Single place that owns the database connection.
// Swapping to MySQL later just means changing the DSN line below
// and the AUTOINCREMENT keyword in schema.sql (see README).

function get_db() {
    static $db;
    if ($db) return $db;

    $path = __DIR__ . '/../data/shop.sqlite';
    $fresh = !file_exists($path);

    $db = new PDO('sqlite:' . $path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');

    $db->exec("CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        slug TEXT UNIQUE NOT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
        name TEXT NOT NULL,
        description TEXT,
        price REAL NOT NULL,
        letter TEXT NOT NULL DEFAULT 'N',
        tone INTEGER NOT NULL DEFAULT 1,
        stock INTEGER NOT NULL DEFAULT 0,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS customers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        phone TEXT,
        address TEXT,
        city TEXT,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_id INTEGER REFERENCES customers(id) ON DELETE CASCADE,
        status TEXT NOT NULL DEFAULT 'pending',
        total REAL NOT NULL,
        shipping_name TEXT,
        shipping_address TEXT,
        shipping_city TEXT,
        shipping_phone TEXT,
        payment_method TEXT,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER REFERENCES orders(id) ON DELETE CASCADE,
        product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
        product_name TEXT NOT NULL,
        price REAL NOT NULL,
        quantity INTEGER NOT NULL
    )");

    if ($fresh) seed_db($db);

    return $db;
}

function seed_db(PDO $db) {
    $db->exec("INSERT INTO admins (name, email, password) VALUES
        ('Taimoor Ashraf', 'admin@nova.com', '" . password_hash('admin123', PASSWORD_DEFAULT) . "')");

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

    $stmt = $db->prepare("INSERT INTO customers (name, email, password, phone, city) VALUES (?,?,?,?,?)");
    $stmt->execute(['Ali Khan', 'ali@mail.test', password_hash('password123', PASSWORD_DEFAULT), '03001112222', 'Lahore']);
}
