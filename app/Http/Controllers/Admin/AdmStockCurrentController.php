<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\Outlet;
use App\Models\Category;
use App\Models\Entitas;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

use App\Services\StockReportService;

class AdmStockCurrentController extends Controller
{
    public function index(Request $request)
    {
        $allCategory    = Category::all();
        $allEntitas     = Entitas::all();
        $lokasi         = Auth::user()->loc_id;
        // jika yang login adalah roles berikut
        if (
            Auth::user()->roles[0]->name == "masteradmin"
            || Auth::user()->roles[0]->name == "pengadaan"
            || Auth::user()->roles[0]->name == "gudang"
        ) {
            $data       = Stock::query();
            $allGudang  = Outlet::all();
        } else {
            $data       = Stock::where('lokasi_id', $lokasi);
            $allGudang  = Outlet::where('id', $lokasi)->get();
        }

        if ($request->ajax()) {
            // filter werehouse
            if ($request->gudang) {
                $gudang_id  = $request->gudang;
                $data       = $data->where('lokasi_id', $gudang_id);
            }
            // filter category
            if ($request->category) {
                $cat_id     = $request->category;
                $data->whereHas('item_varian.itemMaster', function ($q) use ($cat_id) {
                    $q->where('category_id', $cat_id);
                });
            }
            // filter entitas
            if ($request->entitas) {
                $entitas_id = $request->entitas;
                $data       = $data->where('entitas_id', $entitas_id);
            }

            // get data
            $data = $data->get();

            // cek duplikasi data
            $duplicateKeys = $data
                ->groupBy(function ($row) {
                    return $row->item_varian_id . '-' . $row->lokasi_id . '-' . $row->entitas_id;
                })
                ->filter(function ($group) {
                    return $group->count() > 1;
                })
                ->keys();

            $data->each(function ($row) use ($duplicateKeys) {
                $key = $row->item_varian_id . '-' . $row->lokasi_id . '-' . $row->entitas_id;
                $row->is_duplicate = $duplicateKeys->contains($key);
            });

            return DataTables::of($data)
                ->addIndexColumn()
                ->setRowClass(function ($row) {
                    return $row->is_duplicate ? 'class_duplicate' : '';
                })
                ->addColumn('action', function ($row) {
                    if (Auth::user()->roles[0]->name == "masteradmin") {
                        return '<ul class="list-inline mb-0">
                                <li class="list-inline-item">
                                    <a data-bs-toggle="tooltip" data-bs-placement="top" data-bs-original-title="Delete" href="#" class="avtar avtar-xs btn-link-danger btn-pc-default btn-delete" data-id="' . $row->id . '" type="submit"><i class="ti ti-trash f-20"></i></a>
                                </li>
                                <li class="list-inline-item">
                                    <a data-bs-toggle="modal" data-bs-target="#modalEdit" data-bs-placement="top" title="Edit" href="' . route('stockCurrent.ubah', $row->id) . '" class="avtar avtar-xs btn-link-success btn-pc-default btn-edit"><i class="ti ti-edit f-20"></i></a>
                                </li>
                            </ul>';
                    } else {
                        return "";
                    }
                })
                ->addColumn('last_update', function ($row) {
                    return tanggalIndoWaktuLidgkap($row->updated_at);
                })
                ->addColumn('sku', function ($row) {
                    return $row->item_varian->sku_varian;
                })
                ->addColumn('item', function ($row) {
                    $badge = '';
                    if ($row->is_duplicate) {
                        $badge = '<span class="d-flex align-items-center badge bg-light-danger ms-2 f-14">
                            <i class="ph-duotone ph-warning-octagon me-1"></i> 
                            <span>Duplicate</span></span>';
                    }
                    return '<div class="d-flex align-items-center justify-content-between">
                        <p class="fw-bold mb-0">' . $row->item_varian->name_varian . '</p>
                        ' . $badge . '
                    </div>';
                })
                ->addColumn('variant', function ($row) {
                    return '<code>' . $row->item_varian->kode_varian . '</code>';
                })
                ->addColumn('werehouse', function ($row) {
                    return '<div class="d-flex flex-column">
                        <p class="fw-bold mb-0">' . $row->lokasi->nama . '</p>
                        <p class="text-muted mb-0">' . $row->entitas->entitas_name . '</p>
                    </div>';
                })
                ->addColumn('entity', function ($row) {
                    return $row->entitas->entitas_name;
                })
                ->addColumn('category', function ($row) {
                    return $row->item_varian->itemMaster->category->title;
                })
                ->addColumn('qty', function ($row) {
                    return $row->jumlah;
                })
                ->rawColumns(['action', 'last_update', 'item', 'werehouse', 'sku', 'entity', 'category', 'qty'])
                ->make(true);
        }
        return view('pages.stock.current.index', compact('allGudang', 'allCategory', 'allEntitas'));
    }

    public function downloadReport($whid, $cat, $entitas, StockReportService $reportService)
    {
        // dd($stocks);
        // $customPaper    = [0, 0, 220, 425];
        $pdf    = $reportService->generatePdf($whid, $cat, $entitas);
        if ($whid != "all") {
            $werehouse = namaLokasi($whid);
        } else {
            $werehouse = "Semua Gudang";
        }
        $waktu          = tanggalIndoWaktu(date('Y-m-d H:i:s'));
        $filename       = 'Stock Report - ' . $werehouse . ' - ' . $waktu . '.pdf';
        return $pdf->stream($filename);
    }

    public function downloadReportGabungan($whid, $cat, StockReportService $reportService)
    {
        $pdf    = $reportService->generatePdfGabungan($whid, $cat);
        if ($whid != "all") {
            $werehouse = namaLokasi($whid);
        } else {
            $werehouse = "Semua Gudang";
        }
        $waktu          = tanggalIndoWaktu(date('Y-m-d H:i:s'));
        $filename       = 'Stock Report Gabungan - ' . $werehouse . ' - ' . $waktu . '.pdf';
        return $pdf->stream($filename);
    }

    public function edit(int $id)
    {
        $data               = Stock::where('id', $id)->first();
        $entitas            = Entitas::all();
        $gudang             = Outlet::all();

        return view('pages.stock.current.edit', compact('data', 'entitas', 'gudang'));
    }

    public function update(Request $request, int $id)
    {
        $data   = Stock::where('id', $id)->first();
        $input  = $request->all();
        try {
            $cek = Stock::where('item_varian_id', $data->item_varian_id)
                ->where('lokasi_id', $input['werehouse_id'])
                ->where('entitas_id', $input['entitas_id'])
                ->where('id', '!=', $id)
                ->first();
            if ($cek == null) {
                DB::beginTransaction();
                $data->lokasi_id        = $input['werehouse_id'];
                $data->jumlah           = $input['jumlah'];
                $data->entitas_id       = $input['entitas_id'];
                $data->save();
                DB::commit();
            } else {
                return response()->json(['success' => false, 'message' => "Error: Item sudah terdaftar pada lokasi dan entitas yang sama"]);
            }
            return response()->json(['success' => true]);
        } catch (\Throwable $th) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => "Error: " . $th->getMessage()]);
        }
    }

    public function destroy(int $id)
    {
        try {
            $data = Stock::findOrFail($id);
            $data->delete();
            return response()->json(['success' => true]);
        } catch (\Throwable $th) {
            return response()->json(['success' => false, 'message' => "Error: " . $th->getMessage()]);
        }
    }
}
