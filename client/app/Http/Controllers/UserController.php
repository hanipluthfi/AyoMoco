<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index()
    {
        $data = [];

        try {
            $response = Http::get('http://localhost:8000/api/v1/users');
            if ($response->successful()) {
                $json = $response->json();
                $data = $json['data'] ?? $json;
            }
        } catch (\Exception $e) {
            $data = [];
        }

        return view('users.index')->with('data', $data);
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->validate($request, [
            'name'         => 'required',
            'email'        => 'required',
            'password'     => 'required',
            'address'      => 'required',
            'phone_number' => 'required',
            'city'         => 'required',
            'roles'        => 'required',
        ]);

        $send_request = Http::post('http://localhost:8000/api/v1/users', [
            'name'         => $request->name,
            'email'        => $request->email,
            'password'     => $request->password,
            'address'      => $request->address,
            'phone_number' => $request->phone_number,
            'city'         => $request->city,
            'roles'        => $request->roles
        ]);

        $response = $send_request->json();

        if (isset($response['status']) && $response['status'] == true) {
            return redirect()->route('users.index')->with(['success' => 'Data Berhasil Disimpan!']);
        } else {
            return redirect()->route('users.index')->with(['error' => 'Data gagal Disimpan!']);
        }
    }

    public function show(string $id): View
    {
        $response = Http::get('http://localhost:8000/api/v1/users/' . $id);

        if (isset($response['status']) && $response['status'] === true) {
            $dt = $response->json()['data'];
            return view('users.show')->with('dt', $dt);
        } else {
            return redirect()->route('users.index')->with(['error' => 'Data tidak ditemukan']);
        }
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $this->validate($request, [
            'name'         => 'required',
            'email'        => 'required',
            'address'      => 'required',
            'phone_number' => 'required',
            'city'         => 'required',
            'roles'        => 'required',
        ]);

        $send_request = Http::post('http://localhost:8000/api/v1/users/' . $id, [
            'name'         => $request->name,
            'email'        => $request->email,
            'address'      => $request->address,
            'phone_number' => $request->phone_number,
            'city'         => $request->city,
            'roles'        => $request->roles,
            '_method'      => 'PATCH'
        ]);

        $response = $send_request->json();

        if (isset($response['status']) && $response['status'] === true) {
            return redirect()->route('users.index')->with(['success' => 'Data Berhasil Disimpan!']);
        } else {
            return redirect()->route('users.index')->with(['error' => 'Data gagal Disimpan!']);
        }
    }

    public function destroy($id): RedirectResponse
    {
        $response = Http::delete('http://localhost:8000/api/v1/users/' . $id);

        if (isset($response['status']) && $response['status'] === true) {
            return redirect()->route('users.index')->with(['success' => 'Data Berhasil Dihapus!']);
        } else {
            return redirect()->route('users.index')->with(['error' => 'Data tidak ditemukan']);
        }
    }
}