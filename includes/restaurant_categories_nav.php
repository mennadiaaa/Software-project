<?php
/**
 * Shared "Restaurants" submenu for the customer sidebars.
 * Included by custRest_sidebar.php and customer_sidebar.php.
 * Expects $page and $customer_param to be set by the sidebar.
 *
 * The three original categories always show. Any other category that at
 * least one restaurant uses (e.g. one an admin just created) is added
 * automatically and links to categoryRestaurants.php?category=...
 */

if (!function_exists('savoure_restaurant_categories')) {

    function savoure_restaurant_categories(): array
    {
        static $cats = null;
        if ($cats !== null) return $cats;

        $cats = ['International', 'French', 'Egyptian'];

        // Load the DB connection if this page hasn't already.
        // !! If your db folder is somewhere else, add its path to this list !!
        if (!function_exists('getDB')) {
            foreach ([
                __DIR__ . '/../Backend/db/connection.php',
                __DIR__ . '/../db/connection.php',
                __DIR__ . '/../../Backend/db/connection.php',
            ] as $file) {
                if (is_file($file)) { require_once $file; break; }
            }
        }
        if (!function_exists('getDB')) return $cats;

        try {
            $rows = getDB()->query(
                "SELECT DISTINCT TRIM(category) AS c
                   FROM restaurants
                  WHERE category IS NOT NULL AND TRIM(category) <> ''
                  ORDER BY c"
            )->fetchAll(PDO::FETCH_COLUMN);

            $known = array_map('strtolower', $cats);
            foreach ($rows as $c) {
                if (!in_array(strtolower($c), $known, true)) {
                    $cats[]  = $c;
                    $known[] = strtolower($c);
                }
            }
        } catch (Throwable $e) {
            error_log('[savoure] could not load restaurant categories: ' . $e->getMessage());
        }
        return $cats;
    }

    function savoure_category_flag(string $category): string
    {
        $flags = [
            'egyptian' => '🇪🇬', 'french' => '🇫🇷', 'italian' => '🇮🇹', 'mediterranean' => '🌊',
            'asian' => '🌏', 'japanese' => '🇯🇵', 'chinese' => '🇨🇳', 'indian' => '🇮🇳',
            'thai' => '🇹🇭', 'lebanese' => '🇱🇧', 'mexican' => '🇲🇽', 'american' => '🇺🇸',
            'greek' => '🇬🇷', 'spanish' => '🇪🇸', 'turkish' => '🇹🇷', 'korean' => '🇰🇷',
        ];
        return $flags[strtolower(trim($category))] ?? '';
    }
}

// Categories that already have their own page
$__dedicatedPages = [
    'international' => 'internationalRestaurants.php',
    'french'        => 'frenchRestaurants.php',
    'egyptian'      => 'egyptianRestaurants.php',
];
$__currentCategory = trim((string)($_GET['category'] ?? ''));
?>
<div class="nav-submenu">
    <a href="allRestaurants.php<?= $customer_param ?>" class="sub-link <?= $page === 'allRestaurants.php' ? 'active' : '' ?>">
        All Restaurants
    </a>
    <?php foreach (savoure_restaurant_categories() as $__cat):
        $__key = strtolower($__cat);
        if (isset($__dedicatedPages[$__key])) {
            $__href   = $__dedicatedPages[$__key] . $customer_param;
            $__active = $page === $__dedicatedPages[$__key];
        } else {
            $__href   = 'categoryRestaurants.php' . $customer_param . '&category=' . urlencode($__cat);
            $__active = $page === 'categoryRestaurants.php' && strcasecmp($__currentCategory, $__cat) === 0;
        }
        $__label = trim(savoure_category_flag($__cat) . ' ' . $__cat);
    ?>
    <a href="<?= htmlspecialchars($__href) ?>" class="sub-link <?= $__active ? 'active' : '' ?>">
        <?= htmlspecialchars($__label) ?>
    </a>
    <?php endforeach; ?>
</div>