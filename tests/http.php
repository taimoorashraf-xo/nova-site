<?php
// End-to-end HTTP suite: drives the real application through the built-in
// server started by tests/run.php, using separate cookie jars per visitor.

declare(strict_types=1);

$guest = new Http(TEST_BASE, TEST_RUN_DIR . '/jar-guest.txt');
$alice = new Http(TEST_BASE, TEST_RUN_DIR . '/jar-alice.txt');
$bob = new Http(TEST_BASE, TEST_RUN_DIR . '/jar-bob.txt');
$admin = new Http(TEST_BASE, TEST_RUN_DIR . '/jar-admin.txt');

// ---------- storefront browsing ----------
$r = $guest->get('/');
$runner->same(200, $r['status'], 'home page responds');
$runner->contains($r['body'], 'Featured pieces', 'home page lists featured products');

// ---------- response hardening ----------
$runner->same('nosniff', $r['headers']['x-content-type-options'] ?? '', 'nosniff header is sent');
$runner->same('SAMEORIGIN', $r['headers']['x-frame-options'] ?? '', 'frame protection header is sent');
$runner->contains($r['headers']['referrer-policy'] ?? '', 'strict-origin', 'referrer policy is sent');
$runner->check(($r['headers']['content-security-policy'] ?? '') !== '', 'content security policy is sent');
$sessionCookie = $r['headers']['set-cookie'] ?? '';
$runner->check(stripos($sessionCookie, 'httponly') !== false, 'session cookie is HttpOnly');
$runner->check(stripos($sessionCookie, 'samesite=lax') !== false, 'session cookie is SameSite=Lax');

$r = $guest->get('/products.php');
$runner->same(200, $r['status'], 'product listing responds');
$runner->contains($r['body'], 'Orbit Hoodie', 'product listing shows products');

$r = $guest->get('/products.php?q=hoodie');
$runner->contains($r['body'], 'Orbit Hoodie', 'search matches a product name');
$runner->missing($r['body'], 'NOVA Cap', 'search excludes non-matching products');

$r = $guest->get('/products.php?category=1');
$runner->contains($r['body'], 'Orbit Hoodie', 'category filter keeps matching products');
$runner->missing($r['body'], 'Signal Tee', 'category filter excludes other categories');

// ---------- categories, search and sorting ----------
$r = $guest->get('/products.php');
$runner->contains($r['body'], 'category.php?slug=hoodies', 'listing links to category pages');

$r = $guest->get('/category.php?slug=hoodies');
$runner->same(200, $r['status'], 'category landing page responds');
$runner->contains($r['body'], 'COLLECTION', 'category page renders its heading');
$runner->contains($r['body'], 'Orbit Hoodie', 'category page lists its products');
$runner->missing($r['body'], 'Signal Tee', 'category page excludes other categories');
$runner->contains($r['body'], 'category.php?slug=hoodies"', 'category page marks the active chip');

$r = $guest->get('/category.php?slug=does-not-exist');
$runner->same(404, $r['status'], 'unknown category returns not found');
$runner->contains($r['body'], 'Category not found', 'unknown category shows a friendly page');

$r = $guest->get('/product.php?id=1');
$runner->contains($r['body'], 'category.php?slug=hoodies', 'product page links to its category');

$r = $guest->get('/products.php?q=heavyweight');
$runner->contains($r['body'], 'Orbit Hoodie', 'search matches a description');

$r = $guest->get('/products.php?q=Outerwear');
$runner->contains($r['body'], 'Frame Jacket', 'search matches a category name');
$runner->missing($r['body'], 'Signal Tee', 'category-name search filters out other products');

$r = $guest->get('/products.php?sort=price_asc');
$runner->check(
    strpos($r['body'], 'NOVA Cap') !== false && strpos($r['body'], 'Frame Jacket') !== false
        && strpos($r['body'], 'NOVA Cap') < strpos($r['body'], 'Frame Jacket'),
    'sort price_asc lists cheaper products first'
);

