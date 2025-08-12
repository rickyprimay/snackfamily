<script>
    window.csrfToken = '{{ csrf_token() }}';
    let cart = [];
    const addSound = new Audio('/sound/beep-29.mp3');
    const checkoutSound = new Audio('/sound/button-21.mp3');

    function playAddSound() {
        addSound.currentTime = 0;
        addSound.play();
    }

    function playCheckoutSound() {
        checkoutSound.currentTime = 0;
        checkoutSound.play();
    }

    function addToCart(name, price, productId) {
        playAddSound();
        const found = cart.find(item => item.name === name);
        if (found) {
            found.qty++;
        } else {
          const discountPerItem = price * {{ $settings->default_discount }} / 100;
          const discountedPrice = price - discountPerItem;
            cart.push({
                product_id: productId,
                name,
                price,
                price_per_item: price,
                qty: 1,
                quantity: 1,
                discount_per_item: discountPerItem,
                subtotal: price
            });
        }
        renderCart();
    }

    function changeQty(index, delta) {
        playAddSound();
        cart[index].qty += delta;
        if (cart[index].qty <= 0) cart.splice(index, 1);
        renderCart();
    }

    function roundDownToHundred(value) {
        return Math.floor(value / 100) * 100;
    }

    function renderCart() {
        const container = document.getElementById('cartItems');
        container.innerHTML = '';
        let subtotal = 0;

        cart.forEach((item, i) => {
            const total = item.price * item.qty;
            subtotal += total;
            const row = document.createElement('div');
            row.className = 'border-b pb-2';
            row.innerHTML = `
      <div class="flex justify-between items-center">
          <div>
              <p class="font-medium">${item.name}</p>
              <p class="text-sm text-gray-600">Rp ${item.price.toLocaleString()} x ${item.qty}</p>
          </div>
          <div class="flex items-center gap-2">
              <button onclick="changeQty(${i}, -1)" class="px-2 bg-gray-300 rounded">-</button>
              <span>${item.qty}</span>
              <button onclick="changeQty(${i}, 1)" class="px-2 bg-gray-300 rounded">+</button>
          </div>
      </div>`;
            container.appendChild(row);
        });

        const discount = subtotal * {{ $settings->default_discount }} / 100;
        const tax = subtotal * {{ $settings->tax_percentage }} / 100;
        let total = subtotal - discount + tax;

        total = roundDownToHundred(total);

        document.getElementById('subTotal').textContent = 'Rp ' + subtotal.toLocaleString();
        document.getElementById('discountAmount').textContent = '-Rp ' + discount.toLocaleString();
        document.getElementById('taxAmount').textContent = 'Rp ' + tax.toLocaleString();
        document.getElementById('total').textContent = 'Rp ' + total.toLocaleString();
        document.getElementById('payAmount').textContent = 'Rp ' + total.toLocaleString();

        updateChangeAmount();
    }

    function updateChangeAmount() {
        const cashInput = document.getElementById('cashInput');
        const changeAmount = document.getElementById('changeAmount');
        const totalText = document.getElementById('payAmount').textContent.replace(/[^\d]/g, '');
        const total = parseInt(totalText) || 0;
        const cash = parseInt(cashInput.value.replace(/[^\d]/g, '')) || 0;
        const change = cash - total;

        if (changeAmount) {
            const formatted = (change < 0 ? '-Rp ' + Math.abs(change).toLocaleString() : 'Rp ' + change
                .toLocaleString());
            changeAmount.textContent = formatted;
        }
    }

    function checkout() {
        showLoading();
        
        let subtotal = 0;
        cart.forEach(item => {
            subtotal += item.subtotal;
        });

        const discount_total = subtotal * {{ $settings->default_discount }} / 100;
        const tax = subtotal * {{ $settings->tax_percentage }} / 100;
        let total = subtotal - discount_total + tax;
        total = roundDownToHundred(total);

        const grand_total = total;
        
        let cash_received, change;
        if (currentPaymentMethod === 'cash') {
            cash_received = parseInt(document.getElementById('cashInput').value.replace(/[^\d]/g, '')) || 0;
            change = cash_received - grand_total;
            
            if (cash_received < grand_total) {
                hideLoading();
                return alert('Uang tunai tidak mencukupi');
            }
        } else {
            cash_received = grand_total;
            change = 0;
            
            if (!confirm(`Konfirmasi pembayaran ${currentPaymentMethod.toUpperCase()} sebesar Rp ${grand_total.toLocaleString()}?`)) {
                hideLoading();
                return;
            }
        }

        if (cart.length === 0) {
            hideLoading();
            return alert('Keranjang kosong');
        }

        playCheckoutSound();

        fetch('/cashier/checkout', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken
                },
                body: JSON.stringify({
                    items: cart,
                    total: subtotal,
                    discount_total: discount_total,
                    grand_total: grand_total,
                    cash_received: cash_received,
                    change: change,
                    payment_method: currentPaymentMethod
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    cart = [];
                    renderCart();
                    document.getElementById('cashInput').value = '';
                    updateChangeAmount();
                    openPrintDialog(data.receipt_url);
                    // console.log("body request : ", {
                    //     items: cart,
                    //     total: subtotal,
                    //     discount_total: discount_total,
                    //     grand_total: grand_total,
                    //     cash_received: cash_received,
                    //     change: change,
                    //     payment_method: currentPaymentMethod
                    // });
                } else {
                    alert(data.message || 'Gagal checkout');
                    console.log(data);
                }
                hideLoading();
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan saat checkout');
                hideLoading();
            });
    }

    function showLoading() {
        document.getElementById('loadingOverlay').classList.remove('hidden');
    }

    function hideLoading() {
        document.getElementById('loadingOverlay').classList.add('hidden');
    }

    function addCash(amount) {
        const cashInput = document.getElementById('cashInput');
        let currentValue = cashInput.value.replace(/[^\d]/g, '');
        currentValue = parseInt(currentValue) || 0;

        const newValue = currentValue + amount;

        cashInput.value = 'Rp ' + newValue.toLocaleString();

        updateChangeAmount();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const cashInput = document.getElementById('cashInput');
        if (cashInput) {
            cashInput.addEventListener('input', updateChangeAmount);
        }
    });

    document.getElementById('search').addEventListener('input', function() {
        const query = this.value;

        fetch(`/cashier/search?query=${query}`)
            .then(response => response.json())
            .then(data => {
                const productsContainer = document.querySelector('#productList');
                productsContainer.innerHTML = '';

                data.products.forEach(product => {
                    const productElement = document.createElement('div');
                    productElement.className =
                        'border rounded-lg p-3 text-center shadow hover:shadow-lg transition';
                    productElement.innerHTML = `
              ${product.image ? `
                                      <img src="/storage/${product.image}" alt="${product.name}" class="h-24 mx-auto mb-2 object-contain" />
                                  ` : `
                                      <div class="h-24 w-full bg-gray-200 flex items-center justify-center mb-2">
                                          <span class="text-gray-500 text-sm">Tidak ada gambar</span>
                                      </div>
                                  `}
              <p class="font-semibold text-sm">${product.name}</p>
              <p class="text-blue-600 font-bold mt-1">${product.selling_price}</p>
              <button onclick="addToCart('${product.name}', ${product.selling_price})"
                      class="mt-2 px-3 py-1 text-sm bg-green-500 text-white rounded hover:bg-green-600 transition">Tambah</button>
          `;
                    productsContainer.appendChild(productElement);
                });
            });
    });

    document.getElementById('categoryFilter').addEventListener('change', function() {
        const categoryId = this.value;

        fetch(`/cashier/filterByCategory?category_id=${categoryId}`)
            .then(response => response.json())
            .then(data => {
                const productsContainer = document.querySelector('#productList');
                productsContainer.innerHTML = '';

                if (data.products.length > 0) {
                    data.products.forEach(product => {
                        const productElement = document.createElement('div');
                        productElement.className =
                            'border rounded-lg p-3 text-center shadow hover:shadow-lg transition';
                        let formattedPrice = new Intl.NumberFormat('id-ID', {
                            style: 'currency',
                            currency: 'IDR',
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 0
                        }).format(product.selling_price);

                        formattedPrice = formattedPrice.replace('Rp ', 'Rp');

                        productElement.innerHTML = `
                  ${product.image ? `
                                      <img src="/storage/${product.image}" alt="${product.name}" class="h-24 mx-auto mb-2 object-contain" />
                                  ` : `
                                      <div class="h-24 w-full bg-gray-200 flex items-center justify-center mb-2">
                                          <span class="text-gray-500 text-sm">Tidak ada gambar</span>
                                      </div>
                                  `}
                  <p class="font-semibold text-sm">${product.name}</p>
                  <p class="text-blue-600 font-bold mt-1">${formattedPrice}</p>
                  <button onclick="addToCart('${product.name}', ${product.selling_price})"
                          class="mt-2 px-3 py-1 text-sm bg-green-500 text-white rounded hover:bg-green-600 transition">Tambah</button>
              `;
                        productsContainer.appendChild(productElement);
                    });
                } else {
                    productsContainer.innerHTML =
                        '<p class="text-center text-gray-500">Tidak ada produk untuk kategori ini.</p>';
                }
            })
            .catch(error => {
                console.error('Error fetching products:', error);
                const productsContainer = document.querySelector('#productList');
                productsContainer.innerHTML =
                    '<p class="text-center text-red-500">Gagal memuat produk. Silakan coba lagi.</p>';
            });
    });

    function openPrintDialog(pdfUrl) {
        document.getElementById('loadingSpinner').classList.remove('hidden');
        document.getElementById('receiptPreview').classList.add('hidden');

        const iframe = document.getElementById('receiptPreview');
        iframe.onload = function() {
            document.getElementById('loadingSpinner').classList.add('hidden');
            iframe.classList.remove('hidden');
        };
        iframe.src = pdfUrl;

        document.getElementById('printDialog').classList.remove('hidden');
    }

    function closePrintDialog() {
        document.getElementById('printDialog').classList.add('hidden');
    }

    function printReceipt() {
        const iframe = document.getElementById('receiptPreview');
        iframe.contentWindow.print();
    }

    let currentPaymentMethod = 'cash';

    function setPaymentMethod(method) {
        currentPaymentMethod = method;
        
        document.querySelectorAll('[id^="btn"]').forEach(btn => {
            btn.classList.remove('bg-green-500', 'text-white');
            btn.classList.add('bg-gray-200');
        });

        document.getElementById(`btn${method.charAt(0).toUpperCase() + method.slice(1)}`)
            .classList.add('bg-green-500', 'text-white');
        
        const isCash = method === 'cash';
        document.getElementById('selectMoney').style.display = isCash ? 'block' : 'none';
        document.getElementById('moneyInput').style.display = isCash ? 'block' : 'none';
        document.getElementById('remainingMoney').style.display = isCash ? 'block' : 'none';
        
        renderCart();
    }

    window.onload = function() {
        setPaymentMethod('cash');
    }

    function updateClockWIB() {
        const nowUTC = new Date();

        const wib = new Date(nowUTC.getTime() + (7 * 60 * 60 * 1000));

        const hours = String(wib.getUTCHours()).padStart(2, '0');
        const minutes = String(wib.getUTCMinutes()).padStart(2, '0');
        const seconds = String(wib.getUTCSeconds()).padStart(2, '0');

        document.getElementById('clock').textContent = `${hours}:${minutes}:${seconds}`;
    }

    setInterval(updateClockWIB, 1000);
    updateClockWIB();
</script>
