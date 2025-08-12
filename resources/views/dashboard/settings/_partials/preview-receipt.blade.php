<div class="flex justify-center items-center ">
  <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-3xl">
      <div class="text-center mb-4">
          <h2 class="text-xl font-semibold">{{ $settings->shop_name }}</h2>
          <p>{{ $settings->address }}</p>
      </div>

      <div class="flex mt-4 text-xs">
          <div class="flex-grow">No: 12345</div>
          <div>{{ now()->format('d-m-Y') }}</div>
      </div>

      <hr class="my-2 border-t border-gray-300">

      <div>
          <table class="w-full table-auto border-collapse">
              <thead>
                  <tr>
                      <th class="py-1 text-left">#</th>
                      <th class="py-1 text-left">Item</th>
                      <th class="py-1 text-center">Qty</th>
                      <th class="py-1 text-right">Subtotal</th>
                  </tr>
              </thead>
              <tbody>
                  <tr>
                      <td class="py-2 text-center">1</td>
                      <td class="py-2 text-left">
                          Item Name<br />
                          <small>Rp 10.000</small>
                      </td>
                      <td class="py-2 text-center">2</td>
                      <td class="py-2 text-right" id="subtotal1">Rp 20.000</td>
                  </tr>
                  <tr>
                      <td class="py-2 text-center">2</td>
                      <td class="py-2 text-left">
                          Another Item<br />
                          <small>Rp 15.000</small>
                      </td>
                      <td class="py-2 text-center">1</td>
                      <td class="py-2 text-right" id="subtotal2">Rp 15.000</td>
                  </tr>
              </tbody>
          </table>
      </div>

      <hr class="my-2 border-t border-gray-300">

      <div>
          <div class="flex font-semibold">
              <div class="flex-grow">TOTAL</div>
              <div id="total">Rp 35.000</div>
          </div>
          <div class="flex text-xs font-semibold">
              <div class="flex-grow">Pajak ({{ $settings->tax_percentage }}%)</div>
              <div id="tax">Rp 3.500</div>
          </div>
          <div class="flex text-xs font-semibold">
              <div class="flex-grow">Diskon ({{ $settings->default_discount }}%)</div>
              <div id="discount">Rp 1.750</div>
          </div>
          <hr class="my-2 border-t border-gray-300">
          <div class="flex font-semibold">
              <div class="flex-grow">Total Harga</div>
              <div id="total-price">Rp 36.750</div>
          </div>
      </div>
  </div>
</div>

<script>
  const subtotal1 = 20000;
  const subtotal2 = 15000;

  const discountPercentage = {{ $settings->default_discount }};
  const taxPercentage = {{ $settings->tax_percentage }};
  
  const total = subtotal1 + subtotal2;
  const discount = (total * discountPercentage) / 100;
  const tax = (total * taxPercentage) / 100;
  const totalPrice = total + tax - discount;

  document.getElementById('subtotal1').innerText = 'Rp ' + subtotal1.toLocaleString();
  document.getElementById('subtotal2').innerText = 'Rp ' + subtotal2.toLocaleString();
  document.getElementById('total').innerText = 'Rp ' + total.toLocaleString();
  document.getElementById('tax').innerText = 'Rp ' + tax.toLocaleString();
  document.getElementById('discount').innerText = 'Rp ' + discount.toLocaleString();
  document.getElementById('total-price').innerText = 'Rp ' + totalPrice.toLocaleString();
</script>