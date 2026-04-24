<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// untuk tambahan db
use Illuminate\Support\Facades\DB;

class Pembelian extends Model
{
    use HasFactory;

    protected $table = 'pembelian'; // Nama tabel eksplisit

    protected $guarded = [];

    public static function getKodeFaktur()
    {
        // query nomor faktur pembelian terakhir
        $sql = "SELECT IFNULL(MAX(no_faktur), 'FB-0000000') as no_faktur 
                FROM pembelian";
        $kodefaktur = DB::select($sql);

        // ambil hasil query
        foreach ($kodefaktur as $kdfktr) {
            $kd = $kdfktr->no_faktur;
        }

        // mengambil 7 digit terakhir dari string FB-0000001
        $noawal = substr($kd, -7);
        $noakhir = $noawal + 1;

        // membuat nomor faktur baru, contoh FB-0000001
        $noakhir = 'FB-' . str_pad($noakhir, 7, "0", STR_PAD_LEFT);

        return $noakhir;
    }

    // relasi ke tabel supplier
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    // relasi ke tabel pembelian barang
    public function pembelianBarang()
    {
        return $this->hasMany(PembelianBarang::class, 'pembelian_id');
    }
}