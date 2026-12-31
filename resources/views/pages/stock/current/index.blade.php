@extends('layouts.main')

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/css/plugins/fixedColumns.bootstrap5.min.css') }}" />
@endpush

@section('content')
    <x-page-header title="List Stock" module="Stock Current">
        <li class="breadcrumb-item">Stock</li>
        <li class="breadcrumb-item">Stock Current</li>
    </x-page-header>

    <div class="row g-2 align-items-center mb-4 mt-3 justify-content-between p-sm-0">
        <div class="col-12 col-lg-auto">
            <button class="btn btn-light-primary d-flex align-items-center justify-content-between w-100" type="button"
                data-bs-toggle="collapse" data-bs-target="#collapseExample" aria-expanded="false"
                aria-controls="collapseExample">
                <div>
                    <i class="ph-duotone ph-funnel icon-search me-2"></i>
                    <span>Data Filter</span>
                </div>
                <i data-feather="chevron-down" class="icon-search ms-3"></i>
            </button>
        </div>
        <div class="col">
            <div class="d-flex flex-column flex-lg-row gap-2 justify-content-end">
                <div class="">
                    <button id="btnDownload" class="btn btn-light-secondary d-flex align-items-center me-3 me-sm-0 w-100"
                        type="button">
                        <i class="ph-duotone ph-download icon-search me-2"></i>
                        <span>Download Data</span></button>
                </div>
                <div class="">
                    <button id="btnDownloadGabungan"
                        class="btn btn-light-secondary d-flex align-items-center me-3 me-sm-0 w-100" type="button"
                        title="Qty per item digabung dari semua entitas">
                        <i class="ph-duotone ph-stack icon-search me-2"></i>
                        <span>Download Data Gabungan</span></button>
                </div>
                <div class="">
                    <div class="form-search w-100">
                        <i class="ph-duotone ph-magnifying-glass icon-search"></i>
                        <input type="search" id="search" class="form-control" placeholder="Search here...">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="border-0 mb-3">
        <div class="collapse" id="collapseExample">
            <div class="row">
                <div class="col-12 col-lg-4 text-start mb-2 mb-lg-0">
                    <div class="form-search w-100">
                        <i class="ph-duotone ph-house icon-search"></i>
                        <select class="form-control w-100" id="fl_werehouse">
                            @hasanyrole('masteradmin|admin|pengadaan|gudang')
                                <option value="">All Werehouses</option>
                            @endhasanyrole
                            @foreach ($allGudang as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12 col-lg-4 text-start mb-2 mb-lg-0">
                    <div class="form-search w-100">
                        <i class="ph-duotone ph-package icon-search"></i>
                        <select class="form-control w-100" id="fl_category">
                            <option value="">All Categories</option>
                            @foreach ($allCategory as $c)
                                <option value="{{ $c->id }}">{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @hasanyrole('masteradmin|admin|pengadaan|gudang')
                    <div class="col-12 col-lg-4 text-start mb-2 mb-lg-0">
                        <div class="form-search w-100">
                            <i class="ph-duotone ph-star icon-search"></i>
                            <select class="form-control w-100" id="fl_entitas">
                                <option value="">All Entities</option>
                                @foreach ($allEntitas as $e)
                                    <option value="{{ $e->id }}">{{ $e->entitas_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endhasanyrole
            </div>
        </div>
    </div>

    @php
        $thead = ['No', 'SKU', 'Item', 'Category', 'Werehouse', 'Qty', 'Last Update', 'Action'];
    @endphp
    <x-datatable :thead=$thead :filter="null">
    </x-datatable>

    <div id="modalEdit" class="modal fade" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog"
        aria-labelledby="modalEditTitle">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content"></div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ asset('assets/js/plugins/dataTables.fixedColumns.min.js') }}"></script>
    <script type="text/javascript">
        $("#modalEdit").on("show.bs.modal", function(e) {
            var link = $(e.relatedTarget);
            $(this).find(".modal-content").load(link.attr("href"));
        });

        let table = $('#myTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('stockCurrent.index') }}",
                data: function(d) {
                    d.gudang = $('#fl_werehouse').val();
                    d.category = $('#fl_category').val();
                    d.entitas = $('#fl_entitas').val();
                }
            },
            scrollY: true,
            scrollX: true,
            scrollCollapse: true,
            fixedColumns: {
                leftColumns: 1,
                rightColumns: 1
            },
            lengthMenu: [30, 60, 120, 180, 210, 300],
            "dom": '<"my-0"t><"d-flex justify-content-between align-items-center mx-3 mb-2"<"d-flex justify-content-start mx-2" <"me-2 pt-2"l>><"pt-2"p>>',
            order: [
                [0, 'asc']
            ],
            columns: [{
                    data: null,
                    name: 'no',
                    class: 'text-center py-lg-0 py-sm-1',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'sku',
                    name: 'sku',
                    class: 'py-lg-0 py-sm-1 text-center',
                },
                {
                    data: 'item',
                    name: 'item',
                    class: 'py-lg-0 py-sm-1',
                },
                {
                    data: 'category',
                    name: 'category',
                    visible: true,
                    class: 'py-lg-0 py-sm-1 text-center',
                },
                {
                    data: 'werehouse',
                    name: 'werehouse',
                    class: 'py-lg-0 py-sm-1 text-start',
                },
                {
                    data: 'qty',
                    name: 'qty',
                    visible: true,
                    class: 'py-lg-0 py-sm-1 text-center',
                },
                {
                    data: 'last_update',
                    name: 'last_update',
                    visible: true,
                    class: 'py-lg-0 py-sm-1 text-center',
                },
                {
                    data: 'action',
                    name: 'action',
                    visible: true,
                    class: 'py-lg-0 py-sm-1 text-center',
                }
            ],
            createdRow: function(row, data, dataIndex) {
                var api = this.api();
                $('td', row).each(function(colIndex) {
                    // Mengambil title langsung dari konfigurasi kolom DataTables
                    var title = api.column(colIndex).header().textContent.trim();
                    $(this).attr('data-label', title);
                });
            }
        });

        $('#search').keyup(function() {
            table.search($(this).val()).draw();
        });

        $('#fl_werehouse, #fl_category, #fl_entitas').on('change', function() {
            table.ajax.reload();
        });

        table.on('draw', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipTriggerList1 = [].slice.call(document.querySelectorAll('[title]'));
            tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            tooltipTriggerList1.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        $('#btnDownload').on('click', function() {
            let warehouse = $('#fl_werehouse').val() || 'all';
            let category = $('#fl_category').val() || 'all';
            let entitas = $('#fl_entitas').val() || 'all';

            let url =
                "{{ route('stockCurrent.downloadReport', ['whid' => ':whid', 'cat' => ':cat', 'entitas' => ':entitas']) }}"
                .replace(':whid', warehouse).replace(':cat', category).replace(':entitas', entitas);

            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.click();
        });

        $('#btnDownloadGabungan').on('click', function() {
            let warehouse = $('#fl_werehouse').val() || 'all';
            let category = $('#fl_category').val() || 'all';

            let url =
                "{{ route('stockCurrent.downloadReportGabungan', ['whid' => ':whid', 'cat' => ':cat']) }}"
                .replace(':whid', warehouse).replace(':cat', category);

            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.click();
        });

        $(document).on('click', '.btn-delete', function() {
            let id = $(this).data('id');
            var url = "{{ route('stockCurrent.hapus', ':id:') }}";
            var url = url.replace(':id:', id);

            if (confirm('Delete this data?')) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    beforeSend: showLoader(),
                    success: function(res) {
                        table.ajax.reload(null, false);
                        hideLoader();
                        showToastSuccess("Data has been deleted");
                    },
                    error: function() {
                        hideLoader();
                        showToastError("Error while deleting data");
                    }
                });
            }
        });
    </script>
@endpush
