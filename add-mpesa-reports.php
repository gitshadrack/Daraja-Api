<?php
/**
 * Add M-Pesa Reports - M-Pesa Fuliza Package
 * Adds M-Pesa report functionality to ReportController and sidebar menu
 * 
 * Run this after main installation to add report features
 */

$baseDir = getcwd();

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║        Add M-Pesa Reports - M-Pesa Fuliza v1.0.0          ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";

// 1. Copy M-Pesa report view
echo "\n📄 Installing M-Pesa report view...\n";

$reportViewFile = $baseDir . '/resources/views/report/mpesa_report.blade.php';
if (!file_exists($reportViewFile)) {
    $reportViewContent = <<<'BLADE'
@extends('layouts.app')

@section('title', __('lang_v1.mpesa_report'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header no-print">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">{{ __('lang_v1.mpesa_report')}}</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
          @component('components.filters', ['title' => __('report.filters')])
              {!! Form::open(['url' => '#', 'method' => 'get', 'id' => 'mpesa_report_form' ]) !!}
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('location_id', __('purchase.business_location') . ':') !!}
                            {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'placeholder' => __('messages.all'), 'required']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('status', __('sale.status') . ':') !!}
                            {!! Form::select('status', ['completed' => 'Completed', 'pending' => 'Pending', 'failed' => 'Failed'], null, ['class' => 'form-control select2', 'placeholder' => __('messages.all')]); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('mpesa_date_filter', __('report.date_range') . ':') !!}
                            {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'mpesa_date_filter', 'readonly']); !!}
                        </div>
                    </div>
                </div>
              {!! Form::close() !!}
          @endcomponent
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary'])
                <table class="table table-bordered table-striped ajax_view" 
                    id="mpesa_report_table">
                    <thead>
                        <tr>
                            <th>@lang('messages.date')</th>
                            <th>@lang('sale.invoice_no')</th>
                            <th>@lang('contact.customer')</th>
                            <th>@lang('lang_v1.mpesa_phone')</th>
                            <th>@lang('lang_v1.mpesa_receipt')</th>
                            <th>@lang('sale.amount')</th>
                            <th>@lang('sale.status')</th>
                            <th>@lang('lang_v1.completed_at')</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr class="bg-gray font-17 footer-total text-center">
                            <td colspan="5"><strong>@lang('sale.total'):</strong></td>
                            <td id="footer_mpesa_amount"></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            @endcomponent
        </div>
    </div>
</section>
<!-- /.content -->

@endsection

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            //M-Pesa report table
            updateMpesaReport();

            $('#mpesa_date_filter').daterangepicker(
                dateRangeSettings,
                function(start, end) {
                    $('#mpesa_date_filter').val(
                        start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format)
                    );
                    mpesa_report_table.ajax.reload();
                }
            );
            $('#mpesa_date_filter').on('cancel.daterangepicker', function(ev, picker) {
                $('#mpesa_date_filter').val('');
                mpesa_report_table.ajax.reload();
            });
            mpesa_report_table = $('#mpesa_report_table').DataTable({
                processing: true,
                serverSide: true,
                aaSorting: [[0, 'desc']],
                ajax: {
                    url: '/reports/mpesa-report',
                    data: function(d) {
                        var start = '';
                        var end = '';
                        if ($('#mpesa_date_filter').val()) {
                            start = $('input#mpesa_date_filter')
                                .data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            end = $('input#mpesa_date_filter')
                                .data('daterangepicker')
                                .endDate.format('YYYY-MM-DD');
                        }
                        d.start_date = start;
                        d.end_date = end;
                        d.location_id = $('#location_id').val();
                        d.status = $('#status').val();
                    },
                },
                columns: [
                    { data: 'created_at', name: 'transaction_payments.created_at' },
                    { data: 'invoice_no', name: 't.invoice_no' },
                    { data: 'customer', name: 'c.name', searchable: false },
                    { data: 'mpesa_phone_formatted', name: 'transaction_payments.mpesa_phone_number' },
                    { data: 'mpesa_receipt_formatted', name: 'transaction_payments.mpesa_receipt_number' },
                    { data: 'mpesa_amount', name: 'transaction_payments.mpesa_amount' },
                    { data: 'mpesa_status', name: 'transaction_payments.mpesa_status' },
                    { data: 'paid_on', name: 'transaction_payments.paid_on' },
                ],
                fnDrawCallback: function(oSettings) {
                    var total_amount = 0;
                    
                    $('#mpesa_report_table tbody tr').each(function() {
                        var amount_td = $(this).find('td:eq(5)');
                        if (amount_td.length) {
                            var amount = parseFloat(amount_td.text()) || 0;
                            total_amount += amount;
                        }
                    });

                    $('#footer_mpesa_amount').html(__currency_trans_from_en(total_amount, true));
                    __currency_convert_recursively($('#mpesa_report_table'));
                },
            });

            $(document).on('change', '#location_id, #status', function() {
                mpesa_report_table.ajax.reload();
            });
        });

        function updateMpesaReport() {
            // Function placeholder for additional report functionality
        }
    </script>