$r = $guest->get('/products.php?sort=price_desc');
$runner->check(
    strpos($r['body'], 'Frame Jacket') !== false && strpos($r['body'], 'NOVA Cap') !== false
        && strpos($r['body'], 'Frame Jacket') < strpos($r['body'], 'NOVA Cap'),
    'sort price_desc lists dearer products first'
);

$r = $guest->get('/products.php?sort=name');
$runner->check(
    strpos($r['body'], 'Afterdark Hoodie') < strpos($r['body'], 'Orbit Hoodie'),
    'sort name orders products alphabetically'
);

$r = $guest->get('/products.php?sort=bogus');
$runner->same(200, $r['status'], 'unknown sort value falls back safely');

$r = $guest->get('/product.php?id=1');
$runner->same(200, $r['status'], 'product page responds');
$runner->contains($r['body'], 'Rs 6,500', 'product page shows the price');
$runner->contains($r['body'], 'Add to cart', 'product page offers add to cart');

$r = $guest->get('/product.php?id=99999', false);
$runner->same(302, $r['status'], 'unknown product redirects');

// ---------- cart ----------
$r = $guest->get('/product.php?id=1');
$csrf = Http::csrf($r['body']);
$runner->check($csrf !== '', 'product form carries a CSRF token');

$r = $guest->post('/product.php?id=1', ['csrf_token' => $csrf, 'qty' => 2], false);
$runner->same(302, $r['status'], 'adding to cart redirects');

$r = $guest->get('/cart.php');
$runner->contains($r['body'], 'Orbit Hoodie', 'cart shows the added product');
$runner->contains($r['body'], 'Rs 13,000', 'cart total is quantity times price');

$csrf = Http::csrf($r['body']);
$guest->post('/cart.php', ['csrf_token' => $csrf, 'qty' => [1 => 1]]);
$r = $guest->get('/cart.php');
$runner->contains($r['body'], 'Rs 6,500', 'updating the quantity updates the total');

$csrf = Http::csrf($r['body']);
$guest->post('/cart.php', ['csrf_token' => $csrf, 'remove' => 1]);
$r = $guest->get('/cart.php');
$runner->contains($r['body'], 'Your cart is empty', 'removing the last item empties the cart');

$r = $guest->get('/checkout.php', false);
$runner->same(302, $r['status'], 'guest checkout redirects');
$runner->contains($r['location'], 'login.php', 'guest checkout redirects to login');

// ---------- registration ----------
$r = $alice->get('/signup.php');
$csrf = Http::csrf($r['body']);
$r = $alice->post('/signup.php', [
    'csrf_token' => $csrf,
    'name' => 'Alice Tester',
    'email' => TEST_CUSTOMER_EMAIL,
    'phone' => '03001112222',
    'address' => '7 Start Street',
    'city' => 'Islamabad',
    'password' => TEST_CUSTOMER_PASSWORD,
    'password_confirm' => TEST_CUSTOMER_PASSWORD,
], false);
$runner->same(302, $r['status'], 'valid signup redirects');

$r = $alice->get('/account.php');
$runner->same(200, $r['status'], 'account page responds after signup');
$runner->contains($r['body'], 'Islamabad', 'signup stores the city');
$runner->contains($r['body'], '03001112222', 'signup stores the phone number');

$r = $alice->get('/');
$runner->contains($r['body'], 'Logout', 'signed-in visitor sees a logout link');

$r = $alice->get('/signup.php', false);
$runner->same(302, $r['status'], 'signed-in visitor is redirected away from signup');

// duplicate and weak-password validation
$r = $bob->get('/signup.php');
$csrf = Http::csrf($r['body']);
$r = $bob->post('/signup.php', [
    'csrf_token' => $csrf,
    'name' => 'Bob Tester',
    'email' => TEST_CUSTOMER_EMAIL,
    'password' => 'anotherpassword',
    'password_confirm' => 'anotherpassword',
]);
$runner->contains($r['body'], 'already exists', 'duplicate email is rejected');

