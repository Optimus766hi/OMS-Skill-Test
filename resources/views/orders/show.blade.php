@extends('layouts.admin')

@section('content')
    <div class="mb-3">
        <a href="{{ route('orders.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
        </a>
    </div>

    <div class="row">
        <!-- Informasi Utama & Update Lifecycle -->
        <div class="col-md-4">
            <div class="card card-primary card-outline">
                <div class="card-body box-profile">
                    <h3 class="profile-username text-center">{{ $order->order_number }}</h3>
                    <p class="text-muted text-center">Lifecycle: <strong>{{ $order->status }}</strong></p>

                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item">
                            <b>Total Tagihan</b> <a class="float-right text-dark">Rp
                                {{ number_format($order->total_amount, 0, ',', '.') }}</a>
                        </li>
                        <li class="list-group-item">
                            <b>Ongkos Kirim</b> <a class="float-right text-dark">Rp
                                {{ number_format($order->shipping_cost, 0, ',', '.') }}</a>
                        </li>
                        <li class="list-group-item">
                            <b>Tanggal Order</b> <a
                                class="float-right text-dark">{{ $order->created_at->format('d/m/Y H:i') }}</a>
                        </li>
                    </ul>

                    <hr>

                    <!-- Form Update Lifecycle Status -->
                    <form action="{{ route('orders.updateStatus', $order->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label>Update Order Lifecycle</label>
                            <select name="status" class="form-control">
                                @foreach ($lifecycleStatuses as $status)
                                    <option value="{{ $status }}" {{ $order->status == $status ? 'selected' : '' }}>
                                        {{ $status }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Nomor Resi (Tracking Number)</label>
                            <input type="text" name="tracking_number" class="form-control"
                                value="{{ $order->tracking_number }}" placeholder="Masukkan resi jika status SHIPPED">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block"><b>Simpan Perubahan Status</b></button>
                    </form>

                    <!-- Form Cancel/Failed -->
                    @if (!in_array($order->status, ['COMPLETED', 'CANCELLED', 'FAILED']))
                        <form action="{{ route('orders.destroy', $order->id) }}" method="POST" class="mt-2"
                            onsubmit="return confirm('Batalkan pesanan ini secara permanen?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-block"><b>Batalkan Pesanan
                                    (CANCEL)</b></button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Detail Item Snapshot -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Snapshot Item Pesanan</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID Produk API</th>
                                <th>Nama Produk</th>
                                <th>Harga Snapshot</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>#{{ $item->product_id }}</td>
                                    <td>{{ $item->product_name }}</td>
                                    <td>Rp {{ number_format($item->price_at_order, 0, ',', '.') }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>Rp {{ number_format($item->price_at_order * $item->quantity, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
