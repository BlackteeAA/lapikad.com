<?php
// Place categories (places.category / shop_requests.category), shared by the
// places list filter, the admin place forms and the shop application form.
// Shops are split into sub-categories so customers can browse e.g. "ร้านอาหาร".
// "ร้านค้า/ร้านอาหาร" is the old catch-all shop category, kept so existing rows
// still match (sql/split_shop_categories.sql moves most of them to a sub-category).

const SHOP_CATEGORY_META = [
    "ร้านอาหาร"         => ["bg" => "#fff1e6", "fg" => "#c2410c"],
    "คาเฟ่/เครื่องดื่ม"   => ["bg" => "#f5ebe0", "fg" => "#7c4a1e"],
    "ขนม/เบเกอรี่"       => ["bg" => "#fce7f3", "fg" => "#be185d"],
    "ร้านค้า/ของฝาก"     => ["bg" => "#ede9fe", "fg" => "#6d28d9"],
    "ร้านค้า/ร้านอาหาร"  => ["bg" => "#fff7ed", "fg" => "#c2410c"],
];

const PLACE_CATEGORY_META = [
    "วัด/ศาสนา"       => ["bg" => "#fef3c7", "fg" => "#b45309"],
    "ธรรมชาติ"        => ["bg" => "#dcfce7", "fg" => "#15803d"],
    "แหล่งท่องเที่ยว"   => ["bg" => "#e0f2fe", "fg" => "#0369a1"],
    "พิพิธภัณฑ์"       => ["bg" => "#e0e7ff", "fg" => "#4338ca"],
    "ชุมชน"           => ["bg" => "#dcfce7", "fg" => "#166534"],
    "อื่นๆ"           => ["bg" => "#f1f5f9", "fg" => "#475569"],
];

function isShopCategory($cat) {
    return isset(SHOP_CATEGORY_META[$cat]);
}

// Badge colours for any category (unknown/custom ones get a neutral look).
function placeCategoryMeta($cat) {
    return SHOP_CATEGORY_META[$cat] ?? PLACE_CATEGORY_META[$cat]
        ?? ["bg" => "#f1f5f9", "fg" => "#475569"];
}

// Options for a category <select>: the built-in list (shop ones first when
// $shopFirst) plus any custom categories already used in the database.
function placeCategoryOptions($conn, $shopFirst = false) {
    $shop  = array_keys(SHOP_CATEGORY_META);
    $place = array_keys(PLACE_CATEGORY_META);
    $base  = $shopFirst ? array_merge($shop, $place) : array_merge($place, $shop);
    $used  = array_column($conn->query("SELECT DISTINCT category FROM places WHERE category IS NOT NULL AND category != ''")->fetch_all(MYSQLI_ASSOC), "category");
    return array_values(array_unique(array_merge($base, $used)));
}