$r = $bob->get('/signup.php');
$csrf = Http::csrf($r['body']);
$r = $bob->post('/signup.php', [
    'csrf_token' => $csrf,
    'name' => 'Bob Tester',
    'email' => 'short@example.test',
    'password' => 'short',
    'password_confirm' => 'short',
]);
$runner->contains($r['body'], 'at least 8', 'short password is rejected');

$r = $bob->get('/signup.php');
$csrf = Http::csrf($r['body']);
$r = $bob->post('/signup.php', [
    'csrf_token' => $csrf,
    'name' => 'Bob Tester',
    'email' => TEST_CUSTOMER2_EMAIL,
    'password' => TEST_CUSTOMER_PASSWORD,
    'password_confirm' => TEST_CUSTOMER_PASSWORD,
], false);
$runner->same(302, $r['status'], 'second customer can register');

$r = $bob->get('/account.php');
$runner->same(200, $r['status'], 'second customer can open their account page');
$runner->contains($r['body'], 'Bob Tester', 'account page shows the signed-in customer');

$csrf = Http::csrf($r['body']);
$r = $bob->post('/account.php', [
    'csrf_token' => $csrf,
    'form' => 'profile',
    'name' => 'Bob Tester',
    'email' => TEST_CUSTOMER_EMAIL,
    'phone' => '',
    'address' => '',
    'city' => '',
]);
$runner->contains($r['body'], 'already uses that email', 'account update refuses another customer’s email');

// ---------- checkout ----------
$r = $alice->get('/product.php?id=1');
$csrf = Http::csrf($r['body']);
$alice->post('/product.php?id=1', ['csrf_token' => $csrf, 'qty' => 1]);

$r = $alice->get('/checkout.php');
$runner->same(200, $r['status'], 'checkout page responds for a signed-in customer');
$runner->contains($r['body'], 'Cash on delivery', 'checkout keeps the COD payment option');
$runner->contains($r['body'], 'Order summary', 'checkout shows an order summary');
$runner->contains($r['body'], 'Orbit Hoodie', 'summary lists the ordered product');
$runner->contains($r['body'], 'Rs 6,500', 'summary shows the line total');
$runner->contains($r['body'], 'Online payment is not available', 'checkout states that online payment is unavailable');
$csrf = Http::csrf($r['body']);

$r = $alice->post('/checkout.php', [
    'csrf_token' => $csrf,
    'name' => 'Alice Tester',
    'address' => '12 Audit Lane',
    'city' => 'Lahore',
    'phone' => '03001234567',
    'payment' => 'cod',
], false);
$runner->same(302, $r['status'], 'placing an order redirects');
$runner->contains($r['location'], 'orders.php', 'order redirects to order history');

$r = $alice->get('/orders.php');
$runner->contains($r['body'], 'Order #', 'order history lists the new order');

$r = $alice->get('/orders.php?placed=1');
$runner->contains($r['body'], 'Order placed', 'order history confirms the order');

$r = $alice->get('/product.php?id=1');
$runner->contains($r['body'], '11 in stock', 'checkout deducted stock');

$r = $alice->get('/account.php');
$runner->contains($r['body'], '12 Audit Lane', 'checkout saves the shipping address');
$runner->contains($r['body'], 'Lahore', 'checkout saves the shipping city');
$runner->contains($r['body'], '03001234567', 'checkout saves the phone number');
$csrf = Http::csrf($r['body']);

$r = $alice->post('/account.php', [
    'csrf_token' => $csrf,
    'form' => 'profile',
    'name' => 'Alice Verified',
    'email' => TEST_CUSTOMER_EMAIL,
    'phone' => '03009998888',
    'address' => '99 Verified Road',
    'city' => 'Karachi',
], false);
$runner->same(302, $r['status'], 'customer can update profile details');

