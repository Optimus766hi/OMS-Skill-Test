@extends('layouts.admin')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Daftar Order Lifecycle</h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status Lifecycle</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                                <tr>
                                    <td><strong>{{ $order->order_number }}</strong></td>
                                    <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                                    <td>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                    <td>
                                        @php
                                            $badge = 'badge-secondary';
                                            if ($order->status == 'PENDING_PAYMENT') {
                                                $badge = 'badge-warning';
                                            }
                                            if ($order->status == 'PAID') {
                                                $badge = 'badge-info';
                                            }
                                            if ($order->status == 'PROCESSING') {
                                                $badge = 'badge-primary';
                                            }
                                            if ($order->status == 'SHIPPED') {
                                                $badge = 'badge-indigo';
                                            }
                                            if ($order->status == 'COMPLETED') {
                                                $badge = 'badge-success';
                                            }
                                            if (in_array($order->status, ['FAILED', 'CANCELLED'])) {
                                                $badge = 'badge-danger';
                                            }
                                        @endphp
                                        <span class="badge {{ $badge }} p-2">{{ $order->status }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('orders.show', $order->id) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> Detail & Kelola
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center">Belum ada data pesanan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer clearfix">
                    {{ $orders->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
@endsection
