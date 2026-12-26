@extends('layout')
@section('content')

{{-- Pengaman agar $data selalu ada --}}
@php
    if (!isset($data)) {
        $data = [];
    }
@endphp

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Users</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Users</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="float-sm-right">
                                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">Tambah</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <table id="example1" class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>NO</th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th>Alamat</th>
                                        <th>HP</th>
                                        <th>Kota</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $no = 1; @endphp
                                    
                                    @forelse ($data as $d)
                                        <tr>
                                            <td>{{ $no++ }}</td>
                                            <td>{{ $d['name'] }}</td>
                                            <td>{{ $d['email'] }}</td>
                                            <td>{{ $d['address'] }}</td>
                                            <td>{{ $d['phone_number'] }}</td>
                                            <td>{{ $d['city'] }}</td>
                                            <td>
                                                <form onsubmit="return confirm('Apakah Anda Yakin ?');" 
                                                      action="{{ route('users.destroy', $d['id']) }}" method="POST">
                                                    <a href="{{ route('users.show', $d['id']) }}" class="btn btn-warning btn-sm">EDIT</a>
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm">HAPUS</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">
                                                Data User Belum Tersedia atau Gagal Terhubung ke API Server.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

@endsection