@endsection
BLADE;

    file_put_contents($reportViewFile, $reportViewContent);
    echo "  ✅ M-Pesa report view created\n";
} else {
    echo "  ℹ️  M-Pesa report view already exists\n";
}

// 2. Add report method to ReportController
echo "\n📝 Updating ReportController...\n";

$reportControllerFile = $baseDir . '/app/Http/Controllers/ReportController.php';
if (file_exists($reportControllerFile)) {
    $controllerContent = file_get_contents($reportControllerFile);
    
    // Check if method already exists
    if (strpos($controllerContent, 'function getMpesaReport') === false) {
        // Find the end of the class (before the last closing brace)
        $lastBrace = strrpos($controllerContent, '}');
        
        $mpesaReportMethod = <<<'PHP'

    /**
     * M-Pesa report - shows all M-Pesa transactions
     */
    public function getMpesaReport(Request $request)
    {
        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        if ($request->ajax()) {
            $query = \App\TransactionPayment::leftjoin('transactions as t', 'transaction_payments.transaction_id', '=', 't.id')
                ->leftjoin('contacts as c', 't.contact_id', '=', 'c.id')
                ->where('transaction_payments.business_id', $business_id)
                ->where('transaction_payments.method', 'mpesa')
                ->select(
                    'transaction_payments.id as DT_RowId',
                    'transaction_payments.mpesa_transaction_id',
                    'transaction_payments.mpesa_receipt_number',
                    'transaction_payments.mpesa_phone_number',
                    'transaction_payments.mpesa_amount',
                    'transaction_payments.mpesa_status',
                    'transaction_payments.paid_on',
                    'transaction_payments.created_at',
                    't.invoice_no',
                    't.id as transaction_id',
                    'c.name as customer_name',
                    'c.mobile as customer_mobile'
                )
                ->orderBy('transaction_payments.created_at', 'desc');

            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(transaction_payments.created_at)'), [$start_date, $end_date]);
            }

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('t.location_id', $permitted_locations);
            }

            if (!empty($request->get('location_id'))) {
                $query->where('t.location_id', $request->get('location_id'));
            }

            if (!empty($request->get('status'))) {
                $query->where('transaction_payments.mpesa_status', $request->get('status'));
            }

            return Datatables::of($query)
                ->editColumn('created_at', function ($row) {
                    return \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i:s');
                })
                ->editColumn('paid_on', function ($row) {
                    return $row->paid_on ? \Carbon\Carbon::parse($row->paid_on)->format('Y-m-d H:i:s') : '-';
                })
                ->editColumn('mpesa_status', function ($row) {
                    $status = $row->mpesa_status ?: 'pending';
                    $badge_class = $status == 'completed' ? 'success' : 
                                  ($status == 'failed' ? 'danger' : 'warning');
                    return '<span class="label label-' . $badge_class . '">' . ucfirst($status) . '</span>';
                })
                ->editColumn('mpesa_amount', function ($row) {
                    return $row->mpesa_amount ?: 0;
                })
                ->editColumn('invoice_no', function ($row) {
                    if (!empty($row->transaction_id)) {
                        return '<a data-href="' . action([\App\Http\Controllers\SellController::class, 'show'], [$row->transaction_id])
                            . '" href="#" data-container=".view_modal" class="btn-modal">' . $row->invoice_no . '</a>';
                    }
                    return '-';
                })
                ->addColumn('customer', function ($row) use ($business_id) {
                    if ($row->customer_name) {
                        $customer = $row->customer_name;
                        if ($row->customer_mobile) {
                            $customer .= '<br><small>' . $row->customer_mobile . '</small>';
                        }
                        return $customer;
                    }
                    
                    if ($row->mpesa_phone_number) {
                        $matchedCustomer = \App\Contact::where('business_id', $business_id)
                            ->where('mobile', 'LIKE', '%' . substr($row->mpesa_phone_number, -9) . '%')
                            ->first();
                            
                        if ($matchedCustomer) {
                            $customer = $matchedCustomer->name;
                            if ($matchedCustomer->mobile) {
                                $customer .= '<br><small>' . $matchedCustomer->mobile . '</small>';
                            }
                            return $customer . '<br><span class="label label-info" style="font-size:9px;">Auto-matched</span>';
                        }
                    }
                    
                    return '-';
                })
                ->addColumn('mpesa_phone_formatted', function ($row) {
                    return $row->mpesa_phone_number ?: '-';
                })
                ->addColumn('mpesa_receipt_formatted', function ($row) {
                    return $row->mpesa_receipt_number ?: '-';
                })
                ->rawColumns(['mpesa_status', 'invoice_no', 'customer'])
                ->make(true);
        }

        $business_locations = \App\BusinessLocation::forDropdown($business_id);

        return view('report.mpesa_report')
            ->with(compact('business_locations'));
    }

