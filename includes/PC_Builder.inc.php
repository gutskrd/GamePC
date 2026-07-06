<?php
require_once 'includes/Connection.inc.php';

if (!isset($pdo)) {
    die("Database connection not available.");
}

$isLoggedIn = isset($_SESSION['user_id']);

$sql = "SELECT category_id, name, is_required FROM categories ORDER BY category_id ASC";
$stmt = $pdo->query($sql);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql2 = "SELECT component_id, category_id, name, description, price, stock, image_url, brand, model 
         FROM components 
         WHERE stock > 0 
         ORDER BY category_id, component_id";
$stmt2 = $pdo->query($sql2);
$components = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if (isset($_SESSION['builder_message'])): ?>
    <div class="message <?= htmlspecialchars($_SESSION['builder_message']['type']) ?>">
        <?= htmlspecialchars($_SESSION['builder_message']['text']) ?>
    </div>
    <?php unset($_SESSION['builder_message']); ?>
<?php endif; ?>

<div class="pc-builder-container">
    <div class="categories-panel">
        <?php foreach ($categories as $cat): ?>
            <div class="category-box"
                 data-category-id="<?= htmlspecialchars($cat['category_id']) ?>"
                 data-required="<?= $cat['is_required'] ? '1' : '0' ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="components-panel">
        <h2 id="component-category-title">Select a category</h2>
        <div id="components-list"></div>
    </div>

    <div class="actions-panel">
        <div class="total-price-display">
            <strong>Total Price: €<span id="total-price">0.00</span></strong>
        </div>
        <button id="add-to-cart-btn" <?= !$isLoggedIn ? 'disabled' : '' ?>>Add Build to Cart</button>
        <button id="buy-now-btn" <?= !$isLoggedIn ? 'disabled' : '' ?>>Buy Build Now</button>
    </div>

    <form id="add-to-cart-form" method="POST" action="php/Add_Build_To_Cart.php" style="display:none;">
        <input type="hidden" name="build_data" id="add-to-cart-build-data" />
    </form>

    <form id="buy-now-form" method="POST" action="php/Buy_Build_Now.php" style="display:none;">
        <input type="hidden" name="build_data" id="buy-now-build-data" />
    </form>
</div>

<script>
    (() => {
        const categories = <?= json_encode($categories) ?>;
        const components = <?= json_encode($components) ?>;
        const isLoggedIn = <?= json_encode($isLoggedIn) ?>;

        let selectedComponents = JSON.parse(localStorage.getItem('selectedComponents')) || {};

        const categoryBoxes = document.querySelectorAll('.category-box');
        const componentsListDiv = document.getElementById('components-list');
        const categoryTitle = document.getElementById('component-category-title');
        const addToCartBtn = document.getElementById('add-to-cart-btn');
        const buyNowBtn = document.getElementById('buy-now-btn');

        function saveSelections() {
            localStorage.setItem('selectedComponents', JSON.stringify(selectedComponents));
        }

        function updateButtons() {
            let allRequiredSelected = true;
            for (const cat of categories) {
                const hasComponents = components.some(c => c.category_id == cat.category_id);
                if (cat.is_required && hasComponents && !selectedComponents[cat.category_id]) {
                    allRequiredSelected = false;
                    break;
                }
            }
            addToCartBtn.disabled = !isLoggedIn || !allRequiredSelected;
            buyNowBtn.disabled = !isLoggedIn || !allRequiredSelected;
        }

        function highlightCategories() {
            categoryBoxes.forEach(box => {
                const catId = box.dataset.categoryId;
                if (selectedComponents[catId]) {
                    box.classList.add('selected-category');
                } else {
                    box.classList.remove('selected-category');
                }
            });
        }

        function updateTotalPrice() {
            let total = 0;
            for (const catId in selectedComponents) {
                const compId = selectedComponents[catId];
                const comp = components.find(c => c.component_id == compId);
                if (comp) {
                    total += parseFloat(comp.price);
                }
            }
            document.getElementById('total-price').textContent = total.toFixed(2);
        }

        function showComponents(categoryId) {
            const category = categories.find(c => c.category_id == categoryId);
            categoryTitle.textContent = category ? category.name : 'Select a category';

            const comps = components.filter(c => c.category_id == categoryId);
            componentsListDiv.innerHTML = '';
            if (comps.length === 0) {
                componentsListDiv.textContent = 'No components available in this category.';
                return;
            }

            comps.forEach(comp => {
                const compBox = document.createElement('div');
                compBox.classList.add('component-box');
                if (selectedComponents[categoryId] == comp.component_id) {
                    compBox.classList.add('component-selected');
                }
                compBox.innerHTML = `
                <img src="${comp.image_url || 'https://via.placeholder.com/100'}" alt="${comp.name}" />
                <div class="component-info">
                    <h3>${comp.brand ? comp.brand + ' ' : ''}${comp.model || comp.name}</h3>
                    <p>${comp.description ? comp.description.substring(0, 100) + '...' : ''}</p>
                    <p>Price: €${comp.price}</p>
                    <p>Stock: ${comp.stock}</p>
                </div>
            `;
                compBox.addEventListener('click', () => {
                    if (selectedComponents[categoryId] === comp.component_id) {
                        delete selectedComponents[categoryId];
                    } else {
                        selectedComponents[categoryId] = comp.component_id;
                    }

                    saveSelections();
                    highlightCategories();
                    showComponents(categoryId);
                    updateButtons();
                    updateTotalPrice();
                });
                componentsListDiv.appendChild(compBox);
            });
        }

        categoryBoxes.forEach(box => {
            box.addEventListener('click', () => {
                const catId = box.dataset.categoryId;
                showComponents(catId);
            });
        });

        const firstCategoryId = categories[0]?.category_id;
        const lastSelectedCategoryId = Object.keys(selectedComponents)[0] || firstCategoryId;
        if (lastSelectedCategoryId) {
            showComponents(lastSelectedCategoryId);
        }

        highlightCategories();
        updateButtons();

        addToCartBtn.addEventListener('click', (e) => {
            if (!isLoggedIn) {
                alert("You need to log in to add a build to the cart.");
                return;
            }
            document.getElementById('add-to-cart-build-data').value = JSON.stringify(selectedComponents);
            document.getElementById('add-to-cart-form').submit();
        });

        buyNowBtn.addEventListener('click', (e) => {
            if (!isLoggedIn) {
                alert("You need to log in to buy a build.");
                return;
            }
            document.getElementById('buy-now-build-data').value = JSON.stringify(selectedComponents);
            document.getElementById('buy-now-form').submit();
        });
    })();
</script>
