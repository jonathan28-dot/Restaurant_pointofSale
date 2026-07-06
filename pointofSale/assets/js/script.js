// Update cart quantity
function updateCart(itemId, quantity) {
    if(quantity < 1) {
        removeFromCart(itemId);
        return;
    }
    
    fetch('update-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'item_id=' + itemId + '&quantity=' + quantity
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        }
    });
}

// Remove from cart
function removeFromCart(itemId) {
    if(confirm('Remove this item from cart?')) {
        fetch('remove-from-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'item_id=' + itemId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                location.reload();
            }
        });
    }
}

// Print receipt
function printReceipt() {
    window.print();
}

// Add to cart
function addToCart(productId) {
    fetch('add-to-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'product_id=' + productId + '&quantity=1'
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    });
}

// Search products
function searchProducts() {
    let search = document.getElementById('searchInput').value;
    if(search.length > 2) {
        fetch('index.php?search=' + search)
        .then(response => response.text())
        .then(data => {
            document.getElementById('productList').innerHTML = data;
        });
    }
}
function filterByCategory(categoryId) {
    if(categoryId) {
        fetch('category-products.php?category_id=' + categoryId)
            .then(response => response.text())
            .then(data => {
                document.getElementById('productList').innerHTML = data;
            });
    } else {
        location.reload();
    }
}