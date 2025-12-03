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