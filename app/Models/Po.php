<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Po extends Model
{
    use SoftDeletes;
    protected $guarded  = ['id'];
    protected $dates    = ['deleted_at'];
    protected $table    = 'master_po';

    public function child(): HasMany
    {
        return $this->hasMany(PoChild::class, 'po_id', 'id');
    }

    public function entitas(): BelongsTo
    {
        return $this->belongsTo(Entitas::class, 'entitas_id', 'id');
    }

    public function qr(): BelongsTo
    {
        // withTrashed agar nomor QR tetap tampil walau QR-nya sudah dihapus (soft delete)
        return $this->belongsTo(Qr::class, 'qr_id', 'id')->withTrashed();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function adminInputBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adminInput_by', 'id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by', 'id');
    }

    public function directorBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'director_id', 'id');
    }

    /**
     * Hitung seluruh komponen total PO.
     * Penambah  : subtotal_ukuran_khusus (ke subtotal), PPN, ongkir, biaya_layanan
     * Pengurang : disc / disc_perc, disc_voucher_toko, potongan, PPH, dp
     * total_gross diinput manual oleh user dan tidak ikut dihitung.
     */
    public function calculateTotals(): array
    {
        $children = $this->child;

        // jika tidak ada harga item yang berkoma, seluruh nominal ditampilkan tanpa koma
        // dan hasil akhir (grand total & total) dibulatkan ke atas
        $pakai_desimal = $children->contains(fn($c) => round((float) $c->unit_price, 2) != floor((float) $c->unit_price));

        $subtotal_items = $children->sum(fn($c) => $c->unit_price * $c->qty);
        $subtotal_pph   = $children->where('pph', 1)->sum(fn($c) => $c->unit_price * $c->qty);
        $ukuran_khusus  = (float) $this->subtotal_ukuran_khusus;
        $subtotal       = $subtotal_items + $ukuran_khusus;

        if ($this->disc != NULL) {
            $disc_amount = (float) $this->disc;
            $disc_perc   = $subtotal > 0 ? ($disc_amount / $subtotal) * 100 : 0;
        } else {
            $disc_perc   = (float) $this->disc_perc;
            $disc_amount = $disc_perc / 100 * $subtotal;
        }
        $voucher_toko     = (float) $this->disc_voucher_toko;
        $potongan         = (float) $this->potongan;
        $total_after_disc = $subtotal - $disc_amount - $voucher_toko - $potongan;

        $tax_amount      = (float) $this->tax / 100 * $subtotal_pph;
        // PPN hanya untuk item yang ditandai PPN. Diskon/voucher/potongan dialokasikan proporsional,
        // sehingga dasar PPN = total_after_disc dikurangi porsi item Non-PPN.
        $subtotal_non_ppn = $children->where('ppn', 0)->sum(fn($c) => $c->unit_price * $c->qty);
        $ppn_base         = $subtotal > 0 ? $total_after_disc * ($subtotal - $subtotal_non_ppn) / $subtotal : 0;
        $ppn_amount       = (float) $this->ppn / 100 * $ppn_base;
        // PPH (dipotong) mengurangi, PPN menambah
        $total_after_tax = $total_after_disc - $tax_amount + $ppn_amount;

        $ongkir        = (float) $this->ongkir;
        $biaya_layanan = (float) $this->biaya_layanan;
        $grand_total   = $total_after_tax + $ongkir + $biaya_layanan;

        $total_after_dp = $grand_total - (float) $this->dp;

        if (!$pakai_desimal) {
            // round(.., 2) dulu agar sisa floating point (mis. 4101516.0000001) tidak ikut dibulatkan ke atas
            $grand_total    = ceil(round($grand_total, 2));
            $total_after_dp = ceil(round($total_after_dp, 2));
        }

        return compact(
            'subtotal_items',
            'ukuran_khusus',
            'subtotal',
            'disc_perc',
            'disc_amount',
            'voucher_toko',
            'potongan',
            'total_after_disc',
            'tax_amount',
            'ppn_amount',
            'total_after_tax',
            'ongkir',
            'biaya_layanan',
            'grand_total',
            'total_after_dp',
            'pakai_desimal'
        );
    }
}
