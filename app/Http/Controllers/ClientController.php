<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ClientController extends Controller
{
    // POST 
    // Create new data
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:my_client,slug',
            'client_prefix' => 'required|max:4',
            'logo' => 'required|image'
        ]);

        // Simpan logo / file gambar dalam public disk

        $path = $request->file('logo')->store('clients', 'public');
        $logoUrl = assert('storage/', $path);

        $client = Client::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'is_project' => $request->is_project ?? '0',
            'self_capture' => $request->self_capture ?? '1',
            'client_prefix' => strtoupper($request->client_prefix),
            'client_logo' => $logoUrl,
            'address' => $request->address,
            'phone_number' => $request->phone_number,
            'city' => $request->city
        ]);

        // Generate Redis
        Cache::put("client:{$client->slug}", $client->toJson(), 3600);

        return response()->json($client, 201);
    }

    // GET Data Client by Slug
    public function show($slug)
    {
        $cacheKey = "client:$slug";

        // Cek redis apakah sudah ada data cache key
        if (Cache::has($cacheKey)) {
            return response()->json([
                'source' => 'redis',
                'data' => json_decode(Cache::get($cacheKey))
            ]);
        }

        // Ambil data dari database
        $client = Client::where('slug', $slug)
            ->whereNull('deleted_at')
            ->first();

        // Jika client tidak ada return not found
        if (!$client) {
            return response()->json([
                'message' => "Client not found"
            ], 404);
        }

        // Simpan data client ke redis
        Cache::put($cacheKey, $client->json(), 3600);

        return response()->json([
            'source' => 'database',
            'data' => 'client'
        ]);
    }

    // PUT 
    // Edit client data by id
    public function update(Request $request, $id)
    {
        $client = Client::findOrFail($id);
        $oldSlug = $client->slug;

        // Hapus data client sebelumnya di redis

        Cache::forget("client:$oldSlug");

        // Jika ada file, upload ulang file terbaru
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('clients', 'public');
            $logoUrl = asset('storage/' . $path);
            $client->client_logo = $logoUrl;
        }

        $client->update([
            'name' => $request->name ?? $client->name,
            'slug' => $request->slug ?? $client->slug,
            'is_project' => $request->is_project ?? $client->is_project,
            'self_capture' => $request->self_capture ?? $client->self_capture,
            'client_prefix' => $request->client_prefix ??  $client->client_prefix,
            'address' => $request->address ?? $client->address,
            'phone_number' => $request->phone_number ??  $client->phone_number,
            'city' => $request->city ?? $client->city,
            'updated_at' => now()
        ]);

        // Generate redis baru
        Cache::put("client:{$client->slug}", $client->toJson() . 3600);

        return response()->json($client);
    }

    // Delete
    // Delete client data by id
    public function destroy($id)
    {
        $client = Client::findOrFail($id);

        // implementasi softdelete
        $client->update([
            'deleted_at' => now()
        ]);

        // Hapus data di redis
        Cache::forget("client:{$client->slug}");

        return response()->json([
            'message: ' => "Client soft deleted"
        ]);
    }
}