$r = $alice->get('/account.php');
$runner->contains($r['body'], 'Alice Verified', 'updated name is shown');
$runner->contains($r['body'], '99 Verified Road', 'updated address is shown');
$runner->contains($r['body'], 'Karachi', 'updated city is shown');
$csrf = Http::csrf($r['body']);

$r = $alice->post('/account.php', [
    'csrf_token' => $csrf,
    'form' => 'password',
    'current_password' => 'not-the-password',
    'password' => 'NewCustomerPass1',
    'password_confirm' => 'NewCustomerPass1',
]);
$runner->contains($r['body'], 'current password is incorrect', 'password change verifies the current password');

$csrf = Http::csrf($r['body']);
$r = $alice->post('/account.php', [
    'csrf_token' => $csrf,
    'form' => 'password',
    'current_password' => TEST_CUSTOMER_PASSWORD,
    'password' => 'NewCustomerPass1',
    'password_confirm' => 'NewCustomerPass1',
], false);
$runner->same(302, $r['status'], 'password change redirects on success');
$r = $alice->get('/account.php');
$runner->contains($r['body'], 'password has been updated', 'password change confirms success');

$relogin = new Http(TEST_BASE, TEST_RUN_DIR . '/jar-relogin.txt');
$r = $relogin->get('/login.php');
$csrf = Http::csrf($r['body']);
$r = $relogin->post('/login.php', [
    'csrf_token' => $csrf,
    'email' => TEST_CUSTOMER_EMAIL,
    'password' => 'NewCustomerPass1',
], false);
$runner->same(302, $r['status'], 'customer can log in with the new password');

$r = $guest->get('/account.php', false);
$runner->same(302, $r['status'], 'account page requires a signed-in customer');

// ---------- customer order details ----------
$r = $alice->get('/orders.php');
$runner->check(preg_match('/order\.php\?id=(\d+)/', $r['body'], $m) === 1, 'order history links to order details');
$customerOrderId = (int) ($m[1] ?? 0);

$r = $alice->get('/order.php?id=' . $customerOrderId);
$runner->same(200, $r['status'], 'customer can open their own order');
$runner->contains($r['body'], 'Order details', 'order page renders the details heading');
$runner->contains($r['body'], 'Orbit Hoodie', 'order page lists purchased products');
$runner->contains($r['body'], 'Cash on delivery', 'order page shows the payment method');
$runner->contains($r['body'], '12 Audit Lane', 'order page shows the address used at checkout');
$runner->contains($r['body'], '03001234567', 'order page shows the contact phone');
$runner->contains($r['body'], 'Rs 6,500', 'order page shows prices and totals');

$r = $bob->get('/order.php?id=' . $customerOrderId);
$runner->same(404, $r['status'], 'another customer cannot read the order');
$runner->contains($r['body'], 'couldn', 'foreign order shows the not-found page');

$r = $guest->get('/order.php?id=' . $customerOrderId, false);
$runner->same(302, $r['status'], 'guest is redirected from order details');

$r = $alice->get('/order.php?id=99999');
$runner->same(404, $r['status'], 'unknown order id returns not found');

// customers cannot read admin pages
$r = $alice->get('/admin/dashboard.php', false);
$runner->same(302, $r['status'], 'customer is refused the admin dashboard');

// ---------- admin setup ----------
$r = $guest->get('/admin/login.php', false);
$runner->same(302, $r['status'], 'admin login redirects while no administrator exists');
$runner->contains($r['location'], 'setup.php', 'admin login points to first-run setup');

$r = $admin->get('/admin/setup.php');
$runner->same(200, $r['status'], 'first-run setup page responds');
$runner->contains($r['body'], 'Create administrator', 'setup page renders the form');
$csrf = Http::csrf($r['body']);

$r = $admin->post('/admin/setup.php', [
    'csrf_token' => $csrf,
    'name' => 'Test Admin',
    'email' => TEST_ADMIN_EMAIL,
    'password' => TEST_ADMIN_PASSWORD,
    'password_confirm' => TEST_ADMIN_PASSWORD,
], false);
$runner->same(302, $r['status'], 'creating the administrator redirects');
$runner->contains($r['location'], 'dashboard.php', 'setup redirects to the dashboard');

