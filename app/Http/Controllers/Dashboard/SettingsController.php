<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Settings;
use Spatie\LaravelPdf\Facades\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = Settings::first();

        return view('dashboard.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'shop_name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif',
            'tax_percentage' => 'nullable|integer|min:0|max:100',
            'default_discount' => 'nullable|integer|min:0|max:100',
        ]);

        if ($validator->fails()) {
            $errorMessages = $validator->errors()->all();
            $errorMessage = implode(', ', $errorMessages);

            return redirect()->back()->with('toast_error', 'Gagal memperbarui pengaturan toko. ' . $errorMessage)
                ->withErrors($validator)
                ->withInput();
        }

        $settings = Settings::first() ?? new Settings();

        $settings->shop_name = $request->shop_name;
        $settings->address = $request->address;

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('logo', 'public');
        }


        if ($logoPath) {
            if ($settings->logo) {
                Storage::disk('public')->delete($settings->logo);
            }
            $settings->logo = $logoPath;
        }
        $settings->tax_percentage = $request->tax_percentage;
        $settings->default_discount = $request->default_discount;

        $settings->save();

        return redirect()->back()->with('toast_success', 'Pengaturan toko berhasil diperbarui.');
    }

    public function generateReceiptPdf()
    {
        $settings = Settings::first();

        return Pdf::view('dashboard.settings.receipt-pdf', compact('settings'))
            ->paperSize(48, 50, 'mm')
            ->margins(0, 0, 15, 0); // top, right, bottom, left
        // ->output();

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="receipt.pdf"');
    }


    public function receiptView()
    {
        $settings = Settings::first();

        return view('dashboard.settings.receipt-pdf', compact('settings'));
    }
}
