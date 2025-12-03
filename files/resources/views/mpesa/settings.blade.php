@extends('layouts.app')
@section('title', __('lang_v1.mpesa_settings'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('lang_v1.mpesa_settings')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">@lang('lang_v1.mpesa_settings')</h3>
                </div>
                
                {!! Form::open(['url' => route('mpesa.settings.save'), 'method' => 'post', 'id' => 'mpesa_settings_form']) !!}
                
                <div class="box-body">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_env', __('lang_v1.mpesa_environment') . ':') !!}
                                {!! Form::select('mpesa_env', [
                                    'sandbox' => __('lang_v1.sandbox'),
                                    'production' => __('lang_v1.production')
                                ], $settings['mpesa_env'], ['class' => 'form-control']) !!}
                                <p class="help-block">@lang('lang_v1.sandbox_for_testing_production_for_live')</p>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_shortcode', __('lang_v1.mpesa_shortcode') . ':') !!}
                                {!! Form::text('mpesa_shortcode', $settings['mpesa_shortcode'], ['class' => 'form-control', 'placeholder' => '174379']) !!}
                                <p class="help-block">@lang('lang_v1.mpesa_shortcode_help')</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_consumer_key', __('lang_v1.mpesa_consumer_key') . ':') !!}
                                {!! Form::text('mpesa_consumer_key', $settings['mpesa_consumer_key'], ['class' => 'form-control', 'placeholder' => 'Enter Consumer Key from Daraja Portal']) !!}
                                <p class="help-block">@lang('lang_v1.from_daraja_portal')</p>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_consumer_secret', __('lang_v1.mpesa_consumer_secret') . ':') !!}
                                {!! Form::password('mpesa_consumer_secret', ['class' => 'form-control', 'placeholder' => 'Enter Consumer Secret']) !!}
                                <p class="help-block">@lang('lang_v1.leave_empty_to_keep_current')</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_passkey', __('lang_v1.mpesa_passkey') . ':') !!}
                                {!! Form::password('mpesa_passkey', ['class' => 'form-control', 'placeholder' => 'Enter Passkey']) !!}
                                <p class="help-block">@lang('lang_v1.leave_empty_to_keep_current')</p>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_callback_suffix', __('lang_v1.mpesa_callback_suffix') . ':') !!}
                                {!! Form::text('mpesa_callback_suffix', $settings['mpesa_callback_suffix'], ['class' => 'form-control', 'placeholder' => 'Optional callback URL suffix']) !!}
                                <p class="help-block">@lang('lang_v1.optional_custom_callback_path')</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_initiator_name', __('lang_v1.mpesa_initiator_name') . ':') !!}
                                {!! Form::text('mpesa_initiator_name', $settings['mpesa_initiator_name'], ['class' => 'form-control', 'placeholder' => 'Enter Initiator Name']) !!}
                                <p class="help-block">@lang('lang_v1.for_b2c_transactions')</p>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('mpesa_security_credential', __('lang_v1.mpesa_security_credential') . ':') !!}
                                {!! Form::password('mpesa_security_credential', ['class' => 'form-control', 'placeholder' => 'Enter Security Credential']) !!}
                                <p class="help-block">@lang('lang_v1.leave_empty_to_keep_current')</p>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary pull-right">@lang('messages.save')</button>
                </div>
                
                {!! Form::close() !!}
            </div>
        </div>
    </div>
</section>

@endsection
