<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\Products;
use App\Models\Settings;
use App\Models\Transactions;
use App\Models\TransactionsItems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Spatie\LaravelPdf\Facades\Pdf;

class CashierController extends Controller
{
    public function index()
    {
        $products = Products::all();
        $settings = Settings::first();
        $categories = Categories::all();

        return view('dashboard.cashier.index', compact('products', 'settings', 'categories'));
    }

    public function filterByCategory(Request $request)
    {
        $categoryId = $request->get('category_id');

        if ($categoryId == 'all') {
            $products = Products::all();
        } else {
            $products = Products::where('category_id', $categoryId)->get();
        }

        return response()->json(['products' => $products]);
    }

    public function search(Request $request)
    {
        $query = $request->get('query');
        $products = Products::where('name', 'like', "%{$query}%")->get();

        return response()->json(['products' => $products]);
    }

    public function checkout(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price_per_item' => 'required|integer|min:0',
            'items.*.discount_per_item' => 'nullable|integer|min:0',
            'items.*.subtotal' => 'required|integer|min:0',
            'total' => 'required|integer|min:0',
            'discount_total' => 'nullable|integer|min:0',
            'grand_total' => 'required|integer|min:0',
            'cash_received' => $request->payment_method === 'cash' ? 'required|integer|min:0' : 'nullable|integer|min:0',
            'change' => $request->payment_method === 'cash' ? 'required|integer' : 'nullable|integer',
            'payment_method' => 'required|string|in:cash,qris,debit',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            $transactionData = [
                'invoice_code' => 'INV-' . strtoupper(uniqid()),
                'total' => $request->total,
                'discount_total' => $request->discount_total ?? 0,
                'grand_total' => $request->grand_total,
                'payment_method' => $request->payment_method,
            ];

            if ($request->payment_method === 'cash') {
                $transactionData['cash_received'] = $request->cash_received;
                $transactionData['change'] = $request->change;
            } else {
                $transactionData['cash_received'] = $request->grand_total;
                $transactionData['change'] = 0;
            }

            $transaction = Transactions::create($transactionData);

            foreach ($request->items as $item) {
                TransactionsItems::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price_per_item' => $item['price_per_item'],
                    'discount_per_item' => $item['discount_per_item'] ?? 0,
                    'subtotal' => $item['subtotal'],
                ]);
            
                $product = Products::find($item['product_id']);
                if ($product) {
                    $product->stock -= $item['quantity'];
                    if ($product->stock < 0) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Stok untuk produk {$product->name} tidak mencukupi.",
                        ], 400);
                    }
                    $product->save();
                }
            }
            

            DB::commit();

            $settings = Settings::first();
            $items = TransactionsItems::with('product')->where('transaction_id', $transaction->id)->get();

            $pdf = Pdf::view('dashboard.cashier._partials.receipt', [
                'transaction' => $transaction,
                'items' => $items,
                'settings' => $settings
            ])->paperSize(48, 50, 'mm')->margins(0, 0, 15, 0);

            $filename = 'receipt-' . $transaction->invoice_code . '.pdf';
            $path = storage_path('app/public/receipts/' . $filename);
            $pdf->save($path);

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diproses.',
                'transaction_id' => $transaction->id,
                'invoice_code' => $transaction->invoice_code,
                'receipt_url' => asset('storage/receipts/' . $filename)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Checkout error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses transaksi.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}