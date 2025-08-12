<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\Products;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        $products = Products::paginate(10);
        $categories = Categories::all();
        return view('dashboard.product.index', compact('products', 'categories'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'description.required' => 'Deskripsi produk wajib diisi.',
            'purchase_price.required' => 'Harga beli produk wajib diisi.',
            'selling_price.required' => 'Harga jual produk wajib diisi.',
            'stock.required' => 'Stok produk wajib diisi.',
            'low_stock_threshold.required' => 'Batas stok sedikit wajib diisi.',
            'image.image' => 'File gambar harus berformat gambar.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('product')
                ->withErrors($validator)
                ->withInput()
                ->with('toast_error', 'Gagal menambahkan produk.');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Products::create([
            'name' => $request->name,
            'category_id' => $request->category_id,
            'description' => $request->description,
            'purchase_price' => $request->purchase_price,
            'selling_price' => $request->selling_price,
            'stock' => $request->stock,
            'low_stock_threshold' => $request->low_stock_threshold,
            'image' => $imagePath,
        ]);

        return redirect()->route('product')->with('toast_success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'description.required' => 'Deskripsi produk wajib diisi.',
            'purchase_price.required' => 'Harga beli produk wajib diisi.',
            'selling_price.required' => 'Harga jual produk wajib diisi.',
            'stock.required' => 'Stok produk wajib diisi.',
            'low_stock_threshold.required' => 'Batas stok sedikit wajib diisi.',
            'image.image' => 'File gambar harus berformat gambar.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('product')
                ->withErrors($validator)
                ->withInput()
                ->with('toast_error', 'Gagal memperbarui produk.');
        }

        $product = Products::findOrFail($id);

        if ($request->hasFile('image')) {
            if ($product->image && Storage::exists('public/' . $product->image)) {
                Storage::delete('public/' . $product->image);
            }

            $imagePath = $request->file('image')->store('products', 'public');
            $product->image = $imagePath;
        }

        $product->update([
            'name' => $request->name,
            'category_id' => $request->category_id,
            'description' => $request->description,
            'purchase_price' => $request->purchase_price,
            'selling_price' => $request->selling_price,
            'stock' => $request->stock,
            'low_stock_threshold' => $request->low_stock_threshold,
        ]);

        return redirect()->route('product')->with('toast_success', 'Produk berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $product = Products::findOrFail($id);

        if ($product->image && Storage::exists('public/' . $product->image)) {
            Storage::delete('public/' . $product->image);
        }

        $product->delete();

        return redirect()->route('product')->with('toast_success', 'Produk berhasil dihapus.');
    }
}