$r = $admin->get('/admin/dashboard.php');
$runner->same(200, $r['status'], 'dashboard responds after setup');
$runner->contains($r['body'], 'Total sales', 'dashboard shows sales totals');
$runner->contains($r['body'], 'Recent orders', 'dashboard lists recent orders');

$r = $admin->get('/admin/customers.php');
$runner->contains($r['body'], 'Karachi', 'admin customers list shows saved contact details');

$r = $guest->get('/admin/setup.php', false);
$runner->same(302, $r['status'], 'setup is disabled once an administrator exists');

// ---------- admin login ----------
$adminLogin = new Http(TEST_BASE, TEST_RUN_DIR . '/jar-admin-login.txt');
$r = $adminLogin->get('/admin/login.php');
$runner->same(200, $r['status'], 'admin login page responds once an administrator exists');
$csrf = Http::csrf($r['body']);
$r = $adminLogin->post('/admin/login.php', [
    'csrf_token' => $csrf,
    'email' => TEST_ADMIN_EMAIL,
    'password' => 'wrong-password',
]);
$runner->contains($r['body'], 'Wrong email or password', 'admin login rejects a wrong password');

$r = $adminLogin->get('/admin/login.php');
$csrf = Http::csrf($r['body']);
$r = $adminLogin->post('/admin/login.php', [
    'csrf_token' => $csrf,
    'email' => TEST_ADMIN_EMAIL,
    'password' => TEST_ADMIN_PASSWORD,
], false);
$runner->same(302, $r['status'], 'admin login accepts the right password');
$runner->contains($r['location'], 'dashboard.php', 'admin login redirects to the dashboard');

// ---------- admin catalog ----------
$r = $admin->get('/admin/products.php');
$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/products.php', [
    'csrf_token' => $csrf,
    'action' => 'save',
    'id' => '0',
    'name' => 'Audit Widget',
    'description' => 'Created by the automated test suite.',
    'price' => '1234.50',
    'stock' => '7',
    'category_id' => '',
], false);
$runner->same(302, $r['status'], 'admin can create a product');

$r = $admin->get('/admin/products.php');
$runner->contains($r['body'], 'Audit Widget', 'created product appears in the admin list');
$runner->contains($r['body'], 'Rs 1,234.50', 'fractional prices keep their paisa in admin');
$runner->contains($r['body'], 'data-confirm="Delete this product?"', 'delete confirmation uses a data attribute');
$runner->missing($r['body'], 'onsubmit=', 'no inline submit handler is used');
$runner->check(preg_match('/products\.php\?edit=(\d+)/', $r['body'], $m) === 1, 'admin list exposes an edit link');
$productId = (int) ($m[1] ?? 0);

$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/products.php', [
    'csrf_token' => $csrf,
    'action' => 'adjust_stock',
    'id' => (string) $productId,
    'delta' => '-1',
], false);
$runner->same(302, $r['status'], 'admin can adjust stock');
$r = $admin->get('/product.php?id=' . $productId);
$runner->contains($r['body'], '6 in stock', 'stock adjustment is persisted');

$r = $admin->get('/admin/categories.php');
$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/categories.php', [
    'csrf_token' => $csrf,
    'action' => 'save',
    'id' => '0',
    'name' => 'Audit Category',
], false);
$runner->same(302, $r['status'], 'admin can create a category');

$r = $admin->get('/admin/categories.php');
$runner->contains($r['body'], 'Audit Category', 'created category appears in the admin list');

$r = $admin->post('/admin/products.php', [
    'csrf_token' => Http::csrf($admin->get('/admin/products.php')['body']),
    'action' => 'save',
    'id' => '0',
    'name' => 'Categorised Widget',
    'description' => '',
    'price' => '10',
    'stock' => '2',
    'category_id' => '1',
], false);
$runner->same(302, $r['status'], 'admin can create a product in a category');

