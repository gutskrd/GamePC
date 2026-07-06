<?php
function getUserCartBuilds(PDO $pdo, int $userId): array {
    $sql = "
        SELECT 
            ci.build_id,
            ci.category_id,
            c.name AS category_name,
            c.is_required,
            ci.component_id,
            comp.brand,
            comp.model,
            comp.price,
            comp.image_url
        FROM cart_items ci
        JOIN categories c ON ci.category_id = c.category_id
        JOIN components comp ON ci.component_id = comp.component_id
        WHERE ci.user_id = ?
        ORDER BY ci.build_id, ci.category_id
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getGuestCartBuilds(PDO $pdo): array {
    if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
        return [];
    }

    $builds = [];

    foreach ($_SESSION['guest_cart'] as $buildId => $componentSelections) {
        $builds[$buildId] = [
            'components' => [],
            'total_price' => 0,
            'required_selected' => 0,
        ];

        foreach ($componentSelections as $categoryId => $componentId) {
            $stmt = $pdo->prepare("
                SELECT c.category_id, c.name AS category_name, c.is_required,
                       comp.component_id, comp.brand, comp.model, comp.price, comp.image_url
                FROM components comp
                JOIN categories c ON comp.category_id = c.category_id
                WHERE comp.component_id = ?
            ");
            $stmt->execute([$componentId]);
            $compData = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($compData) {
                $builds[$buildId]['components'][] = [
                    'category_id' => $compData['category_id'],
                    'category_name' => $compData['category_name'],
                    'is_required' => $compData['is_required'],
                    'component' => [
                        'component_id' => $compData['component_id'],
                        'brand' => $compData['brand'],
                        'model' => $compData['model'],
                        'price' => $compData['price'],
                        'image_url' => $compData['image_url'] ?? 'https://via.placeholder.com/60',
                    ],
                ];
                $builds[$buildId]['total_price'] += $compData['price'];
            }
        }
    }

    return $builds;
}

function getRequiredCategories(PDO $pdo): array {
    $stmt = $pdo->query("SELECT category_id, name FROM categories WHERE is_required = 1 ORDER BY category_id");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoryNameById(PDO $pdo, int $categoryId): string {
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE category_id = ?");
    $stmt->execute([$categoryId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['name'] : 'Unknown Category';
}

function getComponentById(PDO $pdo, int $componentId): ?array {
    $stmt = $pdo->prepare("SELECT * FROM components WHERE component_id = ?");
    $stmt->execute([$componentId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ?: null;
}

function getComponentPrice(PDO $pdo, int $componentId): float {
    $stmt = $pdo->prepare("SELECT price FROM components WHERE component_id = ?");
    $stmt->execute([$componentId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? (float)$row['price'] : 0;
}

function addBuildToCart(PDO $pdo, int $userId, int $buildId, array $components): bool {
    $pdo->beginTransaction();
    try {
        // Remove old items for this build and user
        $stmtDelete = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND build_id = ?");
        $stmtDelete->execute([$userId, $buildId]);

        // Insert all components of the build
        $stmtInsert = $pdo->prepare("INSERT INTO cart_items (user_id, build_id, category_id, component_id, quantity) VALUES (?, ?, ?, ?, 1)");
        foreach ($components as $comp) {
            $stmtInsert->execute([$userId, $buildId, $comp['category_id'], $comp['component_id']]);
        }

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function removeBuildFromCart(PDO $pdo, int $userId, int $buildId): bool {
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND build_id = ?");
    return $stmt->execute([$userId, $buildId]);
}
?>
