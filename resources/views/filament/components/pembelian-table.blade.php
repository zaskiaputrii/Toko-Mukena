<table class="table-auto w-full border-collapse border border-gray-300">
    <thead>
        <tr class="bg-gray-200">
            <th class="border border-gray-300 px-4 py-2">No Faktur</th>
            <th class="border border-gray-300 px-4 py-2">Tanggal Pembelian</th>
            <th class="border border-gray-300 px-4 py-2">Supplier</th>
            <th class="border border-gray-300 px-4 py-2">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        @foreach($pembelians as $pembelian)
            <tr>
                <td class="border border-gray-300 px-4 py-2">{{ $pembelian->no_faktur }}</td>
                <td class="border border-gray-300 px-4 py-2">{{ $pembelian->tgl }}</td>
                <td class="border border-gray-300 px-4 py-2">
                    {{ $pembelian->supplier->nama_supplier ?? '-' }}
                </td>
                <td class="border border-gray-300 px-4 py-2">
                    Rp{{ number_format($pembelian->tagihan, 0, ',', '.') }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>