$r = $admin->get('/admin/categories.php');
$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/categories.php', [
    'csrf_token' => $csrf,
    'action' => 'delete',
    'id' => '1',
]);
$runner->contains($r['body'], 'still has', 'category with products cannot be deleted');

// ---------- product image uploads ----------
$pngPath = TEST_RUN_DIR . '/upload.png';
file_put_contents($pngPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));

$r = $admin->get('/admin/products.php');
$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/products.php', [
    'csrf_token' => $csrf,
    'action' => 'save',
    'id' => '0',
    'name' => 'Photo Product',
    'description' => 'Has a picture.',
    'price' => '500',
    'stock' => '3',
    'category_id' => '',
    'image' => new CURLFile($pngPath, 'image/png', 'photo.png'),
], false);
$runner->same(302, $r['status'], 'admin can create a product with an image');

$r = $admin->get('/admin/products.php');
$runner->contains($r['body'], 'Photo Product', 'image product appears in the admin list');
$runner->check(preg_match('/products\.php\?edit=(\d+)/', $r['body'], $m) === 1, 'image product has an edit link');
$photoId = (int) ($m[1] ?? 0);

$r = $admin->get('/product.php?id=' . $photoId);
$runner->check(
    preg_match('#src="(uploads/products/[a-f0-9]{32}\.png)"#', $r['body'], $m) === 1,
    'storefront renders the uploaded image'
);
$photoPath = TEST_ROOT . '/' . ($m[1] ?? '');
$runner->check(($m[1] ?? '') !== '' && is_file($photoPath), 'uploaded image exists on disk');

$before = count(glob(TEST_ROOT . '/uploads/products/*'));
$badPath = TEST_RUN_DIR . '/evil.png';
file_put_contents($badPath, "<?php echo 'nope';");
$r = $admin->get('/admin/products.php');
$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/products.php', [
    'csrf_token' => $csrf,
    'action' => 'save',
    'id' => '0',
    'name' => 'Bad Upload',
    'description' => '',
    'price' => '1',
    'stock' => '1',
    'category_id' => '',
    'image' => new CURLFile($badPath, 'image/png', 'evil.png'),
]);
$runner->contains($r['body'], 'Please upload a JPEG, PNG or WebP image', 'disguised PHP upload is refused');
$runner->same($before, count(glob(TEST_ROOT . '/uploads/products/*')), 'refused upload writes no file');

$r = $admin->get('/admin/products.php?edit=' . $photoId);
$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/products.php', [
    'csrf_token' => $csrf,
    'action' => 'save',
    'id' => (string) $photoId,
    'name' => 'Photo Product',
    'description' => 'Has a picture.',
    'price' => '500',
    'stock' => '3',
    'category_id' => '',
    'remove_image' => '1',
], false);
$runner->same(302, $r['status'], 'admin can remove the image');
$r = $admin->get('/product.php?id=' . $photoId);
$runner->missing($r['body'], 'uploads/products/', 'removed image is no longer rendered');
$runner->check(!is_file($photoPath), 'removed image file is deleted');

$r = $admin->get('/admin/products.php');
$csrf = Http::csrf($r['body']);
$admin->post('/admin/products.php', ['csrf_token' => $csrf, 'action' => 'delete', 'id' => (string) $photoId], false);

// ---------- admin orders and stock restore ----------
$r = $admin->get('/admin/orders.php');
$runner->contains($r['body'], TEST_CUSTOMER_EMAIL, 'admin order view shows the customer');
$runner->contains($r['body'], 'Cash on delivery', 'admin order view shows a readable payment method');
$runner->check(preg_match('/name="id" value="(\d+)"/', $r['body'], $m) === 1, 'admin order view exposes an order id');
$orderId = (int) ($m[1] ?? 0);
$csrf = Http::csrf($r['body']);

