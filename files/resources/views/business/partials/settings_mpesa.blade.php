@php
    $business = isset($business) ? $business : null;
@endphp

<div class="pos-tab-content">
    <div class="row">
        <div class="col-md-12">
            <h4 class="tw-text-lg tw-font-semibold">M-Pesa Settings</h4>
            <p class="tw-text-sm tw-text-gray-600">Configure M-Pesa API credentials for this business. If left blank, values from the application `.env` will be used.</p>
            <hr>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_env', 'Environment') !!}
                {!! Form::select('mpesa_env', ['sandbox' => 'Sandbox', 'production' => 'Production'], optional($business)->mpesa_env, ['class' => 'form-control select2']) !!}
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_shortcode', 'Shortcode') !!}
                {!! Form::text('mpesa_shortcode', optional($business)->mpesa_shortcode, ['class' => 'form-control', 'placeholder' => 'e.g. 174379']) !!}
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_consumer_key', 'Consumer Key') !!}
                {!! Form::text('mpesa_consumer_key', optional($business)->mpesa_consumer_key, ['class' => 'form-control', 'placeholder' => 'Your M-Pesa consumer key']) !!}
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_consumer_secret', 'Consumer Secret') !!}
                {!! Form::text('mpesa_consumer_secret', optional($business)->mpesa_consumer_secret, ['class' => 'form-control', 'placeholder' => 'Your M-Pesa consumer secret']) !!}
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_passkey', 'Passkey') !!}
                {!! Form::text('mpesa_passkey', optional($business)->mpesa_passkey, ['class' => 'form-control', 'placeholder' => 'Lipa Na M-Pesa passkey']) !!}
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_callback_suffix', 'Callback URL Suffix (optional)') !!}
                {!! Form::text('mpesa_callback_suffix', optional($business)->mpesa_callback_suffix, ['class' => 'form-control', 'placeholder' => 'Appended to base callback URL']) !!}
                <span class="help-block">Base callback: <code>{{ config('mpesa.callback_url') }}</code>. Final callback will append this suffix if provided.</span>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_initiator_name', 'Initiator Name (optional)') !!}
                {!! Form::text('mpesa_initiator_name', optional($business)->mpesa_initiator_name, ['class' => 'form-control', 'placeholder' => 'For B2C/Reversals']) !!}
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('mpesa_security_credential', 'Security Credential (optional)') !!}
                {!! Form::text('mpesa_security_credential', optional($business)->mpesa_security_credential, ['class' => 'form-control', 'placeholder' => 'Encrypted credential']) !!}
            </div>
        </div>
    </div>
</div>
