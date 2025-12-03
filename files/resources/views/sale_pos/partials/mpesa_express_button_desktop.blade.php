@if (!Gate::check('disable_mpesa') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
    <button type="button"
        class="tw-hidden md:tw-flex md:tw-flex-row md:tw-items-center md:tw-justify-center md:tw-gap-1 tw-font-bold tw-text-white tw-cursor-pointer tw-text-xs md:tw-text-sm tw-bg-[#E7A500] hover:tw-bg-[#cc9200] tw-rounded-md tw-p-2 tw-w-[8.5rem] no-print mpesa-express-button tw-z-10 tw-pointer-events-auto"
        data-pay_method="mpesa" title="@lang('lang_v1.tooltip_express_checkout_mpesa')">
        <i class="fas fa-mobile-alt tw-text-white" aria-hidden="true"></i> @lang('lang_v1.express_checkout_mpesa')
    </button>
@endif