$r = $admin->post('/admin/orders.php', ['csrf_token' => $csrf, 'id' => (string) $orderId, 'status' => 'cancelled'], false);
$runner->same(302, $r['status'], 'admin can cancel an order');
$r = $admin->get('/product.php?id=1');
$runner->contains($r['body'], '12 in stock', 'cancelling restores stock');

$r = $admin->get('/admin/orders.php');
$csrf = Http::csrf($r['body']);
$r = $admin->post('/admin/orders.php', ['csrf_token' => $csrf, 'id' => (string) $orderId, 'status' => 'pending'], false);
$runner->same(302, $r['status'], 'admin can reopen an order');
$r = $admin->get('/product.php?id=1');
$runner->contains($r['body'], '11 in stock', 'reopening deducts stock again');

// ---------- sold-out cart handling end to end ----------
$r = $admin->get('/admin/products.php');
$csrf = Http::csrf($r['body']);
$admin->post('/admin/products.php', [
    'csrf_token' => $csrf,
    'action' => 'save',
    'id' => '0',
    'name' => 'Ephemeral Item',
    'description' => '',
    'price' => '100',
    'stock' => '1',
    'category_id' => '',
], false);
$r = $admin->get('/admin/products.php');
$runner->check(preg_match('/products\.php\?edit=(\d+)/', $r['body'], $m) === 1, 'new product is listed first');
$ephemeralId = (int) ($m[1] ?? 0);

$r = $bob->get('/product.php?id=' . $ephemeralId);
$csrf = Http::csrf($r['body']);
$bob->post('/product.php?id=' . $ephemeralId, ['csrf_token' => $csrf, 'qty' => 1], false);
$r = $bob->get('/cart.php');
$runner->contains($r['body'], 'Ephemeral Item', 'customer can put the last unit in the cart');

$r = $admin->get('/admin/products.php');
$csrf = Http::csrf($r['body']);
$admin->post('/admin/products.php', [
    'csrf_token' => $csrf,
    'action' => 'adjust_stock',
    'id' => (string) $ephemeralId,
    'delta' => '-1',
], false);

$r = $bob->get('/cart.php');
$runner->contains($r['body'], 'sold out', 'cart explains a product that sold out');
$runner->contains($r['body'], 'Your cart is empty', 'sold-out line is removed from the cart');
$r = $bob->get('/cart.php');
$runner->missing($r['body'], 'sold out', 'sold-out notice is not repeated after pruning');

// ---------- admin search, filters and pagination ----------
$r = $admin->get('/admin/products.php?q=Audit+Widget');
$runner->contains($r['body'], 'Audit Widget', 'admin product search finds a match');
$runner->missing($r['body'], 'Orbit Hoodie', 'admin product search excludes other products');

$r = $admin->get('/admin/products.php?stock=out');
$runner->contains($r['body'], 'Ephemeral Item', 'admin stock filter finds sold-out products');
$runner->missing($r['body'], 'Orbit Hoodie', 'admin stock filter excludes available products');

$r = $admin->get('/admin/products.php?q=zzzz-no-match');
$runner->contains($r['body'], 'No products match', 'admin product search shows an empty state');

$r = $admin->get('/admin/customers.php?q=' . urlencode(TEST_CUSTOMER_EMAIL));
$runner->contains($r['body'], 'Alice Verified', 'admin customer search finds a match');
$runner->missing($r['body'], 'Bob Tester', 'admin customer search excludes other customers');

$r = $admin->get('/admin/customers.php?q=zzzz-no-match');
$runner->contains($r['body'], 'No customers match', 'admin customer search shows an empty state');

$r = $admin->get('/admin/orders.php?q=' . urlencode(TEST_CUSTOMER_EMAIL));
$runner->contains($r['body'], TEST_CUSTOMER_EMAIL, 'admin order search matches the customer');
$runner->missing($r['body'], 'No orders yet', 'admin order search keeps matching orders');

