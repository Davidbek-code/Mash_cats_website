<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::all();
        $query = Product::with('category');

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('search')) {
            $query->where('product_name', 'like', '%' . $request->search . '%');
        }

        if ($request->has('in_stock')) {
            $query->where('in_stock', 1);
        }


        if ($request->sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($request->sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } elseif ($request->sort === 'weight_asc') {
            $query->orderBy('weight', 'asc');
        } elseif ($request->sort === 'weight_desc') {
            $query->orderBy('weight', 'desc');
        }

        $products = $query->get();

        return view('catalog.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('catalog.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'description'  => 'nullable|string',
            'price'        => 'required|numeric|gt:0',
            'weight'       => 'nullable|integer|min:1',
            'image'        => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'price.gt'       => 'Цена должна быть больше 0',
            'weight.min'     => 'Вес должен быть больше 0',
            'image.required' => 'Загрузите изображение товара',
            'image.mimes'    => 'Допустимые форматы изображения: jpg, jpeg, png, webp',
            'image.image'    => 'Файл должен быть изображением',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            // Сохраняет файл в storage/app/public/products и возвращает путь 'products/имя_файла.jpg'
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'category_id' => $validated['category_id'],
            'product_name' => $validated['product_name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'weight' => $validated['weight'],
            'image_url' => $imagePath,
            'in_stock' => $request->has('in_stock') ? 1 : 0,
        ]);

        return redirect()->route('catalog.index')->with('success', 'Товар успешно добавлен!');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        return view('catalog.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $imageRule = $product->image_url ? 'nullable' : 'required';

        $validated = $request->validate([
            'category_id'  => 'required|exists:categories,id',
            'product_name' => 'required|string|max:255',
            'description'  => 'nullable|string',
            'price'        => 'required|numeric|gt:0',
            'weight'       => 'nullable|integer|min:1',
            'image'        => $imageRule . '|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'price.gt'       => 'Цена должна быть больше 0',
            'weight.min'     => 'Вес должен быть больше 0',
            'image.required' => 'Загрузите изображение товара',
            'image.mimes'    => 'Допустимые форматы изображения: jpg, jpeg, png, webp',
            'image.image'    => 'Файл должен быть изображением',
        ]);

        $imagePath = $product->image_url;

        if ($request->hasFile('image')) {
            if ($product->image_url) {
                Storage::disk('public')->delete($product->image_url);
            }
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product->update([
            'category_id' => $validated['category_id'],
            'product_name' => $validated['product_name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'weight' => $validated['weight'],
            'image_url' => $imagePath,
            'in_stock' => $request->has('in_stock') ? 1 : 0,
        ]);

        return redirect()->route('catalog.index')->with('success', 'Товар успешно обновлён');
    }

    public function destroy(Product $product)
    {
        if ($product->image_url) {
            Storage::disk('public')->delete($product->image_url);
        }

        $product->delete();

        return redirect()->route('catalog.index')->with('success', 'Товар удалён');
    }

    public function index_new()
    {
        $newProducts = Product::with('category')
            ->latest('id')
            ->take(3)
            ->get();

        return view('index', compact('newProducts'));
    }
}
