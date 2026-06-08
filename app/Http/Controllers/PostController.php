<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\PostResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PostController extends Controller
{
    /**
     * index
     *
     * @return void
     */
    public function index()
    {
        // Ambil semua data posts terbaru
        $posts = Post::latest()->paginate(5);

        // Kembalikan kumpulan data posts sebagai resource API
        return new PostResource(true, 'List Data Posts', $posts);
    }

    /**
     * store
     *
     * @param  mixed $request
     * @return void
     */
    public function store(Request $request)
    {
        // Validasi data input
        $validator = Validator::make($request->all(), [
            'image'     => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'title'     => 'required',
            'content'   => 'required',
        ]);

        // Cek jika validasi gagal
        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Proses upload image ke dalam folder storage
        $image = $request->file('image');
        $image->storeAs('public/posts', $image->hashName());

        // Simpan data post baru ke database
        $post = Post::create([
            'image'     => $image->hashName(),
            'title'     => $request->title,
            'content'   => $request->content,
        ]);

        // Kembalikan response sukses menggunakan PostResource
        return new PostResource(true, 'Data Post Berhasil Ditambahkan!', $post);
    }

    /**
     * show
     *
     * @param  mixed $id
     * @return void
     */
    public function show($id)
    {
        // Cari data post berdasarkan ID
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Data tidak ditemukan!'], 404);
        }

        // Kembalikan detail post tunggal sebagai resource API
        return new PostResource(true, 'Detail Data Post!', $post);
    }

    /**
     * update
     *
     * @param  mixed $request
     * @param  mixed $id
     * @return void
     */
    public function update(Request $request, $id)
    {
        // Validasi data input
        $validator = Validator::make($request->all(), [
            'title'     => 'required',
            'content'   => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Cari data post berdasarkan ID
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Data tidak ditemukan!'], 404);
        }

        // Cek jika ada file image baru yang di-upload
        if ($request->hasFile('image')) {

            // Validasi format gambar baru
            $imageValidator = Validator::make($request->all(), [
                'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            if ($imageValidator->fails()) {
                return response()->json($imageValidator->errors(), 422);
            }

            // Upload image baru ke storage
            $image = $request->file('image');
            $image->storeAs('public/posts', $image->hashName());

            // Hapus file image lama dari storage agar tidak penuh
            Storage::delete('public/posts/'.basename($post->image));

            // Update post dengan image baru
            $post->update([
                'image'     => $image->hashName(),
                'title'     => $request->title,
                'content'   => $request->content,
            ]);

        } else {

            // Update post tanpa mengganti image lama
            $post->update([
                'title'     => $request->title,
                'content'   => $request->content,
            ]);
        }

        return new PostResource(true, 'Data Post Berhasil Diubah!', $post);
    }

    /**
     * destroy
     *
     * @param  mixed $id
     * @return void
     */
    public function destroy($id)
    {
        // Cari data post berdasarkan ID
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Data tidak ditemukan!'], 404);
        }

        // Hapus file image dari folder storage sebelum menghapus datanya dari database
        Storage::delete('public/posts/'.basename($post->image));

        // Hapus data dari database
        $post->delete();

        return new PostResource(true, 'Data Post Berhasil Dihapus!', null);
    }
}