$r = $admin->get('/admin/orders.php?status=shipped');
$runner->contains($r['body'], 'No orders match', 'admin order status filter applies');

// Create enough orders to need a second page (10 per page).
for ($i = 0; $i < 10; $i++) {
    $r = $alice->get('/product.php?id=1');
    $csrf = Http::csrf($r['body']);
    $alice->post('/product.php?id=1', ['csrf_token' => $csrf, 'qty' => 1], false);
    $r = $alice->get('/checkout.php');
    $csrf = Http::csrf($r['body']);
    $alice->post('/checkout.php', [
        'csrf_token' => $csrf,
        'name' => 'Alice Verified',
        'address' => '99 Verified Road',
        'city' => 'Karachi',
        'phone' => '03009998888',
        'payment' => 'cod',
    ], false);
}

$r = $admin->get('/admin/orders.php');
$runner->contains($r['body'], 'Showing 1–10 of', 'admin order list starts on the first page');
$runner->contains($r['body'], 'Page 1 of 2', 'admin order pager reports the page count');
$runner->contains($r['body'], 'Next', 'admin order pager offers the next page');

$r = $admin->get('/admin/orders.php?page=2');
$runner->contains($r['body'], 'Showing 11–', 'admin order list shows the second page');
$runner->contains($r['body'], 'Previous', 'admin order pager offers the previous page');

$r = $admin->get('/admin/orders.php?page=99');
$runner->contains($r['body'], 'Page 2 of 2', 'out-of-range page is clamped to the last page');

// ---------- authorisation, CSRF and blocked paths ----------
$r = $guest->get('/admin/dashboard.php', false);
$runner->same(302, $r['status'], 'guest is refused the admin dashboard');

$r = $admin->post('/admin/products.php', ['action' => 'save', 'name' => 'No Token'], false);
$runner->same(419, $r['status'], 'admin POST without CSRF token is rejected');
$runner->contains($r['body'], 'Request expired', 'CSRF rejection shows the expired-request page');

$r = $admin->post('/product.php?id=1', ['qty' => 1], false);
$runner->same(419, $r['status'], 'storefront POST without CSRF token is rejected');

foreach (['/data/shop.sqlite', '/inc/db.php', '/.git/config', '/nothing-here'] as $blocked) {
    $r = $guest->get($blocked);
    $runner->same(404, $r['status'], 'blocked or missing path returns 404: ' . $blocked);
}

// ---------- ownership ----------
$r = $bob->get('/orders.php');
$runner->contains($r['body'], 'No orders yet', 'a customer only sees their own orders');

// ---------- logout tokens ----------
$r = $alice->get('/logout.php', false);
$runner->same(400, $r['status'], 'logout without a token is refused');
$r = $alice->get('/logout.php?token=deadbeef', false);
$runner->same(400, $r['status'], 'logout with a wrong token is refused');
$r = $alice->get('/orders.php');
$runner->same(200, $r['status'], 'a refused logout keeps the customer session');
$runner->check(preg_match('/logout\.php\?token=([a-f0-9]+)/', $r['body'], $m) === 1, 'customer logout link carries a token');

$r = $alice->get('/logout.php?token=' . $m[1], false);
$runner->same(302, $r['status'], 'logout with a valid token redirects');
$r = $alice->get('/orders.php', false);
$runner->same(302, $r['status'], 'valid logout clears the customer session');

$r = $admin->get('/admin/dashboard.php');
$runner->check(preg_match('/logout\.php\?token=([a-f0-9]+)/', $r['body'], $m) === 1, 'admin logout link carries a token');
$r = $admin->get('/admin/logout.php', false);
$runner->same(400, $r['status'], 'admin logout without a token is refused');
$r = $admin->get('/admin/logout.php?token=' . $m[1], false);
$runner->same(302, $r['status'], 'admin logout with a valid token redirects');
$r = $admin->get('/admin/dashboard.php', false);
$runner->same(302, $r['status'], 'valid admin logout clears the admin session');