PHP;

        // Insert before the last closing brace
        $controllerContent = substr_replace($controllerContent, $mpesaReportMethod . "\n", $lastBrace, 0);
        file_put_contents($reportControllerFile, $controllerContent);
        echo "  ✅ getMpesaReport method added to ReportController\n";
    } else {
        echo "  ℹ️  getMpesaReport method already exists\n";
    }
} else {
    echo "  ⚠️  ReportController not found\n";
}

// 3. Add to sidebar menu
echo "\n📋 Updating sidebar menu...\n";

$sidebarFile = $baseDir . '/app/Http/Middleware/AdminSidebarMenu.php';
if (file_exists($sidebarFile)) {
    $sidebarContent = file_get_contents($sidebarFile);
    
    // Check if M-Pesa report menu already exists
    if (strpos($sidebarContent, 'mpesa_report') === false) {
        // Find the Reports menu section and add M-Pesa report
        // Look for the reports menu array
        if (preg_match('/\'icon\'\s*=>\s*\'fa\s+fa-bar-chart-o\',.*?\'submenu\'\s*=>\s*\[/s', $sidebarContent, $matches, PREG_OFFSET_CAPTURE)) {
            $insertPosition = $matches[0][1] + strlen($matches[0][0]);
            
            $mpesaMenuItem = <<<'PHP'

                        [
                            'route' => action([\App\Http\Controllers\ReportController::class, 'getMpesaReport']),
                            'label' => __('lang_v1.mpesa_report'),
                            'icon' => '',
                            'active' => request()->segment(2) == 'mpesa-report'
                        ],
PHP;
            
            $sidebarContent = substr_replace($sidebarContent, $mpesaMenuItem, $insertPosition, 0);
            file_put_contents($sidebarFile, $sidebarContent);
            echo "  ✅ M-Pesa report added to sidebar menu\n";
        } else {
            echo "  ⚠️  Could not find Reports menu section\n";
        }
    } else {
        echo "  ℹ️  M-Pesa report already in sidebar menu\n";
    }
} else {
    echo "  ⚠️  AdminSidebarMenu.php not found\n";
}

// 4. Update language file
echo "\n🌐 Updating language file...\n";

$langFile = $baseDir . '/lang/en/lang_v1.php';
if (file_exists($langFile)) {
    $langContent = file_get_contents($langFile);
    
    $keysToAdd = [
        'mpesa_report' => 'M-Pesa Report',
        'mpesa_phone' => 'M-Pesa Phone',
        'mpesa_receipt' => 'M-Pesa Receipt',
        'completed_at' => 'Completed At'
    ];
    
    $keysAdded = [];
    foreach ($keysToAdd as $key => $value) {
        if (strpos($langContent, "'$key'") === false) {
            $keysAdded[] = $key;
        }
    }
    
    if (!empty($keysAdded)) {
        // Add keys before the closing ];
        $lastBracket = strrpos($langContent, '];');
        $additions = "\n    // M-Pesa Report\n";
        foreach ($keysToAdd as $key => $value) {
            $additions .= "    '$key' => '$value',\n";
        }
        
        $langContent = substr_replace($langContent, $additions, $lastBracket, 0);
        file_put_contents($langFile, $langContent);
        echo "  ✅ Language keys added: " . implode(', ', $keysAdded) . "\n";
    } else {
        echo "  ℹ️  Language keys already exist\n";
    }
} else {
    echo "  ⚠️  lang_v1.php not found\n";
}

// 5. Clear caches
echo "\n🧹 Clearing caches...\n";
$commands = [
    'php artisan view:clear',
    'php artisan cache:clear',
    'php artisan config:clear',
    'php artisan route:clear'
];

foreach ($commands as $cmd) {
    exec("cd $baseDir && $cmd 2>&1", $output, $return);
    if ($return === 0) {
        echo "  ✓ " . explode(' ', $cmd)[2] . "\n";
    }
}

// Summary
echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║              M-Pesa Reports Installation Complete!        ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

echo "✅ Installed:\n";
echo "  • M-Pesa report view (mpesa_report.blade.php)\n";
echo "  • ReportController::getMpesaReport() method\n";
echo "  • Sidebar menu item under Reports\n";
echo "  • Language translations\n";
echo "  • Route (already added by add-mpesa-routes.php)\n";
echo "\n";

echo "📊 Access M-Pesa Report:\n";
echo "  Navigate to: Reports → M-Pesa Report\n";
echo "  Or visit: " . (isset($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] : 'http://localhost') . "/reports/mpesa-report\n";
echo "\n";

echo "✨ M-Pesa reports feature is ready!\n\n";
