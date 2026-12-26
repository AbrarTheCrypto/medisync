<x-app :person="$report['person']" :title="__('Report for a doctor')" nav="report">
    <div class="page narrow-ish" id="page">
        <x-title :text="__('Report for a doctor')">
            <x-slot:sub>{{ __('Print it or save it as a PDF, and take it along to the doctor.') }}</x-slot:sub>
            <button class="btn print-hide" type="button" data-print><x-icon name="printer"/>{{ __('Print or save as PDF') }}</button>
        </x-title>
        @include('components.report', $report)
    </div>
</x-app>
