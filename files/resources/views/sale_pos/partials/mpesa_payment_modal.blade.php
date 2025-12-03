<div class="modal fade" id="mpesa_payment_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">@lang('lang_v1.mpesa_payment')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>@lang('lang_v1.phone_number'):</label>
                            <input type="text" class="form-control" id="mpesa_phone_number" 
                                   placeholder="254XXXXXXXXX" pattern="^254[0-9]{9}$" maxlength="12">
                            <small class="help-block">@lang('lang_v1.mpesa_phone_help')</small>
                        </div>
                        <div class="form-group">
                            <label>@lang('sale.total_payable'):</label>
                            <div class="input-group">
                                <span class="input-group-addon">
                                    <i class="fa fa-money"></i>
                                </span>
                                <input type="text" class="form-control" id="mpesa_amount" readonly>
                            </div>
                        </div>
                        <hr>
                        <div class="form-group">
                            <label for="mpesa_orphan_select">
                                <i class="fa fa-clock-o"></i> {{ __('lang_v1.completed_payments') }}
                            </label>
                            <select id="mpesa_orphan_select" class="form-control">
                                <option value="">{{ __('messages.none') }}</option>
                            </select>
                            <p class="help-block">
                                <i class="fa fa-info-circle"></i> 
                                {{ __('lang_v1.mpesa_orphan_help') }}
                            </p>
                        </div>
                        <input type="hidden" name="selected_orphan_mpesa_id" id="selected_orphan_mpesa_id" value="">
                        <div id="mpesa_status" class="alert" style="display:none;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    @lang('messages.close')
                </button>
                <button type="button" class="btn btn-primary" id="initiate_mpesa_payment">
                    <i class="fa fa-mobile"></i> @lang('lang_v1.initiate_payment')
                </button>
                <button type="button" id="link_orphan_mpesa" class="btn btn-success"><i class="fa fa-link"></i> {{ __('lang_v1.link_payment') }}</button>
            </div>
        </div>
    </div>
</div>
